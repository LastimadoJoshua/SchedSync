<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

include '../db_connect.php';

$section_id = mysqli_real_escape_string($conn, $_GET['section_id'] ?? '');

if (empty($section_id)) {
    echo json_encode(['has_schedules' => false]);
    exit();
}

// Check if section has existing schedules
$query = "SELECT COUNT(*) as count 
          FROM schedules 
          WHERE section_id = ?";

$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $section_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$row = mysqli_fetch_assoc($result);

$has_schedules = $row['count'] > 0;

if ($has_schedules) {
    // Get curriculum and semester from section table
    $query2 = "SELECT curriculum_id, semester 
               FROM section 
               WHERE section_id = ?";
    
    $stmt2 = mysqli_prepare($conn, $query2);
    mysqli_stmt_bind_param($stmt2, "i", $section_id);
    mysqli_stmt_execute($stmt2);
    $result2 = mysqli_stmt_get_result($stmt2);
    $section = mysqli_fetch_assoc($result2);
    
    echo json_encode([
        'has_schedules' => true,
        'curriculum_id' => $section['curriculum_id'],
        'semester' => $section['semester']
    ]);
    
    mysqli_stmt_close($stmt2);
} else {
    echo json_encode(['has_schedules' => false]);
}

mysqli_stmt_close($stmt);
mysqli_close($conn);
?>