<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

include '../db_connect.php';

header('Content-Type: application/json');

$exclude_curriculum_id = isset($_GET['exclude_curriculum_id']) ? intval($_GET['exclude_curriculum_id']) : 0;

// Fetch all subjects from other curricula, excluding the current one
$sql = "SELECT DISTINCT 
            s.subject_id,
            s.subject_code,
            s.subject_title,
            s.units,
            s.semester,
            CONCAT(p.program_name, ' - Year ', c.year_level, ' - ', c.description) as curriculum_name
        FROM subjects s
        JOIN curriculum c ON s.curriculum_id = c.curriculum_id
        JOIN program p ON c.program_id = p.program_id
        WHERE s.archived = 0 
        AND c.archived = 0";

if ($exclude_curriculum_id > 0) {
    $sql .= " AND s.curriculum_id != " . intval($exclude_curriculum_id);
}

$sql .= " ORDER BY p.program_name, c.year_level, s.subject_code";

$result = $conn->query($sql);

$subjects = [];
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $subjects[] = [
            'subject_id' => $row['subject_id'],
            'subject_code' => $row['subject_code'],
            'subject_title' => $row['subject_title'],
            'units' => $row['units'],
            'semester' => $row['semester'],
            'curriculum_name' => $row['curriculum_name']
        ];
    }
}

echo json_encode([
    'success' => true,
    'subjects' => $subjects
]);

$conn->close();
?>