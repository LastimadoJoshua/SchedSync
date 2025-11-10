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

// Build SQL query
$sql = "SELECT 
    u.id_number,
    u.first_name,
    u.last_name,
    u.email,
    GROUP_CONCAT(DISTINCT s.specialization_name ORDER BY s.specialization_name SEPARATOR ', ') AS specializations,
    GROUP_CONCAT(DISTINCT p.program_name ORDER BY p.program_name SEPARATOR ', ') AS programs,
    GROUP_CONCAT(DISTINCT a.day_of_week ORDER BY FIELD(a.day_of_week, 'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday') SEPARATOR ', ') AS availability,
    i.archived
FROM instructors i
JOIN users u ON i.user_id = u.user_id
LEFT JOIN instructor_specializations isp ON i.instructor_id = isp.instructor_id
LEFT JOIN specialization s ON isp.specialization_id = s.specialization_id
LEFT JOIN instructor_programs ip ON i.instructor_id = ip.instructor_id
LEFT JOIN program p ON ip.program_id = p.program_id
LEFT JOIN availability a ON i.instructor_id = a.instructor_id";

$conditions = [];
if ($export_type === 'active') {
    $conditions[] = "i.archived = 0";
}

if (!empty($search)) {
    $search_term = $conn->real_escape_string($search);
    $conditions[] = "(u.first_name LIKE '%{$search_term}%' OR u.last_name LIKE '%{$search_term}%' OR u.id_number LIKE '%{$search_term}%' OR u.email LIKE '%{$search_term}%')";
}

if (!empty($conditions)) {
    $sql .= " WHERE " . implode(" AND ", $conditions);
}

$sql .= " GROUP BY i.instructor_id, u.first_name, u.last_name, u.id_number, u.email, i.archived
          ORDER BY u.first_name ASC, u.last_name ASC";

$result = $conn->query($sql);

// Create spreadsheet
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle('Instructors Export');

// Set column widths
$sheet->getColumnDimension('A')->setWidth(15);
$sheet->getColumnDimension('B')->setWidth(20);
$sheet->getColumnDimension('C')->setWidth(20);
$sheet->getColumnDimension('D')->setWidth(35);
$sheet->getColumnDimension('E')->setWidth(30);
$sheet->getColumnDimension('F')->setWidth(30);
$sheet->getColumnDimension('G')->setWidth(30);
$sheet->getColumnDimension('H')->setWidth(12);

// Header row
$headers = ['ID Number', 'First Name', 'Last Name', 'Email', 'Specializations', 'Programs', 'Availability', 'Status'];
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

// Data rows
$row = 2;
if ($result->num_rows > 0) {
    while ($instructor = $result->fetch_assoc()) {
        $status = ($instructor['archived'] == 1) ? 'Archived' : 'Active';
        
        $data = [
            $instructor['id_number'],
            $instructor['first_name'],
            $instructor['last_name'],
            $instructor['email'],
            $instructor['specializations'] ?? '-',
            $instructor['programs'] ?? '-',
            $instructor['availability'] ?? '-',
            $status
        ];
        
        $sheet->fromArray($data, NULL, 'A' . $row);
        
        // Color coding
        if ($instructor['archived'] == 1) {
            $sheet->getStyle('A' . $row . ':H' . $row)->getFill()
                  ->setFillType(Fill::FILL_SOLID)
                  ->getStartColor()->setRGB('FFF9E6');
        } else {
            $sheet->getStyle('A' . $row . ':H' . $row)->getFill()
                  ->setFillType(Fill::FILL_SOLID)
                  ->getStartColor()->setRGB('E8F5E9');
        }
        
        // Borders
        $sheet->getStyle('A' . $row . ':H' . $row)->applyFromArray([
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

// Summary footer
$row += 1;
$total = $result->num_rows;
$export_label = ($export_type === 'active') ? 'Active Instructors' : 'All Instructors';

$sheet->setCellValue('A' . $row, "Total {$export_label}: {$total}");
$sheet->mergeCells('A' . $row . ':H' . $row);
$sheet->getStyle('A' . $row)->getFont()->setBold(true)->setSize(11);
$sheet->getStyle('A' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

$row++;
$sheet->setCellValue('A' . $row, 'Exported on: ' . date('F d, Y h:i A'));
$sheet->mergeCells('A' . $row . ':H' . $row);
$sheet->getStyle('A' . $row)->getFont()->setItalic(true)->setSize(9)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('999999'));
$sheet->getStyle('A' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

// Print settings
$sheet->getPageSetup()->setOrientation(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_LANDSCAPE);
$sheet->getPageSetup()->setPaperSize(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::PAPERSIZE_A4);
$sheet->getPageSetup()->setFitToWidth(1);
$sheet->getPageSetup()->setFitToHeight(0);

// Generate filename
$filename_suffix = ($export_type === 'active') ? 'Active' : 'All';
$filename = 'Instructors_Export_' . $filename_suffix . '_' . date('Y-m-d_His') . '.xlsx';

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