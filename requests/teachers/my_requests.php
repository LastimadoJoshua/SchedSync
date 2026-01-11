<?php
/**
 * Teacher's Room Requests Page
 * 
 * View all room requests submitted by the teacher
 * Location: requests/teacher/my_requests.php
 */

session_start();
date_default_timezone_set('Asia/Manila');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../../index.php");
    exit();
}

include '../../db_connect.php';

// Get instructor_id for the logged-in user
$user_id = $_SESSION['user_id'];
$instructor_query = "SELECT instructor_id FROM instructors WHERE user_id = $user_id";
$instructor_result = $conn->query($instructor_query);

if (!$instructor_result || $instructor_result->num_rows === 0) {
    die("Error: You are not registered as an instructor.");
}

$instructor_row = $instructor_result->fetch_assoc();
$instructor_id = $instructor_row['instructor_id'];

// Get filter parameter
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';

// Build query based on filter
$where_conditions = ["rr.instructor_id = $instructor_id"];

if ($status_filter !== 'all') {
    $where_conditions[] = "rr.status = '" . $conn->real_escape_string($status_filter) . "'";
}

$where_clause = "WHERE " . implode(" AND ", $where_conditions);

// Get all requests for this instructor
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
        r.room_code,
        rt.room_type_name,
        responder.name AS responder_name
    FROM room_requests rr
    INNER JOIN rooms r ON rr.room_id = r.room_id
    LEFT JOIN roomtype rt ON r.room_type_id = rt.room_type_id
    LEFT JOIN users responder ON rr.responded_by = responder.user_id
    $where_clause
    ORDER BY rr.created_at DESC
";

$result = $conn->query($query);

// Count requests by status
$count_query = "
    SELECT 
        COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_count,
        COUNT(CASE WHEN status = 'approved' THEN 1 END) as approved_count,
        COUNT(CASE WHEN status = 'rejected' THEN 1 END) as rejected_count,
        COUNT(*) as total_count
    FROM room_requests
    WHERE instructor_id = $instructor_id
