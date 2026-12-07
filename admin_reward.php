<?php
require_once(__DIR__."/admin_auth.php");
$admin_identity = easyorder_admin_require_login(true);
easyorder_admin_require_permission("rewards");
require_once(__DIR__."/admin_shell.php");
require_once(__DIR__."/product_catalog_helpers.php");
header("Cache-Control: private, no-store");
if(empty($_SESSION["admin_reward_csrf"])) $_SESSION["admin_reward_csrf"] = bin2hex(random_bytes(32));
$reward_csrf = $_SESSION["admin_reward_csrf"];

function admin_reward_html($value)
{
	return htmlspecialchars((string)$value,ENT_QUOTES,"UTF-8");
}

function admin_reward_redirect($type,$message,$location="admin_reward.php")
{
	$_SESSION["admin_reward_flash"] = array("type"=>$type,"message"=>$message);
	header("Location: ".$location,true,303);
	exit();
}

if($_SERVER["REQUEST_METHOD"]==="POST")
{
	if(!hash_equals($reward_csrf,(string)($_POST["csrf_token"] ?? "")))
		admin_reward_redirect("error","The request expired. Please refresh the page and try again.");
	$action = (string)($_POST["action"] ?? "");
	if($action==="save_catalog_order")
	{
		$order_location = catalog_order_return_location("rewards",$_GET);
		try { catalog_save_submitted_order($connect,"rewards",$_POST["catalog_order"] ?? array(),$_POST["order_version"] ?? ""); }
		catch(Throwable $error)
		{
			admin_reward_redirect("error",$error instanceof mysqli_sql_exception ? "The Reward display order could not be saved. Please try again." : $error->getMessage(),$order_location);
		}
		admin_reward_redirect("success","Reward display order saved successfully.",$order_location);
	}
	$mode = (string)($_POST["mode"] ?? "add");
	$rid = strtoupper(trim((string)($_POST["reward_id"] ?? "")));
	$editor_location = $mode==="update" ? "admin_reward.php?edit&id=".rawurlencode($rid)."#reward-editor" : "admin_reward.php?add=1#reward-editor";
	if(!in_array($action,array("save_reward","remove_reward"),true))
		admin_reward_redirect("error","The requested reward action is invalid.");
	if(($action==="remove_reward" || $mode==="update") && preg_match("/^[A-Z0-9]{1,5}$/",$rid)!==1)
		admin_reward_redirect("error","The selected reward is invalid.");
	if($action==="save_reward")
	{
		if(!in_array($mode,array("add","update"),true)) admin_reward_redirect("error","The requested reward action is invalid.");
		$rproduct = trim((string)($_POST["product_id"] ?? ""));
		$rpoints = filter_var($_POST["reward_points"] ?? null,FILTER_VALIDATE_INT,array("options"=>array("min_range"=>1,"max_range"=>2147483647)));
		$rstatus = (string)($_POST["reward_status"] ?? "");
		if($rproduct==="" || $rpoints===false || !in_array($rstatus,array("Active","Inactive"),true))
			admin_reward_redirect("error","Select a reward product, enter valid points required and select a status.",$editor_location);
	}
	$image_lock = null;
	$transaction_started = false;
	try
	{
		// Share the catalogue lock with product/category saves and permanent removals.
		$image_lock = catalog_lock_image_uploads($connect);
		mysqli_begin_transaction($connect);
		$transaction_started = true;
		if($action==="remove_reward" || $mode==="update")
		{
			$current = easyorder_admin_account_query($connect,"SELECT reward_id,product_id FROM reward WHERE reward_id=? AND reward_isDelete=0 FOR UPDATE","s",array($rid));
			if(!$current["rows"]) throw new RuntimeException("The selected reward is no longer available.");
			if($action==="save_reward" && $rproduct!==$current["rows"][0]["product_id"])
				throw new RuntimeException("The reward product cannot be changed. Update points and status only.");
		}
		if($action==="remove_reward")
		{
			// Redemptions keep their own name/product snapshots; the product photo is shared.
			easyorder_admin_account_query($connect,"DELETE FROM reward WHERE reward_id=?","s",array($rid));
		}
		elseif($mode==="add")
		{
			// The shared catalogue lock also prevents stale tabs from creating duplicates.
			$other_reward = easyorder_admin_account_query($connect,"SELECT reward_id FROM reward WHERE product_id=? AND reward_isDelete=0 AND reward_id<>? LIMIT 1 FOR UPDATE","ss",array($rproduct,""));
			if($other_reward["rows"]) throw new RuntimeException("This product already has a reward. Please select a different product.");
			$product_result = easyorder_admin_account_query($connect,"SELECT product_name,product_desc,product_image FROM product WHERE product_id=? FOR UPDATE","s",array($rproduct));
			$product = $product_result["rows"][0] ?? null;
			if(!$product) throw new RuntimeException("The selected product is no longer available.");
			$rname = (string)$product["product_name"];
			$rdesc = (string)$product["product_desc"];
			$rimage = (string)$product["product_image"];
			if(strlen($rname)>100 || strlen($rdesc)>255 || strlen($rimage)>100)
				throw new RuntimeException("This product's name, description or image filename is too long for a reward. Shorten it in Products first.");
			$rid = easyorder_admin_next_id($connect,"reward");
			easyorder_admin_account_query($connect,"INSERT INTO reward(reward_id,reward_product,reward_desc,reward_points,product_id,reward_image,reward_status,reward_isDelete) VALUES(?,?,?,?,?,?,?,0)","sssisss",array($rid,$rname,$rdesc,$rpoints,$rproduct,$rimage,$rstatus));
			catalog_append_new_item($connect,"rewards",$rid);
		}
		else
		{
			// Editing keeps the original product association and catalogue snapshots.
			easyorder_admin_account_query($connect,"UPDATE reward SET reward_points=?,reward_status=? WHERE reward_id=?","iss",array($rpoints,$rstatus,$rid));
		}
		mysqli_commit($connect);
		$transaction_started = false;
	}
	catch(Throwable $error)
	{
		if($transaction_started) mysqli_rollback($connect);
		$message = $error instanceof mysqli_sql_exception ? "The reward could not be saved or deleted. Please try again." : $error->getMessage();
		catalog_release_image_uploads($connect,$image_lock);
		admin_reward_redirect("error",$message,$action==="save_reward" ? $editor_location : "admin_reward.php");
	}
	catalog_release_image_uploads($connect,$image_lock);
	admin_reward_redirect("success",$action==="remove_reward" ? "Reward permanently deleted." : ($mode==="update" ? "Reward updated successfully." : "Reward added successfully."));
}

