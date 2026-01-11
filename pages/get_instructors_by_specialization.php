<?php
session_start();
include '../db_connect.php';

header('Content-Type: application/json');

$specialization_id = isset($_GET['specialization_id']) ? intval($_GET['specialization_id']) : 0;
$program_id = isset($_GET['program_id']) ? intval($_GET['program_id']) : 0;
$section_id = isset($_GET['section_id']) ? intval($_GET['section_id']) : 0;
$exclude_schedule_id = isset($_GET['exclude_schedule_id']) ? intval($_GET['exclude_schedule_id']) : 0;
$day = isset($_GET['day']) ? $_GET['day'] : '';
$time_start = isset($_GET['time_start']) ? $_GET['time_start'] : '';
$time_end = isset($_GET['time_end']) ? $_GET['time_end'] : '';

if ($program_id) {
    // Get instructors with the program and availability for the selected day
    $query = "SELECT DISTINCT i.instructor_id, u.name, u.first_name, u.last_name
              FROM instructors i
              INNER JOIN users u ON i.user_id = u.user_id
              INNER JOIN instructor_programs ip ON i.instructor_id = ip.instructor_id
              LEFT JOIN availability a ON i.instructor_id = a.instructor_id
              WHERE ip.program_id = ?
              AND i.archived = 0";
   
    // If specialization is provided, filter by it
    if ($specialization_id) {
        $query .= " AND EXISTS (
            SELECT 1 FROM instructor_specializations isp 
            WHERE isp.instructor_id = i.instructor_id 
            AND isp.specialization_id = ?
        )";
    }
   
    // If day is provided, filter by availability
    if ($day) {
        $query .= " AND (a.day_of_week = ? OR a.day_of_week IS NULL)";
    }
   
    $query .= " ORDER BY u.last_name, u.first_name";
   
    $stmt = mysqli_prepare($conn, $query);
   
    if ($specialization_id && $day) {
        mysqli_stmt_bind_param($stmt, "iis", $program_id, $specialization_id, $day);
    } elseif ($specialization_id) {
        mysqli_stmt_bind_param($stmt, "ii", $program_id, $specialization_id);
    } elseif ($day) {
        mysqli_stmt_bind_param($stmt, "is", $program_id, $day);
    } else {
        mysqli_stmt_bind_param($stmt, "i", $program_id);
    }
   
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
   
    $instructors = [];
    while ($row = mysqli_fetch_assoc($result)) {
        // Check for conflicts if day and time are provided
        $is_occupied = false;
       
        if ($day && $time_start && $time_end) {
            // Check if instructor has conflicting schedules across ALL sections
            // Exclude the current schedule being edited
            $conflict_query = "SELECT COUNT(*) as conflict_count
                              FROM schedules
                              WHERE instructor_id = ?
                              AND day_of_week = ?
                              AND schedule_id != ?
                              AND (
                                  (time_start < ? AND time_end > ?) OR
                                  (time_start >= ? AND time_start < ?) OR
                                  (time_end > ? AND time_end <= ?) OR
                                  (time_start <= ? AND time_end >= ?)
                              )";
           
            $conflict_stmt = mysqli_prepare($conn, $conflict_query);
            mysqli_stmt_bind_param($conflict_stmt, "isissssssss",
                $row['instructor_id'],
                $day,
                $exclude_schedule_id,
                $time_end, $time_start,    // overlaps from before
                $time_start, $time_end,     // starts within range
                $time_start, $time_end,     // ends within range
                $time_start, $time_end      // encompasses entire range
            );
            mysqli_stmt_execute($conflict_stmt);
            $conflict_result = mysqli_stmt_get_result($conflict_stmt);
            $conflict_row = mysqli_fetch_assoc($conflict_result);
           
            if ($conflict_row['conflict_count'] > 0) {
                $is_occupied = true;
            }
        }
       
        // Return ALL instructors with their occupied status
        $instructors[] = [
            'instructor_id' => $row['instructor_id'],
            'name' => $row['name'],
            'first_name' => $row['first_name'],
            'last_name' => $row['last_name'],
            'is_occupied' => $is_occupied
        ];
    }
   
    echo json_encode($instructors);
} else {
    echo json_encode([]);
}
?>