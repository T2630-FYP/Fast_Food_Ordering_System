<?php

// Authenticate the current database identity before any page query or action.
require_once(__DIR__."/admin_auth.php");
$admin_identity = easyorder_admin_require_login(true);
easyorder_admin_require_permission("products");
require_once("admin_shell.php");
require_once("product_catalog_helpers.php");
header("Cache-Control: private, no-store");

// Use one session token for every product record change.
if(empty($_SESSION["admin_catalog_csrf"]))
{
	$_SESSION["admin_catalog_csrf"] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION["admin_catalog_csrf"];

// Escape database values before displaying them in the administrator page.
function admin_product_html($value)
{
	return htmlspecialchars((string)$value,ENT_QUOTES,"UTF-8");
}

// Store one result message and redirect to prevent duplicate form submissions.
function admin_product_redirect($type,$message,$location=null)
{
	if($location===null)
	{
		$location = catalog_order_return_location("products",$_GET);
		if($type==="error" && ($_POST["action"] ?? "")==="save_product")
		{
			$id = strtoupper(trim((string)($_POST["product_id"] ?? "")));
			$editor_query = ($_POST["mode"] ?? "")==="update" && preg_match("/^[A-Z0-9]{1,5}$/",$id)===1 ? "edit=".rawurlencode($id) : "add=1";
			$location .= (strpos($location,"?")===false ? "?" : "&").$editor_query."#product-editor";
		}
	}
	$_SESSION["admin_product_flash"] = array("type"=>$type,"message"=>$message);
	header("Location: ".$location,true,303);
	exit();
}

// Process product changes only through validated POST requests.
if($_SERVER["REQUEST_METHOD"]==="POST")
{
	$submitted_token = (string)($_POST["csrf_token"] ?? "");
	if(!hash_equals($csrf_token,$submitted_token))
	{
		admin_product_redirect("error","The request expired. Please try again.");
	}

	$action = (string)($_POST["action"] ?? "");
	if($action==="save_catalog_order")
	{
		$order_location = catalog_order_return_location("products",$_GET);
		try { catalog_save_submitted_order($connect,"products",$_POST["catalog_order"] ?? array(),$_POST["order_version"] ?? ""); }
		catch(Throwable $error)
		{
			admin_product_redirect("error",$error instanceof mysqli_sql_exception ? "The Product display order could not be saved. Please try again." : $error->getMessage(),$order_location);
		}
		admin_product_redirect("success","Product display order saved successfully.",$order_location);
	}
	if($action==="save_product")
	{
		$mode = (string)($_POST["mode"] ?? "add");
		$product_id = strtoupper(trim((string)($_POST["product_id"] ?? "")));
		$product_name = trim((string)($_POST["product_name"] ?? ""));
		$product_desc = trim((string)($_POST["product_desc"] ?? ""));
		$product_category = trim((string)($_POST["product_category"] ?? ""));
		$product_price = filter_var($_POST["product_price"] ?? null,FILTER_VALIDATE_FLOAT);
		$product_status = trim((string)($_POST["product_status"] ?? ""));
		$product_stock = $product_status==="Out of Stock" ? 0 : filter_var($_POST["product_stock"] ?? null,FILTER_VALIDATE_INT,array("options"=>array("min_range"=>0,"max_range"=>9999)));

		if(!in_array($mode,array("add","update"),true) || ($mode==="update" && preg_match("/^[A-Z0-9]{1,5}$/",$product_id)!==1))
		{
			admin_product_redirect("error","The selected product record is invalid.");
		}
		if($product_name==="" || strlen($product_name)>100 || $product_desc==="" || strlen($product_desc)>255)
		{
			admin_product_redirect("error","Please complete the product name and description within their character limits.");
		}
		if($product_price===false || $product_price<0.01 || $product_price>999.99 || round($product_price,2)!==$product_price || $product_stock===false)
		{
			admin_product_redirect("error","Please enter a valid price and stock quantity.");
		}
		if(!in_array($product_status,array("Active","Inactive","Out of Stock"),true))
		{
			admin_product_redirect("error","Please select a valid product status.");
		}

		$category_stmt = mysqli_prepare($connect,"SELECT category_name FROM category WHERE category_name=? LIMIT 1");
		if(!$category_stmt)
		{
			admin_product_redirect("error","The selected category could not be checked.");
		}
		mysqli_stmt_bind_param($category_stmt,"s",$product_category);
		mysqli_stmt_execute($category_stmt);
		$category_result = mysqli_stmt_get_result($category_stmt);
		$category_exists = mysqli_fetch_assoc($category_result)!==null;
		mysqli_stmt_close($category_stmt);
		if(!$category_exists)
		{
			admin_product_redirect("error","Please select an available category.");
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
			if($mode==="add") $product_id = easyorder_admin_next_id($connect,"product");
			if($mode==="update")
			{
				$current_stmt = mysqli_prepare($connect,"SELECT product_image FROM product WHERE product_id=? FOR UPDATE");
				if(!$current_stmt)
				{
					throw new RuntimeException("The product could not be loaded.");
				}
				mysqli_stmt_bind_param($current_stmt,"s",$product_id);
				mysqli_stmt_execute($current_stmt);
				$current_result = mysqli_stmt_get_result($current_stmt);
				$current_product = mysqli_fetch_assoc($current_result) ?: null;
				mysqli_stmt_close($current_stmt);
				if(!$current_product)
				{
					throw new RuntimeException("The selected product is unavailable.");
				}
				$old_image = (string)$current_product["product_image"];
			}

			$uploaded_image = catalog_store_uploaded_image($connect,$_FILES["product_image"] ?? null,$mode==="add","product",$uploaded_created);
			$product_image = $uploaded_image ?? $old_image;

			if($mode==="add")
			{
				$save_stmt = mysqli_prepare($connect,"INSERT INTO product(product_id,product_name,product_desc,product_image,product_category,product_price,product_stock,product_status) VALUES(?,?,?,?,?,?,?,?)");
				if(!$save_stmt)
				{
					throw new RuntimeException("The product could not be prepared.");
				}
				mysqli_stmt_bind_param($save_stmt,"sssssdis",$product_id,$product_name,$product_desc,$product_image,$product_category,$product_price,$product_stock,$product_status);
			}
			else
			{
				$save_stmt = mysqli_prepare($connect,"UPDATE product SET product_name=?,product_desc=?,product_image=?,product_category=?,product_price=?,product_stock=?,product_status=? WHERE product_id=?");
				if(!$save_stmt)
				{
					throw new RuntimeException("The product could not be prepared.");
				}
				mysqli_stmt_bind_param($save_stmt,"ssssdiss",$product_name,$product_desc,$product_image,$product_category,$product_price,$product_stock,$product_status,$product_id);
			}

			if(!mysqli_stmt_execute($save_stmt))
			{
				throw new RuntimeException($mode==="add" ? "The product ID already exists." : "The product could not be updated.");
			}
			mysqli_stmt_close($save_stmt);
			catalog_sync_product_rewards($connect,$product_id,$product_name,$product_desc,$product_image);
			if($mode==="add") catalog_append_new_item($connect,"products",$product_id);
			mysqli_commit($connect);
			$transaction_started = false;
			$save_committed = true;

			if($uploaded_image!==null && $old_image!=="" && $old_image!==$uploaded_image)
			{
				catalog_remove_unused_image($connect,$old_image);
			}
			catalog_release_image_uploads($connect,$image_lock);
			admin_product_redirect("success",$mode==="add" ? "Product added successfully." : "Product updated successfully.");
		}
		catch(Throwable $error)
		{
			if($transaction_started)
			{
				mysqli_rollback($connect);
			}
			if(!$save_committed && $uploaded_image!==null)
			{
				catalog_discard_new_image($uploaded_image,$uploaded_created);
			}
			catalog_release_image_uploads($connect,$image_lock);
			admin_product_redirect("error",$error->getMessage());
		}
	}

	if($action==="delete_product")
	{
		$id = strtoupper(trim((string)($_POST["product_id"] ?? "")));
		try
		{
			$removed_products = catalog_permanently_remove($connect,"product",$id);
			admin_product_redirect("success","Product permanently removed.");
		}
		catch(Throwable $error) { admin_product_redirect("error",$error->getMessage()); }
	}

	admin_product_redirect("error","The requested product action is not supported.");
}

$flash = $_SESSION["admin_product_flash"] ?? null;
unset($_SESSION["admin_product_flash"]);

// Load active categories for both the filter and product editor.
$categories = array();
$category_result = mysqli_query($connect,"SELECT category_id,category_name FROM category ORDER BY display_order,category_id");
if($category_result)
{
	while($category_row = mysqli_fetch_assoc($category_result))
	{
		$categories[] = $category_row;
	}
}

$search = trim((string)($_GET["search"] ?? ""));
$category_filter = trim((string)($_GET["category"] ?? ""));
$status_filter = trim((string)($_GET["status"] ?? ""));
$stock_filter = trim((string)($_GET["stock"] ?? ""));
if(!in_array($status_filter,array("","Active","Inactive","Out of Stock"),true))
{
	$status_filter = "";
}
if(!in_array($stock_filter,array("","in_stock","out_of_stock"),true))
{
	$stock_filter = "";
}

// Apply all product filters in one prepared query.
$like_search = "%".$search."%";
$product_stmt = mysqli_prepare($connect,
	"SELECT product_id,product_name,product_desc,product_image,product_category,product_price,product_stock,product_status
	 FROM product
	 WHERE (?='' OR product_id LIKE ? OR product_name LIKE ? OR product_desc LIKE ?)
	 AND (?='' OR product_category=?)
	 AND (?='' OR product_status=?)
	 AND (?='' OR (?='in_stock' AND product_stock>0) OR (?='out_of_stock' AND product_stock<=0))
	 ORDER BY display_order,product_id");
$products = array();
if($product_stmt)
{
	mysqli_stmt_bind_param($product_stmt,"sssssssssss",$search,$like_search,$like_search,$like_search,$category_filter,$category_filter,$status_filter,$status_filter,$stock_filter,$stock_filter,$stock_filter);
	mysqli_stmt_execute($product_stmt);
	$product_result = mysqli_stmt_get_result($product_stmt);
	while($product_row = mysqli_fetch_assoc($product_result))
	{
		$products[] = $product_row;
	}
	mysqli_stmt_close($product_stmt);
}

// Load the selected product into the editor without trusting query-string values.
$order_rows = catalog_order_records($connect,"products");

$editing_product = null;
$edit_id = strtoupper(trim((string)($_GET["edit"] ?? "")));
if($edit_id!=="")
{
	$edit_stmt = mysqli_prepare($connect,"SELECT product_id,product_name,product_desc,product_image,product_category,product_price,product_stock,product_status FROM product WHERE product_id=? LIMIT 1");
	if($edit_stmt)
	{
		mysqli_stmt_bind_param($edit_stmt,"s",$edit_id);
		mysqli_stmt_execute($edit_stmt);
		$edit_result = mysqli_stmt_get_result($edit_stmt);
		$editing_product = mysqli_fetch_assoc($edit_result) ?: null;
		mysqli_stmt_close($edit_stmt);
	}
}

if($edit_id!=="" && !$editing_product) admin_product_redirect("error","The selected product is unavailable.");
$editor_id = $editing_product["product_id"] ?? easyorder_admin_next_id($connect,"product");
$editor_open = $editing_product!==null || isset($_GET["add"]);
$editor_error = $editor_open && ($flash["type"] ?? "")==="error";

// Keep CSV output aligned with the current Product search and filters.
$product_export_params = array("type"=>"products");
if($search!=="") $product_export_params["search"] = $search;
if($category_filter!=="") $product_export_params["category"] = $category_filter;
if($status_filter!=="") $product_export_params["status"] = $status_filter;
if($stock_filter!=="") $product_export_params["stock"] = $stock_filter;
$product_export_url = "admin_export.php?".http_build_query($product_export_params);
$product_pdf_params = $product_export_params;
$product_pdf_params["format"] = "pdf";
$product_pdf_url = "admin_export.php?".http_build_query($product_pdf_params);
$product_list_params = $product_export_params;
unset($product_list_params["type"]);
$product_list_url = catalog_order_return_location("products",$product_list_params);
$product_add_url = "admin_product.php?".http_build_query(array_merge($product_list_params,array("add"=>"1")))."#product-editor";
?>
<!DOCTYPE html>
<html lang="en">
<head>
<link rel="icon" type="image/jpeg" href="image/logo.jpg">
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Manage Products - EasyOrder</title>
	<link rel="stylesheet" href="public.css">
	<link rel="stylesheet" href="admin.css?v=<?php echo filemtime(__DIR__."/admin.css"); ?>">
	<script src="admin.js?v=<?php echo filemtime(__DIR__."/admin.js"); ?>" defer></script>
</head>
<body class="admin-body">
<?php easyorder_admin_shell_start("admin_product.php"); ?>

	<!-- Product management heading and current database scope. -->
	<section class="admin-page-heading">
		<div>
			<h1>Manage Products</h1>
			<p>Search, update and publish menu products with their customer-facing images.</p>
			<p class="admin-print-context">Filters: Search <?php echo admin_product_html($search!=="" ? $search : "All"); ?> · Category <?php echo admin_product_html($category_filter!=="" ? $category_filter : "All"); ?> · Status <?php echo admin_product_html($status_filter!=="" ? $status_filter : "All"); ?> · Stock <?php echo admin_product_html($stock_filter!=="" ? str_replace("_"," ",$stock_filter) : "All"); ?></p>
		</div>
		<!-- Export the current filtered catalogue as CSV or a standalone PDF. -->
		<div class="admin-output-actions">
			<a class="admin-secondary-link" href="<?php echo admin_product_html($product_export_url); ?>">Export CSV</a>
			<a class="admin-secondary-link" href="<?php echo admin_product_html($product_pdf_url); ?>">Export PDF</a>
			<a class="admin-primary-link" href="<?php echo admin_product_html($product_add_url); ?>" data-record-open>Add Product</a>
		</div>
	</section>

	<?php if($flash && !$editor_error): ?>
		<div class="admin-alert admin-catalog-order-alert admin-alert-<?php echo admin_product_html($flash["type"]); ?>" role="status">
			<?php echo admin_product_html($flash["message"]); ?>
		</div>
	<?php endif; ?>

	<!-- Product search and availability filters. -->
	<section class="admin-catalog-filter-panel">
		<form class="admin-catalog-filter-form" method="get" action="admin_product.php">
			<label class="admin-catalog-search">
				<span>Search products</span>
				<input type="search" name="search" value="<?php echo admin_product_html($search); ?>" placeholder="Product ID, name or description">
			</label>
			<label>
				<span>Category</span>
				<select name="category">
					<option value="">All categories</option>
					<?php foreach($categories as $category): ?>
						<option value="<?php echo admin_product_html($category["category_name"]); ?>"<?php echo $category_filter===$category["category_name"] ? " selected" : ""; ?>><?php echo admin_product_html($category["category_name"]); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
			<label>
				<span>Status</span>
				<select name="status">
					<option value="">All statuses</option>
					<option value="Active"<?php echo $status_filter==="Active" ? " selected" : ""; ?>>Active</option>
					<option value="Inactive"<?php echo $status_filter==="Inactive" ? " selected" : ""; ?>>Inactive</option>
					<option value="Out of Stock"<?php echo $status_filter==="Out of Stock" ? " selected" : ""; ?>>Out of Stock</option>
				</select>
			</label>
			<label>
				<span>Stock</span>
				<select name="stock">
					<option value="">All stock levels</option>
					<option value="in_stock"<?php echo $stock_filter==="in_stock" ? " selected" : ""; ?>>In stock</option>
					<option value="out_of_stock"<?php echo $stock_filter==="out_of_stock" ? " selected" : ""; ?>>Out of stock</option>
				</select>
			</label>
			<div class="admin-catalog-filter-actions">
				<button type="submit">Apply Filters</button>
				<a href="admin_product.php">Reset</a>
			</div>
		</form>
	</section>

	<!-- Filtered product results from the live database. -->
	<section class="admin-catalog-results">
		<header class="admin-section-heading">
			<div>
				<p class="admin-eyebrow">PRODUCT LIST</p>
				<h2>Menu products</h2>
			</div>
			<div class="admin-catalog-result-actions">
			<span class="admin-catalog-result-meta"><?php echo count($products); ?> result<?php echo count($products)===1 ? "" : "s"; ?></span>
			<button type="button" class="admin-secondary-button" data-catalog-order-open="products"<?php echo count($order_rows)<2 ? " disabled" : ""; ?>>Reorder Products</button>
			</div>
		</header>
		<div class="admin-catalog-table-wrap">
			<table class="admin-catalog-table">
				<thead>
					<tr><th>Image</th><th>Product</th><th>Category</th><th>Price</th><th>Stock</th><th>Status</th><th class="admin-print-hide">Actions</th></tr>
				</thead>
				<tbody>
				<?php if(!$products): ?>
					<tr><td class="admin-catalog-empty" colspan="7">No products match the selected filters.</td></tr>
				<?php else: ?>
					<?php foreach($products as $product): ?>
						<tr>
							<td><img class="admin-product-thumbnail" src="<?php echo admin_product_html(catalog_product_image($product["product_image"])); ?>" alt=""></td>
							<td><strong><?php echo admin_product_html($product["product_name"]); ?></strong><small><?php echo admin_product_html($product["product_id"]); ?></small></td>
							<td><?php echo admin_product_html($product["product_category"]); ?></td>
							<td>RM <?php echo number_format((float)$product["product_price"],2); ?></td>
							<td><?php echo (int)$product["product_stock"]; ?></td>
							<td><span class="admin-status-badge <?php echo $product["product_status"]==="Active" && (int)$product["product_stock"]>0 ? "status-success" : ($product["product_status"]==="Out of Stock" || (int)$product["product_stock"]<=0 ? "status-warning" : "status-danger"); ?>"><?php echo admin_product_html($product["product_status"]); ?></span></td>
							<td class="admin-print-hide">
								<div class="admin-catalog-row-actions">
									<a href="<?php echo admin_product_html("admin_product.php?".http_build_query(array_merge($product_list_params,array("edit"=>$product["product_id"])))."#product-editor"); ?>" data-record-open>Edit</a>
									<form method="post" action="admin_product.php" onsubmit="return confirm('Permanently delete this product and its linked rewards? This cannot be undone.');">
										<input type="hidden" name="csrf_token" value="<?php echo admin_product_html($csrf_token); ?>">
										<input type="hidden" name="action" value="delete_product">
										<input type="hidden" name="product_id" value="<?php echo admin_product_html($product["product_id"]); ?>">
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

	<?php easyorder_admin_reorder_dialog("products",$order_rows,$csrf_token); ?>

	<!-- Add or edit one product and its customer-facing image. -->
	<dialog id="product-editor" class="admin-catalog-order-dialog admin-record-dialog admin-product-dialog" data-record-dialog data-start-open="<?php echo $editor_open ? "1" : "0"; ?>" data-editor-mode="<?php echo $editing_product ? "update" : "add"; ?>" aria-labelledby="product-editor-title" aria-describedby="product-editor-description">
		<form name="productfrm" method="post" action="<?php echo admin_product_html($product_list_url); ?>" enctype="multipart/form-data" data-product-form data-record-form>
			<input type="hidden" name="csrf_token" value="<?php echo admin_product_html($csrf_token); ?>">
			<input type="hidden" name="action" value="save_product">
			<input type="hidden" name="mode" value="<?php echo $editing_product ? "update" : "add"; ?>">
			<div class="admin-catalog-order-header">
				<h2 id="product-editor-title"><?php echo $editing_product ? "Edit Product (".admin_product_html($editing_product["product_id"]).")" : "Add Product"; ?></h2>
				<button type="button" class="admin-catalog-order-close" data-record-close aria-label="Close product form"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg></button>
				<p id="product-editor-description"><?php echo $editing_product ? "Update this product's details and image." : "Add a menu product with its own image."; ?></p>
			</div>
			<div class="admin-record-dialog-body">
			<?php if($editor_error): ?><div class="admin-alert admin-alert-error admin-field-wide" role="alert" tabindex="-1" data-record-error><?php echo admin_product_html($flash["message"]); ?></div><?php endif; ?>

			<div class="admin-product-image-editor">
				<img class="admin-product-preview" data-image-preview src="<?php echo admin_product_html($editing_product ? catalog_product_image($editing_product["product_image"]) : catalog_image_placeholder()); ?>" alt="Product image preview">
				<label>
					<span><?php echo $editing_product ? "Replace product image" : "Product image"; ?></span>
					<input type="file" name="product_image" accept="image/jpeg,image/png,image/webp"<?php echo $editing_product ? "" : " required"; ?> data-image-input>
				</label>
				<p>JPG, PNG or WebP. Maximum 5 MB. The full image is shown on customer pages.</p>
			</div>

			<div class="admin-catalog-fields">
				<label class="admin-form-field">
					<span>Product ID</span>
					<input type="hidden" name="product_id" value="<?php echo admin_product_html($editor_id); ?>">
					<input type="text" value="<?php echo admin_product_html($editor_id); ?>" disabled>
				</label>
				<label class="admin-form-field">
					<span>Product name</span>
					<input type="text" data-record-autofocus name="product_name" maxlength="100" value="<?php echo admin_product_html($editing_product["product_name"] ?? ""); ?>" required>
				</label>
				<label class="admin-form-field admin-field-wide">
					<span>Description</span>
					<textarea name="product_desc" maxlength="255" rows="3" required><?php echo admin_product_html($editing_product["product_desc"] ?? ""); ?></textarea>
				</label>
				<label class="admin-form-field">
					<span>Category</span>
					<select name="product_category" required>
						<option value="">Select a category</option>
						<?php foreach($categories as $category): ?>
							<option value="<?php echo admin_product_html($category["category_name"]); ?>"<?php echo ($editing_product["product_category"] ?? "")===$category["category_name"] ? " selected" : ""; ?>><?php echo admin_product_html($category["category_name"]); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
				<label class="admin-form-field">
					<span>Price (RM)</span>
					<input type="number" name="product_price" min="0.01" max="999.99" step="0.01" value="<?php echo admin_product_html($editing_product["product_price"] ?? ""); ?>" required>
				</label>
				<label class="admin-form-field">
					<span>Stock quantity</span>
					<input type="number" name="product_stock" min="0" max="9999" step="1" value="<?php echo admin_product_html($editing_product["product_stock"] ?? "0"); ?>" required>
				</label>
				<label class="admin-form-field">
					<span>Status</span>
					<select name="product_status" required>
						<?php $selected_status = $editing_product["product_status"] ?? "Active"; ?>
						<option value="Active"<?php echo $selected_status==="Active" ? " selected" : ""; ?>>Active</option>
						<option value="Inactive"<?php echo $selected_status==="Inactive" ? " selected" : ""; ?>>Inactive</option>
						<option value="Out of Stock"<?php echo $selected_status==="Out of Stock" ? " selected" : ""; ?>>Out of Stock</option>
					</select>
				</label>
			</div>

			</div>
			<div class="admin-catalog-order-actions">
				<button type="button" class="admin-secondary-link" data-record-close>Cancel</button>
				<button type="submit" class="admin-primary-link"><?php echo $editing_product ? "Save Product Changes" : "Add Product"; ?></button>
			</div>
		</form>
	</dialog>

<?php easyorder_admin_shell_end(); ?>

<script>
// Preview a selected local image and reject oversized files before submission.
(function () {
function bindProductImagePreview() {
const productImageInput = document.querySelector("[data-image-input]");
const productImagePreview = document.querySelector("[data-image-preview]");
if(productImageInput && productImagePreview && !productImageInput.dataset.previewBound)
{
	productImageInput.dataset.previewBound = "1";
	const originalSource = productImagePreview.getAttribute("src");
	let previewUrl = null;
	function clearPreview()
	{
		if(previewUrl) URL.revokeObjectURL(previewUrl);
		previewUrl = null;
		productImagePreview.src = originalSource;
	}
	productImageInput.addEventListener("change",function()
	{
		clearPreview();
		const selectedFile = this.files && this.files[0] ? this.files[0] : null;
		if(!selectedFile)
		{
			return;
		}
		const acceptedTypes = ["image/jpeg","image/png","image/webp"];
		if(selectedFile.size>5*1024*1024 || !acceptedTypes.includes(selectedFile.type))
		{
			alert("Please choose a JPG, PNG or WebP image no larger than 5 MB.");
			this.value = "";
			return;
		}
		previewUrl = URL.createObjectURL(selectedFile);
		productImagePreview.src = previewUrl;
	});
	if(productImageInput.form) productImageInput.form.addEventListener("reset",clearPreview);
}
}
bindProductImagePreview();
document.addEventListener("admin:catalog-editor-loaded",bindProductImagePreview);
})();
</script>
</body>
</html>
