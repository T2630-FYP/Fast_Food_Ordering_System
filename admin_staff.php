<?php

// Authenticate the current database identity before any page query or action.
require_once(__DIR__."/admin_auth.php");
$admin_identity = easyorder_admin_require_login(true);
easyorder_admin_require_permission("staff");
require_once("admin_shell.php");
require_once(__DIR__."/account_form_helpers.php");
header("Cache-Control: private, no-store");
require_once("email_helpers.php");

$staff_roles = array("Super Admin","Admin");
$current_staff_id = (string)$admin_identity["staff_id"];
$can_manage_staff = easyorder_admin_can("staff");

if(empty($_SESSION["admin_staff_csrf"]))
{
	$_SESSION["admin_staff_csrf"] = bin2hex(random_bytes(32));
}
$staff_csrf = $_SESSION["admin_staff_csrf"];

function admin_staff_html($value)
{
	return htmlspecialchars((string)$value,ENT_QUOTES,"UTF-8");
}

function admin_staff_role_label($role)
{
	return (string)$role;
}

// Keep editor requests on the same filtered list; never accept a redirect URL.
function admin_staff_location($editor = array())
{
	$params = array();
	foreach(array("search","role","status") as $key)
	{
		$value = $_GET[$key] ?? "";
		if(is_string($value) && $value!=="") $params[$key] = substr($value,0,200);
	}
	$params = array_merge($params,$editor);
	return "admin_staff.php".($params ? "?".http_build_query($params) : "");
}

function admin_staff_redirect($type,$message,$location=null)
{
	if($location===null) $location = admin_staff_location();
	$_SESSION["admin_staff_flash"] = array("type"=>$type,"message"=>$message);
	header("Location: ".$location,true,303);
	exit();
}

