<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php"); 
    exit(); 
}
include '../db_connect.php';

// Flash helpers
function set_flash($msg, $type = 'success') {
    $_SESSION['message'] = $msg;
    $_SESSION['status_msg'] = $type;
}

// --- Handle Actions ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // ---------------- ADD ADMIN ---------------- 
if (isset($_POST['action']) && $_POST['action'] === 'add') {
    
    // CHECK PERMISSION FIRST
    $current_user_id = $_SESSION['user_id'];
    $perm_check = $conn->prepare("SELECT can_add_admin FROM users WHERE user_id = ?");
    $perm_check->bind_param("i", $current_user_id);
    $perm_check->execute();
    $perm_result = $perm_check->get_result();
    $perm_data = $perm_result->fetch_assoc();
    $perm_check->close();
    
    if (($perm_data['can_add_admin'] ?? 0) != 1) {
        set_flash("⛔ Access Denied: You don't have permission to add new admins.", "danger");
        header("Location: admin.php");
        exit();
    }
    
    $first_name = trim($_POST['first_name']);
        $last_name = trim($_POST['last_name']);
        $id_number = trim($_POST['id_number']);
        $email = trim($_POST['email']);
       $raw_password = !empty(trim($_POST['password'])) ? trim($_POST['password']) : '@Admin01';
        $role_id = intval($_POST['role_id']);

        if (empty($first_name) || empty($last_name) || empty($id_number) || empty($email) || $role_id === 0) {
            set_flash("First Name, Last Name, ID Number, Email, and Role are required.", "danger");
        } else {
            $check = $conn->prepare("SELECT user_id FROM users WHERE id_number = ?");
            $check->bind_param("s", $id_number);
            $check->execute();
            $check->store_result();
            
            if ($check->num_rows > 0) {
                set_flash("Error: ID Number '{$id_number}' already exists!", "danger");
            } else {
                $password = password_hash($raw_password, PASSWORD_DEFAULT);
                $full_name = $first_name . ' ' . $last_name;
$stmt = $conn->prepare("INSERT INTO users (first_name, last_name, id_number, email, password, role_id, archived, can_add_admin) VALUES (?,?,?,?,?,?,0,0)");
                $stmt->bind_param("sssssi", $first_name, $last_name, $id_number, $email, $password, $role_id);
                
                if ($stmt->execute()) {
                    set_flash("Admin **{$full_name}** added successfully!", "success");
                } else {
                    set_flash("Error adding admin: " . $stmt->error, "danger");
                }
                $stmt->close();
            }
            $check->close();
        }
        header("Location: admin.php");
        exit();
    }

    // ---------------- EDIT USER ----------------
    if (isset($_POST['action']) && $_POST['action'] === 'edit') {
        $user_id = intval($_POST['user_id']);
        $first_name = trim($_POST['first_name']);
        $last_name = trim($_POST['last_name']);
        $id_number = trim($_POST['id_number']);
        $email = trim($_POST['email']);
        $role_id = intval($_POST['role_id']);
        $archived = intval($_POST['archived']);

        if ($user_id === 0 || empty($first_name) || empty($last_name) || empty($id_number) || empty($email) || $role_id === 0) {
            set_flash("Invalid data for updating user.", "danger");
        } else {
            $full_name = $first_name . ' ' . $last_name;
            $stmt = $conn->prepare("UPDATE users SET first_name=?, last_name=?, id_number=?, email=?, role_id=?, archived=? WHERE user_id=?");
            $stmt->bind_param("ssssiii", $first_name, $last_name, $id_number, $email, $role_id, $archived, $user_id);
            
            if ($stmt->execute()) {
                set_flash("User **{$full_name}** updated successfully!", "success");
            } else {
                set_flash("Error updating user: " . $stmt->error, "danger");
            }
            $stmt->close();
        }
        header("Location: admin.php");
        exit();
    }
}

