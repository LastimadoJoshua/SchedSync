<?php
/**
 * Handle Request Response (Approve/Reject)
 * 
 * Processes admin's decision on room requests
 * Location: requests/admin/handle_request_response.php
 */

// Start output buffering to prevent any accidental output
ob_start();

session_start();
date_default_timezone_set('Asia/Manila');

// Error handling - log errors, don't display them
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// Check if user is admin BEFORE any output
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    ob_end_clean();
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

include '../../db_connect.php';

// Get POST parameters
$request_id = isset($_POST['request_id']) ? intval($_POST['request_id']) : 0;
$action = isset($_POST['action']) ? $_POST['action'] : '';
$admin_response = isset($_POST['admin_response']) ? trim($_POST['admin_response']) : '';

// Validate inputs
if ($request_id <= 0) {
    ob_end_clean();
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Invalid request ID']);
    exit();
}

if (!in_array($action, ['approve', 'reject'])) {
    ob_end_clean();
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Invalid action']);
    exit();
}

if ($action === 'reject' && empty($admin_response)) {
    ob_end_clean();
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Rejection reason is required']);
    exit();
}

// Start transaction
$conn->begin_transaction();

try {
    // Get request details
    $query = "
        SELECT 
            rr.instructor_id,
            rr.room_id,
            rr.request_date,
            rr.time_start,
            rr.time_end,
            rr.status,
            u.name AS teacher_name,
            r.room_code
        FROM room_requests rr
        INNER JOIN instructors i ON rr.instructor_id = i.instructor_id
        INNER JOIN users u ON i.user_id = u.user_id
        INNER JOIN rooms r ON rr.room_id = r.room_id
        WHERE rr.request_id = ?
    ";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $request_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        throw new Exception("Request not found");
    }
    
    $request = $result->fetch_assoc();
    $stmt->close();
    
    // Check if already responded
    if ($request['status'] !== 'pending') {
        throw new Exception("Request has already been " . $request['status']);
    }
    
    // If approving, update room status to 'occupied' temporarily
    if ($action === 'approve') {
        // Update room status to occupied
        $room_update = "UPDATE rooms SET status = 'occupied' WHERE room_id = ?";
        $stmt = $conn->prepare($room_update);
        $stmt->bind_param("i", $request['room_id']);
        if (!$stmt->execute()) {
            throw new Exception("Failed to update room status");
        }
        $stmt->close();
    }
    
    // Update request status
    $new_status = $action === 'approve' ? 'approved' : 'rejected';
    $update_query = "
        UPDATE room_requests 
        SET status = ?,
            admin_response = ?,
            responded_by = ?,
            responded_at = NOW()
        WHERE request_id = ?
    ";
    
    $stmt = $conn->prepare($update_query);
    $stmt->bind_param("ssii", $new_status, $admin_response, $_SESSION['user_id'], $request_id);
    
    if (!$stmt->execute()) {
        throw new Exception("Failed to update request status");
    }
    $stmt->close();
    
    // Get teacher's user_id for notification
    $teacher_query = "SELECT user_id FROM instructors WHERE instructor_id = ?";
    $stmt = $conn->prepare($teacher_query);
    $stmt->bind_param("i", $request['instructor_id']);
    $stmt->execute();
    $teacher_result = $stmt->get_result();
    $teacher_data = $teacher_result->fetch_assoc();
    $teacher_user_id = $teacher_data['user_id'];
    $stmt->close();
    
    // Create notification for teacher
    $formatted_date = date('F d, Y', strtotime($request['request_date']));
    $formatted_time = date('h:i A', strtotime($request['time_start'])) . ' - ' . 
                     date('h:i A', strtotime($request['time_end']));
    
    if ($action === 'approve') {
        $notif_title = "Request Approved: " . $request['room_code'];
        $notif_message = "Your request for " . $request['room_code'] . 
                        " on " . $formatted_date . 
                        " from " . $formatted_time . " has been approved!";
        $notif_type = 'request_approved';
    } else {
        $notif_title = "Request Rejected: " . $request['room_code'];
        $notif_message = "Your request for " . $request['room_code'] . 
                        " on " . $formatted_date . 
                        " from " . $formatted_time . " has been rejected. Reason: " . $admin_response;
        $notif_type = 'request_rejected';
    }
    
    $notif_query = "
        INSERT INTO notifications 
        (user_id, type, title, message, reference_id, is_read, created_at)
        VALUES (?, ?, ?, ?, ?, 0, NOW())
    ";
    
    $stmt = $conn->prepare($notif_query);
    $stmt->bind_param("isssi", $teacher_user_id, $notif_type, $notif_title, $notif_message, $request_id);
    
    if (!$stmt->execute()) {
        throw new Exception("Failed to create notification");
    }
    $stmt->close();
    
    // Commit transaction
    $conn->commit();
    
    // Clear output buffer and send JSON response
    ob_end_clean();
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'message' => 'Request ' . $new_status . ' successfully',
        'status' => $new_status
    ]);
    
} catch (Exception $e) {
    // Rollback on error
    $conn->rollback();
    
    // Log error
    error_log("Request Response Error: " . $e->getMessage());
    
    // Clear output buffer and send error response
    ob_end_clean();
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}

$conn->close();
?>