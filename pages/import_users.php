<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php"); 
    exit(); 
}

include '../db_connect.php';
require __DIR__ . '/../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;

// Flash message helper
function set_flash($msg, $type = 'success') {
    $_SESSION['message'] = $msg;
    $_SESSION['status_msg'] = $type;
}

// Function to get default password based on role
function get_default_password_by_role($role_id, $conn) {
    $stmt = $conn->prepare("SELECT role_name FROM roles WHERE role_id = ?");
    $stmt->bind_param("i", $role_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        $role_name = strtolower(trim($row['role_name']));
        
        if (strpos($role_name, 'admin') !== false) {
            return '@Admin01';
        } elseif (strpos($role_name, 'student') !== false) {
            return '@Student01';
        } elseif (strpos($role_name, 'teacher') !== false || strpos($role_name, 'instructor') !== false) {
            return '@Instructor01';
        } else {
            return '@User01';
        }
    }
    $stmt->close();
    return '@User01';
}

// Validate role ID exists
function validate_role($role_id, $conn) {
    $stmt = $conn->prepare("SELECT role_id FROM roles WHERE role_id = ?");
    $stmt->bind_param("i", $role_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $exists = $result->num_rows > 0;
    $stmt->close();
    return $exists;
}

// Check if ID number already exists
function id_number_exists($id_number, $conn) {
    $stmt = $conn->prepare("SELECT user_id FROM users WHERE id_number = ?");
    $stmt->bind_param("s", $id_number);
    $stmt->execute();
    $result = $stmt->get_result();
    $exists = $result->num_rows > 0;
    $stmt->close();
    return $exists;
}

// Auto-generate email if not provided
function generate_email($first_name, $last_name) {
    $first = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $first_name));
    $last = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $last_name));
    return $first . '.' . $last . '@example.com';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['excel_file'])) {
    $file = $_FILES['excel_file'];
    
    // Validate file upload
    if ($file['error'] !== UPLOAD_ERR_OK) {
        set_flash("Error uploading file. Please try again.", "danger");
        header("Location: users.php");
        exit();
    }
    
    // Validate file size (5MB max)
    if ($file['size'] > 5 * 1024 * 1024) {
        set_flash("File size exceeds 5MB limit.", "danger");
        header("Location: users.php");
        exit();
    }
    
    // Validate file extension
    $allowed = ['xlsx', 'xls'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed)) {
        set_flash("Invalid file type. Only .xlsx and .xls are allowed.", "danger");
        header("Location: users.php");
        exit();
    }
    
    try {
        // Load spreadsheet
        $spreadsheet = IOFactory::load($file['tmp_name']);
        $sheet = $spreadsheet->getActiveSheet();
        $rows = $sheet->toArray();
        
        // Counters
        $success_count = 0;
        $skipped_count = 0;
        $error_count = 0;
        $errors = [];
        
        // Process rows
        foreach ($rows as $index => $row) {
            // Skip first row (headers)
            if ($index === 0) {
                continue;
            }
            
            // Skip empty rows
            if (empty(array_filter($row))) {
                continue;
            }
            
            // Extract data from columns
            // Expected format: ID Number | First Name | Last Name | Email | Password | Role ID
            $id_number = trim($row[0] ?? '');
            $first_name = trim($row[1] ?? '');
            $last_name = trim($row[2] ?? '');
            $email = trim($row[3] ?? '');
            $password = trim($row[4] ?? '');
            // Force convert to integer, handling various formats
            $role_id_raw = $row[5] ?? '';
            $role_id = intval(trim($role_id_raw));
            
            // Skip instruction/sample rows (check if ID starts with common sample patterns or if it's clearly not data)
            if (empty($id_number) || 
                stripos($id_number, 'INSTRUCTION') !== false ||
                stripos($id_number, 'VALID ROLE') !== false ||
                stripos($id_number, 'IMPORTANT') !== false ||
                stripos($id_number, 'DELETE') !== false ||
                stripos($id_number, 'COLUMN') !== false ||
                stripos($id_number, 'DEFAULT') !== false ||
                stripos($id_number, 'Template generated') !== false) {
                continue;
            }
            
            // Validate required fields
            if (empty($first_name) || empty($last_name) || $role_id === 0) {
                $skipped_count++;
                $row_display = ($index + 1);
                $missing = [];
                if (empty($first_name)) $missing[] = 'First Name';
                if (empty($last_name)) $missing[] = 'Last Name';
                if ($role_id === 0) $missing[] = 'Role ID';
                $errors[] = "Row {$row_display}: Missing required fields - " . implode(', ', $missing) . " (ID: {$id_number})";
                continue;
            }
            
            // Check for duplicate ID number
            if (id_number_exists($id_number, $conn)) {
                $skipped_count++;
                $errors[] = "Row " . ($index + 1) . ": ID Number '{$id_number}' already exists";
                continue;
            }
            
            // Validate role ID
            if (!validate_role($role_id, $conn)) {
                $skipped_count++;
                $errors[] = "Row " . ($index + 1) . ": Invalid Role ID '{$role_id}' (Raw: '{$role_id_raw}') - Must be 1, 2, or 3";
                continue;
            }
            
            // Auto-generate email if not provided
            if (empty($email)) {
                $email = generate_email($first_name, $last_name);
            }
            
            // Validate email format
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $skipped_count++;
                $errors[] = "Row " . ($index + 1) . ": Invalid email format '{$email}'";
                continue;
            }
            
            // Use role-based default password if not provided
            if (empty($password)) {
                $password = get_default_password_by_role($role_id, $conn);
            }
            
            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Insert user
            $stmt = $conn->prepare("INSERT INTO users (first_name, last_name, id_number, email, password, role_id, archived) VALUES (?, ?, ?, ?, ?, ?, 0)");
            $stmt->bind_param("sssssi", $first_name, $last_name, $id_number, $email, $hashed_password, $role_id);
            
            if ($stmt->execute()) {
                $success_count++;
            } else {
                $error_count++;
                $errors[] = "Row " . ($index + 1) . ": Database error - " . $stmt->error;
            }
            $stmt->close();
        }
        
        // Build success message
        $message = "**Import Complete!**\n\n";
        $message .= "✅ Successfully imported: **{$success_count}** users\n";
        
        if ($skipped_count > 0) {
            $message .= "⚠️ Skipped: **{$skipped_count}** rows\n";
        }
        
        if ($error_count > 0) {
            $message .= "❌ Errors: **{$error_count}** rows\n";
        }
        
        // Add detailed errors if any
        if (!empty($errors)) {
            $message .= "\n**Details:**\n";
            foreach (array_slice($errors, 0, 10) as $error) {
                $message .= "• " . $error . "\n";
            }
            if (count($errors) > 10) {
                $message .= "• ... and " . (count($errors) - 10) . " more errors\n";
            }
        }
        
        $msg_type = ($success_count > 0) ? "success" : (($skipped_count > 0 || $error_count > 0) ? "warning" : "info");
        set_flash($message, $msg_type);
        
    } catch (Exception $e) {
        set_flash("Error processing Excel file: " . $e->getMessage(), "danger");
    }
    
    header("Location: users.php");
    exit();
    
} else {
    set_flash("No file uploaded.", "danger");
    header("Location: users.php");
    exit();
}
?>