if($_SERVER["REQUEST_METHOD"]==="POST")
{
	$submitted_token = (string)($_POST["csrf_token"] ?? "");
	if($submitted_token==="" || !hash_equals($staff_csrf,$submitted_token))
	{
		admin_staff_redirect("error","The request expired. Please refresh the page and try again.");
	}
	$action = (string)($_POST["action"] ?? "");
	if($action==="set_staff_status")
	{
		$staff_id = is_string($_POST["staff_id"] ?? null) ? strtoupper(trim($_POST["staff_id"])) : "";
		$staff_status = is_string($_POST["staff_status"] ?? null) ? $_POST["staff_status"] : "";
		if(!preg_match('/^[A-Z0-9]{1,5}$/D',$staff_id) || !in_array($staff_status,array("Active","Inactive"),true))
			admin_staff_redirect("error","Select a valid staff account and status.");
		try
		{
			easyorder_admin_staff_transaction($connect,function($context) use ($connect,$staff_id,$staff_status,$current_staff_id)
			{
				$target = $context["rows"][$staff_id] ?? null;
				if(!$target) throw new RuntimeException("The selected staff account is no longer available.");
				if($staff_id===$current_staff_id || $target["staff_role"]!=="Admin")
					throw new RuntimeException("The signed-in Super Admin must remain Active.");
				if($staff_status==="Active" && (int)$target["staff_isDelete"]===1 && $context["active_admins"]>=3)
					throw new RuntimeException("All 3 Active Admin places are occupied. Set another Admin Inactive before activating this account.");
				// Status management never writes another employee's personal details.
				easyorder_admin_account_query($connect,"UPDATE staff SET staff_isDelete=? WHERE staff_id=?","is",array($staff_status==="Active" ? 0 : 1,$staff_id));
			});
		}
		catch(Throwable $error)
		{
			admin_staff_redirect("error",$error instanceof mysqli_sql_exception ? "The account status could not be saved." : $error->getMessage());
		}
		admin_staff_redirect("success","Staff account status updated successfully.");
	}
	if($action==="save_staff")
	{
		// Reject the former update endpoint, including forged personal fields.
		if(($_POST["mode"] ?? "add")!=="add")
			easyorder_admin_deny(403,"Staff maintain their own personal details from My Profile.");
		$staff_name = trim((string)($_POST["staff_name"] ?? ""));
		$staff_role = trim((string)($_POST["staff_role"] ?? ""));
		$staff_email = trim((string)($_POST["staff_email"] ?? ""));
		$staff_phone = easyorder_account_phone((string)($_POST["phone_country"] ?? ""),(string)($_POST["staff_phone"] ?? ""));
		$staff_password = (string)($_POST["staff_password"] ?? "");
		$confirm_password = (string)($_POST["confirm_password"] ?? "");
		$editor_location = admin_staff_location(array("add"=>"1"))."#staff-editor";
		if(strlen($staff_name)<2 || strlen($staff_name)>100 || $staff_role!=="Admin")
			admin_staff_redirect("error","Enter a valid staff name and select the Admin role.",$editor_location);
		if(!filter_var($staff_email,FILTER_VALIDATE_EMAIL) || strlen($staff_email)>100)
			admin_staff_redirect("error","Enter a valid staff email address.",$editor_location);
		if($staff_phone==="")
			admin_staff_redirect("error","Select a country and enter a valid phone number.",$editor_location);
		if(strlen($staff_password)<8 || strlen($staff_password)>50)
			admin_staff_redirect("error","Use a password containing 8 to 50 characters.",$editor_location);
		if($confirm_password==="" || !hash_equals($staff_password,$confirm_password))
			admin_staff_redirect("error","The password and confirmation do not match.",$editor_location);
		try
		{
			easyorder_admin_staff_transaction($connect,function($context) use ($connect,$staff_name,$staff_role,$staff_email,$staff_phone,$staff_password)
			{
				if($context["active_admins"]>=3) throw new RuntimeException("All 3 Admin places are occupied. Add an Admin only when a place is available.");
				$staff_id = easyorder_admin_next_id($connect,"staff");
				$duplicates = easyorder_admin_account_query($connect,"SELECT staff_id FROM staff WHERE staff_email=? LIMIT 1","s",array($staff_email));
				if($duplicates["rows"]) throw new RuntimeException("This staff email is already registered.");
				easyorder_admin_account_query($connect,"INSERT INTO staff(staff_id,staff_name,staff_role,staff_email,staff_phone,staff_password,staff_isDelete) VALUES(?,?,?,?,?,?,0)","ssssss",array($staff_id,$staff_name,$staff_role,$staff_email,$staff_phone,$staff_password));
			});
		}
		catch(Throwable $error)
		{
			admin_staff_redirect("error",$error instanceof mysqli_sql_exception ? "The staff account could not be saved. Check the email address." : $error->getMessage(),$editor_location);
		}
		$welcome_sent = easyorder_send_welcome_email($staff_email,$staff_name,"Administrator");
		if(!$welcome_sent) error_log("EasyOrder administrator welcome email could not be sent.");
		admin_staff_redirect("success",$welcome_sent ? "Staff account added and the welcome email was sent." : "Staff account added. Email delivery is unavailable, but the account can be used now.");
	}
	if($action==="remove_staff")
	{
		$staff_id = strtoupper(trim((string)($_POST["staff_id"] ?? "")));
		if(preg_match("/^[A-Z0-9]{1,5}$/",$staff_id)!==1) admin_staff_redirect("error","The selected staff account is invalid.");
		try
		{
			easyorder_admin_staff_transaction($connect,function($context) use ($connect,$staff_id,$current_staff_id)
			{
				$target = $context["rows"][$staff_id] ?? null;
				if(!$target) throw new RuntimeException("The selected staff account is no longer available.");
				if($staff_id===$current_staff_id) throw new RuntimeException("You cannot deactivate or remove your signed-in account.");
				if($target["staff_role"]!=="Admin") throw new RuntimeException("The unique Super Admin cannot be removed or deactivated.");
				easyorder_admin_assert_account_removable($connect,"staff",$staff_id);
				$result = easyorder_admin_account_query($connect,"DELETE FROM staff WHERE staff_id=?","s",array($staff_id));
				if($result["affected"]!==1) throw new RuntimeException("The staff account could not be removed.");
			});
		}
		catch(Throwable $error)
		{
			admin_staff_redirect("error",$error instanceof mysqli_sql_exception ? "The staff account could not be removed." : $error->getMessage());
		}
		admin_staff_redirect("success","Staff account permanently removed.");
	}
	admin_staff_redirect("error","The requested staff action is not supported.");
}