// ---------------- TOGGLE ARCHIVE ----------------
if (isset($_GET['toggle'])) {
    $id = intval($_GET['toggle']);
    $archived = intval($_GET['status']);
    $newStatus = ($archived == 1) ? 0 : 1;
    $action = ($newStatus == 0) ? 'unarchived' : 'archived';

    $name_res = $conn->query("SELECT CONCAT(first_name, ' ', last_name) as full_name FROM users WHERE user_id=$id");
    $name = $name_res->fetch_assoc()['full_name'] ?? 'User';

    $stmt = $conn->prepare("UPDATE users SET archived=? WHERE user_id=?");
    $stmt->bind_param("ii", $newStatus, $id);
    
    if ($stmt->execute()) {
        set_flash("User **{$name}** has been **{$action}** successfully.", "warning");
    } else {
        set_flash("Error toggling user status.", "danger");
    }
    $stmt->close();
    header("Location: admin.php");
    exit();
}

// --- Clear Flash Message ---
if (isset($_GET['clear_flash']) && $_GET['clear_flash'] == '1') {
    unset($_SESSION['message']);
    unset($_SESSION['status_msg']);
    exit();
}

// Retrieve flash messages
$status_msg = $_SESSION['status_msg'] ?? null;
$message = $_SESSION['message'] ?? null;

// Fetch roles
$roles_result = $conn->query("SELECT role_id, role_name FROM roles ORDER BY role_name ASC");

// Fetch all users with section info
$sql_users = "SELECT u.user_id, u.first_name, u.last_name, CONCAT(u.first_name, ' ', u.last_name) as full_name, 
              u.email, u.id_number, u.archived, u.can_add_admin, r.role_id, r.role_name,
              s.section_name, s.year_level, p.program_name
              FROM users u 
              LEFT JOIN roles r ON u.role_id = r.role_id
              LEFT JOIN section s ON u.section_id = s.section_id
              LEFT JOIN program p ON s.program_id = p.program_id
              ORDER BY 
                  CASE 
                      WHEN r.role_name LIKE 'Admin%' THEN 0
                      ELSE 1
                  END ASC,
                  u.first_name ASC, 
                  u.last_name ASC";

$result_users = $conn->query($sql_users);

$users = [];
if ($result_users->num_rows > 0) {
    while($row = $result_users->fetch_assoc()) {
        $users[] = $row;
    }
}
// Check current user's permission to add admins
$current_user_id = $_SESSION['user_id'];
$perm_check = $conn->prepare("SELECT can_add_admin FROM users WHERE user_id = ?");
$perm_check->bind_param("i", $current_user_id);
$perm_check->execute();
$perm_result = $perm_check->get_result();
$perm_data = $perm_result->fetch_assoc();
$can_add_admin = ($perm_data['can_add_admin'] ?? 0) == 1;
$perm_check->close();

// Calculate statistics
$totalUsers = count($users);
$activeUsers = count(array_filter($users, fn($u) => $u['archived'] == 0));
$archivedUsers = count(array_filter($users, fn($u) => $u['archived'] == 1));
$adminUsers = count(array_filter($users, fn($u) => stripos($u['role_name'], 'admin') !== false));

