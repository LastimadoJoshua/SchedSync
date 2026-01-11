<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php"); 
    exit(); 
}
include '../db_connect.php';

function set_flash($msg, $type = 'success') {
    $_SESSION['message'] = $msg;
    $_SESSION['status_msg'] = $type;
}

$student_role_query = $conn->query("SELECT role_id FROM roles WHERE LOWER(role_name) LIKE '%student%' LIMIT 1");
$student_role_row = $student_role_query->fetch_assoc();
$student_role_id = $student_role_row['role_id'] ?? 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'add') {
        $first_name = trim($_POST['first_name']);
        $last_name = trim($_POST['last_name']);
        $id_number = trim($_POST['id_number']);
        $email = trim($_POST['email']);
        $section_id = intval($_POST['section_id']);
        $raw_password = '@Student01';

        if (empty($first_name) || empty($last_name) || empty($id_number) || empty($email) || $section_id === 0) {
            set_flash("All fields are required.", "danger");
        } else {
            $check = $conn->prepare("SELECT user_id FROM users WHERE id_number = ?");
            $check->bind_param("s", $id_number);
            $check->execute();
            $check->store_result();
            
            if ($check->num_rows > 0) {
                set_flash("ID Number '{$id_number}' already exists!", "danger");
            } else {
                $password = password_hash($raw_password, PASSWORD_DEFAULT);
                $full_name = $first_name . ' ' . $last_name;
                $stmt = $conn->prepare("INSERT INTO users (first_name, last_name, id_number, email, password, role_id, section_id, archived) VALUES (?,?,?,?,?,?,?,0)");
                $stmt->bind_param("sssssii", $first_name, $last_name, $id_number, $email, $password, $student_role_id, $section_id);
                
                if ($stmt->execute()) {
                    set_flash("Student **{$full_name}** added successfully!", "success");
                } else {
                    set_flash("Error: " . $stmt->error, "danger");
                }
                $stmt->close();
            }
            $check->close();
        }
        header("Location: students.php");
        exit();
    }

    if (isset($_POST['action']) && $_POST['action'] === 'edit') {
        $user_id = intval($_POST['user_id']);
        $first_name = trim($_POST['first_name']);
        $last_name = trim($_POST['last_name']);
        $id_number = trim($_POST['id_number']);
        $email = trim($_POST['email']);
        $section_id = intval($_POST['section_id']);
        $archived = intval($_POST['archived']);

        if ($user_id === 0 || empty($first_name) || empty($last_name) || empty($id_number) || empty($email) || $section_id === 0) {
            set_flash("Invalid data.", "danger");
        } else {
            $full_name = $first_name . ' ' . $last_name;
            $stmt = $conn->prepare("UPDATE users SET first_name=?, last_name=?, id_number=?, email=?, section_id=?, archived=? WHERE user_id=?");
            $stmt->bind_param("ssssiii", $first_name, $last_name, $id_number, $email, $section_id, $archived, $user_id);
            
            if ($stmt->execute()) {
                set_flash("Student **{$full_name}** updated!", "success");
            } else {
                set_flash("Error: " . $stmt->error, "danger");
            }
            $stmt->close();
        }
        header("Location: students.php");
        exit();
    }
}

if (isset($_GET['toggle'])) {
    $id = intval($_GET['toggle']);
    $archived = intval($_GET['status']);
    $newStatus = ($archived == 1) ? 0 : 1;
    $action = ($newStatus == 0) ? 'unarchived' : 'archived';

    $name_res = $conn->query("SELECT CONCAT(first_name, ' ', last_name) as full_name FROM users WHERE user_id=$id");
    $name = $name_res->fetch_assoc()['full_name'] ?? 'Student';

    $stmt = $conn->prepare("UPDATE users SET archived=? WHERE user_id=?");
    $stmt->bind_param("ii", $newStatus, $id);
    
    if ($stmt->execute()) {
        set_flash("Student **{$name}** {$action}!", "warning");
    } else {
        set_flash("Error!", "danger");
    }
    $stmt->close();
    header("Location: students.php");
    exit();
}

if (isset($_GET['clear_flash']) && $_GET['clear_flash'] == '1') {
    unset($_SESSION['message'], $_SESSION['status_msg']);
    exit();
}

$status_msg = $_SESSION['status_msg'] ?? null;
$message = $_SESSION['message'] ?? null;

$programs_result = $conn->query("SELECT program_id, program_name, program_code FROM program WHERE archived = 0 ORDER BY program_name ASC");

