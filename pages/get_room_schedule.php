<?php
/**
 * Get Room Schedule API
 * Returns schedule data for a specific room in JSON format
 */

// Disable error display to prevent HTML in JSON response
ini_set('display_errors', 0);
error_reporting(0);

// Start session if needed
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Set JSON header FIRST before any output
header('Content-Type: application/json');

// Include database connection
$db_path = __DIR__ . '/../db_connect.php';
if (file_exists($db_path)) {
    include $db_path;
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Database connection file not found'
    ]);
    exit();
}

// Check if room_id is provided
if (!isset($_GET['room_id']) || empty($_GET['room_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Room ID is required'
    ]);
    exit();
}

$room_id = intval($_GET['room_id']);

try {
    // Check if connection exists
    if (!isset($conn)) {
        throw new Exception('Database connection not established');
    }

    // Fetch room schedules with all necessary information
    $stmt = $conn->prepare("
        SELECT 
            sch.schedule_id,
            sch.day_of_week,
            sch.time_start,
            sch.time_end,
            subj.subject_code,
            subj.subject_title,
            sec.section_code,
            sec.section_name,
            p.program_code,
            CONCAT(u.first_name, ' ', u.last_name) as instructor_name,
            TIME_FORMAT(sch.time_start, '%H:%i') as start_time_formatted,
            TIME_FORMAT(sch.time_end, '%H:%i') as end_time_formatted,
            HOUR(TIMEDIFF(sch.time_end, sch.time_start)) as duration_hours
        FROM schedules sch
        JOIN subjects subj ON sch.subject_id = subj.subject_id
        JOIN section sec ON sch.section_id = sec.section_id
        JOIN program p ON sec.program_id = p.program_id
        JOIN instructors inst ON sch.instructor_id = inst.instructor_id
        JOIN users u ON inst.user_id = u.user_id
        WHERE sch.room_id = ?
        ORDER BY 
            FIELD(sch.day_of_week, 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'),
            sch.time_start
    ");
    
    if (!$stmt) {
        throw new Exception('Failed to prepare statement: ' . $conn->error);
    }
    
    $stmt->bind_param("i", $room_id);
    
    if (!$stmt->execute()) {
        throw new Exception('Failed to execute query: ' . $stmt->error);
    }
    
    $result = $stmt->get_result();
    
    $schedules = [];
    while ($row = $result->fetch_assoc()) {
        $schedules[] = [
            'schedule_id' => $row['schedule_id'],
            'day_of_week' => $row['day_of_week'],
            'start_time_formatted' => $row['start_time_formatted'],
            'end_time_formatted' => $row['end_time_formatted'],
            'duration_hours' => (int)$row['duration_hours'],
            'subject_code' => $row['subject_code'],
            'subject_title' => $row['subject_title'],
            'section' => $row['program_code'] . ' ' . $row['section_code'],
            'instructor_name' => $row['instructor_name']
        ];
    }
    
    $stmt->close();
    
    // Return success response
    echo json_encode([
        'success' => true,
        'schedules' => $schedules,
        'total_schedules' => count($schedules)
    ]);
    
} catch (Exception $e) {
    // Return error response
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}

if (isset($conn)) {
    $conn->close();
}
?>