$flash = $_SESSION["admin_reward_flash"] ?? null;
unset($_SESSION["admin_reward_flash"]);
$editing_reward = null;
if(isset($_GET["edit"]))
{
	$edit_id = strtoupper(trim((string)($_GET["id"] ?? "")));
	$edit_result = easyorder_admin_account_query($connect,"SELECT * FROM reward WHERE reward_id=? AND reward_isDelete=0 LIMIT 1","s",array($edit_id));
	$editing_reward = $edit_result["rows"][0] ?? null;
	if(!$editing_reward) admin_reward_redirect("error","The selected reward is no longer available.");
}
$rid = $editing_reward["reward_id"] ?? easyorder_admin_next_id($connect,"reward");
$products = array();
if($editing_reward)
	$product_result = easyorder_admin_account_query($connect,"SELECT product_id,product_name,product_desc,product_image FROM product WHERE product_id=?","s",array($editing_reward["product_id"]));
else
	$product_result = easyorder_admin_account_query($connect,"SELECT p.product_id,p.product_name,p.product_desc,p.product_image FROM product p WHERE NOT EXISTS (SELECT 1 FROM reward r WHERE r.product_id=p.product_id AND r.reward_isDelete=0 AND r.reward_id<>?) ORDER BY p.product_name,p.product_id","s",array(""));
foreach($product_result["rows"] as $product) $products[$product["product_id"]] = $product;
$selected_product = $products[$editing_reward["product_id"] ?? ""] ?? null;
if($editing_reward && !$selected_product)
	$selected_product = array("product_name"=>$editing_reward["reward_product"],"product_desc"=>$editing_reward["reward_desc"],"product_image"=>$editing_reward["reward_image"]);
