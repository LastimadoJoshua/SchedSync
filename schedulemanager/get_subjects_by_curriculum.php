<?php
session_start();
include '../db_connect.php';

header('Content-Type: application/json');

$curriculum_id = isset($_GET['curriculum_id']) ? intval($_GET['curriculum_id']) : 0;
$semester = isset($_GET['semester']) ? intval($_GET['semester']) : 0;
$specialization_id = isset($_GET['specialization_id']) ? intval($_GET['specialization_id']) : 0;

if ($curriculum_id && $semester) {
    // Get subjects from curriculum for the specific semester
    $query = "SELECT s.subject_id, s.subject_code, s.subject_title, s.units
              FROM subjects s
              WHERE s.curriculum_id = ? 
              AND s.semester = ?
              AND (s.specialization_id IS NULL OR s.specialization_id = ?)
              AND s.archived = 0 
              ORDER BY s.subject_code";
    
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "iii", $curriculum_id, $semester, $specialization_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    $subjects = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $subjects[] = $row;
    }
    
    echo json_encode($subjects);
} else {
    echo json_encode([]);
}
?>