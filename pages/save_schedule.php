<?php
error_reporting(0);
ini_set('display_errors', 0);

session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

include '../db_connect.php';

$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (!$data) {
    echo json_encode(['success' => false, 'message' => 'Invalid JSON']);
    exit();
}

$section_id = intval($data['section_id']);
$semester = intval($data['semester']);
$curriculum_id = intval($data['curriculum_id']);
$program_id = intval($data['program_id']);
$schedules = $data['schedules'];

if (empty($section_id) || empty($semester) || empty($curriculum_id) || empty($program_id)) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit();
}

if (empty($schedules)) {
    echo json_encode(['success' => false, 'message' => 'No schedules to save']);
    exit();
}

mysqli_begin_transaction($conn);

try {
    $stmt = mysqli_prepare($conn, "UPDATE section SET curriculum_id = ?, semester = ? WHERE section_id = ?");
    mysqli_stmt_bind_param($stmt, "iii", $curriculum_id, $semester, $section_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    
    $current_ids = [];
    $inserted = 0;
    $updated = 0;
    
    foreach ($schedules as $s) {
        $schedule_id = isset($s['schedule_id']) ? intval($s['schedule_id']) : null;
        $day = mysqli_real_escape_string($conn, $s['day_of_week']);
        $start = mysqli_real_escape_string($conn, $s['time_start']);
        $end = mysqli_real_escape_string($conn, $s['time_end']);
        $room = intval($s['room_id']);
        $instructor = intval($s['instructor_id']);
        $subject = intval($s['subject_id']);
        $spec = isset($s['specialization_id']) && $s['specialization_id'] ? intval($s['specialization_id']) : null;
        
        if ($schedule_id) {
            if ($spec) {
                $stmt = mysqli_prepare($conn, "UPDATE schedules SET day_of_week=?, time_start=?, time_end=?, room_id=?, instructor_id=?, subject_id=?, program_id=?, curriculum_id=?, specialization_id=? WHERE schedule_id=?");
                mysqli_stmt_bind_param($stmt, "sssiiiiiii", $day, $start, $end, $room, $instructor, $subject, $program_id, $curriculum_id, $spec, $schedule_id);
            } else {
                $stmt = mysqli_prepare($conn, "UPDATE schedules SET day_of_week=?, time_start=?, time_end=?, room_id=?, instructor_id=?, subject_id=?, program_id=?, curriculum_id=?, specialization_id=NULL WHERE schedule_id=?");
                mysqli_stmt_bind_param($stmt, "sssiiiiii", $day, $start, $end, $room, $instructor, $subject, $program_id, $curriculum_id, $schedule_id);
            }
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            $updated++;
            $current_ids[] = $schedule_id;
        } else {
            if ($spec) {
                $stmt = mysqli_prepare($conn, "INSERT INTO schedules (section_id, day_of_week, time_start, time_end, room_id, instructor_id, subject_id, program_id, curriculum_id, specialization_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                mysqli_stmt_bind_param($stmt, "isssiiiiii", $section_id, $day, $start, $end, $room, $instructor, $subject, $program_id, $curriculum_id, $spec);
            } else {
                $stmt = mysqli_prepare($conn, "INSERT INTO schedules (section_id, day_of_week, time_start, time_end, room_id, instructor_id, subject_id, program_id, curriculum_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                mysqli_stmt_bind_param($stmt, "isssiiiii", $section_id, $day, $start, $end, $room, $instructor, $subject, $program_id, $curriculum_id);
            }
            mysqli_stmt_execute($stmt);
            $current_ids[] = mysqli_insert_id($conn);
            mysqli_stmt_close($stmt);
            $inserted++;
        }
    }
    
    if (!empty($current_ids)) {
        $placeholders = implode(',', array_fill(0, count($current_ids), '?'));
        $stmt = mysqli_prepare($conn, "DELETE FROM schedules WHERE section_id = ? AND schedule_id NOT IN ($placeholders)");
        $types = 'i' . str_repeat('i', count($current_ids));
        $params = array_merge([$section_id], $current_ids);
        mysqli_stmt_bind_param($stmt, $types, ...$params);
        mysqli_stmt_execute($stmt);
        $deleted = mysqli_stmt_affected_rows($stmt);
        mysqli_stmt_close($stmt);
    }
    
    mysqli_commit($conn);
    mysqli_close($conn);
    
    $msg = "$inserted inserted, $updated updated";
    if (isset($deleted) && $deleted > 0) $msg .= ", $deleted deleted";
    
    echo json_encode(['success' => true, 'message' => $msg]);
    
} catch (Exception $e) {
    if (isset($conn)) {
        mysqli_rollback($conn);
        mysqli_close($conn);
    }
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
exit();
?>