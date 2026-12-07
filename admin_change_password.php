<?php

// Authenticate the current database identity before any page query or action.
require_once(__DIR__."/admin_auth.php");
$admin_identity = easyorder_admin_require_login(true);
easyorder_admin_require_permission("password");
require_once("admin_shell.php");

$current_admin_id = (string)$_SESSION["admin_id"];
$password_errors = array();

// Protect password changes with a session-bound token.
if(empty($_SESSION["admin_password_csrf"]))
{
	$_SESSION["admin_password_csrf"] = bin2hex(random_bytes(32));
}
$password_csrf = $_SESSION["admin_password_csrf"];

// Escape feedback before rendering it in the account page.
function admin_password_html($value)
{
	return htmlspecialchars((string)$value,ENT_QUOTES,"UTF-8");
}

// Each field has its own accessible visibility control and SVG mask.
function admin_password_toggle($id)
{
	$id = admin_password_html($id);
	echo '<button type="button" class="admin-password-toggle" data-admin-password-toggle aria-controls="'.$id.'" aria-label="Show password" aria-pressed="false" hidden>
		<svg class="admin-password-eye-open" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M2 12s3.7-7 10-7 10 7 10 7-3.7 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
		<svg class="admin-password-eye-closed" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><defs><mask id="'.$id.'-eye-gap" maskUnits="userSpaceOnUse" x="0" y="0" width="24" height="24"><rect width="24" height="24" fill="white" stroke="none"/><path d="M3 3l18 18" stroke="black" stroke-width="4.6"/></mask></defs><g mask="url(#'.$id.'-eye-gap)"><path d="M2 12s3.7-7 10-7 10 7 10 7-3.7 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></g><path d="M3 3l18 18"/></svg>
	</button>';
}

// Validate the current password and update only the account named by the session.
if($_SERVER["REQUEST_METHOD"]==="POST")
{
	$submitted_token = (string)($_POST["csrf_token"] ?? "");
	$current_password = (string)($_POST["current_password"] ?? "");
	$new_password = (string)($_POST["new_password"] ?? "");
	$confirm_password = (string)($_POST["confirm_password"] ?? "");

	if($submitted_token==="" || !hash_equals($password_csrf,$submitted_token))
	{
		$password_errors["general"] = "The password form has expired. Please refresh the page and try again.";
	}
	if($current_password==="")
	{
		$password_errors["current"] = "Enter your current password.";
	}
	if(strlen($new_password)<8 || strlen($new_password)>50)
	{
		$password_errors["new"] = "Use a new password containing 8 to 50 characters.";
	}
	if($confirm_password==="" || !hash_equals($new_password,$confirm_password))
	{
		$password_errors["confirm"] = "The new password and confirmation do not match.";
	}

	$password_stmt = mysqli_prepare($connect,"SELECT staff_password FROM staff WHERE staff_id=? AND staff_isDelete=0 LIMIT 1");
	mysqli_stmt_bind_param($password_stmt,"s",$current_admin_id);
	mysqli_stmt_execute($password_stmt);
	$password_result = mysqli_stmt_get_result($password_stmt);
	$password_row = mysqli_fetch_assoc($password_result) ?: null;
	mysqli_stmt_close($password_stmt);

	if(!$password_row || !easyorder_password_verify($current_password,$password_row["staff_password"]))
	{
		$password_errors["current"] = "The current password is incorrect.";
	}
	else if($new_password!=="" && easyorder_password_verify($new_password,$password_row["staff_password"]))
	{
		$password_errors["new"] = "Your new password must be different from your current password.";
	}

	if(count($password_errors)===0)
	{
		$save_stmt = mysqli_prepare($connect,"UPDATE staff SET staff_password=? WHERE staff_id=? AND staff_isDelete=0");
		mysqli_stmt_bind_param($save_stmt,"ss",$new_password,$current_admin_id);
		$password_saved = mysqli_stmt_execute($save_stmt) && mysqli_stmt_affected_rows($save_stmt)===1;
		mysqli_stmt_close($save_stmt);

		if($password_saved)
		{
			// Rotate the session identifier after a sensitive account change.
			session_regenerate_id(true);
			unset($_SESSION["admin_password_csrf"]);
			$_SESSION["admin_password_flash"] = "Your administrator password was changed successfully.";
			header("Location: admin_change_password.php",true,303);
			exit();
		}
		$password_errors["general"] = "The password could not be updated. Please try again.";
	}
}

