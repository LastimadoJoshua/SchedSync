<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php"); 
    exit(); 
}

include '../db_connect.php';
require __DIR__ . '/../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;

function set_flash($msg, $type = 'success') {
    $_SESSION['message'] = $msg;
    $_SESSION['status_msg'] = $type;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['excel_file'])) {
    $file = $_FILES['excel_file'];
    
    if ($file['error'] !== UPLOAD_ERR_OK) {
        set_flash("Error uploading file. Please try again.", "danger");
        header("Location: instructors.php");
        exit();
    }
    
    if ($file['size'] > 5 * 1024 * 1024) {
        set_flash("File size exceeds 5MB limit.", "danger");
        header("Location: instructors.php");
        exit();
    }
    
    $allowed = ['xlsx', 'xls'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed)) {
        set_flash("Invalid file type. Only .xlsx and .xls are allowed.", "danger");
        header("Location: instructors.php");
        exit();
    }
    
    try {
        $spreadsheet = IOFactory::load($file['tmp_name']);
        $sheet = $spreadsheet->getActiveSheet();
        $rows = $sheet->toArray();
        
        $success_count = 0;
        $skipped_count = 0;
        $errors = [];
        
        foreach ($rows as $index => $row) {
            // Skip header row
            if ($index === 0) continue;
            
            // Skip empty rows
            if (empty(array_filter($row))) continue;
            
            // Extract data: ID Number | First Name | Last Name | Email | Password | Specializations | Programs | Availability
            $id_number = trim($row[0] ?? '');
            $first_name = trim($row[1] ?? '');
            $last_name = trim($row[2] ?? '');
            $email = trim($row[3] ?? '');
            $password = trim($row[4] ?? '');
            $specializations_raw = trim($row[5] ?? '');
            $programs_raw = trim($row[6] ?? '');
            $availability_raw = trim($row[7] ?? '');
            
            // Skip instruction rows
            if (empty($id_number) || 
                stripos($id_number, 'INSTRUCTION') !== false ||
                stripos($id_number, 'Template') !== false) {
                continue;
            }
            
            // Validate required fields
            if (empty($first_name) || empty($last_name) || empty($email)) {
                $skipped_count++;
                $errors[] = "Row " . ($index + 1) . ": Missing required fields (First Name, Last Name, or Email)";
                continue;
            }
            
            // Use default password if not provided
            if (empty($password)) {
                $password = '@Instructor01';
            }
            
            // Check for duplicate ID number
            $check = $conn->prepare("SELECT user_id FROM users WHERE id_number = ?");
            $check->bind_param("s", $id_number);
            $check->execute();
            if ($check->get_result()->num_rows > 0) {
                $skipped_count++;
                $errors[] = "Row " . ($index + 1) . ": ID Number '{$id_number}' already exists";
                $check->close();
                continue;
            }
            $check->close();
            
            // Parse specializations (comma-separated IDs)
            $spec_ids = array_filter(array_map('intval', explode(',', $specializations_raw)));
            
            // Parse programs (comma-separated IDs)
            $prog_ids = array_filter(array_map('intval', explode(',', $programs_raw)));
            
            // Parse availability (comma-separated days)
            $avail_days = array_filter(array_map('trim', explode(',', $availability_raw)));
            
            $conn->begin_transaction();
            
            try {
                // 1. Create user account
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $stmt_user = $conn->prepare("INSERT INTO users (first_name, last_name, id_number, email, password, role_id, archived) VALUES (?, ?, ?, ?, ?, 2, 0)");
                $stmt_user->bind_param("sssss", $first_name, $last_name, $id_number, $email, $hashed_password);
                if (!$stmt_user->execute()) throw new Exception("User creation failed");
                $user_id = $conn->insert_id;
                $stmt_user->close();
                
                // 2. Create instructor record
                $stmt_inst = $conn->prepare("INSERT INTO instructors (user_id, archived) VALUES (?, 0)");
                $stmt_inst->bind_param("i", $user_id);
                if (!$stmt_inst->execute()) throw new Exception("Instructor creation failed");
                $instructor_id = $conn->insert_id;
                $stmt_inst->close();
                
                // 3. Add specializations
                if (!empty($spec_ids)) {
                    $stmt_spec = $conn->prepare("INSERT INTO instructor_specializations (instructor_id, specialization_id) VALUES (?, ?)");
                    foreach ($spec_ids as $spec_id) {
                        $stmt_spec->bind_param("ii", $instructor_id, $spec_id);
                        $stmt_spec->execute();
                    }
                    $stmt_spec->close();
                }
                
                // 4. Add programs
                if (!empty($prog_ids)) {
                    $stmt_prog = $conn->prepare("INSERT INTO instructor_programs (instructor_id, program_id) VALUES (?, ?)");
                    foreach ($prog_ids as $prog_id) {
                        $stmt_prog->bind_param("ii", $instructor_id, $prog_id);
                        $stmt_prog->execute();
                    }
                    $stmt_prog->close();
                }
                
                // 5. Add availability
                if (!empty($avail_days)) {
                    $stmt_avail = $conn->prepare("INSERT INTO availability (instructor_id, day_of_week) VALUES (?, ?)");
                    foreach ($avail_days as $day) {
                        $stmt_avail->bind_param("is", $instructor_id, $day);
                        $stmt_avail->execute();
                    }
                    $stmt_avail->close();
                }
                
                $conn->commit();
                $success_count++;
                
            } catch (Exception $e) {
                $conn->rollback();
                $skipped_count++;
                $errors[] = "Row " . ($index + 1) . ": " . $e->getMessage();
            }
        }
        
        // Build result message
        $message = "**Import Complete!**\n\n";
        $message .= "✅ Successfully imported: **{$success_count}** instructors\n";
        
        if ($skipped_count > 0) {
            $message .= "⚠️ Skipped: **{$skipped_count}** rows\n";
        }
        
        if (!empty($errors)) {
            $message .= "\n**Details:**\n";
            foreach (array_slice($errors, 0, 10) as $error) {
                $message .= "• " . $error . "\n";
            }
            if (count($errors) > 10) {
                $message .= "• ... and " . (count($errors) - 10) . " more errors\n";
            }
        }
        
        $msg_type = ($success_count > 0) ? "success" : "warning";
        set_flash($message, $msg_type);
        
    } catch (Exception $e) {
        set_flash("Error processing Excel file: " . $e->getMessage(), "danger");
    }
    
    header("Location: instructors.php");
    exit();
    
} else {
    set_flash("No file uploaded.", "danger");
    header("Location: instructors.php");
    exit();
}
?>