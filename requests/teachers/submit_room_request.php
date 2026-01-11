<?php
/**
 * Submit Room Request
 * 
 * Handles room request form submission from teachers
 * Creates request in database and sends notifications to all admins
 * 
 * Location: requests/teacher/submit_room_request.php
 */

// Set timezone to Philippine Time
date_default_timezone_set('Asia/Manila');

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

session_start();
header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit();
}

include '../../db_connect.php';

// Get POST parameters
$room_id = isset($_POST['room_id']) ? intval($_POST['room_id']) : 0;
$instructor_id = isset($_POST['instructor_id']) ? intval($_POST['instructor_id']) : 0;
$request_date = isset($_POST['request_date']) ? $_POST['request_date'] : '';
$time_start = isset($_POST['time_start']) ? $_POST['time_start'] : '';
$time_end = isset($_POST['time_end']) ? $_POST['time_end'] : '';
$purpose = isset($_POST['purpose']) ? trim($_POST['purpose']) : '';

// Validate inputs
if ($room_id <= 0 || $instructor_id <= 0 || empty($request_date) || 
    empty($time_start) || empty($time_end) || empty($purpose)) {
    echo json_encode(['success' => false, 'message' => 'All fields are required']);
    exit();
}

// Validate purpose length
if (strlen($purpose) < 10) {
    echo json_encode(['success' => false, 'message' => 'Purpose must be at least 10 characters']);
    exit();
}

// Validate date (must be today or future)
if (strtotime($request_date) < strtotime(date('Y-m-d'))) {
    echo json_encode(['success' => false, 'message' => 'Cannot request for past dates']);
    exit();
}

// Validate time range
if (strtotime($time_start) >= strtotime($time_end)) {
    echo json_encode(['success' => false, 'message' => 'Invalid time range']);
    exit();
}

// Start transaction
$conn->begin_transaction();

try {
    // Check for conflicts with existing schedules
    $day_of_week = date('l', strtotime($request_date));
    
    $conflict_query = "
        SELECT COUNT(*) as conflict_count
        FROM schedules
        WHERE room_id = ?
        AND day_of_week = ?
        AND (
            (time_start < ? AND time_end > ?) OR
            (time_start < ? AND time_end > ?) OR
            (time_start >= ? AND time_end <= ?)
        )
    ";
    
    $stmt = $conn->prepare($conflict_query);
    $stmt->bind_param("isssssss", 
        $room_id, 
        $day_of_week, 
        $time_end, $time_start,    // First condition
        $time_end, $time_start,    // Second condition  
        $time_start, $time_end     // Third condition
    );
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    
    if ($row['conflict_count'] > 0) {
        $stmt->close();
        $conn->rollback();
        echo json_encode(['success' => false, 'message' => 'Time slot conflicts with existing schedule']);
        exit();
    }
    $stmt->close();
    
    // Check for conflicts with other pending/approved requests
    $request_conflict_query = "
        SELECT COUNT(*) as conflict_count
        FROM room_requests
        WHERE room_id = ?
        AND request_date = ?
        AND status IN ('pending', 'approved')
        AND (
            (time_start < ? AND time_end > ?) OR
            (time_start < ? AND time_end > ?) OR
            (time_start >= ? AND time_end <= ?)
        )
    ";
    
    $stmt = $conn->prepare($request_conflict_query);
    $stmt->bind_param("isssssss", 
        $room_id, 
        $request_date, 
        $time_end, $time_start,
        $time_end, $time_start,
        $time_start, $time_end
    );
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    
    if ($row['conflict_count'] > 0) {
        $stmt->close();
        $conn->rollback();
        echo json_encode(['success' => false, 'message' => 'Another request already exists for this time slot']);
        exit();
    }
    $stmt->close();
    
    // Get room details for notification
    $room_query = "SELECT room_code FROM rooms WHERE room_id = ?";
    $stmt = $conn->prepare($room_query);
    $stmt->bind_param("i", $room_id);
    $stmt->execute();
    $room_result = $stmt->get_result();
    $room_data = $room_result->fetch_assoc();
    $room_code = $room_data['room_code'];
    $stmt->close();
    
    // Get instructor details for notification
    $instructor_query = "SELECT u.name FROM instructors i 
                        JOIN users u ON i.user_id = u.user_id 
                        WHERE i.instructor_id = ?";
    $stmt = $conn->prepare($instructor_query);
    $stmt->bind_param("i", $instructor_id);
    $stmt->execute();
    $instructor_result = $stmt->get_result();
    $instructor_data = $instructor_result->fetch_assoc();
    $instructor_name = $instructor_data['name'];
    $stmt->close();
    
    // Insert room request
    $insert_query = "
        INSERT INTO room_requests 
        (instructor_id, room_id, request_date, time_start, time_end, purpose, status, created_at)
        VALUES (?, ?, ?, ?, ?, ?, 'pending', NOW())
    ";
    
    $stmt = $conn->prepare($insert_query);
    $stmt->bind_param("iissss", 
        $instructor_id, 
        $room_id, 
        $request_date, 
        $time_start, 
        $time_end, 
        $purpose
    );
    
    if (!$stmt->execute()) {
        throw new Exception("Failed to insert room request");
    }
    
    $request_id = $conn->insert_id;
    $stmt->close();
    
    // Format date and time for notification
    $formatted_date = date('F d, Y', strtotime($request_date));
    $formatted_time_start = date('h:i A', strtotime($time_start));
    $formatted_time_end = date('h:i A', strtotime($time_end));
    
    // Create notification title and message
    $notification_title = "New Room Request: " . $room_code;
    $notification_message = $instructor_name . " requested " . $room_code . 
                           " on " . $formatted_date . 
                           " from " . $formatted_time_start . " to " . $formatted_time_end;
    
    // Get all active admin users
    $admin_query = "SELECT user_id FROM users WHERE role_id = 1 AND archived = 0";
    $admin_result = $conn->query($admin_query);
    
    if ($admin_result->num_rows > 0) {
        // Prepare notification insert statement
        $notif_query = "
            INSERT INTO notifications 
            (user_id, type, title, message, reference_id, is_read, created_at)
            VALUES (?, 'room_request', ?, ?, ?, 0, NOW())
        ";
        
        $notif_stmt = $conn->prepare($notif_query);
        
        // Insert notification for each admin
        while ($admin = $admin_result->fetch_assoc()) {
            $notif_stmt->bind_param("issi", 
                $admin['user_id'], 
                $notification_title, 
                $notification_message, 
                $request_id
            );
            
            if (!$notif_stmt->execute()) {
                throw new Exception("Failed to create notification");
            }
        }
        
        $notif_stmt->close();
    }
    
    // Commit transaction
    $conn->commit();
    
    echo json_encode([
        'success' => true, 
        'message' => 'Room request submitted successfully',
        'request_id' => $request_id
    ]);
    
} catch (Exception $e) {
    // Rollback on error
    $conn->rollback();
    echo json_encode([
        'success' => false, 
        'message' => 'Error: ' . $e->getMessage()
    ]);
}

$conn->close();
?>