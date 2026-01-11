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
        header("Location: curriculum_table.php");
        exit();
    }

    // Whitelist allowed tables for security
    $allowed_tables = ['curriculum', 'program', 'subject', 'faculty']; // Add your tables

    if (!in_array($table, $allowed_tables)) {
        $_SESSION['error'] = "Invalid table specified.";
        header("Location: curriculum_table.php");
        exit();
    }

    // Sanitize table name (already validated from whitelist)
    $table = $conn->real_escape_string($table);

    // Permanently delete all archived records
    $sql = "DELETE FROM $table WHERE archived = 1";

    if ($conn->query($sql) === TRUE) {
        $affected_rows = $conn->affected_rows;
        if ($affected_rows > 0) {
            $_SESSION['success'] = "Successfully deleted $affected_rows archived record(s) permanently.";
        } else {
            $_SESSION['info'] = "No archived records found to delete.";
        }
    } else {
        $_SESSION['error'] = "Error deleting records: " . $conn->error;
    }

    // Redirect back to the archived page
    header("Location: archived_curriculum.php");
    exit();
} else {
    header("Location: archived_curriculum.php");
    exit();
}
?>