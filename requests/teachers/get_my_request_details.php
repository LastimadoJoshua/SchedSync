<?php
/**
 * Get Teacher's Request Details
 * 
 * Returns full request details for teacher's own requests
 * Location: requests/teacher/get_my_request_details.php
 */

session_start();
date_default_timezone_set('Asia/Manila');
header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit();
}

include '../../db_connect.php'; 

// Get request ID
$request_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($request_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid request ID']);
    exit();
}

// Get instructor_id
$user_id = $_SESSION['user_id'];
$instructor_query = "SELECT instructor_id FROM instructors WHERE user_id = $user_id";
$instructor_result = $conn->query($instructor_query);

if (!$instructor_result || $instructor_result->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Not registered as instructor']);
    exit();
}

$instructor_row = $instructor_result->fetch_assoc();
$instructor_id = $instructor_row['instructor_id'];

// Get request details (only if it belongs to this instructor)
$query = "
    SELECT 
        rr.*,
        r.room_code,
        rt.room_type_name,
        responder.name AS responder_name
    FROM room_requests rr
    INNER JOIN rooms r ON rr.room_id = r.room_id
    LEFT JOIN roomtype rt ON r.room_type_id = rt.room_type_id
    LEFT JOIN users responder ON rr.responded_by = responder.user_id
    WHERE rr.request_id = ? AND rr.instructor_id = ?
";

$stmt = $conn->prepare($query);
$stmt->bind_param("ii", $request_id, $instructor_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Request not found or access denied']);
    exit();
}

$request = $result->fetch_assoc();

// Format dates and times
$formatted_date = date('F d, Y (l)', strtotime($request['request_date']));
$formatted_time = date('h:i A', strtotime($request['time_start'])) . ' - ' . date('h:i A', strtotime($request['time_end']));
$created_at = date('F d, Y h:i A', strtotime($request['created_at']));

// Build status badge
$status_class = "status-" . $request['status'];
$status_text = ucfirst($request['status']);

// Status icon
$status_icon = match($request['status']) {
    'pending' => 'bi-clock-history',
    'approved' => 'bi-check-circle-fill',
    'rejected' => 'bi-x-circle-fill',
    default => 'bi-info-circle'
};

// Build HTML
$html = '
<div class="request-details">
    <!-- Status Banner -->
    <div class="alert alert-' . ($request['status'] === 'pending' ? 'warning' : ($request['status'] === 'approved' ? 'success' : 'danger')) . ' mb-4">
        <div class="d-flex align-items-center justify-content-between">
            <div>
                <h6 class="mb-0">
                    <i class="bi ' . $status_icon . ' me-2"></i>
                    Status: ' . $status_text . '
                </h6>
                ';

if ($request['status'] === 'pending') {
    $html .= '<small>Your request is awaiting admin review.</small>';
} elseif ($request['status'] === 'approved') {
    $html .= '<small>Your request has been approved! You can use the room at the scheduled time.</small>';
} else {
    $html .= '<small>Your request was not approved. See reason below.</small>';
}

$html .= '
            </div>
            <span class="status-badge ' . $status_class . '">' . $status_text . '</span>
        </div>
    </div>
    
    <!-- Request Information -->
    <div class="row mb-3">
        <div class="col-md-6">
            <div class="detail-row">
                <div class="detail-label"><i class="bi bi-door-open me-2"></i>Room</div>
                <div class="detail-value"><strong>' . htmlspecialchars($request['room_code']) . '</strong></div>
                <small class="text-muted">' . htmlspecialchars($request['room_type_name']) . '</small>
            </div>
        </div>
        <div class="col-md-6">
            <div class="detail-row">
                <div class="detail-label"><i class="bi bi-hash me-2"></i>Request ID</div>
                <div class="detail-value">#' . $request['request_id'] . '</div>
            </div>
        </div>
    </div>
    
    <div class="row mb-3">
        <div class="col-md-6">
            <div class="detail-row">
                <div class="detail-label"><i class="bi bi-calendar-event me-2"></i>Date</div>
                <div class="detail-value">' . $formatted_date . '</div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="detail-row">
                <div class="detail-label"><i class="bi bi-clock me-2"></i>Time</div>
                <div class="detail-value">' . $formatted_time . '</div>
            </div>
        </div>
    </div>
    
    <div class="detail-row mb-3">
        <div class="detail-label"><i class="bi bi-chat-left-text me-2"></i>Purpose</div>
        <div class="detail-value">' . nl2br(htmlspecialchars($request['purpose'])) . '</div>
    </div>
    
    <div class="detail-row mb-3">
        <div class="detail-label"><i class="bi bi-clock-history me-2"></i>Submitted On</div>
        <div class="detail-value">' . $created_at . '</div>
    </div>';

// If responded, show response details
if ($request['status'] !== 'pending' && $request['responded_at']) {
    $responded_at = date('F d, Y h:i A', strtotime($request['responded_at']));
    
    $html .= '
    <div class="alert alert-' . ($request['status'] === 'approved' ? 'success' : 'danger') . ' border">
        <h6 class="mb-3">
            <i class="bi bi-person-check me-2"></i>
            Admin Response
        </h6>
        
        <div class="detail-row mb-2">
            <div class="detail-label">Responded By</div>
            <div class="detail-value">' . htmlspecialchars($request['responder_name']) . '</div>
        </div>
        
        <div class="detail-row mb-2">
            <div class="detail-label">Response Date</div>
            <div class="detail-value">' . $responded_at . '</div>
        </div>';
    
    if ($request['admin_response']) {
        $response_label = $request['status'] === 'rejected' ? 'Reason for Rejection' : 'Admin Notes';
        $html .= '
        <div class="detail-row">
            <div class="detail-label">' . $response_label . '</div>
            <div class="detail-value">' . nl2br(htmlspecialchars($request['admin_response'])) . '</div>
        </div>';
    }
    
    $html .= '</div>';
}

$html .= '</div>';

echo json_encode([
    'success' => true,
    'html' => $html,
    'request' => $request
]);

$stmt->close();
$conn->close();
?>