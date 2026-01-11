<?php
    session_start();
    if (!isset($_SESSION['user_id'])) {
        header("Location: ../index.php"); 
        exit(); 
    }
    include '../db_connect.php';

    // Function to fetch room types
    function getRoomTypes($conn) {
        $types = [];
        $result = $conn->query("SELECT room_type_id, room_type_name FROM roomtype WHERE visibility='Active' ORDER BY room_type_name");
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $types[] = $row;
            }
        }
        return $types;
    }
    $roomTypes = getRoomTypes($conn);

    // --- Handle Form Submissions ---

    // Handle Add Room (POST)
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_room'])) {
        $room_code = trim($_POST['room_code']);
        $room_type_id = intval($_POST['room_type_id']);

        if ($room_code !== "" && $room_type_id > 0) {
            $stmt = $conn->prepare("INSERT INTO rooms (room_code, room_type_id, status) VALUES (?, ?, 'available')");
            $stmt->bind_param("si", $room_code, $room_type_id);
            if ($stmt->execute()) {
                $_SESSION['status_msg'] = 'success';
                $_SESSION['message'] = "Room **{$room_code}** added successfully.";
            } else {
                $_SESSION['status_msg'] = 'danger';
                $_SESSION['message'] = "Error adding room: " . $stmt->error;
            }
        } else {
            $_SESSION['status_msg'] = 'danger';
            $_SESSION['message'] = "Please provide all required fields.";
        }
        header("Location: rooms.php");
        exit();
    }

    // Handle Edit Room (POST)
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_room'])) {
        $room_id = intval($_POST['room_id']);
        $room_code = trim($_POST['room_code']);
        $room_type_id = intval($_POST['room_type_id']);
        $status = $_POST['status'];

        if ($room_code !== "" && $room_type_id > 0 && $status !== "") {
            $stmt = $conn->prepare("UPDATE rooms SET room_code=?, room_type_id=?, status=? WHERE room_id=?");
            $stmt->bind_param("sisi", $room_code, $room_type_id, $status, $room_id);
            if ($stmt->execute()) {
                $_SESSION['status_msg'] = 'success';
                $_SESSION['message'] = "Room **{$room_code}** updated successfully.";
            } else {
                $_SESSION['status_msg'] = 'danger';
                $_SESSION['message'] = "Error updating room: " . $stmt->error;
            }
        } else {
            $_SESSION['status_msg'] = 'danger';
            $_SESSION['message'] = "Please provide all required fields.";
        }
        header("Location: rooms.php");
        exit();
    }

    // Handle Maintenance Toggle
    if (isset($_GET['maintenance_id'])) {
        $room_id = intval($_GET['maintenance_id']);
        $room_code_res = $conn->query("SELECT room_code FROM rooms WHERE room_id=$room_id")->fetch_assoc();
        $room_code = $room_code_res['room_code'] ?? 'Unknown Room';

        $result = $conn->query("UPDATE rooms SET status='maintenance' WHERE room_id=$room_id");
        
        if ($result) {
            $_SESSION['status_msg'] = 'warning';
            $_SESSION['message'] = "Room **{$room_code}** set to **Maintenance** mode.";
        } else {
            $_SESSION['status_msg'] = 'danger';
            $_SESSION['message'] = "Error setting room to Maintenance.";
        }
        header("Location: rooms.php");
        exit();
    }

    // --- Data Fetching with JOIN to get room type details ---
    $roomsData = [];
    $sql = "SELECT r.room_id, r.room_code, r.room_type_id, r.status, 
                t.room_type_name, t.description as room_type_description
            FROM rooms r
            LEFT JOIN roomtype t ON r.room_type_id = t.room_type_id
            ORDER BY r.room_code";
    $result = $conn->query($sql);

    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $roomsData[] = $row;
        }
}

// Calculate statistics
$totalRooms = count($roomsData);
$availableRooms = count(array_filter($roomsData, fn($r) => $r['status'] === 'available'));
$occupiedRooms = count(array_filter($roomsData, fn($r) => $r['status'] === 'occupied'));
$maintenanceRooms = count(array_filter($roomsData, fn($r) => $r['status'] === 'maintenance'));

