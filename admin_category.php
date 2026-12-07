<?php

// Authenticate the current database identity before any page query or action.
require_once(__DIR__."/admin_auth.php");
$admin_identity = easyorder_admin_require_login(true);
easyorder_admin_require_permission("categories");
require_once("admin_shell.php");
require_once("product_catalog_helpers.php");
header("Cache-Control: private, no-store");

// Share the catalog token with product management actions.
if(empty($_SESSION["admin_catalog_csrf"]))
{
	$_SESSION["admin_catalog_csrf"] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION["admin_catalog_csrf"];

// Escape category values before displaying them in the page.
function admin_category_html($value)
{
	return htmlspecialchars((string)$value,ENT_QUOTES,"UTF-8");
}

// Store one result message and redirect to prevent duplicate submissions.
function admin_category_redirect($type,$message,$location=null)
{
	if($location===null)
	{
		$location = catalog_order_return_location("categories",$_GET);
		if($type==="error" && ($_POST["action"] ?? "")==="save_category")
		{
			$id = strtoupper(trim((string)($_POST["category_id"] ?? "")));
			$editor_query = ($_POST["mode"] ?? "")==="update" && preg_match("/^[A-Z0-9]{1,5}$/",$id)===1 ? "edit=".rawurlencode($id) : "add=1";
			$location .= (strpos($location,"?")===false ? "?" : "&").$editor_query."#category-editor";
		}
	}
	$_SESSION["admin_category_flash"] = array("type"=>$type,"message"=>$message);
	header("Location: ".$location,true,303);
	exit();
}

// Process category changes only through validated POST requests.
if($_SERVER["REQUEST_METHOD"]==="POST")
{
	$submitted_token = (string)($_POST["csrf_token"] ?? "");
	if(!hash_equals($csrf_token,$submitted_token))
	{
		admin_category_redirect("error","The request expired. Please try again.");
	}

	$action = (string)($_POST["action"] ?? "");
	if($action==="save_catalog_order")
	{
		$order_location = catalog_order_return_location("categories",$_GET);
		try { catalog_save_submitted_order($connect,"categories",$_POST["catalog_order"] ?? array(),$_POST["order_version"] ?? ""); }
		catch(Throwable $error)
		{
			admin_category_redirect("error",$error instanceof mysqli_sql_exception ? "The Category display order could not be saved. Please try again." : $error->getMessage(),$order_location);
		}
		admin_category_redirect("success","Category display order saved successfully.",$order_location);
	}
	if($action==="save_category")
	{
		$mode = (string)($_POST["mode"] ?? "add");
		$category_id = strtoupper(trim((string)($_POST["category_id"] ?? "")));
		$category_name = trim((string)($_POST["category_name"] ?? ""));
		$category_status = trim((string)($_POST["category_status"] ?? ""));

		if(!in_array($mode,array("add","update"),true) || ($mode==="update" && preg_match("/^[A-Z0-9]{1,5}$/",$category_id)!==1))
		{
			admin_category_redirect("error","The selected category record is invalid.");
		}
		if($category_name==="" || strlen($category_name)>50)
		{
			admin_category_redirect("error","Please enter a category name using up to 50 characters.");
		}
		if(!in_array($category_status,array("Active","Inactive"),true))
		{
			admin_category_redirect("error","Please select a valid category status.");
		}

		$old_image = "";
		$uploaded_image = null;
		$uploaded_created = false;
		$image_lock = null;
		$save_committed = false;
		$transaction_started = false;
		try
		{
			$image_lock = catalog_lock_image_uploads($connect);
			mysqli_begin_transaction($connect);
			$transaction_started = true;
			if($mode==="add") $category_id = easyorder_admin_next_id($connect,"category");
			if($mode==="update")
			{
				$current_stmt = mysqli_prepare($connect,"SELECT category_image FROM category WHERE category_id=? FOR UPDATE");
				mysqli_stmt_bind_param($current_stmt,"s",$category_id);
				mysqli_stmt_execute($current_stmt);
				$current_category = mysqli_fetch_assoc(mysqli_stmt_get_result($current_stmt));
				mysqli_stmt_close($current_stmt);
				if(!$current_category) throw new RuntimeException("The selected category is unavailable.");
				$old_image = (string)$current_category["category_image"];
			}
			$uploaded_image = catalog_store_uploaded_image($connect,$_FILES["category_image"] ?? null,$mode==="add" || $old_image==="","category",$uploaded_created);
			$category_image = $uploaded_image ?? $old_image;
			if($mode==="add")
			{
				$save_stmt = mysqli_prepare($connect,"INSERT INTO category(category_id,category_name,category_image,category_status) VALUES(?,?,?,?)");
				if(!$save_stmt)
				{
					throw new RuntimeException("The category could not be prepared.");
				}
				mysqli_stmt_bind_param($save_stmt,"ssss",$category_id,$category_name,$category_image,$category_status);
			}
			else
			{
				$save_stmt = mysqli_prepare($connect,"UPDATE category SET category_name=?,category_image=?,category_status=? WHERE category_id=?");
				if(!$save_stmt)
				{
					throw new RuntimeException("The category could not be prepared.");
				}
				mysqli_stmt_bind_param($save_stmt,"ssss",$category_name,$category_image,$category_status,$category_id);
			}

			if(!mysqli_stmt_execute($save_stmt))
			{
				throw new RuntimeException("The category ID or name already exists.");
			}
			if($mode==="update" && mysqli_stmt_affected_rows($save_stmt)===0)
			{
				// A no-change save is valid only if the category still exists.
				$exists_stmt = mysqli_prepare($connect,"SELECT category_id FROM category WHERE category_id=? LIMIT 1");
				if(!$exists_stmt)
				{
					throw new RuntimeException("The category could not be verified.");
				}
				mysqli_stmt_bind_param($exists_stmt,"s",$category_id);
				mysqli_stmt_execute($exists_stmt);
				$exists_result = mysqli_stmt_get_result($exists_stmt);
				$category_exists = mysqli_fetch_assoc($exists_result)!==null;
				mysqli_stmt_close($exists_stmt);
				if(!$category_exists)
				{
					throw new RuntimeException("The selected category is unavailable.");
				}
			}
			mysqli_stmt_close($save_stmt);
			if($mode==="add") catalog_append_new_item($connect,"categories",$category_id);
			mysqli_commit($connect);
			$transaction_started = false;
			$save_committed = true;
			if($uploaded_image!==null && $old_image!=="" && $old_image!==$uploaded_image)
			{
				catalog_remove_unused_image($connect,$old_image);
			}
			catalog_release_image_uploads($connect,$image_lock);
			admin_category_redirect("success",$mode==="add" ? "Category added successfully." : "Category updated successfully.");
		}
		catch(Throwable $error)
		{
			if($transaction_started) mysqli_rollback($connect);
			if(!$save_committed && $uploaded_image!==null) catalog_discard_new_image($uploaded_image,$uploaded_created);
			catalog_release_image_uploads($connect,$image_lock);
			$message = $error instanceof mysqli_sql_exception && $error->getCode()===1062 ? "The category ID or name already exists." : $error->getMessage();
			admin_category_redirect("error",$message);
		}
	}

	if($action==="delete_category")
	{
		$id = strtoupper(trim((string)($_POST["category_id"] ?? "")));
		try
		{
			$removed_products = catalog_permanently_remove($connect,"category",$id);
			admin_category_redirect("success","Category and ".$removed_products." product".($removed_products===1 ? "" : "s")." permanently removed.");
		}
		catch(Throwable $error) { admin_category_redirect("error",$error->getMessage()); }
	}

	admin_category_redirect("error","The requested category action is not supported.");
}

$flash = $_SESSION["admin_category_flash"] ?? null;
unset($_SESSION["admin_category_flash"]);

$search = trim((string)($_GET["search"] ?? ""));
$status_filter = trim((string)($_GET["status"] ?? ""));
if(!in_array($status_filter,array("","Active","Inactive"),true))
{
	$status_filter = "";
}

// Search categories and include their current product totals.
$like_search = "%".$search."%";
$category_stmt = mysqli_prepare($connect,
	"SELECT c.category_id,c.category_name,c.category_image,c.category_status,COUNT(p.product_id) AS product_count
	 FROM category c
	 LEFT JOIN product p ON p.product_category=c.category_name
	 WHERE (?='' OR c.category_id LIKE ? OR c.category_name LIKE ?)
	 AND (?='' OR c.category_status=?)
	 GROUP BY c.category_id,c.category_name,c.category_image,c.category_status,c.display_order
	 ORDER BY c.display_order,c.category_id");
$categories = array();
if($category_stmt)
{
	mysqli_stmt_bind_param($category_stmt,"sssss",$search,$like_search,$like_search,$status_filter,$status_filter);
	mysqli_stmt_execute($category_stmt);
	$category_result = mysqli_stmt_get_result($category_stmt);
	while($category_row = mysqli_fetch_assoc($category_result))
	{
		$categories[] = $category_row;
	}
	mysqli_stmt_close($category_stmt);
}

// Load the selected category into the editor using a prepared query.
$order_rows = catalog_order_records($connect,"categories");

$editing_category = null;
$edit_id = strtoupper(trim((string)($_GET["edit"] ?? "")));
if($edit_id!=="")
{
	$edit_stmt = mysqli_prepare($connect,"SELECT category_id,category_name,category_image,category_status FROM category WHERE category_id=? LIMIT 1");
	if($edit_stmt)
	{
		mysqli_stmt_bind_param($edit_stmt,"s",$edit_id);
		mysqli_stmt_execute($edit_stmt);
		$edit_result = mysqli_stmt_get_result($edit_stmt);
		$editing_category = mysqli_fetch_assoc($edit_result) ?: null;
		mysqli_stmt_close($edit_stmt);
	}
}

if($edit_id!=="" && !$editing_category) admin_category_redirect("error","The selected category is unavailable.");
$editor_id = $editing_category["category_id"] ?? easyorder_admin_next_id($connect,"category");
$editor_open = $editing_category!==null || isset($_GET["add"]);
$editor_error = $editor_open && ($flash["type"] ?? "")==="error";

// Both exports retain the current category search and status selection.
$category_export_params = array("type"=>"categories");
if($search!=="") $category_export_params["search"] = $search;
if($status_filter!=="") $category_export_params["status"] = $status_filter;
$category_export_url = "admin_export.php?".http_build_query($category_export_params);
$category_pdf_url = "admin_export.php?".http_build_query(array_merge($category_export_params,array("format"=>"pdf")));
$category_list_params = $category_export_params;
unset($category_list_params["type"]);
$category_list_url = catalog_order_return_location("categories",$category_list_params);
$category_add_url = "admin_category.php?".http_build_query(array_merge($category_list_params,array("add"=>"1")))."#category-editor";
?>
<!DOCTYPE html>
<html lang="en">
<head>
<link rel="icon" type="image/jpeg" href="image/logo.jpg">
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Manage Categories - EasyOrder</title>
	<link rel="stylesheet" href="public.css">
	<link rel="stylesheet" href="admin.css?v=<?php echo filemtime(__DIR__."/admin.css"); ?>">
	<script src="admin.js?v=<?php echo filemtime(__DIR__."/admin.js"); ?>" defer></script>
</head>
<body class="admin-body">
<?php easyorder_admin_shell_start("admin_category.php"); ?>

	<!-- Category management heading and primary action. -->
	<section class="admin-page-heading">
		<div>
			<h1>Manage Categories</h1>
			<p>Organise products into clear menu sections and control their visibility.</p>
		</div>
		<div class="admin-output-actions">
			<a class="admin-secondary-link" href="<?php echo admin_category_html($category_export_url); ?>">Export CSV</a>
			<a class="admin-secondary-link" href="<?php echo admin_category_html($category_pdf_url); ?>">Export PDF</a>
			<a class="admin-primary-link" href="<?php echo admin_category_html($category_add_url); ?>" data-record-open>Add Category</a>
		</div>
	</section>

	<?php if($flash && !$editor_error): ?>
		<div class="admin-alert admin-catalog-order-alert admin-alert-<?php echo admin_category_html($flash["type"]); ?>" role="status">
			<?php echo admin_category_html($flash["message"]); ?>
		</div>
	<?php endif; ?>

	<!-- Category search and status filter. -->
	<section class="admin-catalog-filter-panel">
		<form class="admin-catalog-filter-form admin-category-filter-form" method="get" action="admin_category.php">
			<label class="admin-catalog-search">
				<span>Search categories</span>
				<input type="search" name="search" value="<?php echo admin_category_html($search); ?>" placeholder="Category ID or name">
			</label>
			<label>
				<span>Status</span>
				<select name="status">
					<option value="">All statuses</option>
					<option value="Active"<?php echo $status_filter==="Active" ? " selected" : ""; ?>>Active</option>
					<option value="Inactive"<?php echo $status_filter==="Inactive" ? " selected" : ""; ?>>Inactive</option>
				</select>
			</label>
			<div class="admin-catalog-filter-actions">
				<button type="submit">Apply Filters</button>
				<a href="admin_category.php">Reset</a>
			</div>
		</form>
	</section>

	<!-- Filtered category records with live product counts. -->
	<section class="admin-catalog-results">
		<header class="admin-section-heading">
			<div>
				<p class="admin-eyebrow">CATEGORY LIST</p>
				<h2>Menu categories</h2>
			</div>
			<div class="admin-catalog-result-actions">
			<span class="admin-catalog-result-meta"><?php echo count($categories); ?> result<?php echo count($categories)===1 ? "" : "s"; ?></span>
			<button type="button" class="admin-secondary-button" data-catalog-order-open="categories"<?php echo count($order_rows)<2 ? " disabled" : ""; ?>>Reorder Categories</button>
			</div>
		</header>
		<div class="admin-catalog-table-wrap">
			<table class="admin-catalog-table admin-category-table">
				<thead>
					<tr><th>Image</th><th>Category</th><th>Products</th><th>Status</th><th>Actions</th></tr>
				</thead>
				<tbody>
				<?php if(!$categories): ?>
					<tr><td class="admin-catalog-empty" colspan="5">No categories match the selected filters.</td></tr>
				<?php else: ?>
					<?php foreach($categories as $category): ?>
						<tr>
							<td><img class="admin-category-thumbnail" src="<?php echo admin_category_html(catalog_category_image($category["category_image"])); ?>" alt=""></td>
							<td><strong><?php echo admin_category_html($category["category_name"]); ?></strong><small><?php echo admin_category_html($category["category_id"]); ?></small></td>
							<td><?php echo (int)$category["product_count"]; ?></td>
							<td><span class="admin-status-badge <?php echo $category["category_status"]==="Active" ? "status-success" : "status-danger"; ?>"><?php echo admin_category_html($category["category_status"]); ?></span></td>
							<td>
								<div class="admin-catalog-row-actions">
									<a href="<?php echo admin_category_html("admin_category.php?".http_build_query(array_merge($category_list_params,array("edit"=>$category["category_id"])))."#category-editor"); ?>" data-record-open>Edit</a>
									<form method="post" action="admin_category.php" onsubmit="return confirm('Permanently delete this category and ALL products inside it, including linked rewards? This cannot be undone.');">
										<input type="hidden" name="csrf_token" value="<?php echo admin_category_html($csrf_token); ?>">
										<input type="hidden" name="action" value="delete_category">
										<input type="hidden" name="category_id" value="<?php echo admin_category_html($category["category_id"]); ?>">
										<button type="submit">Remove</button>
									</form>
								</div>
							</td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
				</tbody>
			</table>
		</div>
	</section>

	<?php easyorder_admin_reorder_dialog("categories",$order_rows,$csrf_token); ?>

	<!-- Add or edit one category in the live database. -->
	<dialog id="category-editor" class="admin-catalog-order-dialog admin-record-dialog admin-category-dialog" data-record-dialog data-start-open="<?php echo $editor_open ? "1" : "0"; ?>" data-editor-mode="<?php echo $editing_category ? "update" : "add"; ?>" aria-labelledby="category-editor-title" aria-describedby="category-editor-description">
		<form name="categoryfrm" method="post" action="<?php echo admin_category_html($category_list_url); ?>" enctype="multipart/form-data" data-record-form>
			<input type="hidden" name="csrf_token" value="<?php echo admin_category_html($csrf_token); ?>">
			<input type="hidden" name="action" value="save_category">
			<input type="hidden" name="mode" value="<?php echo $editing_category ? "update" : "add"; ?>">
			<div class="admin-catalog-order-header">
				<h2 id="category-editor-title"><?php echo $editing_category ? "Edit Category (".admin_category_html($editing_category["category_id"]).")" : "Add Category"; ?></h2>
				<button type="button" class="admin-catalog-order-close" data-record-close aria-label="Close category form"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg></button>
				<p id="category-editor-description"><?php echo $editing_category ? "Update this category's details and image." : "Add a menu category with its own image."; ?></p>
			</div>
			<div class="admin-record-dialog-body">
			<?php if($editor_error): ?><div class="admin-alert admin-alert-error admin-field-wide" role="alert" tabindex="-1" data-record-error><?php echo admin_category_html($flash["message"]); ?></div><?php endif; ?>

			<div class="admin-category-image-editor" data-category-image-editor>
				<img class="admin-category-preview" data-category-image-preview src="<?php echo admin_category_html(catalog_category_image($editing_category["category_image"] ?? "")); ?>" alt="Category image preview">
				<label>
					<span><?php echo $editing_category ? "Replace category image" : "Category image"; ?></span>
					<input type="file" name="category_image" accept="image/jpeg,image/png,image/webp"<?php echo !$editing_category || $editing_category["category_image"]==="" ? " required" : ""; ?> data-category-image-input>
				</label>
				<p>JPG, PNG or WebP. Maximum 5 MB. Choose an image between 100 and 6000 pixels wide and high.</p>
			</div>

			<div class="admin-catalog-fields">
				<label class="admin-form-field">
					<span>Category ID</span>
					<input type="hidden" name="category_id" value="<?php echo admin_category_html($editor_id); ?>">
					<input type="text" value="<?php echo admin_category_html($editor_id); ?>" disabled>
				</label>
				<label class="admin-form-field">
					<span>Category name</span>
					<input type="text" data-record-autofocus name="category_name" maxlength="50" value="<?php echo admin_category_html($editing_category["category_name"] ?? ""); ?>" required>
				</label>
				<label class="admin-form-field">
					<span>Status</span>
					<select name="category_status" required>
						<?php $selected_status = $editing_category["category_status"] ?? "Active"; ?>
						<option value="Active"<?php echo $selected_status==="Active" ? " selected" : ""; ?>>Active</option>
						<option value="Inactive"<?php echo $selected_status==="Inactive" ? " selected" : ""; ?>>Inactive</option>
					</select>
				</label>
			</div>

			</div>
			<div class="admin-catalog-order-actions">
				<button type="button" class="admin-secondary-link" data-record-close>Cancel</button>
				<button type="submit" class="admin-primary-link"><?php echo $editing_category ? "Save Category Changes" : "Add Category"; ?></button>
			</div>
		</form>
	</dialog>

<?php easyorder_admin_shell_end(); ?>
</body>
</html>
