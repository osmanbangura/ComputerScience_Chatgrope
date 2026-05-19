<?php
// Start the session to gain access to current session data
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. Unset all session tracking data variables
$_SESSION = array();

// 2. Clear the session cookie from the user's browser completely
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(), 
        '', 
        time() - 42000, // Expire the cookie immediately in the past
        $params["path"], 
        $params["domain"], 
        $params["secure"], 
        $params["httponly"]
    );
}

// 3. Destroy the session registration instance on the Wamp server
session_destroy();

// 4. Securely route the user back to the main access portal page
header("Location: login.php");
exit();
?>