<?php
// sections.php - cleaned and de-duplicated version

// Start session only if not already started (prevents "session_start(): Ignoring..." notice)
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// Security: require logged-in user
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

// Database connection
include '../db_connect.php'; // expects $conn (mysqli)

// Helper: get program info by id
function getProgramById($conn, $program_id) {
    $stmt = $conn->prepare("SELECT program_code, program_name, duration, archived FROM program WHERE program_id = ?");
    if (!$stmt) return null;
    $stmt->bind_param("i", $program_id);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res->fetch_assoc();
    $stmt->close();
    return $row ?: null;
}

// Flash message holder
$status_msg = '';
$message = '';

// Handle POST actions (create single, batch create, edit, archive)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // --- Create: Add single section (auto next letter) ---
    if ($action === 'add_section') {
        $program_id = intval($_POST['program_id'] ?? 0);
        $year_level = intval($_POST['year_level'] ?? 0);

        if ($program_id <= 0 || $year_level <= 0) {
            $status_msg = 'danger';
            $message = "Program and Year Level are required.";
        } else {
            $conn->begin_transaction();
            try {
                $prog = getProgramById($conn, $program_id);
                if (!$prog) throw new Exception("Program not found.");
                if (intval($prog['archived']) === 1) {
                    throw new Exception("Cannot add section to an archived program.");
                }

                // lock last section for this program/year
                $stmt = $conn->prepare("SELECT section_name FROM section WHERE program_id = ? AND year_level = ? ORDER BY section_name DESC LIMIT 1 FOR UPDATE");
                if (!$stmt) throw new Exception("Prepare failed: " . $conn->error);
                $stmt->bind_param("ii", $program_id, $year_level);
                $stmt->execute();
                $res = $stmt->get_result();
                $last = $res->fetch_assoc();
                $stmt->close();

                $next_ord = $last ? ord(strtoupper(substr($last['section_name'], -1))) + 1 : ord('A');

                if ($year_level > intval($prog['duration'])) {
                    throw new Exception("Year level cannot exceed program duration (" . $prog['duration'] . ").");
                }

                $next_letter = chr($next_ord);
                $section_name = $next_letter;
                $section_code = $prog['program_code'] . '-' . $year_level . $section_name;

                $ins = $conn->prepare("INSERT INTO section (program_id, year_level, section_name, section_code, status) VALUES (?, ?, ?, ?, 'Active')");
                if (!$ins) throw new Exception("Prepare insert failed: " . $conn->error);
                $ins->bind_param("iiss", $program_id, $year_level, $section_name, $section_code);
                if (!$ins->execute()) {
                    throw new Exception("Insert failed: " . $ins->error);
                }
                $ins->close();

                $conn->commit();
                $_SESSION['status_msg'] = 'success';
                $_SESSION['message'] = 'Section **' . $section_code . '** added successfully!';
                header("Location: sections.php");
                exit;
            } catch (Exception $e) {
                $conn->rollback();
                $status_msg = 'danger';
                $message = $e->getMessage();
            }
        }
    }

    // --- Create: Batch add ---
    if ($action === 'batch_add_section') {
        $program_id = intval($_POST['batch_program_id'] ?? 0);
        $year_level = intval($_POST['year_level'] ?? 0);
        $count = intval($_POST['num_sections'] ?? 0);

        if ($program_id <= 0 || $year_level <= 0 || $count <= 0) {
            $status_msg = 'danger';
            $message = "Program, Year Level, and a positive Count are required.";
        } else {
            $conn->begin_transaction();
            try {
                $prog = getProgramById($conn, $program_id);
                if (!$prog) throw new Exception("Program not found.");
                if (intval($prog['archived']) === 1) {
                    throw new Exception("Cannot add sections to an archived program.");
                }

                $stmt = $conn->prepare("SELECT section_name FROM section WHERE program_id = ? AND year_level = ? ORDER BY section_name DESC LIMIT 1 FOR UPDATE");
                if (!$stmt) throw new Exception("Prepare failed: " . $conn->error);
                $stmt->bind_param("ii", $program_id, $year_level);
                $stmt->execute();
                $res = $stmt->get_result();
                $last = $res->fetch_assoc();
                $stmt->close();

                $next_ord = $last ? ord(strtoupper(substr($last['section_name'], -1))) + 1 : ord('A');

                if ($year_level > intval($prog['duration'])) {
                    throw new Exception("Year level cannot exceed program duration (" . $prog['duration'] . ").");
                }

                $ins = $conn->prepare("INSERT INTO section (program_id, year_level, section_name, section_code, status) VALUES (?, ?, ?, ?, 'Active')");
                if (!$ins) throw new Exception("Prepare insert failed: " . $conn->error);

                $inserted_count = 0;
                for ($i = 0; $i < $count; $i++) {
                    $letter = chr($next_ord);
                    $section_name = $letter;
                    $section_code = $prog['program_code'] . '-' . $year_level . $section_name;

                    $ins->bind_param("iiss", $program_id, $year_level, $section_name, $section_code);
                    if (!$ins->execute()) {
                        throw new Exception("Insert failed on section {$letter}: " . $ins->error);
                    }
                    $next_ord++;
                    $inserted_count++;
                }
                $ins->close();

                $conn->commit();
                $_SESSION['status_msg'] = 'success';
                $_SESSION['message'] = '**' . $inserted_count . '** sections added successfully!';
                header("Location: sections.php");
                exit;
            } catch (Exception $e) {
                $conn->rollback();
                $status_msg = 'danger';
                $message = $e->getMessage();
            }
        }
    }

    // --- Update ---
    if ($action === 'edit_section') {
        $section_id = intval($_POST['section_id'] ?? 0);
        $program_id = intval($_POST['program_id'] ?? 0);
        $year_level = intval($_POST['year_level'] ?? 0);
        $section_name = trim($_POST['section_name'] ?? '');
        $status = $_POST['status'] ?? 'Active';

        if ($section_id <= 0 || $program_id <= 0 || $year_level <= 0 || $section_name === '') {
            $status_msg = 'danger';
            $message = "All fields are required.";
        } else {
            $prog = getProgramById($conn, $program_id);
            if (!$prog) {
                $status_msg = 'danger';
                $message = "Program not found.";
            } else {
                // Check archived constraint
                if ($status === 'Active' && intval($prog['archived']) === 1) {
                    $status_msg = 'danger';
                    $message = "Cannot activate section under an archived program.";
                } else {
                    $section_code = $prog['program_code'] . '-' . $year_level . $section_name;

                    $stmt = $conn->prepare("UPDATE section SET program_id=?, year_level=?, section_name=?, section_code=?, status=? WHERE section_id=?");
                    if (!$stmt) {
                        $status_msg = 'danger';
                        $message = "Prepare failed: " . $conn->error;
                    } else {
                        $stmt->bind_param("iisssi", $program_id, $year_level, $section_name, $section_code, $status, $section_id);
                        if ($stmt->execute()) {
                            $_SESSION['status_msg'] = 'success';
                            $_SESSION['message'] = 'Section **' . $section_code . '** updated successfully!';
                            header("Location: sections.php");
                            exit;
                        } else {
                            $status_msg = 'danger';
                            $message = "Update failed: " . $stmt->error;
                        }
                        $stmt->close();
                    }
                }
            }
        }
    }

    // --- Archive (set to Inactive) ---
    if ($action === 'archive') {
        $section_id = intval($_POST['section_id'] ?? 0);
        if ($section_id > 0) {
            $stmt = $conn->prepare("UPDATE section SET status='Inactive' WHERE section_id=?");
            if ($stmt) {
                $stmt->bind_param("i", $section_id);
                if ($stmt->execute()) {
                    $_SESSION['status_msg'] = 'warning';
                    $_SESSION['message'] = 'Section set to **Inactive**.';
                    header("Location: sections.php");
                    exit;
                } else {
                    $status_msg = 'danger';
                    $message = "Archive failed: " . $stmt->error;
                }
                $stmt->close();
            } else {
                $status_msg = 'danger';
                $message = "Prepare failed: " . $conn->error;
            }
        }
    }

    // If any local status message was set, move to session and redirect
    if ($status_msg) {
        $_SESSION['status_msg'] = $status_msg;
        $_SESSION['message'] = $message;
        header("Location: sections.php");
        exit;
    }
}

