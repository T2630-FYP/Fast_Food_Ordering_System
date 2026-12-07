<?php

// Authenticate the current database identity before any page query or action.
require_once(__DIR__."/admin_auth.php");
$admin_identity = easyorder_admin_require_login(true);
easyorder_admin_require_permission("customers");
require_once("admin_shell.php");
require_once(__DIR__."/account_form_helpers.php");
header("Cache-Control: private, no-store");

$customer_states=easyorder_account_states();

// Customer records are read-only for both administrator roles.
// Reject former mutation endpoints even when requests are submitted directly.
if($_SERVER["REQUEST_METHOD"]==="POST")
{
	header("Allow: GET, HEAD");
	easyorder_admin_deny(405,"Customer records are read-only. Customers maintain their own profiles.");
}
if(isset($_GET["edit"]) || isset($_GET["add"]))
	easyorder_admin_deny(403,"Customer records are read-only. Use View to see customer details.");

function admin_customer_html($value)
{
	return htmlspecialchars((string)$value,ENT_QUOTES,"UTF-8");
}

function admin_customer_location($detail = array())
{
	$params = array();
	foreach(array("search","state","status") as $key)
	{
		$value = $_GET[$key] ?? "";
		if(is_string($value) && $value!=="") $params[$key] = substr($value,0,200);
	}
	$params = array_merge($params,$detail);
	return "admin_customer.php".($params ? "?".http_build_query($params) : "");
}

$customer_flash = $_SESSION["admin_customer_flash"] ?? null;
unset($_SESSION["admin_customer_flash"]);

$search = trim((string)($_GET["search"] ?? ""));
$state_filter = trim((string)($_GET["state"] ?? ""));
$status_filter = trim((string)($_GET["status"] ?? ""));
if(!in_array($status_filter,array("","Active","Inactive"),true)) $status_filter = "";
if($state_filter!=="" && !in_array($state_filter,$customer_states,true))
{
	$state_filter = "";
}