$rooms_json = json_encode($roomsData);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Room Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
    <style>  
        :root {
            --primary-green: #09573dff;
            --dark-green: #059669;
            --light-green: #d1fae5;
            --success-green: #22c55e;
            --dark-color: #1f2937;
            --light-bg: #f9fafb;
            --border-color: #e5e7eb;
            --warning-color: #f59e0b;
            --danger-color: #ef4444;
        }

        body {
            background-color: var(--light-bg);
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            margin-top: 20px;
            margin-left:10px;
        }

         .page-header {
            background: linear-gradient(135deg, var(--primary-green) 0%, var(--success-green) 100%);
            color: white;
            padding: 2rem 0;
            margin-bottom: 2rem;
            border-radius: 0 0 1rem 1rem;
            box-shadow: 0 4px 6px -1px rgba(16, 185, 129, 0.2);
        }

        .page-header h2 {
            font-weight: 700;
            margin-bottom: 0.5rem;
        }

        .page-header p {
            opacity: 0.9;
            margin-bottom: 0;
        } 

        /* ================== HEADER STYLE ================== */
        .date-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem;
            background: #fff;
            border-radius: 0.5rem;
            flex-wrap: wrap;
            position: relative;
            margin-top: 20px;
            margin-left: 10px;
        }
        
        .date-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, var(--primary-green), var(--dark-green), #f97c7cff);
            border-radius: 16px 16px 0 0;
        }

        .date-container h2 {
            font-size: 1.25rem;
            font-weight: 600;
            margin-bottom: 0.3rem;
        }

        .date-container p {
            font-size: 0.9rem;
            color: #6c757d;
        }
    
        /* ======================== */

        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            border-radius: 0.75rem;
            padding: 1.5rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            border-left: 4px solid var(--primary-green);
            transition: transform 0.2s, box-shadow 0.2s;
        }

        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 6px rgba(16, 185, 129, 0.2);
        }

        .stat-card.total { border-left-color: var(--primary-green); }
        .stat-card.available { border-left-color: var(--success-green); }
        .stat-card.occupied { border-left-color: var(--danger-color); }
        .stat-card.maintenance { border-left-color: var(--warning-color); }

        .stat-card .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 0.5rem;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin-bottom: 0.75rem;
        }

        .stat-card.total .stat-icon {
            background: rgba(16, 185, 129, 0.1);
            color: var(--primary-green);
        }

        .stat-card.available .stat-icon {
            background: rgba(34, 197, 94, 0.1);
            color: var(--success-green);
        }

        .stat-card.occupied .stat-icon {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger-color);
        }

        .stat-card.maintenance .stat-icon {
            background: rgba(245, 158, 11, 0.1);
            color: var(--warning-color);
        }

        .stat-card .stat-value {
            font-size: 2rem;
            font-weight: 700;
            color: var(--dark-color);
            line-height: 1;
            margin-bottom: 0.25rem;
        }

        .stat-card .stat-label {
            color: #6b7280;
            font-size: 0.875rem;
            font-weight: 500;
        }

        .main-card {
            background: white;
            border-radius: 1rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }

        .card-header-custom {
            background: linear-gradient(135deg, #f9fafb 0%, #f3f4f6 100%);
            padding: 1.5rem;
            border-bottom: 1px solid var(--border-color);
        }

        .card-header-custom h4 {
            margin: 0;
            font-weight: 600;
            color: var(--dark-color);
        }

        .search-bar {
            padding: 1.5rem;
            background: white;
            border-bottom: 1px solid var(--border-color);
        }

        .search-box {
            position: relative;
        }

        .search-box input {
            padding-left: 2.5rem;
            border-radius: 0.5rem;
            border: 1px solid var(--border-color);
            transition: all 0.2s;
        }

        .search-box input:focus {
            border-color: var(--primary-green);
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.1);
        }

        .search-box i {
            position: absolute;
            left: 0.875rem;
            top: 50%;
            transform: translateY(-50%);
            color: #9ca3af;
        }

        .table-custom {
            margin: 0;
        }

        .table-custom thead {
            background: var(--light-green);
            border-bottom: 2px solid var(--primary-green);
        }

        .table-custom thead th {
            font-weight: 600;
            color: var(--dark-green);
            text-transform: uppercase;
            font-size: 0.75rem;
            letter-spacing: 0.05em;
            padding: 1rem;
            border: none;
        }

        .table-custom tbody tr {
            border-bottom: 1px solid var(--border-color);
            transition: background-color 0.2s;
        }

        .table-custom tbody tr:hover {
            background-color: #f0fdf4;
        }

        .table-custom tbody td {
            padding: 1rem;
            vertical-align: middle;
        }

        .room-code {
            font-weight: 600;
            color: var(--dark-color);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .room-code i {
            color: var(--primary-green);
        }

        .room-type-info {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
        }

        .room-type-name {
            font-weight: 600;
            color: var(--dark-color);
        }

        .room-type-description {
            color: #6b7280;
            font-size: 0.875rem;
            max-width: 300px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.375rem;
            padding: 0.375rem 0.75rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.025em;
        }

        .status-badge i {
            font-size: 0.625rem;
        }

        .status-available {
            background: rgba(34, 197, 94, 0.1);
            color: #15803d;
        }

        .status-occupied {
            background: rgba(239, 68, 68, 0.1);
            color: #b91c1c;
        }

        .status-maintenance {
            background: rgba(245, 158, 11, 0.1);
            color: #b45309;
        }

        .action-buttons {
            display: flex;
            gap: 0.5rem;
        }

        .btn-action {
            padding: 0.5rem 0.75rem;
            border-radius: 0.5rem;
            border: none;
            cursor: pointer;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 0.375rem;
            font-size: 0.875rem;
            font-weight: 500;
            text-decoration: none;
        }

        .btn-action:hover {
            transform: translateY(-1px);
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .btn-edit {
            background: rgba(16, 185, 129, 0.1);
            color: var(--yellow);
        }

        .btn-edit:hover {
            background: rgba(16, 185, 129, 0.2);
            color: var(--yellow);
        }

        .btn-maintenance {
            background: rgba(245, 11, 11, 0.1);
            color: #d90606ff;
        }

        .btn-maintenance:hover {
            background: rgba(245, 158, 11, 0.2);
            color: #d90606ff;
        }

        .btn-primary {
            background: var(--primary-green) !important;
            border: none;
        }

        .btn-primary:hover {
            background: var(--dark-green) !important;
            transform: translateY(-1px);
        }

        .btn-success {
            background: var(--success-green) !important;
            border: none;
        }

        .btn-success:hover {
            background: var(--dark-green) !important;
        }

        .modal-header.bg-success {
            background: linear-gradient(135deg, var(--success-green) 0%, var(--primary-green) 100%) !important;
        }

        .modal-header.bg-warning {
            background: linear-gradient(135deg, var(--primary-green) 0%, var(--success-green) 100%) !important;
            color: white !important;
        }

        .modal-header.bg-warning .btn-close {
            filter: brightness(0) invert(1);
        }

        .sortable-header {
            cursor: pointer;
            user-select: none;
            transition: color 0.2s;
            text-decoration: none;
            color: var(--dark-green);
            display: inline-flex;
            align-items: center;
            gap: 0.375rem;
        }

        .sortable-header:hover {
            color: var(--primary-green);
        }

        .sort-icon {
            opacity: 0.5;
            transition: opacity 0.2s;
            font-size: 0.875rem;
        }

        .sortable-header:hover .sort-icon {
            opacity: 1;
        }

        .alert {
            border-radius: 0.75rem;
            border: none;
            padding: 1rem 1.25rem;
        }

        .empty-state {
            text-align: center;
            padding: 3rem 1rem;
        }

        .empty-state i {
            font-size: 4rem;
            color: #d1d5db;
            margin-bottom: 1rem;
        }

        .empty-state h5 {
            color: var(--dark-color);
            margin-bottom: 0.5rem;
        }

        .empty-state p {
            color: #6b7280;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--primary-green);
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.1);
        }
        .btn-schedule {
    background: rgba(59, 130, 246, 0.1);
    color: #1e40af;
}

.btn-schedule:hover {
    background: rgba(59, 130, 246, 0.2);
    color: #1e3a8a;
}
          /* ======================== EDIT MODAL (YELLOW THEME) ======================== */
#editSectionModal .modal-content {
    background-color: #ffff; /* Soft yellow background */
    color: #000;
}

