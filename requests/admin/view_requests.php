<?php
/**
 * Admin Room Requests Page
 * 
 * View all room requests with auto-archive functionality
 * Location: requests/admin/view_requests.php
 */

session_start();
date_default_timezone_set('Asia/Manila');

// Check if user is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../../index.php");
    exit();
}

include '../../db_connect.php';

// Auto-archive old requests based on rules
$current_date = date('Y-m-d');
$current_datetime = date('Y-m-d H:i:s');
$yesterday = date('Y-m-d H:i:s', strtotime('-24 hours'));
$seven_days_ago = date('Y-m-d H:i:s', strtotime('-7 days'));

// Rule 1: Pending requests older than 24 hours → Archive (expired)
$archive_query1 = "
    UPDATE room_requests 
    SET archived = 1 
    WHERE status = 'pending' 
    AND created_at < '$yesterday'
    AND archived = 0
";
$conn->query($archive_query1);

// Rule 2: Approved requests where event date has passed → Archive (completed)
$archive_query2 = "
    UPDATE room_requests 
    SET archived = 1 
    WHERE status = 'approved' 
    AND request_date < '$current_date'
    AND archived = 0
";
$conn->query($archive_query2);

// Rule 3: Rejected requests older than 7 days → Archive (no longer relevant)
$archive_query3 = "
    UPDATE room_requests 
    SET archived = 1 
    WHERE status = 'rejected' 
    AND responded_at < '$seven_days_ago'
    AND archived = 0
";
$conn->query($archive_query3);

// Get filter parameters
$view = isset($_GET['view']) ? $_GET['view'] : 'active';
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';

// Build query based on view and filters
$where_conditions = [];

if ($view === 'archived') {
    $where_conditions[] = "rr.archived = 1";
} else {
    $where_conditions[] = "rr.archived = 0";
}

if ($status_filter !== 'all') {
    $where_conditions[] = "rr.status = '" . $conn->real_escape_string($status_filter) . "'";
}

$where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

// Get all requests
$query = "
    SELECT 
        rr.request_id,
        rr.request_date,
        rr.time_start,
        rr.time_end,
        rr.purpose,
        rr.status,
        rr.admin_response,
        rr.created_at,
        rr.responded_at,
        u.name AS teacher_name,
        r.room_code,
        rt.room_type_name,
        responder.name AS responder_name
    FROM room_requests rr
    INNER JOIN instructors i ON rr.instructor_id = i.instructor_id
    INNER JOIN users u ON i.user_id = u.user_id
    INNER JOIN rooms r ON rr.room_id = r.room_id
    LEFT JOIN roomtype rt ON r.room_type_id = rt.room_type_id
    LEFT JOIN users responder ON rr.responded_by = responder.user_id
    $where_clause
    ORDER BY 
        CASE 
            WHEN rr.status = 'pending' THEN 1
            WHEN rr.status = 'approved' THEN 2
            WHEN rr.status = 'rejected' THEN 3
        END,
        rr.created_at DESC
";

$result = $conn->query($query);

// Count requests by status
$count_query = "
    SELECT 
        COUNT(CASE WHEN status = 'pending' AND archived = 0 THEN 1 END) as pending_count,
        COUNT(CASE WHEN status = 'approved' AND archived = 0 THEN 1 END) as approved_count,
        COUNT(CASE WHEN status = 'rejected' AND archived = 0 THEN 1 END) as rejected_count,
        COUNT(CASE WHEN archived = 1 THEN 1 END) as archived_count,
        COUNT(CASE WHEN archived = 0 THEN 1 END) as active_count
    FROM room_requests
