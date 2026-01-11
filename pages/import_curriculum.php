<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php"); 
    exit(); 
}
include '../db_connect.php';

require '../vendor/autoload.php'; // PhpSpreadsheet autoload

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

// Flash helper
function set_flash($msg, $type = 'success') {
    $_SESSION['message'] = $msg;
    $_SESSION['status_msg'] = $type;
}

// ===================================
// DOWNLOAD TEMPLATE
// ===================================
if (isset($_GET['download_template'])) {
    $spreadsheet = new Spreadsheet();
    
    // Fetch existing programs from database
    $programs_query = $conn->query("SELECT program_id, program_name, duration FROM program ORDER BY program_name ASC");
    $existing_programs = [];
    while ($program = $programs_query->fetch_assoc()) {
        $existing_programs[] = $program;
    }
    
    // ============ SHEET 1: INSTRUCTIONS ============
    $instructionsSheet = $spreadsheet->getActiveSheet();
    $instructionsSheet->setTitle('Instructions');
    
    $instructionsSheet->setCellValue('A1', 'CURRICULUM IMPORT TEMPLATE - INSTRUCTIONS');
    $instructionsSheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
    $instructionsSheet->mergeCells('A1:D1');
    
    $instructionsSheet->setCellValue('A3', 'HOW TO USE THIS TEMPLATE:');
    $instructionsSheet->getStyle('A3')->getFont()->setBold(true)->setSize(12);
    
    $instructions = [
        ['Step 1:', 'Fill in the "Curriculum_Data" sheet with your curriculum information'],
        ['Step 2:', 'Each curriculum needs a unique Curriculum_ID (e.g., CURR001, CURR002, etc.)'],
        ['Step 3:', 'Fill in the "Subjects_Data" sheet with subjects for each curriculum'],
        ['Step 4:', 'Match the Curriculum_ID in both sheets to link subjects to curricula'],
        ['Step 5:', 'Save the file and upload it in the Import modal'],
        ['', ''],
        ['IMPORTANT NOTES:', ''],
        ['•', 'Program Name must EXACTLY match programs in the "Available_Programs" sheet'],
        ['•', 'Year Level must be a number (1, 2, 3, or 4)'],
        ['•', 'Units can be decimals (e.g., 3, 3.5, 1.5)'],
        ['•', 'Semester must be 1 or 2'],
        ['•', 'Subject Code should be unique within each curriculum'],
        ['•', 'Empty rows will be ignored'],
        ['•', 'Copy the exact program name from "Available_Programs" sheet'],
        ['', ''],
        ['EXAMPLE:', ''],
        ['Curriculum_ID', 'CURR001'],
        ['Program Name', 'Bachelor of Science in Computer Science'],
        ['Year Level', '1'],
        ['Description', 'BSCS Curriculum 2024'],
    ];
    
    $row = 4;
    foreach ($instructions as $instruction) {
        $instructionsSheet->setCellValue('A' . $row, $instruction[0]);
        $instructionsSheet->setCellValue('B' . $row, $instruction[1]);
        if (!empty($instruction[0])) {
            $instructionsSheet->getStyle('A' . $row)->getFont()->setBold(true);
        }
        $row++;
    }
    
    $instructionsSheet->getColumnDimension('A')->setWidth(20);
    $instructionsSheet->getColumnDimension('B')->setWidth(60);
    
    // ============ SHEET 2: AVAILABLE PROGRAMS ============
    $programsSheet = $spreadsheet->createSheet();
    $programsSheet->setTitle('Available_Programs');
    
    // Title
    $programsSheet->setCellValue('A1', 'AVAILABLE PROGRAMS IN YOUR SYSTEM');
    $programsSheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
    $programsSheet->mergeCells('A1:C1');
    
    $programsSheet->setCellValue('A2', 'Use these EXACT program names in the Curriculum_Data sheet');
    $programsSheet->getStyle('A2')->getFont()->setItalic(true)->getColor()->setRGB('DC2626');
    $programsSheet->mergeCells('A2:C2');
    
    // Headers
    $programsSheet->setCellValue('A4', 'Program ID');
    $programsSheet->setCellValue('B4', 'Program Name (COPY THIS EXACTLY)');
    $programsSheet->setCellValue('C4', 'Duration (Years)');
    
    // Style headers
    $headerStyle = [
        'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
        'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '059669']],
        'alignment' => ['horizontal' => 'center'],
    ];
    $programsSheet->getStyle('A4:C4')->applyFromArray($headerStyle);
    
    // Populate programs
    $pRow = 5;
    foreach ($existing_programs as $prog) {
        $programsSheet->setCellValue('A' . $pRow, $prog['program_id']);
        $programsSheet->setCellValue('B' . $pRow, $prog['program_name']);
        $programsSheet->setCellValue('C' . $pRow, $prog['duration']);
        
        // Highlight program name column
        $programsSheet->getStyle('B' . $pRow)->getFill()
            ->setFillType('solid')
            ->getStartColor()->setRGB('D1FAE5');
        
        $pRow++;
    }
    
    // If no programs exist
    if (empty($existing_programs)) {
        $programsSheet->setCellValue('A5', 'No programs found');
        $programsSheet->mergeCells('A5:C5');
        $programsSheet->getStyle('A5')->getFont()->setItalic(true)->getColor()->setRGB('DC2626');
    }
    
    $programsSheet->getColumnDimension('A')->setWidth(12);
    $programsSheet->getColumnDimension('B')->setWidth(50);
    $programsSheet->getColumnDimension('C')->setWidth(15);
    
    // ============ SHEET 3: CURRICULUM DATA ============
    $curriculumSheet = $spreadsheet->createSheet();
    $curriculumSheet->setTitle('Curriculum_Data');
    
    // Headers
    $curriculumSheet->setCellValue('A1', 'Curriculum_ID');
    $curriculumSheet->setCellValue('B1', 'Program Name');
    $curriculumSheet->setCellValue('C1', 'Year Level');
    $curriculumSheet->setCellValue('D1', 'Description');
    
    // Style headers
    $curriculumSheet->getStyle('A1:D1')->applyFromArray($headerStyle);
    
    // Sample data with actual program if exists
    if (!empty($existing_programs)) {
        $sampleProgram = $existing_programs[0]['program_name'];
        $curriculumSheet->setCellValue('A2', 'CURR001');
        $curriculumSheet->setCellValue('B2', $sampleProgram);
        $curriculumSheet->setCellValue('C2', '1');
        $curriculumSheet->setCellValue('D2', $sampleProgram . ' Curriculum 2024');
        
        if (count($existing_programs) > 1) {
            $sampleProgram2 = $existing_programs[1]['program_name'];
            $curriculumSheet->setCellValue('A3', 'CURR002');
            $curriculumSheet->setCellValue('B3', $sampleProgram2);
            $curriculumSheet->setCellValue('C3', '1');
            $curriculumSheet->setCellValue('D3', $sampleProgram2 . ' Curriculum 2024');
        }
    } else {
        $curriculumSheet->setCellValue('A2', 'CURR001');
        $curriculumSheet->setCellValue('B2', 'No programs available - Add programs first');
        $curriculumSheet->setCellValue('C2', '1');
        $curriculumSheet->setCellValue('D2', 'Sample Curriculum');
    }
    
    $curriculumSheet->getColumnDimension('A')->setWidth(15);
    $curriculumSheet->getColumnDimension('B')->setWidth(40);
    $curriculumSheet->getColumnDimension('C')->setWidth(12);
    $curriculumSheet->getColumnDimension('D')->setWidth(30);
    
    // Add note
    $curriculumSheet->setCellValue('A5', 'NOTE: Copy program names EXACTLY from the "Available_Programs" sheet');
    $curriculumSheet->mergeCells('A5:D5');
    $curriculumSheet->getStyle('A5')->getFont()->setItalic(true)->getColor()->setRGB('DC2626');
    
    // ============ SHEET 4: SUBJECTS DATA ============
    $subjectsSheet = $spreadsheet->createSheet();
    $subjectsSheet->setTitle('Subjects_Data');
    
    // Headers
    $subjectsSheet->setCellValue('A1', 'Curriculum_ID');
    $subjectsSheet->setCellValue('B1', 'Subject Code');
    $subjectsSheet->setCellValue('C1', 'Subject Title');
    $subjectsSheet->setCellValue('D1', 'Units');
    $subjectsSheet->setCellValue('E1', 'Semester');
    
    $subjectsSheet->getStyle('A1:E1')->applyFromArray($headerStyle);
    
    // Sample data
    $subjectsSheet->setCellValue('A2', 'CURR001');
    $subjectsSheet->setCellValue('B2', 'CS101');
    $subjectsSheet->setCellValue('C2', 'Introduction to Programming');
    $subjectsSheet->setCellValue('D2', '3');
    $subjectsSheet->setCellValue('E2', '1');
    
    $subjectsSheet->setCellValue('A3', 'CURR001');
    $subjectsSheet->setCellValue('B3', 'MATH101');
    $subjectsSheet->setCellValue('C3', 'College Algebra');
    $subjectsSheet->setCellValue('D3', '3');
    $subjectsSheet->setCellValue('E3', '1');
    
    $subjectsSheet->setCellValue('A4', 'CURR001');
    $subjectsSheet->setCellValue('B4', 'ENG101');
    $subjectsSheet->setCellValue('C4', 'English Communication');
    $subjectsSheet->setCellValue('D4', '3');
    $subjectsSheet->setCellValue('E4', '1');
    
    $subjectsSheet->setCellValue('A5', 'CURR002');
    $subjectsSheet->setCellValue('B5', 'IT101');
    $subjectsSheet->setCellValue('C5', 'Introduction to Information Technology');
    $subjectsSheet->setCellValue('D5', '3');
    $subjectsSheet->setCellValue('E5', '1');
    
    $subjectsSheet->getColumnDimension('A')->setWidth(15);
    $subjectsSheet->getColumnDimension('B')->setWidth(15);
    $subjectsSheet->getColumnDimension('C')->setWidth(40);
    $subjectsSheet->getColumnDimension('D')->setWidth(10);
    $subjectsSheet->getColumnDimension('E')->setWidth(12);
    
    // Set active sheet to Instructions
    $spreadsheet->setActiveSheetIndex(0);
    
    // Download
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment;filename="Curriculum_Import_Template.xlsx"');
    header('Cache-Control: max-age=0');
    
    $writer = new Xlsx($spreadsheet);
    $writer->save('php://output');
    exit();
}

