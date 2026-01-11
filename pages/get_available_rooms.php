<?php
session_start();
include '../db_connect.php';

header('Content-Type: application/json');

$day = isset($_GET['day']) ? $_GET['day'] : '';
$time_start = isset($_GET['time_start']) ? $_GET['time_start'] : '';
$time_end = isset($_GET['time_end']) ? $_GET['time_end'] : '';
$section_id = isset($_GET['section_id']) ? intval($_GET['section_id']) : 0;
$exclude_schedule_id = isset($_GET['exclude_schedule_id']) ? intval($_GET['exclude_schedule_id']) : 0;

if ($day && $time_start && $time_end) {
    // Get ALL rooms with their availability status
    // Check conflicts across ALL sections, not just the current one
    $query = "SELECT 
                r.room_id, 
                r.room_code, 
                rt.room_type_name,
                CASE 
                    WHEN EXISTS (
                        SELECT 1 
                        FROM schedules s
                        WHERE s.room_id = r.room_id
                        AND s.day_of_week = ?
                        AND s.schedule_id != ?
                        AND (
                            (s.time_start < ? AND s.time_end > ?) OR
                            (s.time_start >= ? AND s.time_start < ?) OR
                            (s.time_end > ? AND s.time_end <= ?) OR
                            (s.time_start <= ? AND s.time_end >= ?)
                        )
                    ) THEN 1
                    ELSE 0
                END as is_occupied
              FROM rooms r
              LEFT JOIN roomtype rt ON r.room_type_id = rt.room_type_id
              WHERE r.status = 'available'
              ORDER BY is_occupied ASC, r.room_code ASC";
    
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "sissssssss", 
        $day,
        $exclude_schedule_id,
        $time_end, $time_start,    // overlaps from before
        $time_start, $time_end,     // starts within range
        $time_start, $time_end,     // ends within range
        $time_start, $time_end      // encompasses entire range
    );
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    $rooms = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $rooms[] = [
            'room_id' => $row['room_id'],
            'room_code' => $row['room_code'],
            'room_type_name' => $row['room_type_name'],
            'is_occupied' => (bool)$row['is_occupied']
        ];
    }
    
    echo json_encode($rooms);
} else {
    // Return all available rooms if no time filter
    $query = "SELECT r.room_id, r.room_code, rt.room_type_name, 0 as is_occupied
              FROM rooms r
              LEFT JOIN roomtype rt ON r.room_type_id = rt.room_type_id
              WHERE r.status = 'available'
              ORDER BY r.room_code";
    
    $result = mysqli_query($conn, $query);
    
    $rooms = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $rooms[] = [
            'room_id' => $row['room_id'],
            'room_code' => $row['room_code'],
            'room_type_name' => $row['room_type_name'],
            'is_occupied' => false
        ];
    }
    
    echo json_encode($rooms);
}
?>