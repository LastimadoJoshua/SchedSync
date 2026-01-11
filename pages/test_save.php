<?php
session_start();
header('Content-Type: application/json');

// Force set session for testing
$_SESSION['user_id'] = 1;

echo json_encode([
    'success' => true,
    'message' => 'Test successful',
    'php_version' => phpversion(),
    'session_works' => isset($_SESSION['user_id']),
    'post_data' => file_get_contents('php://input')
]);
exit();
?>