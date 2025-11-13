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
        --primary-green: #1a571c;
        --olive-dark: #60592cff;
        --light-green: #f7fff7ff;
        --accent-cream: #e7e5d1ff;
        --mint-green: #deead2ff;
        --coral-red: #f97c7cff;
        --coral-dark: #c93c3cff;
        --border-color: #bccdbeff;
        --shadow-sm: 0 2px 8px rgba(0, 0, 0, 0.08);
        --shadow-md: 0 4px 16px rgba(0, 0, 0, 0.12);
        --shadow-lg: 0 8px 24px rgba(0, 0, 0, 0.15);
    }

    * {
        box-sizing: border-box;
    }

    /* ================== SUMMARY CARDS ================ */
        .summary-cards {
            margin-bottom: 2rem;
        }

        .summary-cards .card {
            margin-left: auto;
            margin-right: auto;
            max-width: 1200px;
            padding: 0;
            border: none;
            border-radius: 16px;
            transition: all 0.3s ease;
            /* background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%); */
            box-shadow: var(--shadow-sm);
            overflow: hidden;
            position: relative;
        }

        .summary-cards .card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
            background: linear-gradient(180deg, var(--primary-green), var(--olive-dark));
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .summary-cards .card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }

        .summary-cards .card:hover::before {
            opacity: 1;
        }

        .summary-cards .card-body {
            display: flex;
            align-items: center;
            justify-content: flex-start;
            gap: clamp(10px, 1.5vw, 18px);
            padding: 1.2rem 1.5rem;
        }

        .summary-cards .card-body i {
            font-size: clamp(1.5rem, 3vw, 2.5rem);
            color: var(--primary-green);
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, var(--mint-green), var(--accent-cream));
            border-radius: 12px;
            transition: all 0.3s ease;
        }

        .summary-cards .card:hover i {
            transform: scale(1.1) rotate(5deg);
            background: linear-gradient(135deg, var(--primary-green), var(--olive-dark));
            color: white;
        }

        .summary-cards .card-body .text-container h5 {
            font-size: clamp(0.9rem, 1.5vw, 1.2rem);
            font-weight: 700;
            margin-bottom: 4px;
            color: #2c3e50;
            letter-spacing: -0.3px;
        }

        .summary-cards .card-body .text-container p {
            font-size: clamp(0.75rem, 1.2vw, 1rem);
            color: #6c757d;
            margin-bottom: 0;
            font-weight: 500;
    }
    /*======================= Main =======================*/
    /* Search */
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

        
    /* Table */
        .card-header-custom {
            background: #ffffff;
            padding: 1rem 1.5rem;
            margin-bottom: 1rem;
            border-left: 4px solid var(--primary-green);
            border-radius: 12px;
            box-shadow: var(--shadow-sm);
        }

        .card-header-custom h4 {
            color: var(--olive-dark);
            font-weight: 700;
        }

        .card-header-custom small {
            display: block;
            margin-top: 0.25rem;
            color: #6c757d;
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
            color: var(--dark-green);
        }

        .btn-edit:hover {
            background: rgba(16, 185, 129, 0.2);
            color: var(--dark-green);
        }

        .btn-maintenance {
            background: rgba(245, 158, 11, 0.1);
            color: #d97706;
        }

        .btn-maintenance:hover {
            background: rgba(245, 158, 11, 0.2);
            color: #d97706;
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

    /* =======================Mobile Adjustments======================= */
    /*================ SUMMARY CARDS: MOBILE VIEW=================*/
        @media (max-width: 820px) {
            .summary-cards .card-body {
                gap: 8px;
                padding: 1rem;
            }
        
            .summary-cards .card-body i {
                font-size: 1.2rem;
            }

            .summary-cards .card-body .text-container h5 {
                font-size: 0.8rem;
                text-wrap:nowrap;
            }

            .summary-cards .card-body .text-container p {
                font-size: 0.7rem;
            }

            .summary-cards .col-6 {
                padding: 0.4rem;
            }

        }
        /*============== HEADER CONTAINER: MOBILE VIEW ============= */
        @media (max-width: 576px) {
            .date-container {
                padding: 0.5rem;
                gap: 0.5rem;
            }
            .date-container h2 {
                font-size: 0.9rem;
            }
            .date-container p,
            .date-container .current-time {
                font-size: 0.75rem;
            }
            .date-container .export-btn button {
                padding: 3px 8px;
                font-size: 0.75rem;
            }
        }
</style>
</head>
<body>
    <?php include '../menu-header-sidebar/header.php'; ?> 
    <div class="d-flex">
        <?php include '../menu-header-sidebar/adminsidebar1.php'; ?> 
        <div class="flex-grow-1">
            <div class="container-fluid px-4 mt-3">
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
                <!-- SUMMARY CARDS -->
                <div class="row g-4 mb-4 summary-cards">
                    <div class="col-6 col-md-3">
                        <a href="../pages/rooms.php" class="text-decoration-none">
                            <div class="card text-start shadow-sm h-100">
                                <div class="card-body d-flex align-items-center">
                                    <i class="bi bi-clipboard"></i>
                                    <div class="text-container ms-3">
                                        <h5 class="card-title mb-1 ">Rooms</h5>
                                        <p class="card-text mb-0"><?= $totalRooms ?> Total</p>
                                    </div>
                                </div>
                            </div>
                        </a>
                    </div>
                    <div class="col-6 col-md-3">
                        <a href="../pages/rooms.php" class="text-decoration-none">
                            <div class="card text-start shadow-sm h-100">
                                <div class="card-body d-flex align-items-center">
                                    <i class="bi bi-book"></i>
                                    <div class="text-container ms-3">
                                        <h5 class="card-title mb-1">Rooms</h5>
                                        <p class="card-text mb-0"><?= $availableRooms ?> Available</p>
                                    </div>
                                </div>
                            </div>
                        </a>
                    </div>
                    <div class="col-6 col-md-3">
                        <a href="../pages/rooms.php" class="text-decoration-none">
                            <div class="card text-start shadow-sm h-100">
                                <div class="card-body d-flex align-items-center">
                                    <i class="bi bi-door-open"></i>
                                    <div class="text-container ms-3">
                                        <h5 class="card-title mb-1">Rooms</h5>
                                        <p class="card-text mb-0"><?= $occupiedRooms ?> Occupied</p>
                                    </div>
                                </div>
                            </div>
                        </a>
                    </div>
                    <div class="col-6 col-md-3">
                        <a href="../pages/rooms.php" class="text-decoration-none">
                            <div class="card text-start shadow-sm h-100">
                                <div class="card-body d-flex align-items-center">
                                    <i class="bi bi-door-closed-fill"></i>
                                    <div class="text-container ms-3">
                                        <h5 class="card-title mb-1">Maintenance</h5>
                                        <p class="card-text mb-0"><?= $maintenanceRooms ?> Maintenance</p>
                                    </div>
                                </div>
                            </div>
                        </a>
                    </div>
                </div>
                

                <!-- HEADER CONTAINER -->
                <div id="formContainer" class="p-1 border bg-white rounded mb-4">
                    <div class="date-container d-flex justify-content-between align-items-center p-3 shadow-sm rounded">
                        <!-- Left Side -->
                        <div class="date-left">
                            <h2><i class="bi bi-door-closed me-2"></i>Room Management</h2>
                            <p>Manage all rooms in your facility</p>
                        </div>
                        <!-- ADD BUTTON -->
                        <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addModal">
                            <i class="bi bi-plus-circle me-2"></i>Add Room
                        </button>           
                    </div>
                </div>
                <!-- Main Content -->
                    <div class="main-card">
                        <!-- <div class="card-header-custom ml-3">
                            <h4><i class="bi bi-list-ul me-2"></i>All Rooms</h4>
                        </div> -->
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
                            <div class="modal-header bg-warning text-white">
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
</body>