$sql_students = "SELECT u.user_id, u.first_name, u.last_name, CONCAT(u.first_name, ' ', u.last_name) as full_name, 
                 u.email, u.id_number, u.archived, u.section_id,
                 s.section_name, s.year_level, p.program_name, p.program_code, p.program_id
                 FROM users u 
                 LEFT JOIN section s ON u.section_id = s.section_id
                 LEFT JOIN program p ON s.program_id = p.program_id
                 WHERE u.role_id = ?
                 ORDER BY p.program_name ASC, s.year_level ASC, s.section_name ASC, u.first_name ASC";
$stmt = $conn->prepare($sql_students);
$stmt->bind_param("i", $student_role_id);
$stmt->execute();
$result_students = $stmt->get_result();

$students = [];
if ($result_students->num_rows > 0) {
    while($row = $result_students->fetch_assoc()) {
        $students[] = $row;
    }
}

// Calculate statistics
$totalStudents = count($students);
$activeStudents = count(array_filter($students, fn($s) => $s['archived'] == 0));
$archivedStudents = count(array_filter($students, fn($s) => $s['archived'] == 1));

$students_json = json_encode($students);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Management</title>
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

        .student-name {
            font-weight: 600;
            color: var(--dark-color);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .student-name i {
            color: var(--primary-green);
        }

        .program-badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 0.375rem;
            background: rgba(16, 185, 129, 0.1);
            color: var(--dark-green);
            font-weight: 600;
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

        .modal-header.bg-primary {
            background: linear-gradient(135deg, var(--primary-green) 0%, var(--dark-green) 100%) !important;
            color: white !important;
        }

        .modal-header.bg-primary .btn-close {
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

        /* ======================== IMPORT INSTRUCTIONS ======================== */
        .import-instructions {
            background-color: rgba(16, 185, 129, 0.1);
            border-left: 4px solid var(--primary-green);
            padding: 1rem;
            border-radius: 0.5rem;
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
                        <i class="bi bi-people-fill me-2"></i>Student Management
                    </h2>
                    <p id="todayDate" class="mb-2 text-muted">Manage student accounts, programs, and sections</p>
                </div>
                <!-- Right Side -->
                <div>
                    <div class="date-right text-end d-flex gap-2">
                        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#importExcelModal">
                            <i class="bi bi-upload me-1"></i>Import
                        </button>
                        <div class="dropdown">
                            <button class="btn btn-outline-success btn-sm dropdown-toggle" type="button" id="exportDropdown" data-bs-toggle="dropdown">
                                <i class="bi bi-download me-1"></i>Export
                            </button>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item export-option" href="#" data-type="all"><i class="bi bi-file-earmark-spreadsheet me-2"></i>All Students</a></li>
                                <li><a class="dropdown-item export-option" href="#" data-type="active"><i class="bi bi-file-earmark-check me-2"></i>Active Only</a></li>
                            </ul>
                        </div>
                        <button class="btn btn-light" data-bs-toggle="modal" data-bs-target="#addStudentModal">
                            <i class="bi bi-person-plus-fill me-2"></i>Add Student
                        </button>
                    </div>
                </div>             
            </div>
        </div>

        <div class="container-fluid px-4">
            <!-- Flash Alert -->
            <?php if ($status_msg): ?>
                <div class="alert alert-<?= $status_msg ?> alert-dismissible fade show" role="alert">
                    <?= nl2br($message) ?>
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
                    <div class="stat-value"><?= $totalStudents ?></div>
                    <div class="stat-label">Total Students</div>
                </div>
                <div class="stat-card active">
                    <div class="stat-icon">
                        <i class="bi bi-person-check-fill"></i>
                    </div>
                    <div class="stat-value"><?= $activeStudents ?></div>
                    <div class="stat-label">Active</div>
                </div>
                <div class="stat-card archived">
                    <div class="stat-icon">
                        <i class="bi bi-archive-fill"></i>
                    </div>
                    <div class="stat-value"><?= $archivedStudents ?></div>
                    <div class="stat-label">Archived</div>
                </div>
            </div>

            <!-- Main Card -->
            <div class="main-card">
                <div class="card-header-custom">
                    <h4><i class="bi bi-list-ul me-2"></i>Student Directory</h4>
                </div>

                <!-- Search Bar -->
                <div class="search-bar">
                    <div class="search-box">
                        <i class="bi bi-search"></i>
                        <input type="text" id="searchBox" class="form-control" placeholder="Search students by name, ID, email, program...">
                    </div>
                </div>

                <!-- Table -->
                <div class="table-responsive">
                    <table class="table table-custom">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>ID Number</th>
                                <th>Email</th>
                                <th>Program</th>
                                <th>Year - Section</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="studentTableBody">
                            <?php if (count($students) > 0):
                                foreach($students as $row):
                                    $is_archived = (int)$row['archived'] === 1;
                                    $status_class = $is_archived ? "status-archived" : "status-active";
                                    $status_icon = $is_archived ? "bi-archive-fill" : "bi-person-check-fill";
                                    $status_text = $is_archived ? 'Archived' : 'Active';
                                    $program_display = $row['program_code'] ?? $row['program_name'] ?? '-';
                                    $year_section = ($row['year_level'] ?? '-') . ' - ' . ($row['section_name'] ?? '-');
                            ?>
                                <tr>
                                    <td>
                                        <div class="student-name">
                                            <i class="bi bi-person-fill"></i>
                                            <?= htmlspecialchars($row['full_name']) ?>
                                        </div>
                                    </td>
                                    <td><?= htmlspecialchars($row['id_number']) ?></td>
                                    <td><?= htmlspecialchars($row['email']) ?></td>
                                    <td><span class="program-badge"><?= htmlspecialchars($program_display) ?></span></td>
                                    <td><?= htmlspecialchars($year_section) ?></td>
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
                                               data-bs-target="#editStudentModal"
                                               data-id="<?= $row['user_id'] ?>" 
                                               data-firstname="<?= htmlspecialchars($row['first_name'], ENT_QUOTES) ?>"
                                               data-lastname="<?= htmlspecialchars($row['last_name'], ENT_QUOTES) ?>" 
                                               data-email="<?= htmlspecialchars($row['email'], ENT_QUOTES) ?>"
                                               data-idnum="<?= htmlspecialchars($row['id_number'], ENT_QUOTES) ?>" 
                                               data-sectionid="<?= $row['section_id'] ?>"
                                               data-programid="<?= $row['program_id'] ?>" 
                                               data-yearlevel="<?= htmlspecialchars($row['year_level'], ENT_QUOTES) ?>"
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
                                            <h5>No Students Found</h5>
                                            <p>Start by adding your first student</p>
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

<!-- Import Excel Modal -->
<div class="modal fade" id="importExcelModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><i class="bi bi-upload me-2"></i>Import Students from Excel</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="import_students.php" enctype="multipart/form-data" id="importForm">
                <div class="modal-body">
                    <div class="alert alert-success">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="mb-1"><i class="bi bi-file-earmark-arrow-down me-2"></i>Need a Template?</h6>
                                <small>Download the Excel template to see the required format</small>
                            </div>
                            <a href="download_student_template.php" class="btn btn-success btn-sm">
                                <i class="bi bi-download me-2"></i>Download Template
                            </a>
                        </div>
                    </div>
                    <div class="import-instructions mb-3">
                        <h6><i class="bi bi-info-circle me-2"></i>Required Columns:</h6>
                        <ol class="mb-0">
                            <li><strong>ID Number</strong> (Required) - Student ID number</li>
                            <li><strong>First Name</strong> (Required) - Student's first name</li>
                            <li><strong>Last Name</strong> (Required) - Student's last name</li>
                            <li><strong>Email</strong> (Optional) - Student's email address</li>
                            <li><strong>Section ID</strong> (Required) - Valid section ID</li>
                        </ol>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Select Excel File</label>
                        <input type="file" name="excel_file" id="excel_file" accept=".xlsx,.xls" class="form-control" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-cloud-upload me-2"></i>Import Students</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Add Student Modal -->
<div class="modal fade" id="addStudentModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title"><i class="bi bi-person-plus-fill me-2"></i>Add New Student</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="students.php" id="addForm">
                <input type="hidden" name="action" value="add">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">First Name</label>
                            <input type="text" name="first_name" class="form-control" placeholder="Juan" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Last Name</label>
                            <input type="text" name="last_name" class="form-control" placeholder="Dela Cruz" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Student ID Number</label>
                        <input type="text" name="id_number" class="form-control" placeholder="2024-00001" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email Address</label>
                        <input type="email" name="email" class="form-control" placeholder="student@example.com" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Program</label>
                        <select name="program_id" id="add_program" class="form-select" required>
                            <option value="">-- Select Program --</option>
                            <?php
                              if ($programs_result->num_rows > 0) {
                                  $programs_result->data_seek(0);
                                  while ($p = $programs_result->fetch_assoc()) {
                                      echo "<option value='".$p['program_id']."'>".htmlspecialchars($p['program_name'])."</option>";
                                  }
                              }
                            ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Year Level</label>
                        <select id="add_year" class="form-select" disabled required>
                            <option value="">-- Select Program First --</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Section</label>
                        <select name="section_id" id="add_section" class="form-select" disabled required>
                            <option value="">-- Select Year First --</option>
                        </select>
                    </div>
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle me-2"></i>
                        <strong>Default Password:</strong> <code>@Student01</code>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">Create Student</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Student Modal -->
<div class="modal fade" id="editStudentModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-warning text-white">
                <h5 class="modal-title"><i class="bi bi-pencil-square me-2"></i>Edit Student</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="students.php" id="editForm">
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
                        <label class="form-label">Student ID Number</label>
                        <input type="text" name="id_number" id="edit_idnum" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email Address</label>
                        <input type="email" name="email" id="edit_email" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Program</label>
                        <select name="program_id" id="edit_program" class="form-select" required>
                            <option value="">-- Select Program --</option>
                            <?php
                              if ($programs_result->num_rows > 0) {
                                  $programs_result->data_seek(0);
                                  while ($p = $programs_result->fetch_assoc()) {
                                      echo "<option value='".$p['program_id']."'>".htmlspecialchars($p['program_name'])."</option>";
                                  }
                              }
                            ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Year Level</label>
                        <select id="edit_year" class="form-select" required>
                            <option value="">-- Select Program First --</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Section</label>
                        <select name="section_id" id="edit_section" class="form-select" required>
                            <option value="">-- Select Year First --</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select name="archived" id="edit_status" class="form-select">
                            <option value="0">Active</option>
                            <option value="1">Archived</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">Update Student</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
const studentsData = <?php echo $students_json; ?>;

// ===================================
// TOGGLE ARCHIVE FUNCTION
// ===================================
function toggleArchive(id, archived, name) {
    const action = archived == 1 ? 'reactivate' : 'archive';
    const message = archived == 1 ? `Are you sure you want to reactivate "${name}"?` : `⚠️ WARNING: Are you sure you want to archive "${name}"?`;
    
    if (confirm(message)) {
        window.location.href = `students.php?toggle=${id}&status=${archived}`;
    }
}

// ===================================
// ADD MODAL: PROGRAM CHANGE
// ===================================
document.getElementById('add_program').addEventListener('change', function() {
    const programId = this.value;
    const yearSelect = document.getElementById('add_year');
    const sectionSelect = document.getElementById('add_section');
    
    yearSelect.innerHTML = '<option value="">-- Loading... --</option>';
    yearSelect.disabled = true;
    sectionSelect.innerHTML = '<option value="">-- Select Year First --</option>';
    sectionSelect.disabled = true;
    
    if (!programId) return;
    
    fetch(`get_year_levels.php?program_id=${programId}`)
        .then(r => r.json())
        .then(data => {
            yearSelect.innerHTML = '<option value="">-- Select Year Level --</option>';
            data.forEach(year => {
                yearSelect.innerHTML += `<option value="${year}">Year ${year}</option>`;
            });
            yearSelect.disabled = false;
        })
        .catch(err => {
            yearSelect.innerHTML = '<option value="">Error loading years</option>';
            console.error(err);
        });
});

// ===================================
// ADD MODAL: YEAR LEVEL CHANGE
// ===================================
document.getElementById('add_year').addEventListener('change', function() {
    const programId = document.getElementById('add_program').value;
    const yearLevel = this.value;
    const sectionSelect = document.getElementById('add_section');
    
    sectionSelect.innerHTML = '<option value="">-- Loading... --</option>';
    sectionSelect.disabled = true;
    
    if (!yearLevel) return;
    
    fetch(`get_sections.php?program_id=${programId}&year_level=${yearLevel}`)
        .then(r => r.json())
        .then(data => {
            sectionSelect.innerHTML = '<option value="">-- Select Section --</option>';
            data.forEach(s => {
                sectionSelect.innerHTML += `<option value="${s.section_id}">${s.section_name}</option>`;
            });
            sectionSelect.disabled = false;
        })
        .catch(err => {
            sectionSelect.innerHTML = '<option value="">Error loading sections</option>';
            console.error(err);
        });
});

// ===================================
// EDIT MODAL: PROGRAM CHANGE
// ===================================
document.getElementById('edit_program').addEventListener('change', function() {
    const programId = this.value;
    const yearSelect = document.getElementById('edit_year');
    const sectionSelect = document.getElementById('edit_section');
    
    yearSelect.innerHTML = '<option value="">-- Loading... --</option>';
    yearSelect.disabled = true;
    sectionSelect.innerHTML = '<option value="">-- Select Year First --</option>';
    sectionSelect.disabled = true;
    
    if (!programId) return;
    
    fetch(`get_year_levels.php?program_id=${programId}`)
        .then(r => r.json())
        .then(data => {
            yearSelect.innerHTML = '<option value="">-- Select Year Level --</option>';
            data.forEach(year => {
                yearSelect.innerHTML += `<option value="${year}">Year ${year}</option>`;
            });
            yearSelect.disabled = false;
        })
        .catch(err => {
            yearSelect.innerHTML = '<option value="">Error loading years</option>';
            console.error(err);
        });
});

// ===================================
// EDIT MODAL: YEAR LEVEL CHANGE
// ===================================
document.getElementById('edit_year').addEventListener('change', function() {
    const programId = document.getElementById('edit_program').value;
    const yearLevel = this.value;
    const sectionSelect = document.getElementById('edit_section');
    
    sectionSelect.innerHTML = '<option value="">-- Loading... --</option>';
    sectionSelect.disabled = true;
    
    if (!yearLevel) return;
    
    fetch(`get_sections.php?program_id=${programId}&year_level=${yearLevel}`)
        .then(r => r.json())
        .then(data => {
            sectionSelect.innerHTML = '<option value="">-- Select Section --</option>';
            data.forEach(s => {
                sectionSelect.innerHTML += `<option value="${s.section_id}">${s.section_name}</option>`;
            });
            sectionSelect.disabled = false;
        })
        .catch(err => {
            sectionSelect.innerHTML = '<option value="">Error loading sections</option>';
            console.error(err);
        });
});

// ===================================
// EDIT MODAL: PREFILL
// ===================================
document.getElementById('editStudentModal').addEventListener('show.bs.modal', function (event) {
    const btn = event.relatedTarget;
    
    document.getElementById('edit_id').value = btn.getAttribute('data-id');
    document.getElementById('edit_firstname').value = btn.getAttribute('data-firstname');
    document.getElementById('edit_lastname').value = btn.getAttribute('data-lastname');
    document.getElementById('edit_email').value = btn.getAttribute('data-email');
    document.getElementById('edit_idnum').value = btn.getAttribute('data-idnum');
    document.getElementById('edit_status').value = btn.getAttribute('data-status');
    
    const programId = btn.getAttribute('data-programid');
    const yearLevel = btn.getAttribute('data-yearlevel');
    const sectionId = btn.getAttribute('data-sectionid');
    
    document.getElementById('edit_program').value = programId;
    
    // Load year levels
    fetch(`get_year_levels.php?program_id=${programId}`)
        .then(r => r.json())
        .then(data => {
            const yearSelect = document.getElementById('edit_year');
            yearSelect.innerHTML = '<option value="">-- Select Year Level --</option>';
            data.forEach(year => {
                yearSelect.innerHTML += `<option value="${year}" ${year == yearLevel ? 'selected' : ''}>Year ${year}</option>`;
            });
            yearSelect.disabled = false;
            
            // Load sections
            return fetch(`get_sections.php?program_id=${programId}&year_level=${yearLevel}`);
        })
        .then(r => r.json())
        .then(data => {
            const sectionSelect = document.getElementById('edit_section');
            sectionSelect.innerHTML = '<option value="">-- Select Section --</option>';
            data.forEach(s => {
                sectionSelect.innerHTML += `<option value="${s.section_id}" ${s.section_id == sectionId ? 'selected' : ''}>${s.section_name}</option>`;
            });
            sectionSelect.disabled = false;
        })
        .catch(err => console.error(err));
});

// ===================================
// SEARCH FILTER
// ===================================
document.getElementById("searchBox").addEventListener("keyup", function() {
    let filter = this.value.toLowerCase();
    document.querySelectorAll("#studentTableBody tr").forEach(row => {
        row.style.display = row.innerText.toLowerCase().includes(filter) ? "" : "none";
    });
});

// ===================================
// EXPORT FUNCTIONALITY
// ===================================
document.querySelectorAll('.export-option').forEach(btn => {
    btn.addEventListener('click', function (e) {
        e.preventDefault();
        const exportType = this.getAttribute('data-type');
        window.location.href = `export_students.php?type=${exportType}`;
    });
});

// ===================================
// FORM CONFIRMATIONS
// ===================================
document.getElementById('addForm').addEventListener('submit', function(e) {
    if (!confirm("Are you sure you want to create this student account?")) {
        e.preventDefault();
    }
});

document.getElementById('editForm').addEventListener('submit', function(e) {
    if (!confirm("Are you sure you want to save changes to this student?")) {
        e.preventDefault();
    }
});

document.getElementById('importForm').addEventListener('submit', function(e) {
    if (!confirm("Are you sure you want to import students from this Excel file?")) {
        e.preventDefault();
    }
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