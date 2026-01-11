<?php
session_start();
include '../db_connect.php';

header('Content-Type: application/json');

$day = isset($_GET['day']) ? $_GET['day'] : '';
$time_start = isset($_GET['time_start']) ? $_GET['time_start'] : '';
$time_end = isset($_GET['time_end']) ? $_GET['time_end'] : '';

if ($day && $time_start && $time_end) {
    // Get all available rooms that are NOT conflicting with the time slot
    $query = "SELECT r.room_id, r.room_code, rt.room_type_name
              FROM rooms r
              LEFT JOIN roomtype rt ON r.room_type_id = rt.room_type_id
              WHERE r.status = 'available'
              AND r.room_id NOT IN (
                  SELECT room_id 
                  FROM schedules 
                  WHERE day_of_week = ? 
                  AND (
                      (time_start < ? AND time_end > ?) OR
                      (time_start >= ? AND time_start < ?) OR
                      (time_end > ? AND time_end <= ?)
                  )
              )
              ORDER BY r.room_code";
    
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "sssssss", 
        $day, 
        $time_end, $time_start,
        $time_start, $time_end,
        $time_start, $time_end
    );
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    $rooms = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $rooms[] = $row;
    }
    
    echo json_encode($rooms);
} else {
    // Return all available rooms if no time filter
    $query = "SELECT r.room_id, r.room_code, rt.room_type_name
              FROM rooms r
              LEFT JOIN roomtype rt ON r.room_type_id = rt.room_type_id
              WHERE r.status = 'available'
              ORDER BY r.room_code";
    
    $result = mysqli_query($conn, $query);
    
    $rooms = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $rooms[] = $row;
    }
    
    echo json_encode($rooms);
}
?>