";
$count_result = $conn->query($count_query);
$counts = $count_result->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Room Requests - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
    
    <style>
        .status-badge {
            padding: 0.35rem 0.75rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            display: inline-block;
            min-width: 90px;
            text-align: center;
        }
        
        .status-pending {
            background-color: #ffc107;
            color: #000;
        }
        
        .status-approved {
            background-color: #28a745;
            color: #fff;
        }
        
        .status-rejected {
            background-color: #dc3545;
            color: #fff;
        }
        
        .purpose-preview {
            max-width: 300px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        
        .btn-action {
            padding: 0.25rem 0.75rem;
            font-size: 0.875rem;
            border-radius: 20px;
        }
        
        .nav-tabs .nav-link {
            color: #495057;
            border: none;
            border-bottom: 3px solid transparent;
        }
        
        .nav-tabs .nav-link.active {
            color: #60592cff;
            border-bottom-color: #60592cff;
            font-weight: 600;
        }
        
        .badge-count {
            background-color: #dc3545;
            color: white;
            border-radius: 10px;
            padding: 2px 8px;
            font-size: 0.75rem;
            margin-left: 5px;
        }
        
        .modal-header {
            background-color: #60592cff;
            color: white;
        }
        
        .modal-header .btn-close {
            filter: invert(1);
        }
        
        .detail-row {
            border-bottom: 1px solid #e9ecef;
            padding: 0.75rem 0;
        }
        
        .detail-row:last-child {
            border-bottom: none;
        }
        
        .detail-label {
            font-weight: 600;
            color: #6c757d;
            margin-bottom: 0.25rem;
        }
        
        .detail-value {
            color: #212529;
        }
    </style>
</head>
<body>
    <!-- Header -->
    <?php include '../../menu-header-sidebar/header.php'; ?>
    
    <div class="d-flex">
        <!-- Sidebar -->
        <?php include '../../menu-header-sidebar/adminsidebar1.php'; ?>
        
        <!-- Main Content -->
        <div class="flex-grow-1 p-4">
            <!-- Under Development Alert (Dismissible) -->
<div class="alert alert-warning alert-dismissible fade show m-3" role="alert" style="border-left: 5px solid #ffc107;">
    <h5 class="alert-heading">
        <i class="bi bi-tools me-2"></i>Under Development
    </h5>
    <p class="mb-0">
        <i class="bi bi-info-circle me-1"></i>
        This feature is currently being developed. Some functionality may be incomplete or not working as expected.
    </p>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
            <div class="container-fluid">
                <!-- Page Header -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h2 class="mb-1">
                            <i class="bi bi-inbox me-2"></i>Room Requests
                        </h2>
                        <p class="text-muted mb-0">Manage room requests from instructors</p>
                    </div>
                </div>
                
                <!-- Tabs -->
                <ul class="nav nav-tabs mb-4" role="tablist">
                    <li class="nav-item">
                        <a class="nav-link <?php echo $view === 'active' ? 'active' : ''; ?>" 
                           href="?view=active">
                            Active Requests
                            <?php if ($counts['active_count'] > 0): ?>
                                <span class="badge-count"><?php echo $counts['active_count']; ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $view === 'archived' ? 'active' : ''; ?>" 
                           href="?view=archived">
                            Archived
                            <?php if ($counts['archived_count'] > 0): ?>
                                <span class="badge-count"><?php echo $counts['archived_count']; ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                </ul>
                
                <!-- Filters -->
                <?php if ($view === 'active'): ?>
                <div class="card mb-3">
                    <div class="card-body py-2">
                        <div class="d-flex gap-2 align-items-center">
                            <span class="text-muted small">Filter by status:</span>
                            <a href="?view=active&status=all" 
                               class="btn btn-sm <?php echo $status_filter === 'all' ? 'btn-primary' : 'btn-outline-secondary'; ?>">
                                All (<?php echo $counts['active_count']; ?>)
                            </a>
                            <a href="?view=active&status=pending" 
                               class="btn btn-sm <?php echo $status_filter === 'pending' ? 'btn-warning' : 'btn-outline-warning'; ?>">
                                Pending (<?php echo $counts['pending_count']; ?>)
                            </a>
                            <a href="?view=active&status=approved" 
                               class="btn btn-sm <?php echo $status_filter === 'approved' ? 'btn-success' : 'btn-outline-success'; ?>">
                                Approved (<?php echo $counts['approved_count']; ?>)
                            </a>
                            <a href="?view=active&status=rejected" 
                               class="btn btn-sm <?php echo $status_filter === 'rejected' ? 'btn-danger' : 'btn-outline-danger'; ?>">
                                Rejected (<?php echo $counts['rejected_count']; ?>)
                            </a>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Requests Table -->
                <div class="card">
                    <div class="card-body">
                        <?php if ($result && $result->num_rows > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Teacher</th>
                                        <th>Room</th>
                                        <th>Date & Time</th>
                                        <th>Purpose</th>
                                        <th>Status</th>
                                        <th>Created</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($row = $result->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo $row['request_id']; ?></td>
                                        <td><?php echo htmlspecialchars($row['teacher_name']); ?></td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($row['room_code']); ?></strong>
                                            <br><small class="text-muted"><?php echo htmlspecialchars($row['room_type_name']); ?></small>
                                        </td>
                                        <td>
                                            <strong><?php echo date('M d, Y', strtotime($row['request_date'])); ?></strong>
                                            <br><small><?php echo date('h:i A', strtotime($row['time_start'])) . ' - ' . date('h:i A', strtotime($row['time_end'])); ?></small>
                                        </td>
                                        <td>
                                            <div class="purpose-preview" title="<?php echo htmlspecialchars($row['purpose']); ?>">
                                                <?php echo htmlspecialchars(substr($row['purpose'], 0, 50)); ?>
                                                <?php if (strlen($row['purpose']) > 50) echo '...'; ?>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="status-badge status-<?php echo $row['status']; ?>">
                                                <?php echo ucfirst($row['status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <small><?php echo date('M d, h:i A', strtotime($row['created_at'])); ?></small>
                                        </td>
                                        <td>
                                            <button class="btn btn-sm btn-primary btn-action" 
                                                    onclick="viewRequest(<?php echo $row['request_id']; ?>)">
                                                <i class="bi bi-eye me-1"></i>View
                                            </button>
                                            <?php if ($view === 'active' && $row['status'] !== 'pending'): ?>
                                            <button class="btn btn-sm btn-secondary btn-action" 
                                                    onclick="archiveRequest(<?php echo $row['request_id']; ?>)">
                                                <i class="bi bi-archive me-1"></i>Archive
                                            </button>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php else: ?>
                        <div class="text-center py-5">
                            <i class="bi bi-inbox" style="font-size: 4rem; color: #ddd;"></i>
                            <h5 class="mt-3 text-muted">No requests found</h5>
                            <p class="text-muted">
                                <?php echo $view === 'archived' ? 'No archived requests yet' : 'All requests are up to date'; ?>
                            </p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Request Details Modal (will be populated via AJAX) -->
    <div class="modal fade" id="requestModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="bi bi-file-text me-2"></i>Request Details
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="requestDetails">
                    <div class="text-center py-5">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Base path for AJAX requests
        const BASE_PATH = '<?php echo $base ?? "/schedsync"; ?>/requests/admin/';
        
        function viewRequest(requestId) {
            const modal = new bootstrap.Modal(document.getElementById('requestModal'));
            const detailsDiv = document.getElementById('requestDetails');
            
            // Show loading
            detailsDiv.innerHTML = `
                <div class="text-center py-5">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>
            `;
            
            modal.show();
            
            // Fetch request details
            fetch(BASE_PATH + 'get_request_details.php?id=' + requestId)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        detailsDiv.innerHTML = data.html;
                    } else {
                        detailsDiv.innerHTML = `
                            <div class="alert alert-danger">
                                <i class="bi bi-exclamation-triangle me-2"></i>
                                Error loading request details: ${data.message}
                            </div>
                        `;
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    detailsDiv.innerHTML = `
                        <div class="alert alert-danger">
                            <i class="bi bi-exclamation-triangle me-2"></i>
                            Failed to load request details.
                        </div>
                    `;
                });
        }
        
        function archiveRequest(requestId) {
            if (!confirm('Archive this request? It will be moved to the archived section.')) {
                return;
            }
            
            fetch(BASE_PATH + 'archive_request.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'request_id=' + requestId
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Request archived successfully');
                    location.reload();
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Failed to archive request');
            });
        }
        
        function approveRequest(requestId) {
            if (!confirm('Approve this room request?')) {
                return;
            }
            
            // Show loading state
            const detailsDiv = document.getElementById('requestDetails');
            const originalContent = detailsDiv.innerHTML;
            detailsDiv.innerHTML = `
                <div class="text-center py-5">
                    <div class="spinner-border text-success" role="status"></div>
                    <p class="mt-2">Approving request...</p>
                </div>
            `;
            
            fetch(BASE_PATH + 'handle_request_response.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `request_id=${requestId}&action=approve&admin_response=`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    detailsDiv.innerHTML = `
                        <div class="alert alert-success text-center py-4">
                            <i class="bi bi-check-circle" style="font-size: 3rem;"></i>
                            <h5 class="mt-3">Request Approved!</h5>
                            <p>The teacher has been notified.</p>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-success" onclick="location.reload()">OK</button>
                        </div>
                    `;
                } else {
                    alert('Error: ' + data.message);
                    detailsDiv.innerHTML = originalContent;
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Failed to approve request');
                detailsDiv.innerHTML = originalContent;
            });
        }
        
        function showRejectForm(requestId) {
            // Hide the main modal body and footer
            document.querySelector('#requestDetails .request-details').style.display = 'none';
            document.querySelector('#requestDetails .modal-footer').style.display = 'none';
            
            // Show reject form
            document.getElementById('rejectForm').style.display = 'block';
        }
        
        function hideRejectForm() {
            // Show the main modal body and footer
            document.querySelector('#requestDetails .request-details').style.display = 'block';
            document.querySelector('#requestDetails .modal-footer').style.display = 'flex';
            
            // Hide reject form
            document.getElementById('rejectForm').style.display = 'none';
            document.getElementById('rejectReason').value = '';
        }
        
        function submitReject(requestId) {
            const reason = document.getElementById('rejectReason').value.trim();
            
            if (reason.length < 10) {
                alert('Please provide a detailed reason (at least 10 characters)');
                return;
            }
            
            if (!confirm('Reject this request? The teacher will be notified with your reason.')) {
                return;
            }
            
            // Show loading state
            const detailsDiv = document.getElementById('requestDetails');
            detailsDiv.innerHTML = `
                <div class="text-center py-5">
                    <div class="spinner-border text-danger" role="status"></div>
                    <p class="mt-2">Rejecting request...</p>
                </div>
            `;
            
            fetch(BASE_PATH + 'handle_request_response.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `request_id=${requestId}&action=reject&admin_response=${encodeURIComponent(reason)}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    detailsDiv.innerHTML = `
                        <div class="alert alert-danger text-center py-4">
                            <i class="bi bi-x-circle" style="font-size: 3rem;"></i>
                            <h5 class="mt-3">Request Rejected</h5>
                            <p>The teacher has been notified with your reason.</p>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" onclick="location.reload()">OK</button>
                        </div>
                    `;
                } else {
                    alert('Error: ' + data.message);
                    location.reload();
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Failed to reject request');
                location.reload();
            });
        }
    </script>
</body>
</html>

<?php $conn->close(); ?>