<?php
error_reporting(0);
ini_set('display_errors', 0);

session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

include '../db_connect.php';

$input = json_decode(file_get_contents('php://input'), true);

if (!$input || !isset($input['schedule_id'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid input']);
    exit();
}

$schedule_id = intval($input['schedule_id']);
$day = mysqli_real_escape_string($conn, $input['day_of_week']);
$start = mysqli_real_escape_string($conn, $input['time_start']);
$end = mysqli_real_escape_string($conn, $input['time_end']);
$room = intval($input['room_id']);
$instructor = intval($input['instructor_id']);
$subject = intval($input['subject_id']);
$spec = isset($input['specialization_id']) && $input['specialization_id'] ? intval($input['specialization_id']) : null;

if ($spec) {
    $stmt = mysqli_prepare($conn, "UPDATE schedules SET day_of_week=?, time_start=?, time_end=?, room_id=?, instructor_id=?, subject_id=?, specialization_id=? WHERE schedule_id=?");
    mysqli_stmt_bind_param($stmt, "sssiiiii", $day, $start, $end, $room, $instructor, $subject, $spec, $schedule_id);
} else {
    $stmt = mysqli_prepare($conn, "UPDATE schedules SET day_of_week=?, time_start=?, time_end=?, room_id=?, instructor_id=?, subject_id=?, specialization_id=NULL WHERE schedule_id=?");
    mysqli_stmt_bind_param($stmt, "sssiiii", $day, $start, $end, $room, $instructor, $subject, $schedule_id);
}

if (mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);
    mysqli_close($conn);
    echo json_encode(['success' => true, 'message' => 'Schedule updated successfully']);
} else {
    mysqli_stmt_close($stmt);
    mysqli_close($conn);
    echo json_encode(['success' => false, 'message' => 'Update failed']);
}
exit();
?>