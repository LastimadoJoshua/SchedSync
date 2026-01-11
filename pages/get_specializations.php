<?php
session_start();
include '../db_connect.php';

header('Content-Type: application/json');

$program_id = isset($_GET['program_id']) ? intval($_GET['program_id']) : 0;
$specializations = [];

// Base query to select all non-archived specializations
$query = "SELECT specialization_id, specialization_name, description 
          FROM specialization 
          WHERE archived = 0";
$params = [];
$types = '';

// If program_id is provided (original behavior), add the filter
if ($program_id > 0) {
    $query .= " AND program_id = ?";
    $params[] = $program_id;
    $types .= 'i';
}

$query .= " ORDER BY specialization_name";

// Prepare and execute the statement
$stmt = mysqli_prepare($conn, $query);

if ($stmt) {
    // Only bind parameters if they exist
    if (!empty($params)) {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    while ($row = mysqli_fetch_assoc($result)) {
        $specializations[] = $row;
    }
    
    mysqli_stmt_close($stmt);
} else {
    // Optional: Log or handle the error for debugging
    // error_log("MySQLi Prepare Error: " . mysqli_error($conn));
}

// Return the result (which will be all specializations if $program_id is 0)
echo json_encode($specializations);

// Note: mysqli_close($conn) should be handled by db_connect.php or at the end of the script if necessary.
?>