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

// Get export type (all or active)
$export_type = $_GET['type'] ?? 'all';
$search = $_GET['search'] ?? '';

// Build SQL query based on export type
$sql = "SELECT u.id_number, u.first_name, u.last_name, u.email, r.role_name, u.archived 
        FROM users u 
        LEFT JOIN roles r ON u.role_id = r.role_id";

$conditions = [];
if ($export_type === 'active') {
    $conditions[] = "u.archived = 0";
}

if (!empty($search)) {
    $search_term = $conn->real_escape_string($search);
    $conditions[] = "(u.first_name LIKE '%{$search_term}%' OR u.last_name LIKE '%{$search_term}%' OR u.id_number LIKE '%{$search_term}%' OR u.email LIKE '%{$search_term}%')";
}

if (!empty($conditions)) {
    $sql .= " WHERE " . implode(" AND ", $conditions);
}

$sql .= " ORDER BY u.first_name ASC, u.last_name ASC";

$result = $conn->query($sql);

// Create new spreadsheet
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle('Users Export');

// Set column widths
$sheet->getColumnDimension('A')->setWidth(15);
$sheet->getColumnDimension('B')->setWidth(20);
$sheet->getColumnDimension('C')->setWidth(20);
$sheet->getColumnDimension('D')->setWidth(35);
$sheet->getColumnDimension('E')->setWidth(20);
$sheet->getColumnDimension('F')->setWidth(12);

// ========== HEADER ROW ==========
$headers = ['ID Number', 'First Name', 'Last Name', 'Email', 'Role', 'Status'];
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

// ========== DATA ROWS ==========
$row = 2;
if ($result->num_rows > 0) {
    while ($user = $result->fetch_assoc()) {
        $status = ($user['archived'] == 1) ? 'Archived' : 'Active';
        
        $data = [
            $user['id_number'],
            $user['first_name'],
            $user['last_name'],
            $user['email'],
            $user['role_name'],
            $status
        ];
        
        $sheet->fromArray($data, NULL, 'A' . $row);
        
        // Apply styling based on status
        if ($user['archived'] == 1) {
            // Archived users - light yellow background
            $sheet->getStyle('A' . $row . ':F' . $row)->getFill()
                  ->setFillType(Fill::FILL_SOLID)
                  ->getStartColor()->setRGB('FFF9E6');
        } else {
            // Active users - light green background
            $sheet->getStyle('A' . $row . ':F' . $row)->getFill()
                  ->setFillType(Fill::FILL_SOLID)
                  ->getStartColor()->setRGB('E8F5E9');
        }
        
        // Apply borders
        $sheet->getStyle('A' . $row . ':F' . $row)->applyFromArray([
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => 'E0E0E0']
                ]
            ]
        ]);
        
        $row++;
    }
}

// ========== SUMMARY FOOTER ==========
$row += 1;
$total_users = $result->num_rows;
$export_label = ($export_type === 'active') ? 'Active Users' : 'All Users';

$sheet->setCellValue('A' . $row, "Total {$export_label}: {$total_users}");
$sheet->mergeCells('A' . $row . ':F' . $row);
$sheet->getStyle('A' . $row)->getFont()->setBold(true)->setSize(11);
$sheet->getStyle('A' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

$row++;
$sheet->setCellValue('A' . $row, 'Exported on: ' . date('F d, Y h:i A'));
$sheet->mergeCells('A' . $row . ':F' . $row);
$sheet->getStyle('A' . $row)->getFont()->setItalic(true)->setSize(9)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('999999'));
$sheet->getStyle('A' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

// Set print settings
$sheet->getPageSetup()->setOrientation(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_LANDSCAPE);
$sheet->getPageSetup()->setPaperSize(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::PAPERSIZE_A4);
$sheet->getPageSetup()->setFitToWidth(1);
$sheet->getPageSetup()->setFitToHeight(0);

// Generate filename
$filename_suffix = ($export_type === 'active') ? 'Active' : 'All';
$filename = 'Users_Export_' . $filename_suffix . '_' . date('Y-m-d_His') . '.xlsx';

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