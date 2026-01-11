<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

include '../db_connect.php';

$query = "SELECT program_id, program_code, program_name 
          FROM program 
          WHERE archived = 0 
          ORDER BY program_name";

$result = mysqli_query($conn, $query);

if (!$result) {
    http_response_code(500);
    echo json_encode(['error' => mysqli_error($conn)]);
    exit();
}

$programs = [];
while ($row = mysqli_fetch_assoc($result)) {
    $programs[] = $row;
}

header('Content-Type: application/json');
echo json_encode($programs);

mysqli_close($conn);
?>