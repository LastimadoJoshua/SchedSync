<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

include '../db_connect.php';
require '../vendor/autoload.php'; // PhpSpreadsheet

use PhpOffice\PhpSpreadsheet\IOFactory;

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_FILES['excel_file'])) {
    $file = $_FILES['excel_file']['tmp_name'];

    try {
        $spreadsheet = IOFactory::load($file);
        $sheet = $spreadsheet->getActiveSheet();
        $rows = $sheet->toArray(null, true, true, true);

        // ✅ Expected headers
        $expectedHeaders = ['id_number','name','email','password','program_id','specialization_id','availability'];
        $headers = array_map('strtolower', $rows[1]); // first row headers

        // Check header match
        foreach ($expectedHeaders as $h) {
            if (!in_array($h, $headers)) {
                header("Location: instructors.php?error=invalid_format");
                exit();
            }
        }

        // ✅ Get column indexes by header name
        $colIndex = array_flip($headers);

        $inserted = 0;
        $skipped = 0;

        for ($i = 2; $i <= count($rows); $i++) {
            $row = $rows[$i];

            $id_number = trim($row[$colIndex['id_number'] + 1] ?? '');
            $name = trim($row[$colIndex['name'] + 1] ?? '');
            $email = trim($row[$colIndex['email'] + 1] ?? '');
            $password = trim($row[$colIndex['password'] + 1] ?? '');
            $program_id = trim($row[$colIndex['program_id'] + 1] ?? '');
            $specialization_id = trim($row[$colIndex['specialization_id'] + 1] ?? '');
            $availability = trim($row[$colIndex['availability'] + 1] ?? '');

            // Skip if required fields missing
            if ($id_number == "" || $name == "" || $email == "" || $password == "") {
                $skipped++;
                continue;
            }

            // Check duplicate id_number
            $check_stmt = $conn->prepare("SELECT user_id FROM users WHERE id_number = ?");
            $check_stmt->bind_param("s", $id_number);
            $check_stmt->execute();
            $check_stmt->store_result();

            if ($check_stmt->num_rows > 0) {
                $skipped++;
                $check_stmt->close();
                continue;
            }
            $check_stmt->close();

            // Insert into users
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (id_number, name, email, password, role_id) VALUES (?, ?, ?, ?, 2)");
            $stmt->bind_param("ssss", $id_number, $name, $email, $hashed_password);
            if (!$stmt->execute()) {
                $skipped++;
                continue;
            }
            $user_id = $stmt->insert_id;
            $stmt->close();

            // Insert into instructors
            $stmt = $conn->prepare("INSERT INTO instructors (user_id, archived) VALUES (?, 0)");
            $stmt->bind_param("i", $user_id);
            if (!$stmt->execute()) {
                $skipped++;
                continue;
            }
            $instructor_id = $stmt->insert_id;
            $stmt->close();

            // Insert program
            if ($program_id != "") {
                $stmt = $conn->prepare("INSERT INTO instructor_programs (instructor_id, program_id) VALUES (?, ?)");
                $stmt->bind_param("ii", $instructor_id, $program_id);
                $stmt->execute();
                $stmt->close();
            }

            // Insert specialization
            if ($specialization_id != "") {
                $stmt = $conn->prepare("INSERT INTO instructor_specializations (instructor_id, specialization_id) VALUES (?, ?)");
                $stmt->bind_param("ii", $instructor_id, $specialization_id);
                $stmt->execute();
                $stmt->close();
            }

            // Insert availability (comma-separated days like "Monday,Tuesday")
            if ($availability != "") {
                $days = explode(",", $availability);
                $stmt = $conn->prepare("INSERT INTO availability (instructor_id, day_of_week) VALUES (?, ?)");
                foreach ($days as $day) {
                    $day = trim($day);
                    $stmt->bind_param("is", $instructor_id, $day);
                    $stmt->execute();
                }
                $stmt->close();
            }

            $inserted++;
        }

        header("Location: instructors.php?success=2&inserted=$inserted&skipped=$skipped");
        exit();

    } catch (Exception $e) {
        header("Location: instructors.php?error=upload");
        exit();
    }
} else {
    header("Location: instructors.php");
    exit();
}
