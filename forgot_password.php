<?php
include("dataconnection.php");
require_once("customer_navigation.php");
include_once("password_reset_helpers.php");

$forgot_errors = array();
$submitted_email = "";
$forgot_csrf = easyorder_reset_csrf("forgot_password_csrf");

if($_SERVER["REQUEST_METHOD"]==="POST" && isset($_POST["forgot_password_btn"]))
{
	$submitted_email = strtolower(trim((string)($_POST["customer_email"] ?? "")));
	$submitted_token = (string)($_POST["forgot_password_csrf"] ?? "");

	if(!easyorder_reset_csrf_valid("forgot_password_csrf",$submitted_token))
	{
		$forgot_errors["general"] = "Your request has expired. Please refresh the page and try again.";
	}
	else if(!filter_var($submitted_email,FILTER_VALIDATE_EMAIL) || strlen($submitted_email)>100)
	{
		$forgot_errors["email"] = "Enter a valid email address.";
	}
	else
	{
		if(!easyorder_create_password_reset($connect,$submitted_email))
		{
			$forgot_errors["general"] = "We could not process your request right now. Please try again.";
		}

		if(count($forgot_errors)===0)
		{
			easyorder_clear_verified_reset();
			$_SESSION["reset_request_email"] = $submitted_email;
			$_SESSION["reset_request_notice"] = "If an active EasyOrder account matches that email address, a six-digit verification code has been sent. The code expires in 10 minutes.";
			unset($_SESSION["forgot_password_csrf"],$_SESSION["verify_reset_csrf"]);
			header("location:verify_reset_code.php");
			exit();
		}
	}
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<link rel="icon" type="image/jpeg" href="image/logo.jpg">
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Forgot Password</title>
<link rel="stylesheet" href="public.css?v=20261104-recovery-titles2">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Poppins:wght@600&amp;display=swap">
<script src="customer.js?v=20261028-consolidated1" defer></script>
</head>
<body>

<?php easyorder_render_customer_header(); ?>

<div id="navbar" class="customer-site-navbar">
<?php easyorder_render_customer_navigation_links(isset($_SESSION["customer_id"])); ?>
</div>

<div id="main" role="main">
<h2 class="section-title recovery-page-title">Forgot Password</h2>
<p class="intro">Enter the email address registered with your EasyOrder account.</p>

<div class="recovery-card">
<?php if(isset($forgot_errors["general"])) { ?>
<p class="form-message form-message-error" role="alert"><?php echo easyorder_reset_h($forgot_errors["general"]); ?></p>
<?php } ?>

<form method="post" action="forgot_password.php" novalidate>
<input type="hidden" name="forgot_password_csrf" value="<?php echo easyorder_reset_h($forgot_csrf); ?>">

<div class="recovery-field">
<label for="customer_email">Registered Email *</label>
<input type="email" id="customer_email" name="customer_email" maxlength="100" autocomplete="email" value="<?php echo easyorder_reset_h($submitted_email); ?>" placeholder="e.g. customer@email.com"<?php if(isset($forgot_errors["email"])) { ?> aria-invalid="true" aria-describedby="customer_email-error"<?php } ?> required>
<?php if(isset($forgot_errors["email"])) { ?><span class="field-error" id="customer_email-error"><?php echo easyorder_reset_h($forgot_errors["email"]); ?></span><?php } ?>
</div>

<div class="recovery-actions">
<input type="submit" name="forgot_password_btn" value="Send Verification Code">
<a class="btn-secondary" href="login.php">Back to Login</a>
</div>
</form>

<p class="recovery-note">For account security, the confirmation message is the same whether or not the email is registered.</p>
</div>
</div>

<?php easyorder_render_customer_footer(isset($_SESSION["customer_id"])); ?>

<script>
(function()
{
	const firstError=document.querySelector('form [aria-invalid="true"]');
	if(firstError) firstError.focus();
})();
</script>

</body>
</html>