$staff_flash = $_SESSION["admin_staff_flash"] ?? null;
unset($_SESSION["admin_staff_flash"]);

$search = trim((string)($_GET["search"] ?? ""));
$role_filter = trim((string)($_GET["role"] ?? ""));
$status_filter = trim((string)($_GET["status"] ?? ""));
if(!in_array($status_filter,array("","Active","Inactive"),true)) $status_filter = "";
if($role_filter!=="" && !in_array($role_filter,$staff_roles,true))
{
	$role_filter = "";
}

// Active and inactive accounts share the existing list, role and status filters.
$like_search = "%".$search."%";
$staff_stmt = mysqli_prepare($connect,
	"SELECT staff_id,staff_name,staff_role,staff_email,staff_phone,staff_isDelete
	 FROM staff
	 WHERE (?='' OR staff_id LIKE ? OR staff_name LIKE ? OR staff_role LIKE ? OR staff_email LIKE ? OR staff_phone LIKE ?)
	 AND (?='' OR staff_role=?)
	 AND (?='' OR staff_isDelete=CASE WHEN ?='Active' THEN 0 ELSE 1 END)
	 ORDER BY staff_name");
$staff_accounts = array();
if($staff_stmt)
{
	mysqli_stmt_bind_param($staff_stmt,"ssssssssss",$search,$like_search,$like_search,$like_search,$like_search,$like_search,$role_filter,$role_filter,$status_filter,$status_filter);
	mysqli_stmt_execute($staff_stmt);
	$staff_result = mysqli_stmt_get_result($staff_stmt);
	while($staff_row = mysqli_fetch_assoc($staff_result))
	{
		$staff_accounts[] = $staff_row;
	}
	mysqli_stmt_close($staff_stmt);
}

// Staff account status can be managed without editing personal details.
$editing_staff = null;
$edit_id = strtoupper(trim((string)($_GET["edit"] ?? "")));
if($edit_id!=="" && !$can_manage_staff)
{
	admin_staff_redirect("error","Only a Super Admin can manage staff account status.");
}
if($edit_id!=="" && preg_match("/^[A-Z0-9]{1,5}$/",$edit_id)===1)
{
	$edit_stmt = mysqli_prepare($connect,"SELECT staff_id,staff_name,staff_role,staff_email,staff_phone,staff_isDelete FROM staff WHERE staff_id=? LIMIT 1");
	mysqli_stmt_bind_param($edit_stmt,"s",$edit_id);
	mysqli_stmt_execute($edit_stmt);
	$edit_result = mysqli_stmt_get_result($edit_stmt);
	$editing_staff = mysqli_fetch_assoc($edit_result) ?: null;
	mysqli_stmt_close($edit_stmt);
}

if(isset($_GET["edit"]) && !$editing_staff) admin_staff_redirect("error","The selected staff is unavailable.");
$editor_open = $editing_staff!==null || isset($_GET["add"]);
$editor_error = $editor_open && ($staff_flash["type"] ?? "")==="error";
$staff_list_url = admin_staff_location();
$staff_add_url = admin_staff_location(array("add"=>"1"))."#staff-editor";
$editor_id = $editing_staff["staff_id"] ?? easyorder_admin_next_id($connect,"staff");

// Super Admins may export the same filtered staff fields shown on this page.
$staff_editor_roles = $editing_staff && $editing_staff["staff_role"]==="Super Admin" ? array("Super Admin") : array("Admin");
$staff_export_params = array("type"=>"staff");
if($search!=="") $staff_export_params["search"] = $search;
if($role_filter!=="") $staff_export_params["role"] = $role_filter;
if($status_filter!=="") $staff_export_params["status"] = $status_filter;
$staff_export_url = "admin_export.php?".http_build_query($staff_export_params);
$staff_pdf_params = $staff_export_params;
$staff_pdf_params["format"] = "pdf";
$staff_pdf_url = "admin_export.php?".http_build_query($staff_pdf_params);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<link rel="icon" type="image/jpeg" href="image/logo.jpg">
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Manage Staff - EasyOrder</title>
	<link rel="stylesheet" href="public.css?v=<?php echo filemtime(__DIR__."/public.css"); ?>">
	<link rel="stylesheet" href="admin.css?v=<?php echo filemtime(__DIR__."/admin.css"); ?>">
	<script src="public.js?v=<?php echo filemtime(__DIR__."/public.js"); ?>" defer></script>
	<script src="admin.js?v=<?php echo filemtime(__DIR__."/admin.js"); ?>" defer></script>
</head>
<body class="admin-body">
<?php easyorder_admin_shell_start("admin_staff.php"); ?>

	<!-- Staff management heading and direct editor shortcut. -->
	<section class="admin-page-heading">
		<div>
			<h1>Manage Staff</h1>
			<p>View staff accounts and manage their access. Staff maintain their own personal details from My Profile.</p>
			<p class="admin-print-context">Filters: Search <?php echo admin_staff_html($search!=="" ? $search : "All"); ?> Â· Role <?php echo admin_staff_html($role_filter!=="" ? $role_filter : "All roles"); ?> Â· Status <?php echo admin_staff_html($status_filter!=="" ? $status_filter : "All"); ?></p>
		</div>
		<!-- Staff CSV/PDF exports remain Super Admin-only and exclude passwords. -->
		<div class="admin-output-actions">
			<?php if($can_manage_staff): ?><a class="admin-secondary-link" href="<?php echo admin_staff_html($staff_export_url); ?>">Export CSV</a><?php endif; ?>
			<?php if($can_manage_staff): ?><a class="admin-secondary-link" href="<?php echo admin_staff_html($staff_pdf_url); ?>">Export PDF</a><?php endif; ?>
			<?php if($can_manage_staff): ?><a class="admin-primary-link" href="<?php echo admin_staff_html($staff_add_url); ?>" data-record-open>Add Staff</a><?php endif; ?>
		</div>
	</section>

	<?php if($staff_flash && !$editor_error): ?>
		<div class="admin-alert admin-alert-<?php echo admin_staff_html($staff_flash["type"]); ?>" role="status">
			<?php echo admin_staff_html($staff_flash["message"]); ?>
		</div>
	<?php endif; ?>

	<!-- Search and role filters are GET parameters so they are easy to reset. -->
	<section class="admin-user-filter-panel">
		<form class="admin-user-filter-form admin-account-filter-form" method="get" action="admin_staff.php">
			<label class="admin-user-search">
				<span>Search staff</span>
				<input type="search" name="search" value="<?php echo admin_staff_html($search); ?>" placeholder="Staff ID, name, role, email or phone">
			</label>
			<label>
				<span>Role</span>
				<select name="role">
					<option value="">All roles</option>
					<?php foreach($staff_roles as $role_name): ?>
						<option value="<?php echo admin_staff_html($role_name); ?>"<?php echo $role_filter===$role_name ? " selected" : ""; ?>><?php echo admin_staff_html(admin_staff_role_label($role_name)); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
			<label>
				<span>Status</span>
				<select name="status"><option value="">All</option><?php foreach(array("Active","Inactive") as $status_name): ?><option value="<?php echo $status_name; ?>"<?php echo $status_filter===$status_name ? " selected" : ""; ?>><?php echo $status_name; ?></option><?php endforeach; ?></select>
			</label>
			<div class="admin-user-filter-actions">
				<button type="submit">Apply Filters</button>
				<a href="admin_staff.php">Reset</a>
			</div>
		</form>
	</section>

	<!-- Staff results display role information without exposing any password value. -->
	<section class="admin-user-results">
		<header class="admin-section-heading">
			<div>
				<p class="admin-eyebrow">STAFF LIST</p>
				<h2>Administrator accounts</h2>
			</div>
			<span class="admin-user-result-meta"><?php echo count($staff_accounts); ?> result<?php echo count($staff_accounts)===1 ? "" : "s"; ?></span>
		</header>
		<div class="admin-user-table-wrap">
			<table class="admin-user-table admin-staff-table">
				<thead>
					<tr><th>Staff</th><th>Role</th><th>Email</th><th>Phone</th><th>Status</th><th class="admin-print-hide">Actions</th></tr>
				</thead>
				<tbody>
				<?php if(!$staff_accounts): ?>
					<tr><td class="admin-list-empty" colspan="6">No staff accounts match the current filters.</td></tr>
				<?php else: ?>
					<?php foreach($staff_accounts as $staff): ?>
						<tr>
							<td><strong><?php echo admin_staff_html($staff["staff_name"]); ?></strong><small><?php echo admin_staff_html($staff["staff_id"]); ?></small></td>
							<td><span class="admin-status-badge status-info"><?php echo admin_staff_html(admin_staff_role_label($staff["staff_role"])); ?></span></td>
							<td><?php echo admin_staff_html($staff["staff_email"]); ?></td>
							<td><?php echo admin_staff_html($staff["staff_phone"]); ?></td>
							<td><span class="admin-status-badge <?php echo (int)$staff["staff_isDelete"]===0 ? "status-success" : "status-danger"; ?>"><?php echo (int)$staff["staff_isDelete"]===0 ? "Active" : "Inactive"; ?></span></td>
							<td class="admin-print-hide">
								<div class="admin-user-row-actions">
									<?php if($staff["staff_id"]===$current_staff_id): ?>
										<a href="admin_profile.php">My Profile</a>
									<?php elseif($can_manage_staff && $staff["staff_role"]==="Admin"): ?>
										<a href="<?php echo admin_staff_html(admin_staff_location(array("edit"=>$staff["staff_id"]))."#staff-editor"); ?>" data-record-open>Account Status</a>
									<?php endif; ?>
									<?php if($can_manage_staff && !hash_equals((string)$_SESSION["admin_id"],(string)$staff["staff_id"])): ?>
										<form method="post" action="<?php echo admin_staff_html($staff_list_url); ?>" onsubmit="return confirm('Permanently remove this staff account? This cannot be undone.');">
											<input type="hidden" name="csrf_token" value="<?php echo admin_staff_html($staff_csrf); ?>">
											<input type="hidden" name="action" value="remove_staff">
											<input type="hidden" name="staff_id" value="<?php echo admin_staff_html($staff["staff_id"]); ?>">
											<button type="submit">Remove</button>
										</form>
									<?php endif; ?>
								</div>
							</td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
				</tbody>
			</table>
		</div>
	</section>

	<?php if($can_manage_staff): ?>
	<!-- New accounts collect details; existing accounts expose only status management. -->
	<dialog id="staff-editor" class="admin-catalog-order-dialog admin-record-dialog admin-account-dialog" data-record-dialog data-start-open="<?php echo $editor_open ? "1" : "0"; ?>" data-editor-mode="<?php echo $editing_staff ? "update" : "add"; ?>" aria-labelledby="staff-editor-title" aria-describedby="staff-editor-description">
		<form class="admin-user-editor-form" method="post" action="<?php echo admin_staff_html($staff_list_url); ?>" data-record-form>
			<input type="hidden" name="csrf_token" value="<?php echo admin_staff_html($staff_csrf); ?>">
			<input type="hidden" name="action" value="<?php echo $editing_staff ? "set_staff_status" : "save_staff"; ?>">
			<input type="hidden" name="mode" value="<?php echo $editing_staff ? "update" : "add"; ?>">
			<input type="hidden" name="staff_id" value="<?php echo admin_staff_html($editor_id); ?>">
			<div class="admin-catalog-order-header">
				<h2 id="staff-editor-title"><?php echo $editing_staff ? "Staff Account Status" : "Add Staff"; ?></h2>
				<button type="button" class="admin-catalog-order-close" data-record-close aria-label="Close Staff form"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg></button>
				<p id="staff-editor-description"><?php echo $editing_staff ? "Manage account access. Personal details are maintained by the account owner." : "Add a new staff account."; ?></p>
			</div>
			<div class="admin-record-dialog-body admin-account-dialog-body">
				<?php if($editor_error): ?><div class="admin-alert admin-alert-error" role="alert" tabindex="-1" data-record-error><?php echo admin_staff_html($staff_flash["message"]); ?></div><?php endif; ?>
			<div class="admin-user-fields">
				<label class="admin-form-field"><span>Staff ID</span><input type="text" value="<?php echo admin_staff_html($editor_id); ?>" disabled></label>
				<?php if($editing_staff): ?>
					<?php foreach(array("staff_name"=>"Full name","staff_role"=>"Role","staff_email"=>"Email address","staff_phone"=>"Phone number") as $field=>$label): ?>
						<label class="admin-form-field"><span><?php echo $label; ?></span><input type="text" value="<?php echo admin_staff_html($editing_staff[$field]); ?>" disabled></label>
					<?php endforeach; ?>
				<?php else: ?>
					<label class="admin-form-field"><span>Full name</span><input type="text" name="staff_name" data-record-autofocus minlength="2" maxlength="100" required></label>
					<label class="admin-form-field"><span>Role</span><select name="staff_role" required><option value="Admin">Admin</option></select></label>
					<label class="admin-form-field"><span>Email address</span><input type="email" name="staff_email" maxlength="100" required></label>
					<div class="admin-form-field admin-staff-phone"><label for="staff_phone">Phone number</label><?php easyorder_render_phone_control("staff_phone","staff_phone","phone_country",easyorder_account_phone_parts("")); ?></div>
				<?php endif; ?>
				<?php if($editing_staff): ?>
					<label class="admin-form-field"><span>Status</span><select name="staff_status" required<?php echo $editing_staff["staff_role"]==="Super Admin" ? " disabled" : ""; ?>><?php foreach(array("Active","Inactive") as $status_name): ?><option value="<?php echo $status_name; ?>"<?php echo ((int)$editing_staff["staff_isDelete"]===0 ? "Active" : "Inactive")===$status_name ? " selected" : ""; ?>><?php echo $status_name; ?></option><?php endforeach; ?></select><?php if($editing_staff["staff_role"]==="Super Admin"): ?><input type="hidden" name="staff_status" value="Active"><small>The Super Admin must remain Active.</small><?php endif; ?></label>
				<?php endif; ?>
				<?php if(!$editing_staff): ?>
					<label class="admin-form-field"><span>Password</span><input type="password" id="staff_password" name="staff_password" minlength="8" maxlength="50" autocomplete="new-password" data-password-strength="staff-password-strength" required><small id="staff-password-strength" class="password-feedback" data-state="empty" aria-live="polite">Use 8 or more characters.</small></label>
					<label class="admin-form-field"><span>Confirm password</span><input type="password" id="staff_confirm_password" name="confirm_password" minlength="8" maxlength="50" autocomplete="new-password" data-password-confirm="staff_password" data-password-match="staff-password-match" required><small id="staff-password-match" class="password-feedback" data-state="empty" aria-live="polite">Enter the same password again.</small></label>
				<?php else: ?>
					<div class="admin-form-note"><strong>Password protected</strong><span>Existing passwords are changed only from the signed-in administrator's Profile page.</span></div>
				<?php endif; ?>
			</div>

			</div>
			<div class="admin-catalog-order-actions">
				<button type="button" class="admin-secondary-link" data-record-close>Cancel</button>
				<button type="submit" class="admin-primary-link"><?php echo $editing_staff ? "Save Account Status" : "Add Staff"; ?></button>
			</div>
		</form>
	</dialog>
	<?php endif; ?>

<?php easyorder_admin_shell_end(); ?>
</body>
</html>
