<?php
header('Content-Type: application/json');
include '../db_connect.php';

$program_id = intval($_GET['program_id'] ?? 0);
$year_level = trim($_GET['year_level'] ?? '');

if ($program_id === 0 || empty($year_level)) {
    echo json_encode([]);
    exit;
}

// Get sections for the selected program and year level
$stmt = $conn->prepare("SELECT section_id, section_name, section_code FROM section WHERE program_id = ? AND year_level = ? ORDER BY section_name ASC");
$stmt->bind_param("is", $program_id, $year_level);
$stmt->execute();
$result = $stmt->get_result();

$sections = [];
while ($row = $result->fetch_assoc()) {
    $sections[] = [
        'section_id' => $row['section_id'],
        'section_name' => $row['section_name'],
        'section_code' => $row['section_code']
    ];
}

echo json_encode($sections);
$stmt->close();
$conn->close();
?>
