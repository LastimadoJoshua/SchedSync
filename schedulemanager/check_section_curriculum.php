<?php
session_start();
include '../db_connect.php';

header('Content-Type: application/json');

$section_id = isset($_GET['section_id']) ? intval($_GET['section_id']) : 0;

if ($section_id) {
    $query = "SELECT curriculum_id, semester FROM section WHERE section_id = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "i", $section_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if ($row = mysqli_fetch_assoc($result)) {
        echo json_encode([
            'curriculum_id' => $row['curriculum_id'],
            'semester' => $row['semester'],
            'has_curriculum' => !is_null($row['curriculum_id'])
        ]);
    } else {
        echo json_encode(['has_curriculum' => false]);
    }
} else {
    echo json_encode(['has_curriculum' => false]);
}
?>