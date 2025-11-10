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
use PhpOffice\PhpSpreadsheet\Style\Font;

// Fetch roles for reference
$roles_result = $conn->query("SELECT role_id, role_name FROM roles ORDER BY role_name ASC");

// Create new spreadsheet
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle('User Import Template');

// Set column widths
$sheet->getColumnDimension('A')->setWidth(15);
$sheet->getColumnDimension('B')->setWidth(20);
$sheet->getColumnDimension('C')->setWidth(20);
$sheet->getColumnDimension('D')->setWidth(30);
$sheet->getColumnDimension('E')->setWidth(20);
$sheet->getColumnDimension('F')->setWidth(12);

// ========== HEADER ROW (Row 1) ==========
$headers = ['ID Number', 'First Name', 'Last Name', 'Email', 'Password', 'Role ID'];
$sheet->fromArray($headers, NULL, 'A1');

// Style header row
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
$sheet->getStyle('A1:F1')->applyFromArray($headerStyle);
$sheet->getRowDimension(1)->setRowHeight(25);

// ========== SAMPLE DATA ROWS (2-4) ==========
$sampleData = [
    ['2024-001', 'Juan', 'Dela Cruz', 'juan.delacruz@example.com', '', '2'],
    ['2024-002', 'Maria', 'Santos', 'maria.santos@example.com', '@Student01', '3'],
    ['ADMIN-001', 'Pedro', 'Admin', 'pedro.admin@example.com', '', '1'],
];

$row = 2;
foreach ($sampleData as $data) {
    $sheet->fromArray($data, NULL, 'A' . $row);
    $row++;
}

// Style sample data rows with light background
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
$sheet->getStyle('A2:F4')->applyFromArray($sampleStyle);

// ========== INSTRUCTIONS SECTION ==========
$row = 6;
$sheet->setCellValue('A' . $row, 'INSTRUCTIONS FOR USE:');
$sheet->getStyle('A' . $row)->getFont()->setBold(true)->setSize(14)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('4472C4'));
$sheet->mergeCells('A' . $row . ':F' . $row);

$row++;
$instructions = [
    '1. DELETE THE SAMPLE ROWS (rows 2-4) before importing your actual data.',
    '2. Keep the header row (row 1) - it will be automatically skipped during import.',
    '3. Fill in your user data starting from row 2.',
    '',
    'COLUMN DETAILS:',
    '• Column A (ID Number) - REQUIRED - Employee ID, Student ID, or unique identifier',
    '• Column B (First Name) - REQUIRED - User\'s first name',
    '• Column C (Last Name) - REQUIRED - User\'s last name',
    '• Column D (Email) - OPTIONAL - Leave empty to auto-generate (firstname.lastname@example.com)',
    '• Column E (Password) - OPTIONAL - Leave empty for role-based default password',
    '• Column F (Role ID) - REQUIRED - Must be a valid Role ID from the table below',
    '',
    'DEFAULT PASSWORDS (when Column E is empty):',
    '• Admin roles → @Admin01',
    '• Student roles → @Student01',
    '• Teacher/Instructor roles → @Instructor01',
    '• Other roles → @User01',
];

foreach ($instructions as $instruction) {
    $sheet->setCellValue('A' . $row, $instruction);
    $sheet->mergeCells('A' . $row . ':F' . $row);
    
    if (strpos($instruction, '•') === 0) {
        $sheet->getStyle('A' . $row)->getFont()->setItalic(true);
    } elseif (strpos($instruction, 'COLUMN DETAILS:') !== false || 
              strpos($instruction, 'DEFAULT PASSWORDS') !== false) {
        $sheet->getStyle('A' . $row)->getFont()->setBold(true)->setUnderline(true);
    }
    
    $row++;
}

// ========== VALID ROLE IDs TABLE ==========
$row += 1;
$sheet->setCellValue('A' . $row, 'VALID ROLE IDs (Reference):');
$sheet->getStyle('A' . $row)->getFont()->setBold(true)->setSize(12)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('E67E22'));
$sheet->mergeCells('A' . $row . ':F' . $row);

$row++;
$sheet->setCellValue('A' . $row, 'Role ID');
$sheet->setCellValue('B' . $row, 'Role Name');
$sheet->setCellValue('C' . $row, 'Default Password');