$users_json = json_encode($users);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management</title>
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
        .stat-card.archived { border-left-color: #6b7280; }
        .stat-card.admins { border-left-color: #8b5cf6; }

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

        .stat-card.archived .stat-icon {
            background: rgba(107, 114, 128, 0.1);
            color: #6b7280;
        }

        .stat-card.admins .stat-icon {
            background: rgba(139, 92, 246, 0.1);
            color: #8b5cf6;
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
            font-size: 0.875rem;
        }

        .user-name {
            font-weight: 600;
            color: var(--dark-color);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .user-name i {
            color: var(--primary-green);
        }

        .role-badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 0.375rem;
            font-weight: 600;
            font-size: 0.75rem;
        }

        .role-admin {
            background: rgba(139, 92, 246, 0.1);
            color: #7c3aed;
        }

        .role-student {
            background: rgba(59, 130, 246, 0.1);
            color: #2563eb;
        }

        .role-instructor {
            background: rgba(16, 185, 129, 0.1);
            color: var(--dark-green);
        }

        .info-badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 0.375rem;
            background: rgba(203, 213, 225, 0.3);
            color: #475569;
            font-size: 0.75rem;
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

        .status-archived {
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

        .btn-archive {
            background: rgba(239, 68, 68, 0.1);
            color: #dc2626;
        }

        .btn-archive:hover {
            background: rgba(239, 68, 68, 0.2);
            color: #dc2626;
        }

        .btn-unarchive {
            background: rgba(59, 130, 246, 0.1);
            color: #2563eb;
        }

        .btn-unarchive:hover {
            background: rgba(59, 130, 246, 0.2);
            color: #2563eb;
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
                        <i class="bi bi-people-fill me-2"></i>User Management
                    </h2>
                    <p id="todayDate" class="mb-2 text-muted">View all users and manage administrators</p>
                </div>
               <!-- Right Side -->
<div>
    <div class="date-right text-end">
        <?php if ($can_add_admin): ?>
            <button class="btn btn-light" data-bs-toggle="modal" data-bs-target="#addUserModal">
                <i class="bi bi-person-plus-fill me-2"></i>Add Admin
            </button>
        <?php else: ?>
            <span class="text-muted small">
                <i class="bi bi-lock-fill me-1"></i>Limited Admin Access
            </span>
        <?php endif; ?>
    </div>
</div>            
            </div>
        </div>

        <div class="container-fluid px-4">
            <!-- Info Alert -->
            <div class="alert alert-info mb-4" role="alert">
                <i class="bi bi-info-circle-fill me-2"></i>
                <strong>Note:</strong> This page displays all users. To manage students, use the <a href="students.php" class="alert-link fw-bold">Students Management</a> page. To manage instructors, use the <a href="instructors.php" class="alert-link fw-bold">Instructors Management</a> page.
            </div>

            <!-- Flash Alert -->
            <?php if ($status_msg): ?>
                <div class="alert alert-<?php echo htmlspecialchars($status_msg); ?> alert-dismissible fade show" role="alert">
                    <?php echo nl2br($message); ?>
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
                        <i class="bi bi-people-fill"></i>
                    </div>
                    <div class="stat-value"><?= $totalUsers ?></div>
                    <div class="stat-label">Total Users</div>
                </div>
                <div class="stat-card active">
                    <div class="stat-icon">
                        <i class="bi bi-person-check-fill"></i>
                    </div>
                    <div class="stat-value"><?= $activeUsers ?></div>
                    <div class="stat-label">Active</div>
                </div>
                <div class="stat-card archived">
                    <div class="stat-icon">
                        <i class="bi bi-archive-fill"></i>
                    </div>
                    <div class="stat-value"><?= $archivedUsers ?></div>
                    <div class="stat-label">Archived</div>
                </div>
                <div class="stat-card admins">
                    <div class="stat-icon">
                        <i class="bi bi-shield-fill-check"></i>
                    </div>
                    <div class="stat-value"><?= $adminUsers ?></div>
                    <div class="stat-label">Administrators</div>
                </div>
            </div>

            <!-- Main Card -->
            <div class="main-card">
                <div class="card-header-custom">
                    <h4><i class="bi bi-list-ul me-2"></i>User Directory</h4>
                </div>

                <!-- Search Bar -->
                <div class="search-bar">
                    <div class="search-box">
                        <i class="bi bi-search"></i>
                        <input type="text" id="searchBox" class="form-control" placeholder="Search by name, ID number, email, or role...">
                    </div>
                </div>

                <!-- Table -->
                <div class="table-responsive">
                    <table class="table table-custom">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Role</th>
                                <th>ID Number</th>
                                <th>Email</th>
                                <th>Program/Section</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="userTableBody">
                            <?php if (count($users) > 0):
                                foreach($users as $row):
                                    $is_archived = (int)$row['archived'] === 1;
                                    $status_text = $is_archived ? "Archived" : "Active";
                                    $status_class = $is_archived ? "status-archived" : "status-active";
                                    $status_icon = $is_archived ? "bi-archive-fill" : "bi-person-check-fill";
                                    
                                    // Determine role class
                                    $role_class = 'role-student';
                                    if (stripos($row['role_name'], 'admin') !== false) {
                                        $role_class = 'role-admin';
                                    } elseif (stripos($row['role_name'], 'instructor') !== false || stripos($row['role_name'], 'teacher') !== false) {
                                        $role_class = 'role-instructor';
                                    }
                                    
                                    // Build program/section info
                                    $program_info = '-';
                                    if (!empty($row['program_name']) && !empty($row['year_level']) && !empty($row['section_name'])) {
                                        $program_info = $row['program_name'] . ' ' . $row['year_level'] . '-' . $row['section_name'];
                                    }
                            ?>
                                <tr>
                                    <td>
                                        <div class="user-name">
                                            <i class="bi bi-person-fill"></i>
                                            <?= htmlspecialchars($row['full_name']) ?>
                                        </div>
                                    </td>
                                    <td>
    <span class="role-badge <?= $role_class ?>">
        <?= htmlspecialchars($row['role_name']) ?>
        <?php if (isset($row['can_add_admin']) && $row['can_add_admin'] == 1): ?>
            <i class="bi bi-star-fill ms-1" title="Super Admin - Can add admins" style="font-size: 0.65rem; color: #f59e0b;"></i>
        <?php endif; ?>
    </span>
</td>
                                    <td><?= htmlspecialchars($row['id_number']) ?></td>
                                    <td><?= htmlspecialchars($row['email']) ?></td>
                                    <td><span class="info-badge"><?= htmlspecialchars($program_info) ?></span></td>
                                    <td>
                                        <span class="status-badge <?= $status_class ?>">
                                            <i class="bi <?= $status_icon ?>"></i>
                                            <?= $status_text ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <button class="btn-action btn-edit" 
                                               data-bs-toggle="modal" 
                                               data-bs-target="#editUserModal"
                                               data-id="<?= $row['user_id'] ?>"
                                               data-firstname="<?= htmlspecialchars($row['first_name'], ENT_QUOTES) ?>"
                                               data-lastname="<?= htmlspecialchars($row['last_name'], ENT_QUOTES) ?>"
                                               data-email="<?= htmlspecialchars($row['email'], ENT_QUOTES) ?>"
                                               data-idnum="<?= htmlspecialchars($row['id_number'], ENT_QUOTES) ?>"
                                               data-role="<?= $row['role_id'] ?>"
                                               data-status="<?= $row['archived'] ?>"
                                               title="Edit">
                                                <i class="bi bi-pencil-square"></i> Edit
                                            </button>
                                            
                                            <button class="btn-action <?= $is_archived ? 'btn-unarchive' : 'btn-archive' ?>" 
                                               onclick="toggleArchive(<?= $row['user_id'] ?>, <?= $row['archived'] ?>, '<?= htmlspecialchars($row['full_name'], ENT_QUOTES) ?>')"
                                               title="<?= $is_archived ? 'Unarchive' : 'Archive' ?>">
                                                <i class="bi <?= $is_archived ? 'bi-box-arrow-in-down' : 'bi-archive' ?>"></i>
                                                <?= $is_archived ? 'Unarchive' : 'Archive' ?>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; else: ?>
                                <tr>
                                    <td colspan="7">
                                        <div class="empty-state">
                                            <i class="bi bi-inbox"></i>
                                            <h5>No Users Found</h5>
                                            <p>Start by adding your first admin</p>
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

<!-- Add Admin Modal -->
<div class="modal fade" id="addUserModal" tabindex="-1" aria-labelledby="addModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title" id="addModalLabel">
                    <i class="bi bi-person-plus-fill me-2"></i>Add New Admin
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="admin.php" id="addForm">
                <input type="hidden" name="action" value="add">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">First Name</label>
                            <input type="text" name="first_name" class="form-control" placeholder="Enter first name" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Last Name</label>
                            <input type="text" name="last_name" class="form-control" placeholder="Enter last name" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">ID Number</label>
                        <input type="text" name="id_number" class="form-control" placeholder="Admin ID" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email Address</label>
                        <input type="email" name="email" class="form-control" placeholder="admin@example.com" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Admin Role</label>
                        <select name="role_id" class="form-select" id="add_role" required>
                            <option value="">-- Select Admin Role --</option>
                            <?php
                              if ($roles_result->num_rows > 0) {
                                  $roles_result->data_seek(0);
                                  while ($r = $roles_result->fetch_assoc()) {
                                      if (stripos($r['role_name'], 'admin') !== false) {
                                          echo "<option value='".$r['role_id']."'>".htmlspecialchars($r['role_name'])."</option>";
                                      }
                                  }
                              }
                            ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password (Optional)</label>
                        <input type="text" name="password" id="add_password" class="form-control" placeholder="Leave empty for default: @Admin01">
                        <div class="form-text">
                            <i class="bi bi-info-circle me-1"></i>Default password: <code>@Admin01</code>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">Create Admin</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit User Modal -->
<div class="modal fade" id="editUserModal" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-warning text-white">
                <h5 class="modal-title" id="editModalLabel">
                    <i class="bi bi-pencil-square me-2"></i>Edit User
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="admin.php" id="editForm">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="user_id" id="edit_id">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">First Name</label>
                            <input type="text" name="first_name" id="edit_firstname" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Last Name</label>
                            <input type="text" name="last_name" id="edit_lastname" class="form-control" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">ID Number</label>
                        <input type="text" name="id_number" id="edit_idnum" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" id="edit_email" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">User Role</label>
                        <select name="role_id" id="edit_role" class="form-select" required>
                            <?php
                              if ($roles_result->num_rows > 0) {
                                  $roles_result->data_seek(0);
                                  while ($r = $roles_result->fetch_assoc()) {
                                      echo "<option value='".$r['role_id']."'>".htmlspecialchars($r['role_name'])."</option>";
                                  }
                              }
                            ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Account Status</label>
                        <select name="archived" id="edit_status" class="form-select">
                            <option value="0">Active</option>
                            <option value="1">Archived</option>
                        </select>
                    </div>
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle me-2"></i>Password can only be reset on the user's profile page.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">Update User</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
const usersData = <?php echo $users_json; ?>;

// ===================================
// TOGGLE ARCHIVE FUNCTION
// ===================================
function toggleArchive(id, archived, name) {
    let action = archived == 1 ? "reactivate" : "archive";
    let message = archived == 1 
        ? `Are you sure you want to reactivate "${name}"?`
        : `⚠️ WARNING: Archive "${name}"? This will disable their access.`;
    
    if (confirm(message)) {
        window.location.href = `admin.php?toggle=${id}&status=${archived}`;
    }
}

// ===================================
// EDIT MODAL PREFILL
// ===================================
document.getElementById('editUserModal').addEventListener('show.bs.modal', function (event) {
    var button = event.relatedTarget;
    document.getElementById('edit_id').value = button.getAttribute('data-id');
    document.getElementById('edit_firstname').value = button.getAttribute('data-firstname');
    document.getElementById('edit_lastname').value = button.getAttribute('data-lastname');
    document.getElementById('edit_email').value = button.getAttribute('data-email');
    document.getElementById('edit_idnum').value = button.getAttribute('data-idnum');
    document.getElementById('edit_role').value = button.getAttribute('data-role');
    document.getElementById('edit_status').value = button.getAttribute('data-status');
});

// ===================================
// FORM CONFIRMATIONS
// ===================================
document.getElementById('addForm').addEventListener('submit', function(e) {
    if (!confirm("Are you sure you want to create this admin account?")) {
        e.preventDefault();
    }
});

document.getElementById('editForm').addEventListener('submit', function(e) {
    if (!confirm("Are you sure you want to save changes to this user?")) {
        e.preventDefault();
    }
});

// ===================================
// SEARCH FILTER
// ===================================
document.getElementById("searchBox").addEventListener("keyup", function() {
    let filter = this.value.toLowerCase();
    let rows = document.querySelectorAll("#userTableBody tr");
    rows.forEach(row => {
        row.style.display = row.innerText.toLowerCase().includes(filter) ? "" : "none";
    });
});

// ===================================
// FLASH CLEAR HANDLER
// ===================================
document.getElementById('close-flash')?.addEventListener('click', function() {
    fetch(window.location.pathname + '?clear_flash=1', {method: 'GET', credentials: 'same-origin'}).catch(()=>{});
});
</script>

</body>
</html>