#editSectionModal .modal-header {
    background-color: #ffe066; /* Yellow header */
    color: #000;
    font-weight: 600;
}

#editSectionModal .modal-footer {
    background-color: #ffff; /* Light yellow footer */
}

/* Edit Modal Save Button (Yellow) */
#editSectionModal .btn-primary {
    background-color: #ffcc00 !important; /* Bright yellow */
    border-color: #ffcc00 !important;
    color: #000 !important;
    font-weight: 600;
}

/* Hover effect */
#editSectionModal .btn-primary:hover {
    background-color: #e6b800 !important; /* Darker yellow */
    border-color: #e6b800 !important;
}

/* Edit Action Button on Table (Yellow icon + hover) */
.btn-edit {
    background: rgba(253, 224, 71, 0.15); /* Soft yellow tint */
    color: #b45309; /* Warm dark yellow text/icon */
}

.btn-edit:hover {
    background: rgba(234, 179, 8, 0.25);
    color: #92400e;
}
/* Edit Modal */
#editModal .modal-content {
    background-color: #ffff; /* Soft yellow background */
    color: #000;
}

#editModal .modal-header {
    background-color: #ffe066; /* Yellow header */
    color: #000;
    font-weight: 600;
}

#editModal .modal-footer {
    background-color: #ffff; /* Light yellow footer */
}