$password_success = (string)($_SESSION["admin_password_flash"] ?? "");
unset($_SESSION["admin_password_flash"]);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<link rel="icon" type="image/jpeg" href="image/logo.jpg">
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Change Admin Password - EasyOrder</title>
	<link rel="stylesheet" href="public.css?v=<?php echo filemtime(__DIR__."/public.css"); ?>">
	<link rel="stylesheet" href="admin.css?v=<?php echo filemtime(__DIR__."/admin.css"); ?>">
	<script src="public.js?v=<?php echo filemtime(__DIR__."/public.js"); ?>" defer></script>
	<script src="admin.js?v=<?php echo filemtime(__DIR__."/admin.js"); ?>" defer></script>
</head>
<body class="admin-body">
<?php easyorder_admin_shell_start("admin_change_password.php"); ?>

	<div class="admin-password-layout">
	<a class="admin-password-back" href="admin_profile.php"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m14 6-6 6 6 6"/></svg>Back to Profile</a>
	<!-- Keep the heading, feedback and form within the same centered column. -->
	<section class="admin-page-heading">
		<div>
			<h1>Change Password</h1>
		</div>
	</section>

	<?php if($password_success!==""): ?>
		<div class="admin-alert admin-alert-success" role="status"><?php echo admin_password_html($password_success); ?></div>
	<?php endif; ?>
	<?php if(isset($password_errors["general"])): ?>
		<div class="admin-alert admin-alert-error" role="alert"><?php echo admin_password_html($password_errors["general"]); ?></div>
	<?php endif; ?>

	<!-- Password values are accepted only by POST and are never echoed back into the page. -->
	<section class="admin-account-panel admin-password-panel">
		<header class="admin-section-heading">
			<div>
				<h2>Update your password</h2>
			</div>
		</header>

		<form class="admin-account-form" method="post" action="admin_change_password.php" novalidate>
			<input type="hidden" name="csrf_token" value="<?php echo admin_password_html($password_csrf); ?>">

			<div class="admin-password-fields">
				<div class="admin-form-field">
					<label for="admin_current_password">Current password</label>
					<div class="admin-password-input">
						<input type="password" id="admin_current_password" name="current_password" autocomplete="current-password" required>
						<?php admin_password_toggle("admin_current_password"); ?>
					</div>
					<?php if(isset($password_errors["current"])): ?><small class="admin-field-error"><?php echo admin_password_html($password_errors["current"]); ?></small><?php endif; ?>
				</div>
				<div class="admin-form-field">
					<label for="admin_new_password">New password</label>
					<div class="admin-password-input">
						<input type="password" id="admin_new_password" name="new_password" autocomplete="new-password" minlength="8" maxlength="50" data-password-strength="admin-change-password-strength" aria-describedby="admin-change-password-strength" required>
						<?php admin_password_toggle("admin_new_password"); ?>
					</div>
					<small id="admin-change-password-strength" class="password-feedback" data-state="empty" aria-live="polite">Use 8 or more characters.</small>
					<?php if(isset($password_errors["new"])): ?><small class="admin-field-error"><?php echo admin_password_html($password_errors["new"]); ?></small><?php endif; ?>
				</div>
				<div class="admin-form-field">
					<label for="admin_confirm_password">Confirm new password</label>
					<div class="admin-password-input">
						<input type="password" id="admin_confirm_password" name="confirm_password" autocomplete="new-password" minlength="8" maxlength="50" data-password-confirm="admin_new_password" data-password-match="admin-change-password-match" aria-describedby="admin-change-password-match" required>
						<?php admin_password_toggle("admin_confirm_password"); ?>
					</div>
					<small id="admin-change-password-match" class="password-feedback" data-state="empty" aria-live="polite">Enter the same password again.</small>
					<?php if(isset($password_errors["confirm"])): ?><small class="admin-field-error"><?php echo admin_password_html($password_errors["confirm"]); ?></small><?php endif; ?>
				</div>
			</div>

			<div class="admin-account-form-actions">
				<button type="submit">Change Password</button>
				<a href="admin_profile.php">Cancel</a>
			</div>
		</form>
	</section>
	</div>

<?php easyorder_admin_shell_end(); ?>
</body>
</html>
