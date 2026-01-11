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
    $column = $_POST['column'] ?? '';
    $id = $_POST['id'] ?? '';

    // Validate inputs
    if (empty($table) || empty($column) || empty($id)) {
        $_SESSION['error'] = "Invalid request parameters.";
        header("Location: archived_curriculum.php");
        exit();
    }

    // Whitelist allowed tables and columns for security
    $allowed_tables = ['curriculum', 'program', 'subject', 'faculty']; // Add your tables
    $allowed_columns = ['curriculum_id', 'program_id', 'subject_id', 'faculty_id']; // Add your columns

    if (!in_array($table, $allowed_tables) || !in_array($column, $allowed_columns)) {
        $_SESSION['error'] = "Invalid table or column specified.";
        header("Location: programs_table.php , section_table");
        exit();
    }

    // Sanitize table and column names (already validated from whitelist)
    $table = $conn->real_escape_string($table);
    $column = $conn->real_escape_string($column);
    $id = $conn->real_escape_string($id);

    // Permanently delete the record
    $sql = "DELETE FROM $table WHERE $column = '$id'";

    if ($conn->query($sql) === TRUE) {
        $_SESSION['success'] = "Record permanently deleted successfully.";
    } else {
        $_SESSION['error'] = "Error deleting record: " . $conn->error;
    }

    // Redirect back to the archived page
    header("Location: archived_all.php");
    exit();
} else {
    header("Location: archived_all.php");
    exit();
}
?>