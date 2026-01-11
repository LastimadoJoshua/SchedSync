<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Redirect to login if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Function to restrict access by role
function restrict_access(array $allowed_roles) {
    if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], $allowed_roles)) {
        // Optional: Show forbidden page or redirect
        header("HTTP/1.1 403 Forbidden");
        echo "Access denied. You do not have permission to view this page.";
        exit();
    }
}
?>