// ===================================
// PROCESS IMPORT
// ===================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['import_file'])) {
    $file = $_FILES['import_file'];
    
    // Validate file
    if ($file['error'] !== UPLOAD_ERR_OK) {
        set_flash("File upload error. Please try again.", "danger");
        header("Location: curriculum.php");
        exit();
    }
    
    $allowed_extensions = ['xlsx', 'xls'];
    $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    
    if (!in_array($file_extension, $allowed_extensions)) {
        set_flash("Invalid file type. Please upload an Excel file (.xlsx or .xls).", "danger");
        header("Location: curriculum.php");
        exit();
    }
    
    try {
        $spreadsheet = IOFactory::load($file['tmp_name']);
        
        // ============ READ CURRICULUM DATA ============
        $curriculumSheet = $spreadsheet->getSheetByName('Curriculum_Data');
        if (!$curriculumSheet) {
            set_flash("❌ Error: 'Curriculum_Data' sheet not found in the Excel file.", "danger");
            header("Location: curriculum.php");
            exit();
        }
        
        $curriculumData = [];
        $highestRow = $curriculumSheet->getHighestRow();
        
        for ($row = 2; $row <= $highestRow; $row++) {
            $curriculumId = trim($curriculumSheet->getCell('A' . $row)->getValue());
            $programName = trim($curriculumSheet->getCell('B' . $row)->getValue());
            $yearLevel = trim($curriculumSheet->getCell('C' . $row)->getValue());
            $description = trim($curriculumSheet->getCell('D' . $row)->getValue());
            
            // Skip empty rows
            if (empty($curriculumId) && empty($programName)) continue;
            
            // Validate required fields
            if (empty($curriculumId) || empty($programName) || empty($yearLevel) || empty($description)) {
                set_flash("❌ Row {$row} in Curriculum_Data: Missing required fields.", "danger");
                header("Location: curriculum.php");
                exit();
            }
            
            $curriculumData[$curriculumId] = [
                'program_name' => $programName,
                'year_level' => intval($yearLevel),
                'description' => $description,
                'row' => $row
            ];
        }
        
        if (empty($curriculumData)) {
            set_flash("❌ No curriculum data found in the Excel file.", "danger");
            header("Location: curriculum.php");
            exit();
        }
        
        // ============ READ SUBJECTS DATA ============
        $subjectsSheet = $spreadsheet->getSheetByName('Subjects_Data');
        if (!$subjectsSheet) {
            set_flash("❌ Error: 'Subjects_Data' sheet not found in the Excel file.", "danger");
            header("Location: curriculum.php");
            exit();
        }
        
        $subjectsData = [];
        $highestRow = $subjectsSheet->getHighestRow();
        
        for ($row = 2; $row <= $highestRow; $row++) {
            $curriculumId = trim($subjectsSheet->getCell('A' . $row)->getValue());
            $subjectCode = trim($subjectsSheet->getCell('B' . $row)->getValue());
            $subjectTitle = trim($subjectsSheet->getCell('C' . $row)->getValue());
            $units = trim($subjectsSheet->getCell('D' . $row)->getValue());
            $semester = trim($subjectsSheet->getCell('E' . $row)->getValue());
            
            // Skip empty rows
            if (empty($curriculumId) && empty($subjectCode)) continue;
            
            // Validate required fields
            if (empty($curriculumId) || empty($subjectCode) || empty($subjectTitle) || empty($units) || empty($semester)) {
                set_flash("❌ Row {$row} in Subjects_Data: Missing required fields.", "danger");
                header("Location: curriculum.php");
                exit();
            }
            
            if (!isset($subjectsData[$curriculumId])) {
                $subjectsData[$curriculumId] = [];
            }
            
            $subjectsData[$curriculumId][] = [
                'subject_code' => $subjectCode,
                'subject_title' => $subjectTitle,
                'units' => floatval($units),
                'semester' => intval($semester),
                'row' => $row
            ];
        }
        
        // ============ VALIDATE & IMPORT ============
        $conn->begin_transaction();
        
        $importedCurricula = 0;
        $importedSubjects = 0;
        $errors = [];
        $warnings = [];
        
        foreach ($curriculumData as $curriculumId => $curriculum) {
            // Check if program exists
            $stmt = $conn->prepare("SELECT program_id FROM program WHERE program_name = ?");
            $stmt->bind_param("s", $curriculum['program_name']);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows === 0) {
                $errors[] = "Curriculum {$curriculumId}: Program '{$curriculum['program_name']}' not found.";
                $stmt->close();
                continue;
            }
            
            $program = $result->fetch_assoc();
            $programId = $program['program_id'];
            $stmt->close();
            
            // Check for duplicate curriculum
            $stmt = $conn->prepare("SELECT curriculum_id FROM curriculum WHERE program_id = ? AND year_level = ? AND description = ?");
            $stmt->bind_param("iis", $programId, $curriculum['year_level'], $curriculum['description']);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $warnings[] = "Curriculum {$curriculumId}: Already exists (skipped).";
                $stmt->close();
                continue;
            }
            $stmt->close();
            
            // Insert curriculum
            $stmt = $conn->prepare("INSERT INTO curriculum (program_id, year_level, description, archived) VALUES (?, ?, ?, 0)");
            $stmt->bind_param("iis", $programId, $curriculum['year_level'], $curriculum['description']);
            
            if (!$stmt->execute()) {
                $errors[] = "Curriculum {$curriculumId}: " . $stmt->error;
                $stmt->close();
                continue;
            }
            
            $newCurriculumId = $conn->insert_id;
            $stmt->close();
            $importedCurricula++;
            
            // Insert subjects for this curriculum
            if (isset($subjectsData[$curriculumId])) {
                foreach ($subjectsData[$curriculumId] as $subject) {
                    // Check for duplicate subject code
                    $stmt = $conn->prepare("SELECT subject_id FROM subjects WHERE subject_code = ? AND curriculum_id = ?");
                    $stmt->bind_param("si", $subject['subject_code'], $newCurriculumId);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    
                    if ($result->num_rows > 0) {
                        $warnings[] = "Subject {$subject['subject_code']} in {$curriculumId}: Duplicate (skipped).";
                        $stmt->close();
                        continue;
                    }
                    $stmt->close();
                    
                    // Insert subject
                    $stmt = $conn->prepare("INSERT INTO subjects (subject_code, subject_title, units, semester, curriculum_id, archived) VALUES (?, ?, ?, ?, ?, 0)");
                    $stmt->bind_param("ssdii", $subject['subject_code'], $subject['subject_title'], $subject['units'], $subject['semester'], $newCurriculumId);
                    
                    if ($stmt->execute()) {
                        $importedSubjects++;
                    } else {
                        $errors[] = "Subject {$subject['subject_code']}: " . $stmt->error;
                    }
                    $stmt->close();
                }
            }
        }
        
        if (!empty($errors)) {
            $conn->rollback();
            $errorMsg = "❌ Import failed:\n" . implode("\n", $errors);
            if (!empty($warnings)) {
                $errorMsg .= "\n\n⚠️ Warnings:\n" . implode("\n", $warnings);
            }
            set_flash($errorMsg, "danger");
        } else {
            $conn->commit();
            $successMsg = "✅ Import successful!\n";
            $successMsg .= "📚 Imported {$importedCurricula} curriculum/curricula\n";
            $successMsg .= "📖 Imported {$importedSubjects} subject(s)";
            
            if (!empty($warnings)) {
                $successMsg .= "\n\n⚠️ Warnings:\n" . implode("\n", $warnings);
                set_flash($successMsg, "warning");
            } else {
                set_flash($successMsg, "success");
            }
        }
        
    } catch (Exception $e) {
        $conn->rollback();
        set_flash("❌ Error processing file: " . $e->getMessage(), "danger");
    }
    
    header("Location: curriculum.php");
    exit();
}

// If accessed directly
header("Location: curriculum.php");
exit();
?>