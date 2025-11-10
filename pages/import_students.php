<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}
include '../db_connect.php';
require '../vendor/autoload.php'; // PhpSpreadsheet

use PhpOffice\PhpSpreadsheet\IOFactory;

function set_flash($msg, $type = 'success') {
    $_SESSION['message'] = $msg;
    $_SESSION['status_msg'] = $type;
}

// Get student role ID
$student_role_query = $conn->query("SELECT role_id FROM roles WHERE LOWER(role_name) LIKE '%student%' LIMIT 1");
$student_role_row = $student_role_query->fetch_assoc();
$student_role_id = $student_role_row['role_id'] ?? 0;

if ($student_role_id === 0) {
    set_flash("Error: Student role not found!", "danger");
    header("Location: students.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['excel_file'])) {
    $file = $_FILES['excel_file'];
    
    // Validate file
    if ($file['error'] !== UPLOAD_ERR_OK) {
        set_flash("File upload error!", "danger");
        header("Location: students.php");
        exit();
    }
    
    $allowed = ['xlsx', 'xls'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    
    if (!in_array($ext, $allowed)) {
        set_flash("Only Excel files (.xlsx, .xls) allowed!", "danger");
        header("Location: students.php");
        exit();
    }
    
    try {
        // Load spreadsheet
        $spreadsheet = IOFactory::load($file['tmp_name']);
        $sheet = $spreadsheet->getActiveSheet();
        $data = $sheet->toArray();
        
        // Remove header row
        array_shift($data);
        
        $success_count = 0;
        $error_count = 0;
        $errors = [];
        $default_password = '@Student01';
        $hashed_password = password_hash($default_password, PASSWORD_DEFAULT);
        
        foreach ($data as $index => $row) {
            $row_num = $index + 2; // Account for header
            
            // Skip empty rows
            if (empty(array_filter($row))) continue;
            
            $id_number = trim($row[0] ?? '');
            $first_name = trim($row[1] ?? '');
            $last_name = trim($row[2] ?? '');
            $email = trim($row[3] ?? '');
            $section_id = intval($row[4] ?? 0);
            
            // Validate required fields
            if (empty($id_number) || empty($first_name) || empty($last_name) || $section_id === 0) {
                $errors[] = "Row {$row_num}: Missing required fields";
                $error_count++;
                continue;
            }
            
            // Auto-generate email if empty
            if (empty($email)) {
                $email = strtolower(str_replace(' ', '', $first_name . '.' . $last_name . '@student.edu'));
            }
            
            // Check duplicate ID
            $check = $conn->prepare("SELECT user_id FROM users WHERE id_number = ?");
            $check->bind_param("s", $id_number);
            $check->execute();
            $check->store_result();
            
            if ($check->num_rows > 0) {
                $errors[] = "Row {$row_num}: ID '{$id_number}' already exists";
                $error_count++;
                $check->close();
                continue;
            }
            $check->close();
            
            // Verify section exists
            $section_check = $conn->prepare("SELECT section_id FROM section WHERE section_id = ?");
            $section_check->bind_param("i", $section_id);
            $section_check->execute();
            $section_check->store_result();
            
            if ($section_check->num_rows === 0) {
                $errors[] = "Row {$row_num}: Section ID '{$section_id}' not found";
                $error_count++;
                $section_check->close();
                continue;
            }
            $section_check->close();
            
            // Insert student
            $stmt = $conn->prepare("INSERT INTO users (first_name, last_name, id_number, email, password, role_id, section_id, archived) VALUES (?,?,?,?,?,?,?,0)");
            $stmt->bind_param("sssssii", $first_name, $last_name, $id_number, $email, $hashed_password, $student_role_id, $section_id);
            
            if ($stmt->execute()) {
                $success_count++;
            } else {
                $errors[] = "Row {$row_num}: Database error";
                $error_count++;
            }
            $stmt->close();
        }
        
        // Build flash message
        $message = "✅ Successfully imported **{$success_count}** student(s).";
        
        if ($error_count > 0) {
            $message .= "\n\n❌ **{$error_count}** error(s):\n";
            $message .= implode("\n", array_slice($errors, 0, 10));
            if (count($errors) > 10) {
                $message .= "\n... and " . (count($errors) - 10) . " more errors.";
            }
            set_flash($message, "warning");
        } else {
            set_flash($message, "success");
        }
        
    } catch (Exception $e) {
        set_flash("Error: " . $e->getMessage(), "danger");
    }
} else {
    set_flash("No file uploaded!", "danger");
}

header("Location: students.php");
exit;
?>