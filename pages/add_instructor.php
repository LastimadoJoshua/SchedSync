<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

include '../db_connect.php';

// Check if form was submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id_number = trim($_POST['id_number']);
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT); 
    $role_id = 2; // Assuming role_id = 2 = Instructor

    $specializations = isset($_POST['specializations']) ? $_POST['specializations'] : [];
    $programs = isset($_POST['programs']) ? $_POST['programs'] : [];
    $availability = isset($_POST['availability']) ? $_POST['availability'] : [];

    try {
        // ✅ Check for duplicate ID number
        $check_stmt = $conn->prepare("SELECT user_id FROM users WHERE id_number = ?");
        $check_stmt->bind_param("s", $id_number);
        $check_stmt->execute();
        $check_stmt->store_result();

        if ($check_stmt->num_rows > 0) {
            // Duplicate found
            header("Location: instructors.php?error=duplicate_id");
            exit();
        }
        $check_stmt->close();

        // ✅ Insert into users
        $stmt = $conn->prepare("INSERT INTO users (id_number, name, email, password, role_id) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssi", $id_number, $name, $email, $password, $role_id);
        if (!$stmt->execute()) {
            header("Location: instructors.php?error=db");
            exit();
        }
        $user_id = $stmt->insert_id;
        $stmt->close();

        // ✅ Insert into instructors
        $stmt = $conn->prepare("INSERT INTO instructors (user_id, archived) VALUES (?, 0)");
        $stmt->bind_param("i", $user_id);
        if (!$stmt->execute()) {
            header("Location: instructors.php?error=db");
            exit();
        }
        $instructor_id = $stmt->insert_id;
        $stmt->close();

        // ✅ Insert availability
        if (!empty($availability)) {
            $stmt = $conn->prepare("INSERT INTO availability (instructor_id, day_of_week) VALUES (?, ?)");
            foreach ($availability as $day) {
                $stmt->bind_param("is", $instructor_id, $day);
                $stmt->execute();
            }
            $stmt->close();
        }

        // ✅ Insert specializations
        if (!empty($specializations)) {
            $stmt = $conn->prepare("INSERT INTO instructor_specializations (instructor_id, specialization_id) VALUES (?, ?)");
            foreach ($specializations as $spec_id) {
                $stmt->bind_param("ii", $instructor_id, $spec_id);
                $stmt->execute();
            }
            $stmt->close();
        }

        // ✅ Insert programs
        if (!empty($programs)) {
            $stmt = $conn->prepare("INSERT INTO instructor_programs (instructor_id, program_id) VALUES (?, ?)");
            foreach ($programs as $prog_id) {
                $stmt->bind_param("ii", $instructor_id, $prog_id);
                $stmt->execute();
            }
            $stmt->close();
        }

        // ✅ Success
        header("Location: instructors.php?success=1");
        exit();

    } catch (Exception $e) {
        header("Location: instructors.php?error=db");
        exit();
    }
} else {
    header("Location: instructors.php");
    exit();
}
