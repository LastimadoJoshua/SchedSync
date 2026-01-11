<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}
include '../db_connect.php';

// Flash helpers (keeping your original flash logic)
function set_flash($msg, $type = 'success') {
    $_SESSION['status_msg'] = $type; 
    $_SESSION['message'] = $msg;
}

// Handle Add/Edit errors and which modal to reopen (if validation fails)
$errors = [];
$openModal = ''; // values: 'add' or 'edit' or ''

// --- Handle Add ---
if (isset($_POST['add_roomtype'])) {
    $name = trim($_POST['room_type_name'] ?? '');
    $desc = trim($_POST['description'] ?? '');
    $visibility = ($_POST['visibility'] ?? 'Active') === 'Inactive' ? 'Inactive' : 'Active';

    // Server-side validation
    if ($name === '') $errors[] = "Room Type Name is required.";
    if ($desc === '') $errors[] = "Description is required.";

    if (empty($errors)) {
        $stmt = $conn->prepare("INSERT INTO roomtype (room_type_name, description, visibility) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $name, $desc, $visibility);

        if ($stmt->execute()) {
            set_flash("Room Type **{$name}** added successfully.", 'success');
            header("Location: " . $_SERVER['PHP_SELF']);
            exit();
        } else {
            $errors[] = "Database error while adding room type: " . $stmt->error;
            $openModal = 'add';
        }
        $stmt->close();
    } else {
        $openModal = 'add';
    }
}

// --- Handle Edit ---
if (isset($_POST['edit_roomtype'])) {
    $id = intval($_POST['room_type_id'] ?? 0);
    $name = trim($_POST['room_type_name'] ?? '');
    $desc = trim($_POST['description'] ?? '');
    $visibility = ($_POST['visibility'] ?? 'Active') === 'Inactive' ? 'Inactive' : 'Active';

    if ($id <= 0) $errors[] = "Invalid Room Type ID.";
    if ($name === '') $errors[] = "Room Type Name is required.";
    if ($desc === '') $errors[] = "Description is required.";

    if (empty($errors)) {
        $stmt = $conn->prepare("UPDATE roomtype SET room_type_name=?, description=?, visibility=? WHERE room_type_id=?");
        $stmt->bind_param("sssi", $name, $desc, $visibility, $id);
        
        if ($stmt->execute()) {
            set_flash("Room Type **{$name}** updated successfully.", 'success');
            header("Location: " . $_SERVER['PHP_SELF']);
            exit();
        } else {
            $errors[] = "Database error while updating room type: " . $stmt->error;
            $openModal = 'edit';
        }
        $stmt->close();
    } else {
        $openModal = 'edit';
    }
}

// --- Handle Toggle (via GET) ---
if (isset($_GET['toggle_id'])) {
    $id = intval($_GET['toggle_id']);
    if ($id > 0) {
        $res = $conn->query("SELECT room_type_name, visibility FROM roomtype WHERE room_type_id=$id");
        if ($res && $row = $res->fetch_assoc()) {
            $name = $row['room_type_name'];
            $new = ($row['visibility'] === 'Active') ? 'Inactive' : 'Active';
            
            $stmt = $conn->prepare("UPDATE roomtype SET visibility=? WHERE room_type_id=?");
            $stmt->bind_param("si", $new, $id);

            if ($stmt->execute()) {
                $type = ($new === 'Active') ? 'success' : 'warning';
                set_flash("Visibility for **{$name}** changed to **{$new}**.", $type);
            } else {
                set_flash("Failed to change visibility for **{$name}**.", 'danger');
            }
            $stmt->close();
        } else {
            set_flash("Room Type not found.", 'danger');
        }
    } else {
        set_flash("Invalid Room Type ID.", 'danger');
    }
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

// --- Clear Flash Message on User Close ---
if (isset($_GET['clear_flash']) && $_GET['clear_flash'] == '1') {
    unset($_SESSION['message']);
    unset($_SESSION['status_msg']);
    exit();
}

// --- SEARCH / FILTER / SORT ---
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'All';
$allowed_filters = ['All','Active','Inactive'];
if (!in_array($filter, $allowed_filters)) $filter = 'All';

$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Sorting
$allowed_sort_by = ['room_type_name', 'visibility', 'room_type_id'];
$sort_by = isset($_GET['sort_by']) && in_array($_GET['sort_by'], $allowed_sort_by) ? $_GET['sort_by'] : 'room_type_name';
$sort_dir = (isset($_GET['sort_dir']) && strtolower($_GET['sort_dir']) === 'desc') ? 'DESC' : 'ASC';

// Toggle sort direction helper for links
function toggle_dir($dir) {
    return (strtoupper($dir) === 'ASC') ? 'desc' : 'asc';
}

// Build query
$query = "SELECT * FROM roomtype WHERE 1";
$params = [];
$types = '';

if ($filter !== 'All') {
    $query .= " AND visibility = ?";
    $params[] = $filter;
    $types .= 's';
}
if ($search !== '') {
    $query .= " AND (room_type_name LIKE ? OR description LIKE ?)";
    $search_pattern = "%{$search}%";
    $params[] = $search_pattern;
    $params[] = $search_pattern;
    $types .= 'ss';
}
$query .= " ORDER BY $sort_by $sort_dir";

// Execute query
$result = null;
if (!empty($params)) {
    $stmt = $conn->prepare($query);
    if ($stmt) {
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
    }
} else {
    $result = $conn->query($query);
}

// Calculate statistics
$allRoomTypes = $conn->query("SELECT * FROM roomtype");
$totalTypes = $allRoomTypes ? $allRoomTypes->num_rows : 0;
$activeTypes = $conn->query("SELECT * FROM roomtype WHERE visibility='Active'")->num_rows;
$inactiveTypes = $conn->query("SELECT * FROM roomtype WHERE visibility='Inactive'")->num_rows;

// Check for flash messages
$status_msg = $_SESSION['status_msg'] ?? null;
$message = $_SESSION['message'] ?? null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Room Type Management</title>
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

        /* ================== HEADER STYLE ================== */
        .date-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem;
            background: #fff;
            border-radius: 0.5rem;
            flex-wrap: nowrap;
            overflow-x: auto;
            white-space: nowrap;
            position: relative;
            margin-top: 20px;
            margin-left:10px;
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

        /* ======================== STATS CARDS ======================== */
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
        .stat-card.active { border-left-color: var(--success-green); }
        .stat-card.inactive { border-left-color: #6b7280; }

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

        .stat-card.active .stat-icon {
            background: rgba(34, 197, 94, 0.1);
            color: var(--success-green);
        }

        .stat-card.inactive .stat-icon {
            background: rgba(107, 114, 128, 0.1);
            color: #6b7280;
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

        /* ======================== MAIN CARD ======================== */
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

        /* ======================== SEARCH BAR ======================== */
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

        /* ======================== TABLE ======================== */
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

        .room-type-name {
            font-weight: 600;
            color: var(--dark-color);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .room-type-name i {
            color: var(--primary-green);
        }

        .description-text {
            color: #6b7280;
            font-size: 0.875rem;
        }

        /* ======================== STATUS BADGES ======================== */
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

        .status-active {
            background: rgba(34, 197, 94, 0.1);
            color: #15803d;
        }

        .status-inactive {
            background: rgba(107, 114, 128, 0.1);
            color: #374151;
        }

        /* ======================== ACTION BUTTONS ======================== */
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

        .btn-toggle {
            background: rgba(239, 68, 68, 0.1);
            color: #dc2626;
        }

        .btn-toggle:hover {
            background: rgba(239, 68, 68, 0.2);
            color: #dc2626;
        }

        .btn-toggle.inactive {
            background: rgba(34, 197, 94, 0.1);
            color: #16a34a;
        }

        .btn-toggle.inactive:hover {
            background: rgba(34, 197, 94, 0.2);
            color: #16a34a;
        }

        /* ======================== BUTTONS ======================== */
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

        /* ======================== MODALS ======================== */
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

        /* ======================== SORTABLE HEADERS ======================== */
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

        /* ======================== ALERTS ======================== */
        .alert {
            border-radius: 0.75rem;
            border: none;
            padding: 1rem 1.25rem;
        }

        /* ======================== EMPTY STATE ======================== */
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

        /* ======================== FORM CONTROLS ======================== */
        .form-control:focus, .form-select:focus {
            border-color: var(--primary-green);
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.1);
        }

        /* ======================== FILTER SECTION ======================== */
        .filter-section {
            display: flex;
            gap: 0.75rem;
            align-items: center;
            flex-wrap: wrap;
        }

        .filter-section .form-select {
            width: auto;
            min-width: 150px;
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
                            <i class="bi bi-bookmark-fill me-2"></i>Room Type Management
                        </h2>
                        <p id="todayDate" class="mb-2 text-muted">Manage types of rooms (e.g., Lecture, Lab, Office)</p>
                    </div>
                    <!-- Right Side -->
                    <div>
                        <div class="date-right text-end">
                            <button class="btn btn-light" data-bs-toggle="modal" data-bs-target="#addModal">
                                <i class="bi bi-plus-circle me-2"></i>Add Room Type
                            </button>
                        </div>
                    </div>             
                </div>
            </div>

            <div class="container-fluid px-4">
                <!-- Flash Alert -->
                <?php if ($status_msg): ?>
                    <div class="alert alert-<?php echo htmlspecialchars($status_msg); ?> alert-dismissible fade show" role="alert">
                        <?php echo nl2br(htmlspecialchars($message)); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close" id="close-flash"></button>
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
                            <i class="bi bi-bookmark-fill"></i>
                        </div>
                        <div class="stat-value"><?= $totalTypes ?></div>
                        <div class="stat-label">Total Types</div>
                    </div>
                    <div class="stat-card active">
                        <div class="stat-icon">
                            <i class="bi bi-check-circle-fill"></i>
                        </div>
                        <div class="stat-value"><?= $activeTypes ?></div>
                        <div class="stat-label">Active</div>
                    </div>
                    <div class="stat-card inactive">
                        <div class="stat-icon">
                            <i class="bi bi-x-circle-fill"></i>
                        </div>
                        <div class="stat-value"><?= $inactiveTypes ?></div>
                        <div class="stat-label">Inactive</div>
                    </div>
                </div>

                <!-- Main Card -->
                <div class="main-card">
                    <div class="card-header-custom">
                        <h4><i class="bi bi-list-ul me-2"></i>All Room Types</h4>
                    </div>

                    <!-- Search Bar -->
                    <div class="search-bar">
                        <form method="get" id="filterForm">
                            <div class="filter-section">
                                <div class="search-box flex-grow-1">
                                    <i class="bi bi-search"></i>
                                    <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" class="form-control" placeholder="Search name or description...">
                                </div>
                                <select name="filter" class="form-select" onchange="document.getElementById('filterForm').submit()">
                                    <option value="All" <?= ($filter=='All'?'selected':'') ?>>All Visibility</option>
                                    <option value="Active" <?= ($filter=='Active'?'selected':'') ?>>Active</option>
                                    <option value="Inactive" <?= ($filter=='Inactive'?'selected':'') ?>>Inactive</option>
                                </select>
                                <input type="hidden" name="sort_by" value="<?= htmlspecialchars($sort_by) ?>">
                                <input type="hidden" name="sort_dir" value="<?= htmlspecialchars(strtolower($sort_dir)) ?>">
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-search"></i> Search
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Table -->
                    <div class="table-responsive">
                        <table class="table table-custom">
                            <thead>
                                <tr>
                                    <th>
                                        <a href="<?= htmlspecialchars($_SERVER['PHP_SELF'] . '?' . http_build_query(array_merge($_GET, ['sort_by' => 'room_type_name', 'sort_dir' => toggle_dir($sort_dir)])))?>"
                                           class="sortable-header">
                                            Room Type
                                            <?php if ($sort_by === 'room_type_name'): ?>
                                                <i class="bi bi-caret-<?= ($sort_dir === 'ASC') ? 'up' : 'down' ?>-fill sort-icon"></i>
                                            <?php else: ?>
                                                <i class="bi bi-arrow-down-up sort-icon"></i>
                                            <?php endif; ?>
                                        </a>
                                    </th>
                                    <th>Description</th>
                                    <th>
                                        <a href="<?= htmlspecialchars($_SERVER['PHP_SELF'] . '?' . http_build_query(array_merge($_GET, ['sort_by' => 'visibility', 'sort_dir' => toggle_dir($sort_dir)]))) ?>"
                                           class="sortable-header">
                                            Visibility
                                            <?php if ($sort_by === 'visibility'): ?>
                                                <i class="bi bi-caret-<?= ($sort_dir === 'ASC') ? 'up' : 'down' ?>-fill sort-icon"></i>
                                            <?php else: ?>
                                                <i class="bi bi-arrow-down-up sort-icon"></i>
                                            <?php endif; ?>
                                        </a>
                                    </th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php if ($result && $result->num_rows > 0): ?>
                                <?php while ($row = $result->fetch_assoc()): ?>
                                    <tr>
                                        <td>
                                            <div class="room-type-name">
                                                <i class="bi bi-bookmark-fill"></i>
                                                <?= htmlspecialchars($row['room_type_name']) ?>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="description-text"><?= htmlspecialchars($row['description']) ?></span>
                                        </td>
                                        <td>
                                            <?php if ($row['visibility'] == 'Active'): ?>
                                                <span class="status-badge status-active">
                                                    <i class="bi bi-check-circle-fill"></i>
                                                    Active
                                                </span>
                                            <?php else: ?>
                                                <span class="status-badge status-inactive">
                                                    <i class="bi bi-x-circle-fill"></i>
                                                    Inactive
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="action-buttons">
                                                <button class="btn-action btn-edit"
                                                   data-bs-toggle="modal"
                                                   data-bs-target="#editModal"
                                                   data-id="<?= $row['room_type_id'] ?>"
                                                   data-name="<?= htmlspecialchars($row['room_type_name']) ?>"
                                                   data-desc="<?= htmlspecialchars($row['description']) ?>"
                                                   data-visibility="<?= $row['visibility'] ?>"
                                                   title="Edit">
                                                    <i class="bi bi-pencil-square"></i> Edit
                                                </button>

                                                <a href="<?= htmlspecialchars($_SERVER['PHP_SELF'] . '?' . http_build_query(array_merge($_GET, ['toggle_id' => $row['room_type_id']]))) ?>"
                                                   class="btn-action btn-toggle <?= ($row['visibility'] == 'Inactive') ? 'inactive' : '' ?> toggle-btn"
                                                   data-name="<?= htmlspecialchars($row['room_type_name']) ?>"
                                                   data-current-vis="<?= htmlspecialchars($row['visibility']) ?>"
                                                   title="Toggle Visibility">
                                                    <i class="bi bi-power"></i> 
                                                    <?= ($row['visibility'] == 'Active') ? 'Deactivate' : 'Activate' ?>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4">
                                        <div class="empty-state">
                                            <i class="bi bi-inbox"></i>
                                            <h5>No Room Types Found</h5>
                                            <p>Start by adding your first room type</p>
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
                <h5 class="modal-title" id="addModalLabel"><i class="bi bi-plus-circle me-2"></i>Add New Room Type</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="post" id="addForm">
                <div class="modal-body">
                    <?php if ($openModal === 'add' && !empty($errors)): ?>
                        <div class="alert alert-danger">
                            <i class="bi bi-exclamation-triangle-fill me-2"></i>
                            <strong>Error:</strong>
                            <?php foreach ($errors as $e) echo "<div>" . htmlspecialchars($e) . "</div>"; ?>
                        </div>
                    <?php endif; ?>
                    
                    <input type="hidden" name="add_roomtype" value="1">
                    
                    <div class="mb-3">
                        <label for="add_name" class="form-label">Room Type Name</label>
                        <input type="text" name="room_type_name" id="add_name" class="form-control" value="<?= $openModal === 'add' ? htmlspecialchars($_POST['room_type_name'] ?? '') : '' ?>" placeholder="e.g., Lecture Hall" required>
                    </div>
                    <div class="mb-3">
                        <label for="add_desc" class="form-label">Description</label>
                        <textarea name="description" id="add_desc" class="form-control" rows="3" placeholder="Describe the room type..." required><?= $openModal === 'add' ? htmlspecialchars($_POST['description'] ?? '') : '' ?></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="add_visibility" class="form-label">Visibility</label>
                        <select name="visibility" id="add_visibility" class="form-select">
                            <option value="Active" selected>Active</option>
                            <option value="Inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success" id="addSaveBtn">Save Room Type</button>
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
                <h5 class="modal-title" id="editModalLabel"><i class="bi bi-pencil-square me-2"></i>Edit Room Type</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="post" id="editForm">
                <div class="modal-body">
                    <?php if ($openModal === 'edit' && !empty($errors)): ?>
                        <div class="alert alert-danger">
                            <i class="bi bi-exclamation-triangle-fill me-2"></i>
                            <strong>Error:</strong>
                            <?php foreach ($errors as $e) echo "<div>" . htmlspecialchars($e) . "</div>"; ?>
                        </div>
                    <?php endif; ?>

                    <input type="hidden" name="edit_roomtype" value="1">
                    <input type="hidden" name="room_type_id" id="edit_id">
                    
                    <div class="mb-3">
                        <label for="edit_name" class="form-label">Room Type Name</label>
                        <input type="text" name="room_type_name" id="edit_name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label for="edit_desc" class="form-label">Description</label>
                        <textarea name="description" id="edit_desc" class="form-control" rows="3" required></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="edit_visibility" class="form-label">Visibility</label>
                        <select name="visibility" id="edit_visibility" class="form-select">
                            <option value="Active">Active</option>
                            <option value="Inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success" id="editSaveBtn">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // ===================================
    // CLIENT-SIDE CONFIRMATIONS
    // ===================================

    // 1. Add/Edit Form Confirmation
    document.getElementById('addForm').addEventListener('submit', function (e) {
        if (!confirm("Are you sure you want to add this new Room Type?")) {
            e.preventDefault();
        }
    });

    document.getElementById('editForm').addEventListener('submit', function (e) {
        if (!confirm("Are you sure you want to save changes to this Room Type?")) {
            e.preventDefault();
        }
    });
    
    // 2. Toggle Visibility Confirmation
    document.querySelectorAll('.toggle-btn').forEach(function(el) {
        el.addEventListener('click', function(e){
            const name = el.getAttribute('data-name') || 'this item';
            const currentVis = el.getAttribute('data-current-vis');
            const newVis = currentVis === 'Active' ? 'Inactive' : 'Active';
            
            const confirmed = confirm(`⚠️ WARNING: Are you sure you want to change visibility for "${name}" from ${currentVis} to ${newVis}?`);
            if (!confirmed) {
                e.preventDefault();
            }
        });
    });

    // 3. Clear Flash on Close
    const closeFlashBtn = document.getElementById('close-flash');
    if (closeFlashBtn) {
        closeFlashBtn.addEventListener('click', function(){
            fetch(window.location.pathname + '?clear_flash=1', {method: 'GET', credentials: 'same-origin'}).catch(()=>{});
        });
    }

    // ===================================
    // EDIT MODAL PREFILL
    // ===================================
    var editModalEl = document.getElementById('editModal');
    if (editModalEl) {
        editModalEl.addEventListener('show.bs.modal', function (event) {
            var button = event.relatedTarget;
            document.getElementById('edit_id').value = button.getAttribute('data-id') || '';
            document.getElementById('edit_name').value = button.getAttribute('data-name') || '';
            document.getElementById('edit_desc').value = button.getAttribute('data-desc') || '';
            document.getElementById('edit_visibility').value = button.getAttribute('data-visibility') || 'Active';
        });
    }

    // ===================================
    // REOPEN MODAL ON VALIDATION ERROR
    // ===================================
    <?php if ($openModal === 'add'): ?>
        var addModal = new bootstrap.Modal(document.getElementById('addModal'));
        addModal.show();
    <?php elseif ($openModal === 'edit'): ?>
        var editModal = new bootstrap.Modal(document.getElementById('editModal'));
        editModal.show();
    <?php endif; ?>

</script>

</body>
</html>