// --- Data fetching for display ---

function get_programs($conn, $active_only = false) {
    $programs = [];
    $query = "SELECT program_id, program_code, program_name, duration, archived FROM program";
    if ($active_only) {
        $query .= " WHERE archived = 0";
    }
    $query .= " ORDER BY program_name";
    $pr = $conn->query($query);
    if ($pr) {
        while ($row = $pr->fetch_assoc()) {
            $programs[] = $row;
        }
    }
    return $programs;
}

function get_sections($conn, $search = '') {
    $q = "
        SELECT 
            s.section_id, s.program_id, p.program_code, p.program_name, 
            s.year_level, s.section_name, s.section_code, s.status, p.archived as program_archived
        FROM section s
        JOIN program p ON s.program_id = p.program_id
    ";

    if ($search !== '') {
        $q .= " WHERE s.section_code LIKE ? OR p.program_name LIKE ? OR s.section_name LIKE ?";
    }

    $q .= " ORDER BY p.program_name, s.year_level, s.section_name";

    $sections = [];

    if ($search !== '') {
        $stmt = $conn->prepare($q);
        if ($stmt) {
            $search_param = "%{$search}%";
            $stmt->bind_param("sss", $search_param, $search_param, $search_param);
            $stmt->execute();
            $res = $stmt->get_result();
            while ($r = $res->fetch_assoc()) {
                $sections[] = $r;
            }
            $stmt->close();
        }
    } else {
        $res = $conn->query($q);
        if ($res) {
            while ($r = $res->fetch_assoc()) {
                $sections[] = $r;
            }
        }
    }
    return $sections;
}

