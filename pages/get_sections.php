<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

include '../db_connect.php';
include '../auth.php';
restrict_access(['admin','instructor']);

$program_id = intval($_GET['program_id'] ?? 0);
$year_level = trim($_GET['year_level'] ?? '');

if ($program_id === 0 || empty($year_level)) {
    echo json_encode([]);
    exit();
}

// Get sections for the selected program and year level
$query = "SELECT section_id, section_name, section_code 
          FROM section 
          WHERE program_id = ? AND year_level = ? 
          ORDER BY section_code ASC";

$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "is", $program_id, $year_level);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$sections = [];
while ($row = mysqli_fetch_assoc($result)) {
    $sections[] = [
        'section_id' => $row['section_id'],
        'section_name' => $row['section_name'],
        'section_code' => $row['section_code']
    ];
}

header('Content-Type: application/json');
echo json_encode($sections);

mysqli_stmt_close($stmt);
mysqli_close($conn);
?>