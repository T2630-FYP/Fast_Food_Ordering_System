<?php

// The admin shell returns staff to Admin Login; customer logout still uses Home.
session_start();
$destination = isset($_GET['from']) && $_GET['from']==='admin' ? 'admin_login.php' : './';
$_SESSION = [];

if (ini_get('session.use_cookies')) {
    $cookieParameters = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $cookieParameters['path'],
        $cookieParameters['domain'],
        $cookieParameters['secure'],
        $cookieParameters['httponly']
    );
}

session_destroy();
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Location: '.$destination, true, 303);
exit;
