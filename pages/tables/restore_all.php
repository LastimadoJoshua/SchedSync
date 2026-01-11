<?php
session_start();
require_once 'db_connection.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $table = $_POST['table'] ?? '';

    // Validate input
    if (empty($table)) {
        $_SESSION['error'] = "Invalid request parameters.";
        header("Location: archived_curriculum.php");
        exit();
    }

    // Whitelist allowed tables for security
    $allowed_tables = ['curriculum', 'program', 'subject', 'faculty']; // Add your tables

    if (!in_array($table, $allowed_tables)) {
        $_SESSION['error'] = "Invalid table specified.";
        header("Location: archived_curriculum.php");
        exit();
    }

    // Sanitize table name (already validated from whitelist)
    $table = $conn->real_escape_string($table);

    // Restore all archived records
    $sql = "UPDATE $table SET archived = 0 WHERE archived = 1";

    if ($conn->query($sql) === TRUE) {
        $affected_rows = $conn->affected_rows;
        if ($affected_rows > 0) {
            $_SESSION['success'] = "Successfully restored $affected_rows record(s).";
        } else {
            $_SESSION['info'] = "No archived records found to restore.";
        }
    } else {
        $_SESSION['error'] = "Error restoring records: " . $conn->error;
    }

    // Redirect back to the archived page
    header("Location: archived_curriculum.php");
    exit();
} else {
    header("Location: archived_curriculum.php");
    exit();
}
?>