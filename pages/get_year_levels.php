<?php
header('Content-Type: application/json');
include '../db_connect.php';

$program_id = intval($_GET['program_id'] ?? 0);

if ($program_id === 0) {
    echo json_encode([]);
    exit;
}

// Get distinct year levels for the selected program
$stmt = $conn->prepare("SELECT DISTINCT year_level FROM section WHERE program_id = ? ORDER BY year_level ASC");
$stmt->bind_param("i", $program_id);
$stmt->execute();
$result = $stmt->get_result();

$year_levels = [];
while ($row = $result->fetch_assoc()) {
    $year_levels[] = $row['year_level'];
}

echo json_encode($year_levels);
$stmt->close();
$conn->close();
?>