<?php

// Start the administrator login flow before any HTML is sent to the browser.
session_start();
require_once(__DIR__."/admin_auth.php");
require_once(__DIR__."/customer_navigation.php");

$login_email = isset($_POST["admin_email"]) && is_string($_POST["admin_email"])
	? strtolower(trim($_POST["admin_email"])) : "";
$login_error = "";

// Look up one active account by email; retain Staff ID as its session identity.
if($_SERVER["REQUEST_METHOD"]==="POST" && isset($_POST["adminloginbtn"]))
{
	easyorder_admin_forget_identity();
	$submitted_password = isset($_POST["admin_password"]) && is_string($_POST["admin_password"])
		? $_POST["admin_password"] : "";
	if($login_email==="" || $submitted_password==="")
	{
		$login_error = "Enter your email address and password.";
	}
	else if(!filter_var($login_email,FILTER_VALIDATE_EMAIL) || strlen($login_email)>100)
	{
		$login_error = "Enter a valid email address.";
	}
	else
	{
		$login_stmt = mysqli_prepare($connect,"SELECT staff_id,staff_name,staff_role,staff_password FROM staff WHERE staff_email=? AND staff_isDelete=0 LIMIT 1");
		if($login_stmt)
		{
			mysqli_stmt_bind_param($login_stmt,"s",$login_email);
			mysqli_stmt_execute($login_stmt);
			$login_result = mysqli_stmt_get_result($login_stmt);
			$staff_account = mysqli_fetch_assoc($login_result) ?: null;
			mysqli_stmt_close($login_stmt);
		}
		else
		{
			$staff_account = null;
		}

		if($staff_account && easyorder_password_verify($submitted_password,$staff_account["staff_password"]) && easyorder_admin_valid_role($staff_account["staff_role"]))
		{
			// Rotate the session identifier after authentication and store only display identity data.
			session_regenerate_id(true);
			$_SESSION["admin_id"] = $staff_account["staff_id"];
			$_SESSION["admin_name"] = $staff_account["staff_name"];
			$_SESSION["admin_role"] = $staff_account["staff_role"];
			header("Location: admin_dashboard.php");
			exit();
		}
		if($staff_account && !easyorder_admin_valid_role($staff_account["staff_role"]))
		{
			error_log("EasyOrder login rejected unsupported role for staff_id=".preg_replace('/[^A-Za-z0-9_-]/','',(string)$staff_account["staff_id"]));
		}
		$login_error = "Invalid email or password. Please try again.";
	}
}
?>

<!DOCTYPE html>
<html lang="en">

<head><!--Administrator login page-->
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="icon" type="image/jpeg" href="image/logo.jpg">
<title>Admin Login</title>
<link rel="stylesheet" href="public.css?v=20261103-admin-login-shell1">
<link rel="stylesheet" href="admin.css?v=20261103-admin-login-feedback1">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Poppins:wght@600&amp;display=swap">
<script src="admin.js?v=20261103-admin-login-feedback1" defer></script>

<script>
function admin_login_check()//Validate admin login form
{
	let email,password;
	let email_status=false,password_status=false;

	email=document.adminloginfrm.admin_email.value.trim();
	password=document.adminloginfrm.admin_password.value;

	if(email=="")
	{
		document.getElementById("err_email").innerHTML="Please enter your email address";
	}
	else
	{
		document.getElementById("err_email").innerHTML="";
		email_status=true;
	}

	if(password=="")
	{
		document.getElementById("err_password").innerHTML="Please enter your password";
	}
	else
	{
		document.getElementById("err_password").innerHTML="";
		password_status=true;
	}

	if(email_status==true&&password_status==true)
	{
		return true;
	}
	else
	{
		return false;
	}
}
</script>

</head>

<body>

<?php easyorder_render_customer_header(); ?>

<main id="main" class="admin-login-page eo-auth-page" aria-labelledby="admin-login-title">
    <div class="eo-auth-frame">
        <aside class="eo-auth-showcase" aria-label="EasyOrder burger, fries, fried chicken and cola">
            <img class="eo-auth-photo" src="image/login.jpg?v=20261024-auth1" alt="Burger, fries, fried chicken and cola">
            <h2 class="eo-auth-showcase-heading">Ready to serve?<br><em>We&rsquo;ve got this.</em></h2>
        </aside>

        <section class="admin-login-form-panel eo-auth-form-panel" aria-labelledby="admin-login-title">
            <div class="admin-login-form-content">
                <h1 id="admin-login-title">Administrator Login</h1>
                <p class="admin-login-description">Sign in to access your EasyOrder staff dashboard.</p>

                <?php if($login_error!==""): ?>
                <p class="form-message form-message-error admin-login-feedback" role="alert"><?php echo htmlspecialchars($login_error,ENT_QUOTES,'UTF-8'); ?></p>
                <?php endif; ?>

                <form class="admin-login-form" name="adminloginfrm" method="post" action="" onsubmit="return admin_login_check()" data-admin-login-form>
                    <div class="admin-login-field">
                        <label for="admin_email">Email address</label>
                        <div class="admin-login-input-wrap">
                            <span class="admin-login-input-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" focusable="false"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m4 7 8 6 8-6"/></svg>
                            </span>
                            <input type="email" id="admin_email" name="admin_email" value="<?php echo htmlspecialchars($login_email,ENT_QUOTES,'UTF-8'); ?>" placeholder="Enter your email address" maxlength="100" autocomplete="username" aria-describedby="err_email" required>
                        </div>
                        <span class="admin-login-field-error" id="err_email" aria-live="polite"></span>
                    </div>

                    <div class="admin-login-field">
                        <label for="admin_password">Password</label>
                        <div class="admin-login-input-wrap">
                            <span class="admin-login-input-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" focusable="false"><rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
                            </span>
                            <input type="password" id="admin_password" name="admin_password" placeholder="Enter your password" autocomplete="current-password" aria-describedby="err_password" required>
                            <button class="admin-login-password-toggle" type="button" id="admin-password-toggle" aria-controls="admin_password" aria-label="Show password" aria-pressed="false" hidden>
                                <svg class="admin-login-eye-open" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M2 12s3.7-7 10-7 10 7 10 7-3.7 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                                <svg class="admin-login-eye-closed" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                                    <defs><mask id="admin-login-eye-slash-gap" maskUnits="userSpaceOnUse" x="0" y="0" width="24" height="24"><rect width="24" height="24" fill="white" stroke="none"/><path d="M3 3l18 18" stroke="black" stroke-width="4.6"/></mask></defs>
                                    <g mask="url(#admin-login-eye-slash-gap)"><path d="M2 12s3.7-7 10-7 10 7 10 7-3.7 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></g><path d="M3 3l18 18"/>
                                </svg>
                            </button>
                        </div>
                        <span class="admin-login-field-error" id="err_password" aria-live="polite"></span>
                    </div>

                    <button class="admin-login-submit" type="submit" name="adminloginbtn" value="1">Sign in<span aria-hidden="true">&rarr;</span></button>
                </form>
            </div>
        </section>
    </div>
</main>

<footer class="home-footer">
<div class="home-footer-container">
<div class="home-footer-bottom">
<p style="text-align:center;">&copy; 2026 EasyOrder. All rights reserved.</p>
</div>
</div>
</footer>

</body>

</html>
