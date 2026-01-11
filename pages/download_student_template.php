<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    exit('Unauthorized');
}

// Include PHPSpreadsheet library
require '../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Font;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

// Create new Spreadsheet object
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();

// Set headers with styling
$headers = ['ID Number', 'First Name', 'Last Name', 'Email', 'Section ID'];
$sheet->fromArray($headers, NULL, 'A1');

// Style header row
$headerStyle = [
    'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '4472C4']],
    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]
];
$sheet->getStyle('A1:E1')->applyFromArray($headerStyle);

// Sample data rows
$sheet->fromArray(['2024-001', 'Juan', 'Dela Cruz', 'juan.delacruz@example.com', '1'], NULL, 'A2');
$sheet->fromArray(['2024-002', 'Maria', 'Santos', 'maria.santos@example.com', '1'], NULL, 'A3');
$sheet->fromArray(['2024-003', 'Pedro', 'Reyes', '', '2'], NULL, 'A4');

// Add instructions starting from row 6
$row = 6;
$sheet->setCellValue('A' . $row++, '=== INSTRUCTIONS ===');
$sheet->setCellValue('A' . $row++, '1. Delete sample data and these instruction rows before importing');
$sheet->setCellValue('A' . $row++, '2. ID Number - Required, must be unique');
$sheet->setCellValue('A' . $row++, '3. First Name - Required');
$sheet->setCellValue('A' . $row++, '4. Last Name - Required');
$sheet->setCellValue('A' . $row++, '5. Email - Optional (auto-generates if empty)');
$sheet->setCellValue('A' . $row++, '6. Section ID - Required (must exist in your system)');
$sheet->setCellValue('A' . $row++, '7. Default password: @Student01');
$row++;
$sheet->setCellValue('A' . $row++, '=== HOW TO GET SECTION IDs ===');
$sheet->setCellValue('A' . $row++, 'Export existing students to see Section IDs');

// Style instruction rows
$sheet->getStyle('A6:A' . ($row - 1))->getFont()->setItalic(true);
$sheet->getStyle('A6')->getFont()->setBold(true);
$sheet->getStyle('A' . ($row - 2))->getFont()->setBold(true);

// Auto-size columns
foreach(range('A','E') as $col) {
    $sheet->getColumnDimension($col)->setAutoSize(true);
}

// Set filename and headers for download
$filename = "student_import_template_" . date('Y-m-d') . ".xlsx";
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: max-age=0');

// Write file to output
$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;
?>