<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php"); 
    exit();
}

include '../db_connect.php';

// Check if form is submitted
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $program_name = mysqli_real_escape_string($conn, $_POST['program_name']);
    $program_code = mysqli_real_escape_string($conn, $_POST['program_code']);
    $program_head = mysqli_real_escape_string($conn, $_POST['program_head']);
    $duration     = (int) $_POST['duration'];
    $description  = mysqli_real_escape_string($conn, $_POST['description']);

    $sql = "INSERT INTO programs (program_name, program_code, program_head, duration, description) 
            VALUES ('$program_name', '$program_code', '$program_head', '$duration', '$description')";

    if ($conn->query($sql) === TRUE) {
        $_SESSION['message'] = "Program added successfully!";
        $_SESSION['msg_type'] = "success";
    } else {
        $_SESSION['message'] = "Error: " . $conn->error;
        $_SESSION['msg_type'] = "danger";
    }
}

// Redirect back to programs page
header("Location: programs.php");
exit();
?>
