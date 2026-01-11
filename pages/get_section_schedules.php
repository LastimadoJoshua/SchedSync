<?php
session_start();
include '../db_connect.php';

header('Content-Type: application/json');

$section_id = isset($_GET['section_id']) ? intval($_GET['section_id']) : 0;

if ($section_id) {
    $query = "SELECT 
                s.schedule_id,
                s.time_start,
                s.time_end,
                sch.specialization_id, 
                s.day_of_week,
                sub.subject_code,
                sub.subject_title,
                u.name as instructor_name,
                r.room_code,
                i.instructor_id,
                s.room_id,
                s.subject_id
              FROM schedules s
              INNER JOIN subjects sub ON s.subject_id = sub.subject_id
              INNER JOIN instructors i ON s.instructor_id = i.instructor_id
              INNER JOIN users u ON i.user_id = u.user_id
              INNER JOIN rooms r ON s.room_id = r.room_id
              WHERE s.section_id = ?
              ORDER BY 
                FIELD(s.day_of_week, 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'),
                s.time_start";
    
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "i", $section_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    $schedules = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $schedules[] = $row;
    }
    
    echo json_encode(['success' => true, 'schedules' => $schedules]);
} else {
    echo json_encode(['success' => false, 'message' => 'Section ID is required']);
}
?>