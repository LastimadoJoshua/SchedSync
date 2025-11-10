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

$export_type = $_GET['type'] ?? 'all';
$search = $_GET['search'] ?? '';

// Build query based on export type
$sql = "SELECT u.id_number, u.name, u.email, r.role_id, r.role_name, u.archived
        FROM users u 
        LEFT JOIN roles r ON u.role_id = r.role_id
        WHERE 1=1";

// Filter by status
if ($export_type === 'active') {
    $sql .= " AND u.archived = 0";
}

// Filter by search term
if (!empty($search)) {
    $search_param = '%' . $conn->real_escape_string($search) . '%';
    $sql .= " AND (u.name LIKE '$search_param' 
              OR u.id_number LIKE '$search_param' 
              OR u.email LIKE '$search_param')";
}

$sql .= " ORDER BY u.name ASC";

$result = $conn->query($sql);

if (!$result) {
    die("Query failed: " . $conn->error);
}

// Create spreadsheet
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle('Users');

// Set header row with styling
$headers = ['ID Number', 'Name', 'Email', 'Password (Plain)', 'Role ID', 'Role Name', 'Status'];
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
$sheet->getStyle('A1:G1')->applyFromArray($headerStyle);

// Populate data rows
$row = 2;
if ($result->num_rows > 0) {
    while ($data = $result->fetch_assoc()) {
        $status = $data['archived'] == 1 ? 'Archived' : 'Active';
        
        $sheet->setCellValue('A' . $row, $data['id_number']);
        $sheet->setCellValue('B' . $row, $data['name']);
        $sheet->setCellValue('C' . $row, $data['email']);
        $sheet->setCellValue('D' . $row, ''); // Password placeholder (for import template)
        $sheet->setCellValue('E' . $row, $data['role_id']);
        $sheet->setCellValue('F' . $row, $data['role_name']);
        $sheet->setCellValue('G' . $row, $status);
        
        $row++;
    }
}

// Auto-size columns
foreach(range('A','G') as $col) {
    $sheet->getColumnDimension($col)->setAutoSize(true);
}

// Apply borders to all data
$dataStyle = [
    'borders' => [
        'allBorders' => [
            'borderStyle' => Border::BORDER_THIN,
            'color' => ['rgb' => 'CCCCCC']
        ]
    ]
];
$sheet->getStyle('A1:G' . ($row - 1))->applyFromArray($dataStyle);

// Add note at the bottom
$row += 2;
$sheet->setCellValue('A' . $row, 'IMPORT INSTRUCTIONS:');
$sheet->getStyle('A' . $row)->getFont()->setBold(true);
$row++;
$sheet->setCellValue('A' . $row, '• To import users, only columns A-E are required (ID Number, Name, Email, Password, Role ID)');
$row++;
$sheet->setCellValue('A' . $row, '• Column D (Password) should contain plain text passwords');
$row++;
$sheet->setCellValue('A' . $row, '• Column E (Role ID) must be a valid role ID from your system');
$row++;
$sheet->setCellValue('A' . $row, '• Columns F-G (Role Name, Status) are for reference only and will be ignored during import');

// Generate filename
$filename = 'users_export_' . $export_type . '_' . date('Y-m-d_His') . '.xlsx';

// Set headers for download
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="' . $filename . '"');
header('Cache-Control: max-age=0');

// Write file to output
$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit();
?>