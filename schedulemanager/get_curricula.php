<?php
session_start();
include '../db_connect.php';

header('Content-Type: application/json');

$program_id = isset($_GET['program_id']) ? intval($_GET['program_id']) : 0;
$year_level = isset($_GET['year_level']) ? intval($_GET['year_level']) : 0;

if ($program_id && $year_level) {
    $query = "SELECT curriculum_id, curriculum_name, year_effective, description 
              FROM curriculum 
              WHERE program_id = ? 
              AND year_level = ? 
              AND archived = 0 
              ORDER BY year_effective DESC";
    
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "ii", $program_id, $year_level);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    $curricula = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $curricula[] = $row;
    }
    
    echo json_encode($curricula);
} else {
    echo json_encode([]);
}
?>