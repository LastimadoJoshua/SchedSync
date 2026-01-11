<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit();
}

include '../db_connect.php';

$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (!isset($data['schedule_id'])) {
    echo json_encode(['success' => false, 'message' => 'Schedule ID is required']);
    exit();
}

$schedule_id = intval($data['schedule_id']);

// Fixed: Table name should be 'schedules' not 'schedule'
$query = "DELETE FROM schedules WHERE schedule_id = ?";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $schedule_id);

if (mysqli_stmt_execute($stmt)) {
    if (mysqli_stmt_affected_rows($stmt) > 0) {
        echo json_encode(['success' => true, 'message' => 'Schedule deleted successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Schedule not found or already deleted']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to delete schedule: ' . mysqli_error($conn)]);
}

mysqli_stmt_close($stmt);
mysqli_close($conn);
?>