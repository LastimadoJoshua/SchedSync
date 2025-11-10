<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php"); 
    exit(); 
}
include '../db_connect.php';
require __DIR__ . '/../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;

// Fetch specializations and programs
$spec_result = $conn->query("SELECT specialization_id, specialization_name FROM specialization WHERE archived=0 ORDER BY specialization_name ASC");
$prog_result = $conn->query("SELECT program_id, program_name FROM program WHERE archived=0 ORDER BY program_name ASC");

// Create spreadsheet
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle('Instructor Import Template');

// Set column widths
$sheet->getColumnDimension('A')->setWidth(15);
$sheet->getColumnDimension('B')->setWidth(20);
$sheet->getColumnDimension('C')->setWidth(20);
$sheet->getColumnDimension('D')->setWidth(35);
$sheet->getColumnDimension('E')->setWidth(20);
$sheet->getColumnDimension('F')->setWidth(25);
$sheet->getColumnDimension('G')->setWidth(25);
$sheet->getColumnDimension('H')->setWidth(30);

// Header row
$headers = ['ID Number', 'First Name', 'Last Name', 'Email', 'Password', 'Specialization IDs', 'Program IDs', 'Availability'];
$sheet->fromArray($headers, NULL, 'A1');

// Style header
$headerStyle = [
    'font' => [
        'bold' => true,
        'color' => ['rgb' => 'FFFFFF'],
        'size' => 12
    ],
    'fill' => [
        'fillType' => Fill::FILL_SOLID,
        'startColor' => ['rgb' => '4472C4']
    ],
    'alignment' => [
        'horizontal' => Alignment::HORIZONTAL_CENTER,
        'vertical' => Alignment::VERTICAL_CENTER
    ],
    'borders' => [
        'allBorders' => [
            'borderStyle' => Border::BORDER_THIN,
            'color' => ['rgb' => '000000']
        ]
    ]
];
$sheet->getStyle('A1:H1')->applyFromArray($headerStyle);
$sheet->getRowDimension(1)->setRowHeight(25);

// Sample data rows
$sampleData = [
    ['INST-001', 'Juan', 'Dela Cruz', 'juan.instructor@example.com', '', '1,2', '1,3', 'Monday, Wednesday, Friday'],
    ['INST-002', 'Maria', 'Santos', 'maria.instructor@example.com', '@Instructor01', '3', '2', 'Tuesday, Thursday'],
    ['INST-003', 'Pedro', 'Garcia', 'pedro.instructor@example.com', '', '1', '1,2', 'Monday, Tuesday, Wednesday, Thursday, Friday'],
];

$row = 2;
foreach ($sampleData as $data) {
    $sheet->fromArray($data, NULL, 'A' . $row);
    $row++;
}

// Style sample rows
$sampleStyle = [
    'fill' => [
        'fillType' => Fill::FILL_SOLID,
        'startColor' => ['rgb' => 'FFF9E6']
    ],
    'borders' => [
        'allBorders' => [
            'borderStyle' => Border::BORDER_THIN,
            'color' => ['rgb' => 'E0E0E0']
        ]
    ]
];
$sheet->getStyle('A2:H4')->applyFromArray($sampleStyle);

// Instructions section
$row = 6;
$sheet->setCellValue('A' . $row, 'INSTRUCTIONS FOR USE:');
$sheet->getStyle('A' . $row)->getFont()->setBold(true)->setSize(14)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('4472C4'));
$sheet->mergeCells('A' . $row . ':H' . $row);

$row++;
$instructions = [
    '1. DELETE THE SAMPLE ROWS (rows 2-4) before importing your actual data.',
    '2. Keep the header row (row 1) - it will be automatically skipped during import.',
    '3. Fill in your instructor data starting from row 2.',
    '',
    'COLUMN DETAILS:',
    '• Column A (ID Number) - REQUIRED - Employee ID or unique identifier',
    '• Column B (First Name) - REQUIRED - Instructor\'s first name',
    '• Column C (Last Name) - REQUIRED - Instructor\'s last name',
    '• Column D (Email) - REQUIRED - Email address',
    '• Column E (Password) - REQUIRED - Initial login password',
    '• Column F (Specialization IDs) - Comma-separated specialization IDs (e.g., 1,2,3)',
    '• Column G (Program IDs) - Comma-separated program IDs (e.g., 1,2)',
    '• Column H (Availability) - Comma-separated days (e.g., Monday, Wednesday, Friday)',
];

foreach ($instructions as $instruction) {
    $sheet->setCellValue('A' . $row, $instruction);
    $sheet->mergeCells('A' . $row . ':H' . $row);
    
    if (strpos($instruction, '•') === 0) {
        $sheet->getStyle('A' . $row)->getFont()->setItalic(true);
    } elseif (strpos($instruction, 'COLUMN DETAILS:') !== false) {
        $sheet->getStyle('A' . $row)->getFont()->setBold(true)->setUnderline(true);
    }
    
    $row++;
}

