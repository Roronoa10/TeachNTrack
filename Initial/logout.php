<?php
// Start session and prevent output before headers
session_start();
if (ob_get_level()) ob_clean();

// Clear session data
$_SESSION = array();

// Destroy session completely
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

session_unset();
session_destroy();
session_write_close();

// Prevent caching of this page
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: Fri, 01 Jan 1990 00:00:00 GMT");

// Redirect with random parameter
$redirect = isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'admin' 
            ? 'admin_login.php' : 'login.php';
header("Location: $redirect?v=" . bin2hex(random_bytes(4)));
exit;
?>