<?php
session_start();
include 'db_connect.php'; // Needed to clear the token in DB

// If the Remember Me cookie exists, remove it securely
if (isset($_COOKIE['remember_token'])) {
    $token = $_COOKIE['remember_token'];

    // Clear the remember_token in the database
    $stmt = $conn->prepare("UPDATE users SET remember_token = NULL WHERE remember_token = ?");
    $stmt->bind_param("s", $token);
    $stmt->execute();

    // Expire the cookie
    setcookie('remember_token', '', time() - 3600, '/', '', true, true);
}

// Clear all session variables
$_SESSION = [];

// Destroy the session
session_destroy();

// Redirect to home or login page
header("Location: index.php");
exit;
?>