/* Edit Modal Save Button */
#editModal .btn-primary {
    background-color: #ffcc00 !important;
    border-color: #ffcc00 !important;
    color: #000 !important;
    font-weight: 600;
}

#editModal .btn-primary:hover {
    background-color: #e6b800 !important;
    border-color: #e6b800 !important;
}


    </style>
</head>
<body>

    <?php include '../menu-header-sidebar/header.php'; ?> 

    <div class="d-flex">
        <?php include '../menu-header-sidebar/adminsidebar1.php'; ?> 

        <div class="flex-grow-1">

            <!-- HEADER CONTAINER -->
            <div id="formContainer" class="p-1 border bg-white rounded mb-4">
                <div class="date-container d-flex justify-content-between align-items-center p-3 shadow-sm rounded">
                    <!-- Left Side -->
                    <div class="date-left">
                        <h2 class="h5 d-flex align-items-center mb-1">
                            <i class="bi bi-calendar3 me-2"></i>Room Management
                        </h2>
                        <p id="todayDate" class="mb-2 text-muted">Manage all rooms in your facility</p>
                    </div>
                    <!-- EXPORT BUTTON -->
                    <div>
                        <div class="date-right text-end">
                            <button class="btn btn-light" data-bs-toggle="modal" data-bs-target="#addModal">
                                <i class="bi bi-plus-circle me-2"></i>Add Room
                            </button>
                        </div>
                    </div>             
                </div>
            </div>

            <!-- Page Header -->
            <!-- <div class="page-header">
                <div class="container-fluid px-4">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h2><i class="bi bi-door-closed me-2"></i>Room Management</h2>
                            <p>Manage all rooms in your facility</p>
                        </div>
                        <button class="btn btn-light" data-bs-toggle="modal" data-bs-target="#addModal">
                            <i class="bi bi-plus-circle me-2"></i>Add Room
                        </button>
                    </div>
                </div>
            </div> -->

            <div class="container-fluid px-4">
                <!-- Flash Alert -->
                <?php if (isset($_SESSION['status_msg'])): ?>
                    <div class="alert alert-<?php echo htmlspecialchars($_SESSION['status_msg']); ?> alert-dismissible fade show" role="alert">
                        <?php echo nl2br(htmlspecialchars($_SESSION['message'])); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                    <?php 
                    unset($_SESSION['status_msg']);
                    unset($_SESSION['message']);
                    ?>
                <?php endif; ?>

                <!-- Stats Cards -->
                <div class="stats-container">
                    <div class="stat-card total">
                        <div class="stat-icon">
                            <i class="bi bi-door-closed-fill"></i>
                        </div>
                        <div class="stat-value"><?= $totalRooms ?></div>
                        <div class="stat-label">Total Rooms</div>
                    </div>
                    <div class="stat-card available">
                        <div class="stat-icon">
                            <i class="bi bi-check-circle-fill"></i>
                        </div>
                        <div class="stat-value"><?= $availableRooms ?></div>
                        <div class="stat-label">Available</div>
                    </div>
                    <div class="stat-card occupied">
                        <div class="stat-icon">
                            <i class="bi bi-person-fill"></i>
                        </div>
                        <div class="stat-value"><?= $occupiedRooms ?></div>
                        <div class="stat-label">Occupied</div>
                    </div>
                    <div class="stat-card maintenance">
                        <div class="stat-icon">
                            <i class="bi bi-tools"></i>
                        </div>
                        <div class="stat-value"><?= $maintenanceRooms ?></div>
                        <div class="stat-label">Maintenance</div>
                    </div>
                </div>

                <!-- Main Card -->
                <div class="main-card">
                    <div class="card-header-custom">
                        <h4><i class="bi bi-list-ul me-2"></i>All Rooms</h4>
                    </div>

                    <!-- Search Bar -->
                    <div class="search-bar">
                        <div class="search-box">
                            <i class="bi bi-search"></i>
                            <input type="text" id="searchInput" class="form-control" placeholder="Search by room code, type, or description...">
                        </div>
                    </div>

                    <!-- Table -->
                    <div class="table-responsive">
                        <table class="table table-custom">
                            <thead>
                                <tr>
                                    <th>
                                        <span class="sortable-header" onclick="sortTable(0)">
                                            Room Code
                                            <i class="bi bi-arrow-down-up sort-icon" id="arrow-0"></i>
                                        </span>
                                    </th>
                                    <th>
                                        <span class="sortable-header" onclick="sortTable(1)">
                                            Room Type & Description
                                            <i class="bi bi-arrow-down-up sort-icon" id="arrow-1"></i>
                                        </span>
                                    </th>
                                    <th>
                                        <span class="sortable-header" onclick="sortTable(2)">
                                            Status
                                            <i class="bi bi-arrow-down-up sort-icon" id="arrow-2"></i>
                                        </span>
                                    </th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="roomTable">
                                <?php if (!empty($roomsData)): ?>
                                    <?php foreach ($roomsData as $room): ?>
                                    <tr>
                                        <td>
                                            <div class="room-code">
                                                <i class="bi bi-door-closed"></i>
                                                <?= htmlspecialchars($room['room_code']); ?>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="room-type-info">
                                                <span class="room-type-name"><?= htmlspecialchars($room['room_type_name']); ?></span>
                                                <span class="room-type-description" title="<?= htmlspecialchars($room['room_type_description'] ?? ''); ?>">
                                                    <?= htmlspecialchars($room['room_type_description'] ?? 'No description'); ?>
                                                </span>
                                            </div>
                                        </td>
                                        <td>
                                            <?php 
                                                $status = strtolower($room['status']);
                                                $statusClass = 'status-available';
                                                $statusIcon = 'check-circle-fill';
                                                if ($status === 'occupied') { 
                                                    $statusClass = 'status-occupied'; 
                                                    $statusIcon = 'person-fill';
                                                }
                                                if ($status === 'maintenance') { 
                                                    $statusClass = 'status-maintenance'; 
                                                    $statusIcon = 'tools';
                                                }
                                            ?>
                                            <span class="status-badge <?= $statusClass ?>">
                                                <i class="bi bi-<?= $statusIcon ?>"></i>
                                                <?= ucfirst($room['status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                           <div class="action-buttons">
    <button class="btn-action btn-edit editBtn" 
       data-bs-toggle="modal" 
       data-bs-target="#editModal"
       data-id="<?= $room['room_id']; ?>" 
       data-code="<?= htmlspecialchars($room['room_code']); ?>" 
       data-type="<?= $room['room_type_id']; ?>" 
       data-status="<?= $room['status']; ?>"
       title="Edit Room">
        <i class="bi bi-pencil-square"></i> Edit
    </button>

    <button class="btn-action btn-schedule" 
       onclick="openRoomScheduleModal(<?= $room['room_id']; ?>, '<?= htmlspecialchars($room['room_code']); ?>')"
       title="View Schedule">
        <i class="bi bi-calendar-week"></i> Schedule
    </button>

    <a href="rooms.php?maintenance_id=<?= $room['room_id']; ?>" 
       class="btn-action btn-maintenance" 
       onclick="return confirm('⚠️ WARNING: Are you sure you want to set room <?= htmlspecialchars($room['room_code']); ?> to MAINTENANCE mode?')">
        <i class="bi bi-tools"></i> Maintenance
    </a>
</div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4">
                                            <div class="empty-state">
                                                <i class="bi bi-inbox"></i>
                                                <h5>No Rooms Found</h5>
                                                <p>Start by adding your first room</p>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

<!-- Add Modal -->
<div class="modal fade" id="addModal" tabindex="-1" aria-labelledby="addModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title" id="addModalLabel"><i class="bi bi-plus-circle me-2"></i>Add New Room</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="post" id="addRoomForm">
                <div class="modal-body">
                    <input type="hidden" name="add_room" value="1">
                    <div class="mb-3">
                        <label for="addRoomCode" class="form-label">Room Code</label>
                        <input type="text" name="room_code" id="addRoomCode" class="form-control" placeholder="e.g., R101" required>
                    </div>
                    <div class="mb-3">
                        <label for="addRoomType" class="form-label">Room Type</label>
                        <select name="room_type_id" id="addRoomType" class="form-select" required>
                            <option value="" disabled selected>-- Select Room Type --</option>
                            <?php foreach ($roomTypes as $t): ?>
                                <option value="<?= $t['room_type_id']; ?>"><?= htmlspecialchars($t['room_type_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">Save Room</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Modal -->
<div class="modal fade" id="editModal" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-yellow text-white">
                <h5 class="modal-title" id="editModalLabel"><i class="bi bi-pencil-square me-2"></i>Edit Room</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="post" id="editRoomForm">
                <div class="modal-body">
                    <input type="hidden" name="edit_room" value="1">
                    <input type="hidden" name="room_id" id="editRoomId">
                    <div class="mb-3">
                        <label for="editRoomCode" class="form-label">Room Code</label>
                        <input type="text" name="room_code" id="editRoomCode" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label for="editRoomType" class="form-label">Room Type</label>
                        <select name="room_type_id" id="editRoomType" class="form-select" required>
                            <?php foreach ($roomTypes as $t): ?>
                                <option value="<?= $t['room_type_id']; ?>"><?= htmlspecialchars($t['room_type_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="editRoomStatus" class="form-label">Status</label>
                        <select name="status" id="editRoomStatus" class="form-select" required>
                            <option value="available">Available</option>
                            <option value="occupied">Occupied</option>
                            <option value="maintenance">Maintenance</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Data retrieved from PHP and encoded into JavaScript
    const roomsData = <?= $rooms_json ?>;

    // ===================================
    // CONFIRMATION DIALOGS
    // ===================================
    document.getElementById('addRoomForm').addEventListener('submit', function (e) {
        if (!confirm("Are you sure you want to add this room? It will be set to 'Available' by default.")) {
            e.preventDefault();
        }
    });

    document.getElementById('editRoomForm').addEventListener('submit', function (e) {
        if (!confirm("Are you sure you want to save changes to this room?")) {
            e.preventDefault();
        }
    });

    // ===================================
    // SEARCH FILTER
    // ===================================
    document.getElementById("searchInput").addEventListener("keyup", function() {
        let filter = this.value.toLowerCase();
        let rows = document.querySelectorAll("#roomTable tr");
        rows.forEach(row => {
            row.style.display = row.innerText.toLowerCase().includes(filter) ? "" : "none";
        });
    });

    // ===================================
    // SORTING LOGIC
    // ===================================
    let sortDirections = [true, true, true]; // true = ascending, false = descending

    function sortTable(colIndex) {
        const table = document.getElementById("roomTable");
        const rows = Array.from(table.rows);
        let asc = sortDirections[colIndex];
        
        rows.sort((a, b) => {
            let valA = a.cells[colIndex].innerText.trim().toLowerCase();
            let valB = b.cells[colIndex].innerText.trim().toLowerCase();
            
            // For room type column, only compare the type name (first line)
            if (colIndex === 1) {
                valA = valA.split('\n')[0];
                valB = valB.split('\n')[0];
            }
            
            return asc ? valA.localeCompare(valB) : valB.localeCompare(valA);
        });
        
        table.innerHTML = "";
        rows.forEach(r => table.appendChild(r));
        sortDirections[colIndex] = !asc;

        // Update Arrow Icons
        document.querySelectorAll(".sort-icon").forEach((icon, i) => {
            icon.classList.remove("bi-caret-up-fill", "bi-caret-down-fill", "bi-arrow-down-up");
            if (i === colIndex) {
                icon.classList.add(asc ? "bi-caret-up-fill" : "bi-caret-down-fill");
            } else {
                icon.classList.add("bi-arrow-down-up");
            }
        });
    }

    // ===================================
    // EDIT MODAL PREFILL
    // ===================================
    document.querySelectorAll(".editBtn").forEach(btn => {
        btn.addEventListener("click", function() {
            const id = this.dataset.id;
            const room = roomsData.find(r => r.room_id == id);
            
            if (room) {
                document.getElementById("editRoomId").value = room.room_id;
                document.getElementById("editRoomCode").value = room.room_code;
                document.getElementById("editRoomType").value = room.room_type_id; 
                document.getElementById("editRoomStatus").value = room.status;
            }
        });
    });
</script>
<?php include 'room_schedule_modal.php'; ?>
</body>
</html>