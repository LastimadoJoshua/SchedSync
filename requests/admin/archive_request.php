<?php
/**
 * Manual Archive Request
 * 
 * Allows admin to manually archive a request
 * Location: requests/admin/archive_request.php
 */

session_start();
date_default_timezone_set('Asia/Manila');
header('Content-Type: application/json');

// Check if user is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

include '../../db_connect.php';

// Get request ID
$request_id = isset($_POST['request_id']) ? intval($_POST['request_id']) : 0;

if ($request_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid request ID']);
    exit();
}

// Archive the request
$query = "UPDATE room_requests SET archived = 1 WHERE request_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $request_id);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Request archived successfully']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to archive request']);
}

$stmt->close();
$conn->close();
?>