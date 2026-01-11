<?php
session_start();
include '../db_connect.php';

header('Content-Type: application/json');

$program_id = isset($_GET['program_id']) ? intval($_GET['program_id']) : 0;

if ($program_id) {
    $query = "SELECT specialization_id, specialization_name, description 
              FROM specialization 
              WHERE program_id = ? 
              AND archived = 0 
              ORDER BY specialization_name";
    
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "i", $program_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    $specializations = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $specializations[] = $row;
    }
    
    echo json_encode($specializations);
} else {
    echo json_encode([]);
}
?>