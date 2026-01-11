<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php"); 
    exit(); 
}
include '../db_connect.php';

// Flash helpers (Standardized to status_msg/message)
function set_flash($msg, $type = 'success') {
    $_SESSION['message'] = $msg;
    $_SESSION['status_msg'] = $type;
}

// --- Handle Add Program form ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_program'])) {
    $program_name = mysqli_real_escape_string($conn, $_POST['program_name']);
    $program_code = mysqli_real_escape_string($conn, $_POST['program_code']);
    $program_head = mysqli_real_escape_string($conn, $_POST['program_head']);
    $duration     = (int) $_POST['duration'];
    $description  = mysqli_real_escape_string($conn, $_POST['description']);

    // NOTE: Default 'archived' field should be 0 (active) in INSERT
    $sql = "INSERT INTO program (program_name, program_code, program_head, duration, description, archived) 
             VALUES ('$program_name', '$program_code', '$program_head', '$duration', '$description', 0)";

    if ($conn->query($sql) === TRUE) {
        set_flash("Program **{$program_name}** added successfully!", "success");
    } else {
        set_flash("Error adding program: " . $conn->error, "danger");
    }

    header("Location: programs.php");
    exit();
}

// --- Handle Edit Program form ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit_program'])) {
    $id           = (int) $_POST['program_id'];
    $program_name = mysqli_real_escape_string($conn, $_POST['program_name']);
    $program_code = mysqli_real_escape_string($conn, $_POST['program_code']);
    $program_head = mysqli_real_escape_string($conn, $_POST['program_head']);
    $duration     = (int) $_POST['duration'];
    $description  = mysqli_real_escape_string($conn, $_POST['description']);

    $sql = "UPDATE program 
            SET program_name='$program_name', 
                program_code='$program_code', 
                program_head='$program_head', 
                duration='$duration', 
                description='$description'
            WHERE program_id=$id";

    if ($conn->query($sql) === TRUE) {
        set_flash("Program **{$program_name}** updated successfully!", "success");
    } else {
        set_flash("Error updating program: " . $conn->error, "danger");
    }

    header("Location: programs.php");
    exit();
}

// --- NEW BLOCK: Handle Archive/Unarchive Program & Sections ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['archive_program'])) {
    $program_id = (int) $_POST['program_id'];
    $action_status = (int) $_POST['archive_status']; // 1 for archive, 0 for unarchive
    
    // Determine the user-facing text
    $action_verb = ($action_status === 1) ? 'archived' : 'unarchived';

    $conn->begin_transaction();
    $program_name = '';

    try {
        // 1. Get Program Name for the flash message
        $sql_name = "SELECT program_name FROM program WHERE program_id = ?";
        $stmt_name = $conn->prepare($sql_name);
        $stmt_name->bind_param("i", $program_id);
        $stmt_name->execute();
        $result_name = $stmt_name->get_result();
        if ($row = $result_name->fetch_assoc()) {
            $program_name = $row['program_name'];
        }
        $stmt_name->close();

        if (empty($program_name)) {
            throw new Exception("Program not found.");
        }

        // 2. Archive the Program itself (Using 'archived' field name)
        $sql_program = "UPDATE program SET archived = ? WHERE program_id = ?";
        $stmt_program = $conn->prepare($sql_program);
        $stmt_program->bind_param("ii", $action_status, $program_id);
        if (!$stmt_program->execute()) {
            throw new Exception("Error updating program status: " . $stmt_program->error);
        }
        $stmt_program->close();

        // 3. Archive/Unarchive all Sections belonging to this Program
        // Assumes 'section' table is linked by 'program_id' and uses 'archived' field
        $sql_sections = "UPDATE section SET archived = ? WHERE program_id = ?";
        $stmt_sections = $conn->prepare($sql_sections);
        $stmt_sections->bind_param("ii", $action_status, $program_id);
        if (!$stmt_sections->execute()) {
            throw new Exception("Error updating linked sections status: " . $stmt_sections->error);
        }
        $section_count = $stmt_sections->affected_rows;
        $stmt_sections->close();
        
        // Commit the transaction
        $conn->commit();

        set_flash("Program **{$program_name}** and **{$section_count}** linked section(s) successfully **{$action_verb}**!", "success");

    } catch (Exception $e) {
        // Rollback on error
        $conn->rollback();
        set_flash("Failed to {$action_verb} program: " . $e->getMessage(), "danger");
    }

    header("Location: programs.php");
    exit();
}
// --- END NEW BLOCK ---

