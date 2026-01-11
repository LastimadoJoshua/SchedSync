<?php
header('Content-Type: application/json');
require_once 'db_connect.php';

if (!isset($_GET['curriculum_id']) || $_GET['curriculum_id'] === '') {
    echo json_encode([]);
    exit;
}

$curriculum_id = (int) $_GET['curriculum_id'];

$sql = "
    SELECT DISTINCT semester
    FROM subjects
    WHERE curriculum_id = ?
      AND archived = 0
    ORDER BY semester
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $curriculum_id);
$stmt->execute();
$result = $stmt->get_result();

$response = [];

while ($row = $result->fetch_assoc()) {
    $response[] = [
        'semester_value' => $row['semester'],
        'semester_name'  => $row['semester'] == 1 ? '1st Semester' : '2nd Semester'
    ];
}

echo json_encode($response);
