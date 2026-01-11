<?php
session_start();
date_default_timezone_set('Asia/Manila');
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'count' => 0]);
    exit();
}

include '../../db_connect.php';

$user_role = $_SESSION['role'];
$count = 0;

if ($user_role === 'admin') {
    $query = "SELECT COUNT(*) as count FROM room_requests WHERE status = 'pending' AND archived = 0";
    $result = $conn->query($query);
    if ($result) {
        $row = $result->fetch_assoc();
        $count = $row['count'];
    }
}

echo json_encode(['success' => true, 'count' => $count]);
$conn->close();
?>