// Include inactive accounts and keep every visible filter aligned with exports.
$like_search = "%".$search."%";
$customer_stmt = mysqli_prepare($connect,
	"SELECT customer_id,customer_name,customer_email,customer_phone,customer_state,customer_joindate,customer_isDelete
	 FROM customer
	 WHERE (?='' OR CAST(customer_id AS CHAR) LIKE ? OR customer_name LIKE ? OR customer_email LIKE ? OR customer_phone LIKE ?)
	 AND (?='' OR customer_state=?)
	 AND (?='' OR customer_isDelete=CASE WHEN ?='Active' THEN 0 ELSE 1 END)
	 ORDER BY customer_id DESC");
$customers = array();
if($customer_stmt)
{
	mysqli_stmt_bind_param($customer_stmt,"sssssssss",$search,$like_search,$like_search,$like_search,$like_search,$state_filter,$state_filter,$status_filter,$status_filter);
	mysqli_stmt_execute($customer_stmt);
	$customer_result = mysqli_stmt_get_result($customer_stmt);
	while($customer_row = mysqli_fetch_assoc($customer_result))
	{
		$customers[] = $customer_row;
	}
	mysqli_stmt_close($customer_stmt);
}

// Load details without exposing a password or providing an update form.
$viewing_customer = null;
$view_id = $_GET["view"] ?? "";
if(isset($_GET["view"]))
{
	if(!is_string($view_id) || !preg_match('/^[1-9][0-9]*$/D',$view_id))
		easyorder_admin_deny(404,"The selected customer is unavailable.");
	$view_stmt = mysqli_prepare($connect,"SELECT customer_id,customer_name,customer_email,customer_phone,customer_gender,customer_dob,customer_state,customer_city,customer_postcode,customer_address,customer_joindate,customer_points,customer_isDelete FROM customer WHERE customer_id=? LIMIT 1");
	mysqli_stmt_bind_param($view_stmt,"s",$view_id);
	mysqli_stmt_execute($view_stmt);
	$viewing_customer = mysqli_fetch_assoc(mysqli_stmt_get_result($view_stmt)) ?: null;
	mysqli_stmt_close($view_stmt);
	if(!$viewing_customer) easyorder_admin_deny(404,"The selected customer is unavailable.");
}

// Keep CSV output aligned with the current Customer search and state filter.
$customer_export_params = array("type"=>"customers");
if($search!=="") $customer_export_params["search"] = $search;
if($state_filter!=="") $customer_export_params["state"] = $state_filter;
if($status_filter!=="") $customer_export_params["status"] = $status_filter;
$customer_export_url = "admin_export.php?".http_build_query($customer_export_params);
$customer_pdf_params = $customer_export_params;
$customer_pdf_params["format"] = "pdf";
$customer_pdf_url = "admin_export.php?".http_build_query($customer_pdf_params);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<link rel="icon" type="image/jpeg" href="image/logo.jpg">
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Manage Customers - EasyOrder</title>
	<link rel="stylesheet" href="public.css?v=<?php echo filemtime(__DIR__."/public.css"); ?>">
	<link rel="stylesheet" href="admin.css?v=<?php echo filemtime(__DIR__."/admin.css"); ?>">
	<script src="public.js?v=<?php echo filemtime(__DIR__."/public.js"); ?>" defer></script>
	<script src="admin.js?v=<?php echo filemtime(__DIR__."/admin.js"); ?>" defer></script>
</head>
<body class="admin-body">
<?php easyorder_admin_shell_start("admin_customer.php"); ?>

	<!-- Customer records and contact information. -->
	<section class="admin-page-heading">
		<div>
			<h1>Manage Customers</h1>
			<p>View registered customers and find their contact details.</p>
			<p class="admin-print-context">Filters: Search <?php echo admin_customer_html($search!=="" ? $search : "All"); ?> Â· State <?php echo admin_customer_html($state_filter!=="" ? $state_filter : "All states"); ?> Â· Status <?php echo admin_customer_html($status_filter!=="" ? $status_filter : "All"); ?></p>
		</div>
		<!-- Output actions use the current filtered list; editing controls do not print. -->
		<div class="admin-output-actions">
			<a class="admin-secondary-link" href="<?php echo admin_customer_html($customer_export_url); ?>">Export CSV</a>
			<a class="admin-secondary-link" href="<?php echo admin_customer_html($customer_pdf_url); ?>">Export PDF</a>
		</div>
	</section>

	<?php if($customer_flash): ?>
		<div class="admin-alert admin-alert-<?php echo admin_customer_html($customer_flash["type"]); ?>" role="status">
			<?php echo admin_customer_html($customer_flash["message"]); ?>
		</div>
	<?php endif; ?>

	<!-- Search and state filters stay in the URL so the result can be bookmarked or reset. -->
	<section class="admin-user-filter-panel">
		<form class="admin-user-filter-form admin-account-filter-form" method="get" action="admin_customer.php">
			<label class="admin-user-search">
				<span>Search customers</span>
				<input type="search" name="search" value="<?php echo admin_customer_html($search); ?>" placeholder="Customer ID, name, email or phone">
			</label>
			<label>
				<span>State</span>
				<select name="state">
					<option value="">All states</option>
					<?php foreach($customer_states as $state_name): ?>
						<option value="<?php echo admin_customer_html($state_name); ?>"<?php echo $state_filter===$state_name ? " selected" : ""; ?>><?php echo admin_customer_html($state_name); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
			<label>
				<span>Status</span>
				<select name="status"><option value="">All</option><?php foreach(array("Active","Inactive") as $status_name): ?><option value="<?php echo $status_name; ?>"<?php echo $status_filter===$status_name ? " selected" : ""; ?>><?php echo $status_name; ?></option><?php endforeach; ?></select>
			</label>
			<div class="admin-user-filter-actions">
				<button type="submit">Search Customers</button>
				<a href="admin_customer.php">Reset</a>
			</div>
		</form>
	</section>

	<!-- Customer results are always generated from the live database query above. -->
	<section class="admin-user-results">
		<header class="admin-section-heading">
			<div>
				<p class="admin-eyebrow">CUSTOMER LIST</p>
				<h2>Registered customers</h2>
			</div>
			<span class="admin-user-result-meta"><?php echo count($customers); ?> result<?php echo count($customers)===1 ? "" : "s"; ?></span>
		</header>
		<div class="admin-user-table-wrap">
			<table class="admin-user-table admin-customer-table">
				<thead>
					<tr><th>Customer</th><th>Contact</th><th>State</th><th>Join Date</th><th>Status</th><th class="admin-print-hide">Actions</th></tr>
				</thead>
				<tbody>
				<?php if(!$customers): ?>
					<tr><td class="admin-list-empty" colspan="6">No customers match the current search.</td></tr>
				<?php else: ?>
					<?php foreach($customers as $customer): ?>
						<tr>
							<td><strong><?php echo admin_customer_html($customer["customer_name"]); ?></strong><small>Customer #<?php echo (int)$customer["customer_id"]; ?></small></td>
							<td><strong><?php echo admin_customer_html($customer["customer_email"]); ?></strong><small><?php echo admin_customer_html($customer["customer_phone"]); ?></small></td>
							<td><?php echo admin_customer_html($customer["customer_state"]); ?></td>
							<td><?php echo admin_customer_html($customer["customer_joindate"]); ?></td>
							<td><span class="admin-status-badge <?php echo (int)$customer["customer_isDelete"]===0 ? "status-success" : "status-danger"; ?>"><?php echo (int)$customer["customer_isDelete"]===0 ? "Active" : "Inactive"; ?></span></td>
							<td class="admin-print-hide">
								<div class="admin-user-row-actions">
									<a href="<?php echo admin_customer_html(admin_customer_location(array("view"=>$customer["customer_id"]))."#customer-details"); ?>" data-record-open>View</a>
									<a href="<?php echo admin_customer_html("mailto:".$customer["customer_email"]); ?>">Email</a>
									<a href="<?php echo admin_customer_html("tel:".preg_replace('/[^0-9+]/',"",$customer["customer_phone"])); ?>">Call</a>
								</div>
							</td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
				</tbody>
			</table>
		</div>
	</section>

	<dialog id="customer-details" class="admin-catalog-order-dialog admin-record-dialog admin-account-dialog" data-record-dialog data-start-open="<?php echo $viewing_customer ? "1" : "0"; ?>" data-editor-mode="view" aria-labelledby="customer-details-title">
		<form method="dialog" data-record-form>
			<input type="hidden" name="customer_id" value="<?php echo (int)($viewing_customer["customer_id"] ?? 0); ?>">
			<div class="admin-catalog-order-header">
				<h2 id="customer-details-title">Customer Details</h2>
				<button type="button" class="admin-catalog-order-close" data-record-close data-record-autofocus aria-label="Close customer details"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg></button>
			</div>
			<div class="admin-record-dialog-body admin-account-dialog-body">
				<dl class="admin-user-fields admin-account-details">
					<?php foreach(array("customer_id"=>"Customer ID","customer_name"=>"Full name","customer_email"=>"Email","customer_phone"=>"Phone","customer_gender"=>"Gender","customer_dob"=>"Date of birth","customer_state"=>"State","customer_city"=>"City","customer_postcode"=>"Postcode","customer_address"=>"Street address","customer_joindate"=>"Join date","customer_points"=>"Reward points") as $field=>$label): ?>
						<div><dt><?php echo $label; ?></dt><dd><?php echo admin_customer_html(($viewing_customer[$field] ?? "")==="" ? "Not provided" : ($viewing_customer[$field] ?? "")); ?></dd></div>
					<?php endforeach; ?>
					<div><dt>Status</dt><dd><?php echo (int)($viewing_customer["customer_isDelete"] ?? 0)===0 ? "Active" : "Inactive"; ?></dd></div>
				</dl>
			</div>
			<div class="admin-catalog-order-actions">
				<button type="button" class="admin-secondary-link" data-record-close>Close</button>
			</div>
		</form>
	</dialog>

<?php easyorder_admin_shell_end(); ?>
</body>
</html>