// GET search param and fetch
$search = $_GET['search'] ?? '';
$sections = get_sections($conn, $search);
$programs = get_programs($conn, false);
$active_programs = get_programs($conn, true);
$sections_json = json_encode($sections);
$active_programs_json = json_encode($active_programs);

// Stats
$totalSections = count($sections);
$activeSections = count(array_filter($sections, fn($s) => ($s['status'] ?? '') === 'Active'));
$inactiveSections = count(array_filter($sections, fn($s) => ($s['status'] ?? '') === 'Inactive'));

// Flash messages
$status_msg = $_SESSION['status_msg'] ?? null;
$message = $_SESSION['message'] ?? null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Section Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Your long inline CSS retained (omitted here in comment for brevity) -->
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

        .section-code {
            font-weight: 600;
            color: var(--dark-color);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .section-code i {
            color: var(--primary-green);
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

        /* Program archived indicator */
        .program-archived {
            font-size: 0.75rem;
            color: #dc2626;
            font-weight: 500;
            margin-left: 0.5rem;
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
            color: var(--yellow);
        }

        .btn-edit:hover {
            background: rgba(100, 111, 107, 0.2);
            color: var(--yellow);
        }

        .btn-archive {
            background: rgba(239, 68, 68, 0.1);
            color: #dc2626;
        }

        .btn-archive:hover {
            background: rgba(239, 68, 68, 0.2);
            color: #dc2626;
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
                <div class="date-left">
                    <h2 class="h5 d-flex align-items-center mb-1">
                        <i class="bi bi-collection-fill me-2"></i>Section Management
                    </h2>
                    <p id="todayDate" class="mb-2 text-muted">Manage sections for all programs</p>
                </div>
                <div>
                    <div class="date-right text-end d-flex gap-2">
                        <button class="btn btn-light" data-bs-toggle="modal" data-bs-target="#addSectionModal">
                            <i class="bi bi-plus-circle me-2"></i>Add Section
                        </button>
                        <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#batchAddSectionModal">
                            <i class="bi bi-plus-circle-fill me-2"></i>Batch Add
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
                        <i class="bi bi-collection-fill"></i>
                    </div>
                    <div class="stat-value"><?= $totalSections ?></div>
                    <div class="stat-label">Total Sections</div>
                </div>
                <div class="stat-card active">
                    <div class="stat-icon">
                        <i class="bi bi-check-circle-fill"></i>
                    </div>
                    <div class="stat-value"><?= $activeSections ?></div>
                    <div class="stat-label">Active</div>
                </div>
                <div class="stat-card inactive">
                    <div class="stat-icon">
                        <i class="bi bi-x-circle-fill"></i>
                    </div>
                    <div class="stat-value"><?= $inactiveSections ?></div>
                    <div class="stat-label">Inactive</div>
                </div>
            </div>

            <!-- Main Card -->
            <div class="main-card">
                <div class="card-header-custom">
                    <h4><i class="bi bi-list-ul me-2"></i>All Sections</h4>
                </div>

                <!-- Search Bar -->
                <div class="search-bar">
                    <form method="GET">
                        <div class="search-box">
                            <i class="bi bi-search"></i>
                            <input type="text" name="search" class="form-control" placeholder="Search sections, programs..." value="<?php echo htmlspecialchars($search); ?>">
                        </div>
                    </form>
                </div>

                <!-- Table -->
                <div class="table-responsive">
                    <table class="table table-custom">
                        <thead>
                            <tr>
                                <th>Section Code</th>
                                <th>Program</th>
                                <th>Year Level</th>
                                <th>Section Name</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (count($sections) > 0): ?>
                            <?php foreach ($sections as $section): ?>
                                <tr>
                                    <td>
                                        <div class="section-code">
                                            <i class="bi bi-tag-fill"></i>
                                            <?php echo htmlspecialchars($section['section_code']); ?>
                                        </div>
                                    </td>
                                    <td>
                                        <?php echo htmlspecialchars($section['program_name']); ?>
                                        <?php if (intval($section['program_archived']) === 1): ?>
                                            <span class="program-archived">(Archived)</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($section['year_level']); ?></td>
                                    <td><?php echo htmlspecialchars($section['section_name']); ?></td>
                                    <td>
                                        <span class="status-badge <?php echo ($section['status'] ?? '') == 'Active' ? 'status-active' : 'status-inactive'; ?>">
                                            <i class="bi bi-<?php echo ($section['status'] ?? '') == 'Active' ? 'check-circle-fill' : 'x-circle-fill'; ?>"></i>
                                            <?php echo htmlspecialchars($section['status'] ?? ''); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <button class="btn-action btn-edit" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#editSectionModal"
                                                data-id="<?php echo $section['section_id']; ?>"
                                                title="Edit">
                                                <i class="bi bi-pencil-square"></i> Edit
                                            </button>
                                            <?php if (($section['status'] ?? '') === 'Active'): ?>
                                            <form method="POST" action="sections.php" style="display:inline;" onsubmit="return confirm('⚠️ WARNING: Are you sure you want to set section <?php echo $section['section_code']; ?> to INACTIVE?');">
                                                <input type="hidden" name="action" value="archive">
                                                <input type="hidden" name="section_id" value="<?php echo $section['section_id']; ?>">
                                                <button type="submit" class="btn-action btn-archive" title="Set to Inactive">
                                                    <i class="bi bi-archive"></i> Archive
                                                </button>
                                            </form>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6">
                                    <div class="empty-state">
                                        <i class="bi bi-inbox"></i>
                                        <h5>No Sections Found</h5>
                                        <p>Start by adding your first section</p>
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

<!-- ADD / BATCH / EDIT MODALS (kept the same markup as your original) -->
<!-- ADD SECTION MODAL -->
<div class="modal fade" id="addSectionModal" tabindex="-1" aria-labelledby="addSectionModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title" id="addSectionModalLabel"><i class="bi bi-plus-circle me-2"></i>Add New Section (Auto-Name)</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="sections.php" id="addSectionForm">
                <div class="modal-body">
                    <input type="hidden" name="action" value="add_section">
                    
                    <div class="mb-3">
                        <label for="program_id" class="form-label">Program</label>
                        <select class="form-select" id="program_id" name="program_id" required>
                            <option value="" disabled selected>Select Program</option>
                            <?php foreach ($active_programs as $program): ?>
                                <option value="<?php echo $program['program_id']; ?>" data-duration="<?php echo $program['duration']; ?>">
                                    <?php echo htmlspecialchars($program['program_name']); ?> (<?php echo htmlspecialchars($program['program_code']); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="year_level" class="form-label">Year Level</label>
                        <input type="number" class="form-control" id="year_level" name="year_level" min="1" max="5" required>
                    </div>
                    
                    <div class="alert alert-info py-2">
                        <i class="bi bi-info-circle-fill me-2"></i> 
                        Section Name (A, B, C...) will be auto-generated based on the last section for this Program/Year.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">Save Section</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- BATCH ADD SECTION MODAL -->
<div class="modal fade" id="batchAddSectionModal" tabindex="-1" aria-labelledby="batchAddSectionModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title" id="batchAddSectionModalLabel"><i class="bi bi-plus-circle-fill me-2"></i>Batch Add Sections</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="sections.php" id="batchAddSectionForm">
                <div class="modal-body">
                    <input type="hidden" name="action" value="batch_add_section">

                    <div class="mb-3">
                        <label for="batch_program_id" class="form-label">Program</label>
                        <select class="form-select" id="batch_program_id" name="batch_program_id" required>
                            <option value="" disabled selected>Select Program</option>
                            <?php foreach ($active_programs as $program): ?>
                                <option value="<?php echo $program['program_id']; ?>" data-duration="<?php echo $program['duration']; ?>">
                                    <?php echo htmlspecialchars($program['program_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="year_level_batch" class="form-label">Year Level</label>
                        <input type="number" class="form-control" id="year_level_batch" name="year_level" min="1" max="5" required>
                    </div>
                    <div class="mb-3">
                        <label for="num_sections" class="form-label">Number of Sections to Add</label>
                        <input type="number" class="form-control" id="num_sections" name="num_sections" min="1" required>
                        <div class="form-text">e.g., Enter '4' to create the next 4 sections (B, C, D, E).</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">Create Sections</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- EDIT SECTION MODAL -->
<div class="modal fade" id="editSectionModal" tabindex="-1" aria-labelledby="editSectionModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header text-white">
                <h5 class="modal-title" id="editSectionModalLabel"><i class="bi bi-pencil-square me-2"></i>Edit Section</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="sections.php" id="editSectionForm">
                <div class="modal-body">
                    <input type="hidden" name="action" value="edit_section">
                    <input type="hidden" name="section_id" id="edit_section_id">
                    
                    <div class="mb-3">
                        <label class="form-label">Section Code (Preview)</label>
                        <input type="text" class="form-control" id="edit_section_code" disabled>
                    </div>
                    
                    <div class="mb-3">
                        <label for="edit_program_id" class="form-label">Program</label>
                        <select class="form-select" id="edit_program_id" name="program_id" required>
                            <?php foreach ($programs as $program): ?>
                                <option value="<?php echo $program['program_id']; ?>" data-duration="<?php echo $program['duration']; ?>" data-archived="<?php echo $program['archived']; ?>">
                                    <?php echo htmlspecialchars($program['program_name']); ?>
                                    <?php if ($program['archived'] == 1): ?> (Archived)<?php endif; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="edit_year_level" class="form-label">Year Level</label>
                        <input type="number" class="form-control" id="edit_year_level" name="year_level" min="1" max="5" required>
                    </div>
                    <div class="mb-3">
                        <label for="edit_section_name" class="form-label">Section Name (e.g., A, B)</label>
                        <input type="text" class="form-control" id="edit_section_name" name="section_name" maxlength="1" required>
                    </div>
                    <div class="mb-3">
                        <label for="edit_status" class="form-label">Status</label>
                        <select class="form-select" id="edit_status" name="status" required>
                            <option value="Active">Active</option>
                            <option value="Inactive">Inactive</option>
                        </select>
                    </div>
                    
                    <div id="archived-program-warning" class="alert alert-warning py-2" style="display: none;">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i> 
                        <strong>Warning:</strong> This section belongs to an archived program. You cannot set it to Active.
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

<!-- Scripts -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    var sectionsData = <?php echo $sections_json; ?>;
    var activeProgramsData = <?php echo $active_programs_json; ?>;

    // Confirmation forms (guard if element missing)
    var addForm = document.getElementById('addSectionForm');
    if (addForm) {
        addForm.addEventListener('submit', function (e) {
            if (!confirm("Are you sure you want to add this new section?")) e.preventDefault();
        });
    }
    var batchForm = document.getElementById('batchAddSectionForm');
    if (batchForm) {
        batchForm.addEventListener('submit', function (e) {
            var count = document.getElementById('num_sections').value;
            if (!confirm("Are you sure you want to create " + count + " new sections in a batch?")) e.preventDefault();
        });
    }
    var editForm = document.getElementById('editSectionForm');
    if (editForm) {
        editForm.addEventListener('submit', function (e) {
            if (!confirm("Are you sure you want to save changes to this section?")) e.preventDefault();
        });
    }

    // Edit modal prefill
    var editModalEl = document.getElementById('editSectionModal');
    if (editModalEl) {
        editModalEl.addEventListener('show.bs.modal', function (event) {
            var button = event.relatedTarget;
            var sectionId = button.getAttribute('data-id');
            var modal = this;

            modal.querySelector('#edit_section_code').value = 'Loading...';

            var section = sectionsData.find(s => s.section_id == sectionId);

            if (section) {
                modal.querySelector('#edit_section_id').value = section.section_id;
                modal.querySelector('#edit_section_code').value = section.section_code;
                modal.querySelector('#edit_year_level').value = section.year_level;
                modal.querySelector('#edit_section_name').value = section.section_name;
                modal.querySelector('#edit_program_id').value = section.program_id;
                modal.querySelector('#edit_status').value = section.status;

                var programSelect = modal.querySelector('#edit_program_id');
                var selectedOption = programSelect.selectedOptions[0];
                var duration = parseInt(selectedOption.dataset.duration) || 5;
                var programArchived = selectedOption.dataset.archived;

                modal.querySelector('#edit_year_level').max = duration;

                var warningDiv = modal.querySelector('#archived-program-warning');
                var activeOption = modal.querySelector('#edit_status option[value="Active"]');
                if (programArchived == 1) {
                    warningDiv.style.display = 'block';
                    if (activeOption) activeOption.disabled = true;
                    if (modal.querySelector('#edit_status').value === 'Active') {
                        modal.querySelector('#edit_status').value = 'Inactive';
                    }
                } else {
                    warningDiv.style.display = 'none';
                    if (activeOption) activeOption.disabled = false;
                }
            } else {
                modal.querySelector('#edit_section_code').value = 'Error loading data.';
            }
        });
    }

    // Update year max based on program duration
    function updateYearMax(selectElementId, yearInputId) {
        var programSelect = document.getElementById(selectElementId);
        var yearInput = document.getElementById(yearInputId);
        if (!programSelect || !yearInput) return;
        programSelect.addEventListener('change', function() {
            var selected = programSelect.selectedOptions[0];
            var duration = parseInt(selected.dataset.duration) || 5;
            yearInput.max = duration;
            if (parseInt(yearInput.value) > duration) yearInput.value = duration;
        });
        var selected = programSelect.selectedOptions[0];
        if (selected) yearInput.max = parseInt(selected.dataset.duration) || 5;
    }

    updateYearMax('program_id', 'year_level');
    updateYearMax('batch_program_id', 'year_level_batch');

    // Edit modal program change (archived warning)
    var editProgramSelect = document.getElementById('edit_program_id');
    if (editProgramSelect) {
        editProgramSelect.addEventListener('change', function() {
            var selected = this.selectedOptions[0];
            var duration = parseInt(selected.dataset.duration) || 5;
            var programArchived = selected.dataset.archived;
            var yearInput = document.getElementById('edit_year_level');
            if (yearInput) {
                yearInput.max = duration;
                if (parseInt(yearInput.value) > duration) yearInput.value = duration;
            }

            var warningDiv = document.getElementById('archived-program-warning');
            var statusSelect = document.getElementById('edit_status');
            var activeOption = statusSelect ? statusSelect.querySelector('option[value="Active"]') : null;

            if (programArchived == 1) {
                if (warningDiv) warningDiv.style.display = 'block';
                if (activeOption) activeOption.disabled = true;
                if (statusSelect && statusSelect.value === 'Active') statusSelect.value = 'Inactive';
            } else {
                if (warningDiv) warningDiv.style.display = 'none';
                if (activeOption) activeOption.disabled = false;
            }
        });
    }
</script>
</body>
</html>
