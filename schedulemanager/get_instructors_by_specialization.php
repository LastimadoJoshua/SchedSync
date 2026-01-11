<?php
session_start();
include '../db_connect.php';

header('Content-Type: application/json');

$specialization_id = isset($_GET['specialization_id']) ? intval($_GET['specialization_id']) : 0;
$program_id = isset($_GET['program_id']) ? intval($_GET['program_id']) : 0;
$day = isset($_GET['day']) ? $_GET['day'] : '';
$time_start = isset($_GET['time_start']) ? $_GET['time_start'] : '';
$time_end = isset($_GET['time_end']) ? $_GET['time_end'] : '';

if ($specialization_id && $program_id) {
    // Get instructors with the specialization and program
    $query = "SELECT DISTINCT i.instructor_id, u.name, u.first_name, u.last_name 
              FROM instructors i 
              INNER JOIN users u ON i.user_id = u.user_id 
              INNER JOIN instructor_specializations isp ON i.instructor_id = isp.instructor_id
              INNER JOIN instructor_programs ip ON i.instructor_id = ip.instructor_id
              WHERE isp.specialization_id = ? 
              AND ip.program_id = ?
              AND i.archived = 0 
              ORDER BY u.last_name, u.first_name";
    
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "ii", $specialization_id, $program_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    $instructors = [];
    while ($row = mysqli_fetch_assoc($result)) {
        // Check for conflicts if day and time are provided
        $available = true;
        
        if ($day && $time_start && $time_end) {
            $conflict_query = "SELECT COUNT(*) as conflict_count 
                              FROM schedules 
                              WHERE instructor_id = ? 
                              AND day_of_week = ? 
                              AND (
                                  (time_start < ? AND time_end > ?) OR
                                  (time_start >= ? AND time_start < ?) OR
                                  (time_end > ? AND time_end <= ?)
                              )";
            
            $conflict_stmt = mysqli_prepare($conn, $conflict_query);
            mysqli_stmt_bind_param($conflict_stmt, "isssssss", 
                $row['instructor_id'], $day, 
                $time_end, $time_start,
                $time_start, $time_end,
                $time_start, $time_end
            );
            mysqli_stmt_execute($conflict_stmt);
            $conflict_result = mysqli_stmt_get_result($conflict_stmt);
            $conflict_row = mysqli_fetch_assoc($conflict_result);
            
            if ($conflict_row['conflict_count'] > 0) {
                $available = false;
            }
        }
        
        if ($available) {
            $instructors[] = $row;
        }
    }
    
    echo json_encode($instructors);
} else {
    echo json_encode([]);
}
?>