$roleHeaderStyle = [
    'font' => [
        'bold' => true,
        'color' => ['rgb' => 'FFFFFF'],
    ],
    'fill' => [
        'fillType' => Fill::FILL_SOLID,
        'startColor' => ['rgb' => 'E67E22']
    ],
    'alignment' => [
        'horizontal' => Alignment::HORIZONTAL_CENTER,
    ],
    'borders' => [
        'allBorders' => [
            'borderStyle' => Border::BORDER_THIN,
        ]
    ]
];
$sheet->getStyle('A' . $row . ':C' . $row)->applyFromArray($roleHeaderStyle);

$row++;
$roleStartRow = $row;

// Add actual roles from database
if ($roles_result->num_rows > 0) {
    while ($role = $roles_result->fetch_assoc()) {
        $role_name = strtolower($role['role_name']);
        $default_pwd = '@User01'; // Default
        
        // Determine default password
        if (strpos($role_name, 'admin') !== false) {
            $default_pwd = '@Admin01';
        } elseif (strpos($role_name, 'student') !== false) {
            $default_pwd = '@Student01';
        } elseif (strpos($role_name, 'teacher') !== false || strpos($role_name, 'instructor') !== false) {
            $default_pwd = '@Instructor01';
        }
        
        $sheet->setCellValue('A' . $row, $role['role_id']);
        $sheet->setCellValue('B' . $row, $role['role_name']);
        $sheet->setCellValue('C' . $row, $default_pwd);
        
        $row++;
    }
}

// Style role table
$roleTableStyle = [
    'borders' => [
        'allBorders' => [
            'borderStyle' => Border::BORDER_THIN,
            'color' => ['rgb' => 'CCCCCC']
        ]
    ],
    'alignment' => [
        'horizontal' => Alignment::HORIZONTAL_CENTER,
    ]
];
$sheet->getStyle('A' . $roleStartRow . ':C' . ($row - 1))->applyFromArray($roleTableStyle);

// Alternate row colors for better readability
for ($i = $roleStartRow; $i < $row; $i++) {
    if (($i - $roleStartRow) % 2 == 0) {
        $sheet->getStyle('A' . $i . ':C' . $i)->getFill()
              ->setFillType(Fill::FILL_SOLID)
              ->getStartColor()->setRGB('F9F9F9');
    }
}

// ========== IMPORTANT NOTES SECTION ==========
$row += 2;
$sheet->setCellValue('A' . $row, '⚠️ IMPORTANT NOTES:');
$sheet->getStyle('A' . $row)->getFont()->setBold(true)->setSize(12)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('DC3545'));
$sheet->mergeCells('A' . $row . ':F' . $row);

$row++;
$notes = [
    '✓ Do NOT modify the header row (row 1)',
    '✓ DELETE the sample data rows (2-4) before importing',
    '✓ Duplicate ID Numbers will be skipped during import',
    '✓ Empty rows will be automatically skipped',
    '✓ First row is always treated as headers and skipped',
    '✓ Invalid Role IDs will cause rows to be skipped',
    '✓ Users should change their password after first login',
];

foreach ($notes as $note) {
    $sheet->setCellValue('A' . $row, $note);
    $sheet->mergeCells('A' . $row . ':F' . $row);
    $sheet->getStyle('A' . $row)->getFont()->setItalic(true);
    $row++;
}

// ========== FOOTER ==========
$row += 1;
$sheet->setCellValue('A' . $row, 'Template generated on: ' . date('F d, Y h:i A'));
$sheet->mergeCells('A' . $row . ':F' . $row);
$sheet->getStyle('A' . $row)->getFont()->setItalic(true)->setSize(9)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('999999'));
$sheet->getStyle('A' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

// Set print settings (optional)
$sheet->getPageSetup()->setOrientation(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_PORTRAIT);
$sheet->getPageSetup()->setPaperSize(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::PAPERSIZE_A4);
$sheet->getPageSetup()->setFitToWidth(1);
$sheet->getPageSetup()->setFitToHeight(0);

// Generate filename
$filename = 'User_Import_Template_' . date('Y-m-d') . '.xlsx';

// Set headers for download
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="' . $filename . '"');
header('Cache-Control: max-age=0');
header('Cache-Control: max-age=1');
header('Expires: Mon, 26 Jul 1997 05:00:00 GMT');
header('Last-Modified: ' . gmdate('D, d M Y H:i:s') . ' GMT');
header('Cache-Control: cache, must-revalidate');
header('Pragma: public');

// Write file to output
$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit();
?>