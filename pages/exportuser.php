<?php
session_start();
include '../db_connect.php';
require __DIR__ . '/../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

try {
    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('Exported Users');

    // Header
    $sheet->setCellValue('A1', 'User ID');
    $sheet->setCellValue('B1', 'Full Name');
    $sheet->setCellValue('C1', 'ID Number');
    $sheet->setCellValue('D1', 'Email');
    $sheet->setCellValue('E1', 'Role');
    $sheet->setCellValue('F1', 'Status');

    // --- Filters ---
    $search = isset($_GET['search']) ? trim($_GET['search']) : '';
    $type = isset($_GET['type']) ? $_GET['type'] : 'all'; // "all" or "active"

    $where = [];
    $params = [];
    $types = '';

    // Active-only condition
    if ($type === 'active') {
        $where[] = 'u.archived = 0';
    }

    // Search condition
    if ($search !== '') {
        $where[] = '(u.name LIKE ? OR u.email LIKE ? OR u.id_number LIKE ?)';
        $like = '%' . $search . '%';
        array_push($params, $like, $like, $like);
        $types .= 'sss';
    }

    // Combine conditions
    $whereSQL = '';
    if (!empty($where)) {
        $whereSQL = 'WHERE ' . implode(' AND ', $where);
    }

    $sql = "SELECT u.user_id, u.name, u.id_number, u.email, 
                   r.role_name, u.archived 
            FROM users u 
            LEFT JOIN roles r ON u.role_id = r.role_id
            $whereSQL
            ORDER BY u.name ASC";

    $stmt = $conn->prepare($sql);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();

    // --- Fill Spreadsheet ---
    $rowIndex = 2;
    while ($row = $result->fetch_assoc()) {
        $status = $row['archived'] == 1 ? 'Archived' : 'Active';
        $sheet->setCellValue('A' . $rowIndex, $row['user_id']);
        $sheet->setCellValue('B' . $rowIndex, $row['name']);
        $sheet->setCellValue('C' . $rowIndex, $row['id_number']);
        $sheet->setCellValue('D' . $rowIndex, $row['email']);
        $sheet->setCellValue('E' . $rowIndex, $row['role_name']);
        $sheet->setCellValue('F' . $rowIndex, $status);
        $rowIndex++;
    }

    foreach (range('A', 'F') as $col) {
        $sheet->getColumnDimension($col)->setAutoSize(true);
    }

    // --- File name ---
    $filename = "Users_" . ucfirst($type);
    if ($search) {
        $filename .= "_Filtered_" . preg_replace('/[^a-zA-Z0-9]/', '_', $search);
    }
    $filename .= "_" . date('Y-m-d_His') . ".xlsx";

    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header("Content-Disposition: attachment; filename=\"$filename\"");
    header('Cache-Control: max-age=0');

    $writer = new Xlsx($spreadsheet);
    $writer->save('php://output');
    exit;

} catch (Exception $e) {
    echo "Export failed: " . htmlspecialchars($e->getMessage());
}
?>