// Valid Specializations table
$row += 1;
$sheet->setCellValue('A' . $row, 'VALID SPECIALIZATION IDs:');
$sheet->getStyle('A' . $row)->getFont()->setBold(true)->setSize(12)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('E67E22'));
$sheet->mergeCells('A' . $row . ':H' . $row);

$row++;
$sheet->setCellValue('A' . $row, 'Specialization ID');
$sheet->setCellValue('B' . $row, 'Specialization Name');

$specHeaderStyle = [
    'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
    'fill' => [
        'fillType' => Fill::FILL_SOLID,
        'startColor' => ['rgb' => 'E67E22']
    ],
    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
    'borders' => [
        'allBorders' => ['borderStyle' => Border::BORDER_THIN]
    ]
];
$sheet->getStyle('A' . $row . ':B' . $row)->applyFromArray($specHeaderStyle);

$row++;
$specStartRow = $row;

if ($spec_result->num_rows > 0) {
    while ($spec = $spec_result->fetch_assoc()) {
        $sheet->setCellValue('A' . $row, $spec['specialization_id']);
        $sheet->setCellValue('B' . $row, $spec['specialization_name']);
        $row++;
    }
}

$sheet->getStyle('A' . $specStartRow . ':B' . ($row - 1))->applyFromArray([
    'borders' => [
        'allBorders' => [
            'borderStyle' => Border::BORDER_THIN,
            'color' => ['rgb' => 'CCCCCC']
        ]
    ]
]);

// Valid Programs table
$row += 1;
$sheet->setCellValue('A' . $row, 'VALID PROGRAM IDs:');
$sheet->getStyle('A' . $row)->getFont()->setBold(true)->setSize(12)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('28a745'));
$sheet->mergeCells('A' . $row . ':H' . $row);

$row++;
$sheet->setCellValue('A' . $row, 'Program ID');
$sheet->setCellValue('B' . $row, 'Program Name');

$progHeaderStyle = [
    'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
    'fill' => [
        'fillType' => Fill::FILL_SOLID,
        'startColor' => ['rgb' => '28a745']
    ],
    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
    'borders' => [
        'allBorders' => ['borderStyle' => Border::BORDER_THIN]
    ]
];
$sheet->getStyle('A' . $row . ':B' . $row)->applyFromArray($progHeaderStyle);

$row++;
$progStartRow = $row;

if ($prog_result->num_rows > 0) {
    while ($prog = $prog_result->fetch_assoc()) {
        $sheet->setCellValue('A' . $row, $prog['program_id']);
        $sheet->setCellValue('B' . $row, $prog['program_name']);
        $row++;
    }
}

$sheet->getStyle('A' . $progStartRow . ':B' . ($row - 1))->applyFromArray([
    'borders' => [
        'allBorders' => [
            'borderStyle' => Border::BORDER_THIN,
            'color' => ['rgb' => 'CCCCCC']
        ]
    ]
]);

// Important notes
$row += 2;
$sheet->setCellValue('A' . $row, '⚠️ IMPORTANT NOTES:');
$sheet->getStyle('A' . $row)->getFont()->setBold(true)->setSize(12)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('DC3545'));
$sheet->mergeCells('A' . $row . ':H' . $row);

$row++;
$notes = [
    '✓ DELETE the sample data rows (2-4) before importing',
    '✓ Duplicate ID Numbers will be skipped',
    '✓ Use comma-separated values for Specializations, Programs, and Availability',
    '✓ Valid days: Monday, Tuesday, Wednesday, Thursday, Friday, Saturday',
    '✓ Instructors will be assigned to the "Instructor" role automatically',
];

foreach ($notes as $note) {
    $sheet->setCellValue('A' . $row, $note);
    $sheet->mergeCells('A' . $row . ':H' . $row);
    $sheet->getStyle('A' . $row)->getFont()->setItalic(true);
    $row++;
}

// Footer
$row += 1;
$sheet->setCellValue('A' . $row, 'Template generated on: ' . date('F d, Y h:i A'));
$sheet->mergeCells('A' . $row . ':H' . $row);
$sheet->getStyle('A' . $row)->getFont()->setItalic(true)->setSize(9)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('999999'));
$sheet->getStyle('A' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

// Print settings
$sheet->getPageSetup()->setOrientation(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_LANDSCAPE);
$sheet->getPageSetup()->setPaperSize(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::PAPERSIZE_A4);
$sheet->getPageSetup()->setFitToWidth(1);
$sheet->getPageSetup()->setFitToHeight(0);

// Generate filename
$filename = 'Instructor_Import_Template_' . date('Y-m-d') . '.xlsx';

// Download headers
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="' . $filename . '"');
header('Cache-Control: max-age=0');
header('Cache-Control: max-age=1');
header('Expires: Mon, 26 Jul 1997 05:00:00 GMT');
header('Last-Modified: ' . gmdate('D, d M Y H:i:s') . ' GMT');
header('Cache-Control: cache, must-revalidate');
header('Pragma: public');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit();
?>