$rewards = mysqli_query($connect,"SELECT r.*,p.product_name,p.product_stock FROM reward r LEFT JOIN product p ON p.product_id=r.product_id WHERE r.reward_isDelete=0 ORDER BY r.display_order,r.reward_id");
$reward_rows = array();
while($row = mysqli_fetch_assoc($rewards)) $reward_rows[] = $row;
$editor_open = $editing_reward!==null || isset($_GET["add"]);
$editor_error = $editor_open && ($flash["type"] ?? "")==="error";
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="icon" type="image/jpeg" href="image/logo.jpg">
<title>Manage Rewards</title>
<link rel="stylesheet" href="public.css">
<link rel="stylesheet" href="admin.css?v=<?php echo filemtime(__DIR__."/admin.css"); ?>">
<script src="admin.js?v=<?php echo filemtime(__DIR__."/admin.js"); ?>" defer></script>
</head>
<body class="admin-body">
<?php easyorder_admin_shell_start("admin_reward.php"); ?>
<section class="admin-page-heading">
<div>
<h1>Manage Rewards</h1>
<p>Manage loyalty rewards using your menu products. Set a reward Inactive to keep it, or Delete to permanently remove it.</p>
</div>
</section>
<?php if($flash && !$editor_error): ?>
<div class="admin-alert admin-reward-alert admin-alert-<?php echo admin_reward_html($flash["type"]); ?>" role="status"><?php echo admin_reward_html($flash["message"]); ?></div>
<?php endif; ?>
<div class="admin-reward-list-heading">
<h2 class="section-title">Reward List</h2>
<div class="admin-reward-list-actions">
<button type="button" class="admin-secondary-link" data-catalog-order-open="rewards"<?php echo count($reward_rows)<2 ? " disabled" : ""; ?>>Reorder Rewards</button>
<a class="admin-primary-link" href="admin_reward.php?add=1#reward-editor" data-reward-open>Add Reward</a>
</div>
</div>
<table class="manage-table admin-reward-table">
<thead><tr><th>Image</th><th>Reward Product</th><th>Points Required</th><th>Stock</th><th>Status</th><th>Actions</th></tr></thead>
<tbody>
<?php foreach($reward_rows as $row): ?>
<tr>
<td><img class="admin-product-thumbnail" src="<?php echo admin_reward_html(catalog_product_image($row["reward_image"])); ?>" alt=""></td>
<td class="admin-reward-product"><strong><?php echo admin_reward_html($row["product_name"] ?? "Unavailable product"); ?></strong><small><?php echo admin_reward_html($row["reward_id"]); ?></small></td>
<td><?php echo admin_reward_html($row["reward_points"]); ?></td>
<td><?php echo admin_reward_html($row["product_stock"] ?? "N/A"); ?></td>
<td><?php echo admin_reward_html($row["reward_status"]); ?></td>
<td>
<a class="update-btn" href="admin_reward.php?edit&amp;id=<?php echo rawurlencode($row["reward_id"]); ?>#reward-editor" data-reward-open>Update</a>
<form class="admin-reward-delete" method="post" action="admin_reward.php" data-reward-delete>
<input type="hidden" name="action" value="remove_reward">
<input type="hidden" name="csrf_token" value="<?php echo admin_reward_html($reward_csrf); ?>">
<input type="hidden" name="reward_id" value="<?php echo admin_reward_html($row["reward_id"]); ?>">
<button type="submit" class="delete-btn">Delete</button>
</form>
</td>
</tr>
<?php endforeach; ?>
<?php if(!$reward_rows): ?><tr><td colspan="6">No rewards found.</td></tr><?php endif; ?>
</tbody>
</table>
<?php easyorder_admin_reorder_dialog("rewards",$reward_rows,$reward_csrf); ?>
<dialog class="admin-catalog-order-dialog admin-reward-dialog" id="reward-editor" data-reward-dialog data-start-open="<?php echo $editor_open ? "1" : "0"; ?>" data-editor-mode="<?php echo $editing_reward ? "update" : "add"; ?>" aria-labelledby="reward-editor-title" aria-describedby="reward-editor-description">
<form method="post" action="admin_reward.php" data-reward-editor>
<input type="hidden" name="action" value="save_reward">
<input type="hidden" name="mode" value="<?php echo $editing_reward ? "update" : "add"; ?>">
<input type="hidden" name="csrf_token" value="<?php echo admin_reward_html($reward_csrf); ?>">
<input type="hidden" name="reward_id" value="<?php echo admin_reward_html($rid); ?>">
<div class="admin-catalog-order-header">
<h2 id="reward-editor-title"><?php echo $editing_reward ? "Edit Reward (".admin_reward_html($rid).")" : "Add Reward"; ?></h2>
<button type="button" class="admin-catalog-order-close" data-reward-close aria-label="Close reward form"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg></button>
<p id="reward-editor-description"><?php echo $editing_reward ? "Update the points required and status for this reward." : "Select a product to use its name, description and photo automatically."; ?></p>
</div>
<div class="admin-reward-dialog-body">
<?php if($editor_error): ?>
<div class="admin-alert admin-alert-error" role="alert" tabindex="-1" data-reward-editor-error><?php echo admin_reward_html($flash["message"]); ?></div>
<?php endif; ?>
<label for="reward_id">Reward ID</label>
<input id="reward_id" type="text" value="<?php echo admin_reward_html($rid); ?>" disabled>
<?php if($editing_reward): ?>
<p class="admin-reward-product-label" id="reward-product-label">Reward Product</p>
<input type="hidden" name="product_id" value="<?php echo admin_reward_html($editing_reward["product_id"]); ?>">
<?php else: ?>
<label for="product_id" id="reward-product-label">Reward Product</label>
<select id="product_id" name="product_id" required>
<option value=""><?php echo $products ? "Select a product" : "All products already have rewards"; ?></option>
<?php foreach($products as $pid=>$product): ?>
<option value="<?php echo admin_reward_html($pid); ?>" data-name="<?php echo admin_reward_html($product["product_name"]); ?>" data-description="<?php echo admin_reward_html($product["product_desc"]); ?>" data-image="<?php echo admin_reward_html(catalog_product_image($product["product_image"])); ?>"<?php echo ($editing_reward["product_id"] ?? "")===$pid ? " selected" : ""; ?>><?php echo admin_reward_html($product["product_name"]); ?></option>
<?php endforeach; ?>
</select>
<?php endif; ?>
<div class="admin-reward-preview" role="group" aria-labelledby="reward-product-label" aria-live="polite" data-reward-preview<?php echo $selected_product ? "" : " hidden"; ?>>
<img data-reward-image src="<?php echo admin_reward_html($selected_product ? catalog_product_image($selected_product["product_image"]) : catalog_image_placeholder()); ?>" alt="Reward product preview">
<div><strong data-reward-name><?php echo admin_reward_html($selected_product["product_name"] ?? ""); ?></strong><p data-reward-description><?php echo admin_reward_html($selected_product["product_desc"] ?? ""); ?></p></div>
</div>
<label for="reward_points">Points Required</label>
<input id="reward_points" type="number" name="reward_points" min="1" max="2147483647" step="1" value="<?php echo admin_reward_html($editing_reward["reward_points"] ?? ""); ?>" placeholder="e.g. 200" required>
<label for="reward_status">Status</label>
<select id="reward_status" name="reward_status" required>
<option value="">Select a status</option>
<?php foreach(array("Active","Inactive") as $status): ?>
<option value="<?php echo $status; ?>"<?php echo ($editing_reward["reward_status"] ?? "")===$status ? " selected" : ""; ?>><?php echo $status; ?></option>
<?php endforeach; ?>
</select>
</div>
<div class="admin-catalog-order-actions">
<?php if(!$editing_reward): ?><button type="button" class="admin-secondary-link" data-reward-clear>Clear</button><?php endif; ?>
<button type="button" class="admin-secondary-link" data-reward-close>Cancel</button>
<button type="submit" class="admin-primary-link"<?php echo $editing_reward || $products ? "" : " disabled"; ?>><?php echo $editing_reward ? "Save Changes" : "Add Reward"; ?></button>
</div>
</form>
</dialog>
<?php easyorder_admin_shell_end(); ?>
</body>
</html>