";
$count_result = $conn->query($count_query);
$counts = $count_result->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Room Requests</title>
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
        
        .filter-tabs {
            display: flex;
            gap: 0.5rem;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
        }
        
        .filter-tabs a {
            text-decoration: none;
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
        
        .empty-state {
            text-align: center;
            padding: 3rem 1rem;
        }
        
        .empty-state i {
            font-size: 4rem;
            color: #ddd;
        }
        
        .card-stats {
            border-radius: 10px;
            padding: 1rem;
            text-align: center;
            border: 2px solid #e9ecef;
        }
        
        .card-stats .number {
            font-size: 2rem;
            font-weight: 700;
        }
        
        .card-stats .label {
            color: #6c757d;
            font-size: 0.9rem;
        }
    </style>
</head>
<body>
    <!-- Header -->
    <?php include '../../menu-header-sidebar/header.php'; ?>
    
    <div class="d-flex">
        <!-- Sidebar -->
        <?php include '../../teacher_components/sidebar.php'; ?>
        
        <!-- Main Content -->
        <div class="flex-grow-1 p-4">
            <div class="container-fluid">
                <!-- Page Header -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h2 class="mb-1">
                            <i class="bi bi-file-earmark-text me-2"></i>My Room Requests
                        </h2>
                        <p class="text-muted mb-0">Track your room request submissions</p>
                    </div>
                    <a href="../teachers/roomoverview.php" class="btn btn-primary">
                        <i class="bi bi-plus-circle me-1"></i>New Request
                    </a>
                </div>
                
                <!-- Statistics Cards -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card-stats bg-light">
                            <div class="number text-primary"><?php echo $counts['total_count']; ?></div>
                            <div class="label">Total Requests</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card-stats" style="background-color: #fff3cd;">
                            <div class="number text-warning"><?php echo $counts['pending_count']; ?></div>
                            <div class="label">Pending</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card-stats" style="background-color: #d1e7dd;">
                            <div class="number text-success"><?php echo $counts['approved_count']; ?></div>
                            <div class="label">Approved</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card-stats" style="background-color: #f8d7da;">
                            <div class="number text-danger"><?php echo $counts['rejected_count']; ?></div>
                            <div class="label">Rejected</div>
                        </div>
                    </div>
                </div>
                
                <!-- Filters -->
                <div class="filter-tabs">
                    <a href="?status=all" 
                       class="btn btn-sm <?php echo $status_filter === 'all' ? 'btn-primary' : 'btn-outline-secondary'; ?>">
                        All (<?php echo $counts['total_count']; ?>)
                    </a>
                    <a href="?status=pending" 
                       class="btn btn-sm <?php echo $status_filter === 'pending' ? 'btn-warning' : 'btn-outline-warning'; ?>">
                        Pending (<?php echo $counts['pending_count']; ?>)
                    </a>
                    <a href="?status=approved" 
                       class="btn btn-sm <?php echo $status_filter === 'approved' ? 'btn-success' : 'btn-outline-success'; ?>">
                        Approved (<?php echo $counts['approved_count']; ?>)
                    </a>
                    <a href="?status=rejected" 
                       class="btn btn-sm <?php echo $status_filter === 'rejected' ? 'btn-danger' : 'btn-outline-danger'; ?>">
                        Rejected (<?php echo $counts['rejected_count']; ?>)
                    </a>
                </div>
                
                <!-- Requests Table -->
                <div class="card">
                    <div class="card-body">
                        <?php if ($result && $result->num_rows > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Request ID</th>
                                        <th>Room</th>
                                        <th>Date & Time</th>
                                        <th>Purpose</th>
                                        <th>Status</th>
                                        <th>Submitted</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($row = $result->fetch_assoc()): ?>
                                    <tr>
                                        <td><strong>#<?php echo $row['request_id']; ?></strong></td>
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
                                                    onclick="viewRequestDetails(<?php echo $row['request_id']; ?>)">
                                                <i class="bi bi-eye me-1"></i>View
                                            </button>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php else: ?>
                        <div class="empty-state">
                            <i class="bi bi-inbox"></i>
                            <h5 class="mt-3 text-muted">No requests found</h5>
                            <p class="text-muted mb-3">
                                <?php 
                                if ($status_filter === 'all') {
                                    echo "You haven't submitted any room requests yet.";
                                } else {
                                    echo "No " . $status_filter . " requests.";
                                }
                                ?>
                            </p>
                            <a href="../teachers/roomoverview.php" class="btn btn-primary">
                                <i class="bi bi-plus-circle me-1"></i>Submit Your First Request
                            </a>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Request Details Modal -->
    <div class="modal fade" id="detailsModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="bi bi-file-text me-2"></i>Request Details
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="modalContent">
                    <div class="text-center py-5">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const BASE_PATH = '/schedsync/requests/teachers/'; // Adjust if needed
        
        function viewRequestDetails(requestId) {
            const modal = new bootstrap.Modal(document.getElementById('detailsModal'));
            const content = document.getElementById('modalContent');
            
            // Show loading
            content.innerHTML = `
                <div class="text-center py-5">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>
            `;
            
            modal.show();
            
            // Fetch details
            fetch(BASE_PATH + 'get_my_request_details.php?id=' + requestId)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        content.innerHTML = data.html;
                    } else {
                        content.innerHTML = `
                            <div class="alert alert-danger">
                                <i class="bi bi-exclamation-triangle me-2"></i>
                                Error: ${data.message}
                            </div>
                        `;
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    content.innerHTML = `
                        <div class="alert alert-danger">
                            <i class="bi bi-exclamation-triangle me-2"></i>
                            Failed to load request details.
                        </div>
                    `;
                });
        }
    </script>
</body>
</html>

<?php $conn->close(); ?>