<?php
session_start();
include '../db_connect.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    $section_id = isset($data['section_id']) ? intval($data['section_id']) : 0;
    $program_id = isset($data['program_id']) ? intval($data['program_id']) : 0;
    $curriculum_id = isset($data['curriculum_id']) ? intval($data['curriculum_id']) : 0;
    $specialization_id = isset($data['specialization_id']) ? intval($data['specialization_id']) : 0;
    $semester = isset($data['semester']) ? intval($data['semester']) : 0;
    $schedules = isset($data['schedules']) ? $data['schedules'] : [];
    
    if (!$section_id || !$program_id || !$curriculum_id || !$semester || empty($schedules)) {
        echo json_encode(['success' => false, 'message' => 'Missing required data']);
        exit;
    }
    
    mysqli_begin_transaction($conn);
    
    try {
        // 1. Update section with curriculum_id and semester if not set
        $check_query = "SELECT curriculum_id, semester FROM section WHERE section_id = ?";
        $check_stmt = mysqli_prepare($conn, $check_query);
        mysqli_stmt_bind_param($check_stmt, "i", $section_id);
        mysqli_stmt_execute($check_stmt);
        $check_result = mysqli_stmt_get_result($check_stmt);
        $section_data = mysqli_fetch_assoc($check_result);
        
        if (is_null($section_data['curriculum_id'])) {
            // First time setting curriculum for this section
            $update_section = "UPDATE section SET curriculum_id = ?, semester = ? WHERE section_id = ?";
            $update_stmt = mysqli_prepare($conn, $update_section);
            mysqli_stmt_bind_param($update_stmt, "iii", $curriculum_id, $semester, $section_id);
            mysqli_stmt_execute($update_stmt);
        } else if ($section_data['curriculum_id'] != $curriculum_id) {
            // Curriculum already set and different - reject
            throw new Exception('Curriculum is already set for this section and cannot be changed');
        }
        
        // 2. Insert schedules
        $insert_query = "INSERT INTO schedules 
                        (time_start, time_end, day_of_week, instructor_id, program_id, 
                         section_id, room_id, subject_id, curriculum_id, specialization_id) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $insert_stmt = mysqli_prepare($conn, $insert_query);
        
        foreach ($schedules as $schedule) {
            mysqli_stmt_bind_param($insert_stmt, "sssiiiiii", 
                $schedule['time_start'],
                $schedule['time_end'],
                $schedule['day_of_week'],
                $schedule['instructor_id'],
                $program_id,
                $section_id,
                $schedule['room_id'],
                $schedule['subject_id'],
                $curriculum_id,
                $specialization_id
            );
            
            if (!mysqli_stmt_execute($insert_stmt)) {
                throw new Exception('Failed to insert schedule: ' . mysqli_error($conn));
            }
        }
        
        mysqli_commit($conn);
        echo json_encode(['success' => true, 'message' => 'Schedules saved successfully']);
        
    } catch (Exception $e) {
        mysqli_rollback($conn);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>