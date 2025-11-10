<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    exit('Unauthorized');
}

// Set headers for CSV download
$filename = "student_import_template_" . date('Y-m-d') . ".csv";
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$output = fopen('php://output', 'w');

// Add BOM for UTF-8
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

// CSV Headers
fputcsv($output, ['ID Number', 'First Name', 'Last Name', 'Email', 'Section ID']);

// Sample data rows
fputcsv($output, ['2024-001', 'Juan', 'Dela Cruz', 'juan.delacruz@example.com', '1']);
fputcsv($output, ['2024-002', 'Maria', 'Santos', 'maria.santos@example.com', '1']);
fputcsv($output, ['2024-003', 'Pedro', 'Reyes', '', '2']);

// Add instructions
fputcsv($output, ['']);
fputcsv($output, ['=== INSTRUCTIONS ===']);
fputcsv($output, ['1. Delete sample data and these instruction rows before importing']);
fputcsv($output, ['2. ID Number - Required, must be unique']);
fputcsv($output, ['3. First Name - Required']);
fputcsv($output, ['4. Last Name - Required']);
fputcsv($output, ['5. Email - Optional (auto-generates if empty)']);
fputcsv($output, ['6. Section ID - Required (must exist in your system)']);
fputcsv($output, ['7. Default password: @Student01']);
fputcsv($output, ['']);
fputcsv($output, ['=== HOW TO GET SECTION IDs ===']);
fputcsv($output, ['Export existing students to see Section IDs']);

fclose($output);
exit;
?>