// --- Clear Flash Message on User Close ---
if (isset($_GET['clear_flash']) && $_GET['clear_flash'] == '1') {
    unset($_SESSION['message']);
    unset($_SESSION['status_msg']);
    exit();
}

// Fetch all ACTIVE programs (archived = 0)
$sql = "SELECT * FROM program WHERE archived = 0 ORDER BY program_name ASC"; 
$result = $conn->query($sql);
$programs = [];
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $programs[] = $row;
    }
}

// Calculate statistics
$totalPrograms = count($programs);
$programs_json = json_encode($programs);

// Retrieve flash messages
$status_msg = $_SESSION['status_msg'] ?? null;
$message = $_SESSION['message'] ?? null;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Program Management</title>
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

        .stat-card .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 0.5rem;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin-bottom: 0.75rem;
            background: rgba(16, 185, 129, 0.1);
            color: var(--primary-green);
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

        .program-name {
            font-weight: 600;
            color: var(--dark-color);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .program-name i {
            color: var(--primary-green);
        }

        .program-code-badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 0.375rem;
            background: rgba(16, 185, 129, 0.1);
            color: var(--dark-green);
            font-weight: 600;
            font-size: 0.875rem;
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
    </style>
</head>
<body>

    <?php include '../menu-header-sidebar/header.php'; ?> 

    <div class="d-flex">
        <?php include '../menu-header-sidebar/adminsidebar1.php'; ?> 

        <div class="flex-grow-1">
            
            <div id="formContainer" class="p-1 border bg-white rounded mb-4">
                <div class="date-container d-flex justify-content-between align-items-center p-3 shadow-sm rounded">
                    <div class="date-left">
                        <h2 class="h5 d-flex align-items-center mb-1">
                            <i class="bi bi-mortarboard-fill me-2"></i>Program Management
                        </h2>
                        <p id="todayDate" class="mb-2 text-muted">Manage academic programs, codes, and department heads</p>
                    </div>
                    <div>
                        <div class="date-right text-end">
                            <button class="btn btn-light" data-bs-toggle="modal" data-bs-target="#addModal">
                                <i class="bi bi-plus-circle me-2"></i>Add Program
                            </button>
                        </div>
                    </div>             
                </div>
            </div>

            <div class="container-fluid px-4">
                <?php if ($status_msg): ?>
                    <div class="alert alert-<?php echo htmlspecialchars($status_msg); ?> alert-dismissible fade show" role="alert">
                        <?php echo nl2br($message); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close" id="close-flash"></button>
                    </div>
                    <?php 
                    // Session variables are UNSET by the JS fetch handler, not here.
                    // Keep the original clearing logic simple (e.g., unset on click, or rely on page load if needed).
                    // For now, I'll remove the immediate unset here to avoid clearing it before it's displayed on redirect.
                    // The JS section already handles a clean dismissal.
                    ?>
                <?php endif; ?>

                <div class="stats-container">
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="bi bi-mortarboard-fill"></i>
                        </div>
                        <div class="stat-value"><?= $totalPrograms ?></div>
                        <div class="stat-label">Total Active Programs</div>
                    </div>
                </div>

                <div class="main-card">
                    <div class="card-header-custom">
                        <h4><i class="bi bi-list-ul me-2"></i>All Programs (Active)</h4>
                    </div>

                    <div class="search-bar">
                        <div class="search-box">
                            <i class="bi bi-search"></i>
                            <input type="text" id="searchBox" class="form-control" placeholder="Search program name or code...">
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-custom">
                            <thead>
                                <tr>
                                    <th>
                                        <span class="sortable-header" onclick="sortTable(0)">
                                            Program Name
                                            <i class="bi bi-arrow-down-up sort-icon" id="arrow-0"></i>
                                        </span>
                                    </th>
                                    <th>
                                        <span class="sortable-header" onclick="sortTable(1)">
                                            Program Code
                                            <i class="bi bi-arrow-down-up sort-icon" id="arrow-1"></i>
                                        </span>
                                    </th>
                                    <th>
                                        <span class="sortable-header" onclick="sortTable(2)">
                                            Department
                                            <i class="bi bi-arrow-down-up sort-icon" id="arrow-2"></i>
                                        </span>
                                    </th>
                                    <th>
                                        <span class="sortable-header" onclick="sortTable(3)">
                                            Duration (Yrs)
                                            <i class="bi bi-arrow-down-up sort-icon" id="arrow-3"></i>
                                        </span>
                                    </th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="programTable">
                                <?php if (count($programs) > 0): ?>
                                    <?php foreach ($programs as $row): ?>
                                        <tr>
                                            <td>
                                                <div class="program-name">
                                                    <i class="bi bi-mortarboard-fill"></i>
                                                    <?= htmlspecialchars($row['program_name']) ?>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="program-code-badge"><?= htmlspecialchars($row['program_code']) ?></span>
                                            </td>
                                            <td><?= htmlspecialchars($row['program_head']) ?></td>
                                            <td><?= htmlspecialchars($row['duration']) ?></td>
                                            <td>
                                                <div class="action-buttons">
                                                    <button class="btn-action btn-edit" 
                                                        data-bs-toggle="modal" 
                                                        data-bs-target="#editModal"
                                                        data-id="<?= $row['program_id'] ?>"
                                                        data-name="<?= htmlspecialchars($row['program_name'], ENT_QUOTES) ?>"
                                                        data-code="<?= htmlspecialchars($row['program_code'], ENT_QUOTES) ?>"
                                                        data-head="<?= htmlspecialchars($row['program_head'], ENT_QUOTES) ?>"
                                                        data-duration="<?= htmlspecialchars($row['duration'], ENT_QUOTES) ?>"
                                                        data-description="<?= htmlspecialchars($row['description'], ENT_QUOTES) ?>"
                                                        title="Edit Program">
                                                         <i class="bi bi-pencil-square"></i> Edit
                                                     </button>
                                                     
                                                     <button class="btn-action btn-archive" 
                                                         onclick="archiveProgram(<?= $row['program_id'] ?>, '<?= htmlspecialchars($row['program_name'], ENT_QUOTES) ?>')"
                                                         title="Archive Program">
                                                         <i class="bi bi-archive"></i> Archive
                                                     </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="5">
                                            <div class="empty-state">
                                                <i class="bi bi-inbox"></i>
                                                <h5>No Active Programs Found</h5>
                                                <p>Start by adding your first program or check your archived list.</p>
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

<div class="modal fade" id="addModal" tabindex="-1" aria-labelledby="addModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title" id="addModalLabel"><i class="bi bi-plus-circle me-2"></i>Add New Program</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="addForm" action="programs.php" method="POST">
                <div class="modal-body">
                    <input type="hidden" name="add_program" value="1">
                    
                    <div class="mb-3">
                        <label for="add_name" class="form-label">Program Name</label>
                        <input type="text" name="program_name" id="add_name" class="form-control" placeholder="e.g., Bachelor of Science in Information Technology" required>
                    </div>
                    <div class="mb-3">
                        <label for="add_code" class="form-label">Program Code</label>
                        <input type="text" name="program_code" id="add_code" class="form-control" placeholder="e.g., BSIT" required>
                    </div>
                    <div class="mb-3">
                        <label for="add_head" class="form-label">Department/Program Head</label>
                        <input type="text" name="program_head" id="add_head" class="form-control" placeholder="e.g., College of Computing" required>
                    </div>
                    <div class="mb-3">
                        <label for="add_duration" class="form-label">Duration (Years)</label>
                        <input type="number" name="duration" id="add_duration" class="form-control" placeholder="e.g., 4" min="1" required>
                    </div>
                    <div class="mb-3">
                        <label for="add_description" class="form-label">Description</label>
                        <textarea name="description" id="add_description" class="form-control" rows="3" placeholder="A brief description of the program..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">Save Program</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="editModal" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-warning text-white">
                <h5 class="modal-title" id="editModalLabel"><i class="bi bi-pencil-square me-2"></i>Edit Program</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="editForm" action="programs.php" method="POST">
                <div class="modal-body">
                    <input type="hidden" name="edit_program" value="1">
                    <input type="hidden" name="program_id" id="edit_id">
                    
                    <div class="mb-3">
                        <label for="edit_name" class="form-label">Program Name</label>
                        <input type="text" name="program_name" id="edit_name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label for="edit_code" class="form-label">Program Code</label>
                        <input type="text" name="program_code" id="edit_code" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label for="edit_head" class="form-label">Department/Program Head</label>
                        <input type="text" name="program_head" id="edit_head" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label for="edit_duration" class="form-label">Duration (Years)</label>
                        <input type="number" name="duration" id="edit_duration" class="form-control" min="1" required>
                    </div>
                    <div class="mb-3">
                        <label for="edit_description" class="form-label">Description</label>
                        <textarea name="description" id="edit_description" class="form-control" rows="3"></textarea>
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
    // Programs data for JavaScript
    const programsData = <?php echo $programs_json; ?>;

    // ===================================
    // EDIT MODAL PREFILL
    // ===================================
    const editModal = document.getElementById('editModal');
    editModal.addEventListener('show.bs.modal', event => {
        const button = event.relatedTarget;
        
        const id = button.getAttribute('data-id');
        const name = button.getAttribute('data-name');
        const code = button.getAttribute('data-code');
        const head = button.getAttribute('data-head');
        const duration = button.getAttribute('data-duration');
        const description = button.getAttribute('data-description');

        document.getElementById('edit_id').value = id;
        document.getElementById('edit_name').value = name;
        document.getElementById('edit_code').value = code;
        document.getElementById('edit_head').value = head;
        document.getElementById('edit_duration').value = duration;
        document.getElementById('edit_description').value = description;
    });

    // ===================================
    // CLIENT-SIDE CONFIRMATIONS & ARCHIVE POST SUBMISSION (MODIFIED)
    // ===================================
    
    document.getElementById('addForm').addEventListener('submit', function(event) {
        if (!confirm("Are you sure you want to add this program?")) {
            event.preventDefault();
        }
    });

    document.getElementById('editForm').addEventListener('submit', function(event) {
        if (!confirm("Are you sure you want to update this program?")) {
            event.preventDefault();
        }
    });

    // MODIFIED: Archives program and triggers POST request to current page
    function archiveProgram(id, name) {
        if (confirm(`⚠️ WARNING: Are you sure you want to archive program "${name}"? This action will also archive all linked sections.`)) {
            // Create a temporary form for POST submission
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = 'programs.php'; // Submit to the current page

            // Hidden field for the action flag
            const inputAction = document.createElement('input');
            inputAction.type = 'hidden';
            inputAction.name = 'archive_program';
            inputAction.value = '1';

            // Hidden field for the Program ID
            const inputId = document.createElement('input');
            inputId.type = 'hidden';
            inputId.name = 'program_id';
            inputId.value = id;
            
            // Hidden field for archive status (1 = archive)
            const inputStatus = document.createElement('input');
            inputStatus.type = 'hidden';
            inputStatus.name = 'archive_status';
            inputStatus.value = '1';

            form.appendChild(inputAction);
            form.appendChild(inputId);
            form.appendChild(inputStatus);
            
            // Append and submit the form
            document.body.appendChild(form);
            form.submit();
        }
    }

    // ===================================
    // SEARCH FILTER
    // ===================================
    document.getElementById("searchBox").addEventListener("keyup", function() {
        let filter = this.value.toLowerCase();
        let rows = document.querySelectorAll("#programTable tr");
        rows.forEach(row => {
            row.style.display = row.innerText.toLowerCase().includes(filter) ? "" : "none";
        });
    });

    // ===================================
    // SORTING LOGIC
    // ===================================
    let sortDirections = [true, true, true, true]; // true = ascending

    function sortTable(colIndex) {
        const table = document.getElementById("programTable");
        const rows = Array.from(table.rows);
        let asc = sortDirections[colIndex];
        
        rows.sort((a, b) => {
            let valA = a.cells[colIndex].innerText.trim().toLowerCase();
            let valB = b.cells[colIndex].innerText.trim().toLowerCase();
            
            // For numeric column (duration)
            if (colIndex === 3) {
                valA = parseInt(valA) || 0;
                valB = parseInt(valB) || 0;
            }
            
            if (typeof valA === 'number') {
                return asc ? valA - valB : valB - valA;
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
    // FLASH CLEAR HANDLER
    // ===================================
    document.addEventListener('DOMContentLoaded', function(){
        const closeFlashBtn = document.getElementById('close-flash');
        if (closeFlashBtn) {
            closeFlashBtn.addEventListener('click', function(){
                // Sends a GET request to clear the session variables cleanly
                fetch(window.location.pathname + '?clear_flash=1', {method: 'GET', credentials: 'same-origin'}).catch(()=>{});
            });
        }
    });
</script>

</body>
</html>