<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode([]);
    exit();
}

include '../db_connect.php';

$program_id = isset($_GET['program_id']) ? (int)$_GET['program_id'] : 0;

if ($program_id <= 0) {
    echo json_encode([]);
    exit();
}

$query = "
    SELECT DISTINCT year_level
    FROM section
    WHERE program_id = ?
    ORDER BY year_level
";

$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $program_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$years = [];
while ($row = mysqli_fetch_assoc($result)) {
    $years[] = $row['year_level'];
}

echo json_encode($years);

mysqli_stmt_close($stmt);
mysqli_close($conn);
?>