<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    exit('Unauthorized');
}
include '../db_connect.php';

// Get student role ID
$student_role_query = $conn->query("SELECT role_id FROM roles WHERE LOWER(role_name) LIKE '%student%' LIMIT 1");
$student_role_row = $student_role_query->fetch_assoc();
$student_role_id = $student_role_row['role_id'] ?? 0;

$type = $_GET['type'] ?? 'all';
$search = $_GET['search'] ?? '';

// Build query based on type
$sql = "SELECT u.id_number, u.first_name, u.last_name, u.email, 
               s.section_id, s.section_name, s.year_level, 
               p.program_name, p.program_code, u.archived
        FROM users u
        LEFT JOIN section s ON u.section_id = s.section_id
        LEFT JOIN program p ON s.program_id = p.program_id
        WHERE u.role_id = ?";

if ($type === 'active') {
    $sql .= " AND u.archived = 0";
}

if (!empty($search)) {
    $sql .= " AND (u.first_name LIKE ? OR u.last_name LIKE ? OR u.id_number LIKE ? OR u.email LIKE ?)";
}

$sql .= " ORDER BY p.program_name ASC, s.year_level ASC, s.section_name ASC, u.first_name ASC";

$stmt = $conn->prepare($sql);

if (!empty($search)) {
    $search_param = "%{$search}%";
    $stmt->bind_param("issss", $student_role_id, $search_param, $search_param, $search_param, $search_param);
} else {
    $stmt->bind_param("i", $student_role_id);
}

$stmt->execute();
$result = $stmt->get_result();

// Set headers for CSV download
$filename = "students_export_" . date('Y-m-d_His') . ".csv";
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$output = fopen('php://output', 'w');

// Add BOM for UTF-8
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

// CSV Headers
fputcsv($output, ['ID Number', 'First Name', 'Last Name', 'Email', 'Program', 'Year Level', 'Section', 'Section ID', 'Status']);

// Data rows
while ($row = $result->fetch_assoc()) {
    $status = ($row['archived'] == 1) ? 'Archived' : 'Active';
    $program = $row['program_name'] ?? '-';
    $year = $row['year_level'] ?? '-';
    $section = $row['section_name'] ?? '-';
    $section_id = $row['section_id'] ?? '-';
    
    fputcsv($output, [
        $row['id_number'],
        $row['first_name'],
        $row['last_name'],
        $row['email'],
        $program,
        $year,
        $section,
        $section_id,
        $status
    ]);
}

fclose($output);
$stmt->close();
$conn->close();
exit;
?>
