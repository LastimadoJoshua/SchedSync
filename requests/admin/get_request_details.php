<?php
/**
 * Get Request Details
 * 
 * Returns full request details for the modal view
 * Location: requests/admin/get_request_details.php
 */

session_start();
date_default_timezone_set('Asia/Manila');
header('Content-Type: application/json');

// Check if user is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

include '../../db_connect.php';

// Get request ID
$request_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($request_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid request ID']);
    exit();
}

// Get full request details
$query = "
    SELECT 
        rr.*,
        u.name AS teacher_name,
        u.email AS teacher_email,
        r.room_code,
        rt.room_type_name,
        responder.name AS responder_name
    FROM room_requests rr
    INNER JOIN instructors i ON rr.instructor_id = i.instructor_id
    INNER JOIN users u ON i.user_id = u.user_id
    INNER JOIN rooms r ON rr.room_id = r.room_id
    LEFT JOIN roomtype rt ON r.room_type_id = rt.room_type_id
    LEFT JOIN users responder ON rr.responded_by = responder.user_id
    WHERE rr.request_id = ?
";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $request_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Request not found']);
    exit();
}

$request = $result->fetch_assoc();

// Format dates and times
$formatted_date = date('F d, Y (l)', strtotime($request['request_date']));
$formatted_time = date('h:i A', strtotime($request['time_start'])) . ' - ' . date('h:i A', strtotime($request['time_end']));
$created_at = date('F d, Y h:i A', strtotime($request['created_at']));

// Build status badge HTML
$status_class = "status-" . $request['status'];
$status_text = ucfirst($request['status']);

// Build HTML for modal
$html = '
<div class="request-details">
    <!-- Status Banner -->
    <div class="alert alert-' . ($request['status'] === 'pending' ? 'warning' : ($request['status'] === 'approved' ? 'success' : 'danger')) . ' mb-4">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h6 class="mb-0"><i class="bi bi-info-circle me-2"></i>Request Status</h6>
            </div>
            <span class="status-badge ' . $status_class . '">' . $status_text . '</span>
        </div>
    </div>
    
    <!-- Request Information -->
    <div class="row mb-4">
        <div class="col-md-6">
            <div class="detail-row">
                <div class="detail-label"><i class="bi bi-person me-2"></i>Teacher</div>
                <div class="detail-value">' . htmlspecialchars($request['teacher_name']) . '</div>
                <small class="text-muted">' . htmlspecialchars($request['teacher_email']) . '</small>
            </div>
        </div>
        <div class="col-md-6">
            <div class="detail-row">
                <div class="detail-label"><i class="bi bi-door-open me-2"></i>Room</div>
                <div class="detail-value"><strong>' . htmlspecialchars($request['room_code']) . '</strong></div>
                <small class="text-muted">' . htmlspecialchars($request['room_type_name']) . '</small>
            </div>
        </div>
    </div>
    
    <div class="row mb-4">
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
    
    <div class="detail-row mb-4">
        <div class="detail-label"><i class="bi bi-chat-left-text me-2"></i>Purpose</div>
        <div class="detail-value">' . nl2br(htmlspecialchars($request['purpose'])) . '</div>
    </div>
    
    <div class="detail-row mb-4">
        <div class="detail-label"><i class="bi bi-clock-history me-2"></i>Submitted</div>
        <div class="detail-value">' . $created_at . '</div>
    </div>';

// If already responded, show response details
if ($request['status'] !== 'pending' && $request['responded_at']) {
    $responded_at = date('F d, Y h:i A', strtotime($request['responded_at']));
    
    $html .= '
    <div class="alert alert-light border mb-4">
        <div class="detail-row mb-2">
            <div class="detail-label"><i class="bi bi-person-check me-2"></i>Responded By</div>
            <div class="detail-value">' . htmlspecialchars($request['responder_name']) . '</div>
        </div>
        <div class="detail-row mb-2">
            <div class="detail-label"><i class="bi bi-calendar-check me-2"></i>Response Date</div>
            <div class="detail-value">' . $responded_at . '</div>
        </div>';
    
    if ($request['admin_response']) {
        $html .= '
        <div class="detail-row">
            <div class="detail-label"><i class="bi bi-chat-square-quote me-2"></i>' . 
                ($request['status'] === 'rejected' ? 'Rejection Reason' : 'Admin Notes') . 
            '</div>
            <div class="detail-value">' . nl2br(htmlspecialchars($request['admin_response'])) . '</div>
        </div>';
    }
    
    $html .= '</div>';
}

$html .= '</div>';

// Add action buttons if pending
if ($request['status'] === 'pending') {
    $html .= '
    <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
        <button type="button" class="btn btn-danger" onclick="showRejectForm(' . $request_id . ')">
            <i class="bi bi-x-circle me-1"></i>Reject
        </button>
        <button type="button" class="btn btn-success" onclick="approveRequest(' . $request_id . ')">
            <i class="bi bi-check-circle me-1"></i>Approve
        </button>
    </div>
    
    <!-- Reject Form (hidden by default) -->
    <div id="rejectForm" style="display: none;">
        <div class="modal-body border-top">
            <h6 class="mb-3"><i class="bi bi-exclamation-triangle me-2"></i>Rejection Reason</h6>
            <textarea id="rejectReason" class="form-control" rows="3" 
                      placeholder="Please provide a reason for rejecting this request..." required></textarea>
            <small class="text-muted">This will be sent to the teacher as a notification.</small>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" onclick="hideRejectForm()">Cancel</button>
            <button type="button" class="btn btn-danger" onclick="submitReject(' . $request_id . ')">
                <i class="bi bi-send me-1"></i>Submit Rejection
            </button>
        </div>
    </div>';
} else {
    $html .= '
    <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
    </div>';
}

echo json_encode([
    'success' => true,
    'html' => $html,
    'request' => $request
]);

$stmt->close();
$conn->close();
?>