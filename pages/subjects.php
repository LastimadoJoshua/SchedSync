<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php"); 
    exit(); 
}
include '../db_connect.php';

// Flash helper
function set_flash($msg, $type = 'success') {
    $_SESSION['message'] = $msg;
    $_SESSION['status_msg'] = $type;
}

// --- Handle POST Actions ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // ---------------- ADD SUBJECT ---------------- 
    if (isset($_POST['action']) && $_POST['action'] === 'add') {
        $curriculum_id = intval($_POST['curriculum_id']);
        $subject_code = trim($_POST['subject_code']);
        $subject_title = trim($_POST['subject_title']);
        $units = floatval($_POST['units']);
        $semester = intval($_POST['semester']);

        if ($curriculum_id === 0 || empty($subject_code) || empty($subject_title) || $units <= 0 || $semester <= 0) {
            set_flash("All fields are required.", "danger");
        } else {
            $stmt = $conn->prepare("INSERT INTO subjects (subject_code, subject_title, units, semester, curriculum_id, archived) VALUES (?, ?, ?, ?, ?, 0)");
            $stmt->bind_param("ssdii", $subject_code, $subject_title, $units, $semester, $curriculum_id);
            if ($stmt->execute()) {
                set_flash("Subject **{$subject_title}** added successfully!", "success");
            } else {
                set_flash("Error adding subject: " . $stmt->error, "danger");
            }
            $stmt->close();
        }
        header("Location: subjects.php");
        exit();
    }

    // ---------------- EDIT SUBJECT ---------------- 
    if (isset($_POST['action']) && $_POST['action'] === 'edit') {
        $subject_id = intval($_POST['subject_id']);
        $curriculum_id = intval($_POST['curriculum_id']);
        $subject_code = trim($_POST['subject_code']);
        $subject_title = trim($_POST['subject_title']);
        $units = floatval($_POST['units']);
        $semester = intval($_POST['semester']);

        if ($subject_id === 0 || $curriculum_id === 0 || empty($subject_code) || empty($subject_title) || $units <= 0 || $semester <= 0) {
            set_flash("All fields are required for editing.", "danger");
        } else {
            $stmt = $conn->prepare("UPDATE subjects SET subject_code=?, subject_title=?, units=?, semester=?, curriculum_id=? WHERE subject_id=?");
            $stmt->bind_param("ssdiii", $subject_code, $subject_title, $units, $semester, $curriculum_id, $subject_id);
            if ($stmt->execute()) {
                set_flash("Subject **{$subject_title}** updated successfully!", "success");
            } else {
                set_flash("Error updating subject: " . $stmt->error, "danger");
            }
            $stmt->close();
        }
        header("Location: subjects.php");
        exit();
    }
}

// ---------------- TOGGLE ARCHIVE ----------------
if (isset($_GET['toggle'])) {
    $id = intval($_GET['toggle']);
    $res = $conn->query("SELECT subject_title, archived FROM subjects WHERE subject_id=$id");
    $row = $res->fetch_assoc();
    $newStatus = $row['archived'] == 1 ? 0 : 1;
    $stmt = $conn->prepare("UPDATE subjects SET archived=? WHERE subject_id=?");
    $stmt->bind_param("ii", $newStatus, $id);
    $stmt->execute();
    set_flash("Subject **{$row['subject_title']}** has been " . ($newStatus ? "deactivated" : "activated") . ".", "warning");
    $stmt->close();
    header("Location: subjects.php");
    exit();
}

// --- Clear Flash Message ---
if (isset($_GET['clear_flash']) && $_GET['clear_flash'] == '1') {
    unset($_SESSION['message']);
    unset($_SESSION['status_msg']);
    exit();
}

// Fetch flash messages
$status_msg = $_SESSION['status_msg'] ?? null;
$message = $_SESSION['message'] ?? null;

// Fetch curricula for dropdown
$curricula_result = $conn->query("SELECT c.curriculum_id, p.program_name, c.description, c.year_effective, c.year_level 
                                  FROM curriculum c
                                  JOIN program p ON c.program_id = p.program_id
                                  ORDER BY p.program_name, c.year_level, c.year_effective DESC");

// Fetch all subjects with curriculum info
$sql_subjects = "SELECT s.subject_id, s.subject_code, s.subject_title, s.units, s.semester, s.archived, s.curriculum_id,
                        c.description AS curriculum_desc, c.year_level, p.program_name
                 FROM subjects s
                 JOIN curriculum c ON s.curriculum_id = c.curriculum_id
                 JOIN program p ON c.program_id = p.program_id
                 ORDER BY p.program_name, c.year_level, s.semester, s.subject_title";
$result_subjects = $conn->query($sql_subjects);

$subjects = [];
if ($result_subjects->num_rows > 0) {
    while($row = $result_subjects->fetch_assoc()) {
        $subjects[] = $row;
    }
}

// Calculate statistics
$totalSubjects = count($subjects);
$activeSubjects = count(array_filter($subjects, fn($s) => $s['archived'] == 0));
$inactiveSubjects = count(array_filter($subjects, fn($s) => $s['archived'] == 1));

$subjects_json = json_encode($subjects);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Subject Management</title>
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
        font-size: 0.875rem;
    }

    .subject-code {
        font-weight: 600;
        color: var(--dark-color);
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .subject-code i {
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
        cursor: pointer;
        transition: all 0.2s;
    }

    .status-badge:hover {
        transform: scale(1.05);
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
                    <i class="bi bi-journal-bookmark-fill me-2"></i>Subject Management
                </h2>
                <p id="todayDate" class="mb-2 text-muted">View and manage all subjects</p>
            </div>
            <!-- Right Side -->
            <div>
                <div class="date-right text-end">
                    <button class="btn btn-light" data-bs-toggle="modal" data-bs-target="#addSubjectModal">
                        <i class="bi bi-plus-circle me-2"></i>Add Subject
                    </button>
                </div>
            </div>             
        </div>
    </div>

    <div class="container-fluid px-4">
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
                    <i class="bi bi-journal-bookmark-fill"></i>
                </div>
                <div class="stat-value"><?= $totalSubjects ?></div>
                <div class="stat-label">Total Subjects</div>
            </div>
            <div class="stat-card active">
                <div class="stat-icon">
                    <i class="bi bi-check-circle-fill"></i>
                </div>
                <div class="stat-value"><?= $activeSubjects ?></div>
                <div class="stat-label">Active</div>
            </div>
            <div class="stat-card inactive">
                <div class="stat-icon">
                    <i class="bi bi-x-circle-fill"></i>
                </div>
                <div class="stat-value"><?= $inactiveSubjects ?></div>
                <div class="stat-label">Inactive</div>
            </div>
        </div>

        <!-- Main Card -->
        <div class="main-card">
            <div class="card-header-custom">
                <h4><i class="bi bi-list-ul me-2"></i>All Subjects</h4>
            </div>

            <!-- Search Bar -->
            <div class="search-bar">
                <div class="search-box">
                    <i class="bi bi-search"></i>
                    <input type="text" id="searchBox" class="form-control" placeholder="Search by program, curriculum, or subject...">
                </div>
            </div>

            <!-- Table -->
            <div class="table-responsive">
                <table class="table table-custom">
                    <thead>
                        <tr>
                            <th>Subject Code</th>
                            <th>Title</th>
                            <th>Program</th>
                            <th>Curriculum</th>
                            <th>Year Level</th>
                            <th>Units</th>
                            <th>Semester</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="subjectsTableBody">
                    <?php if (count($subjects) > 0):
                    foreach($subjects as $row):
                        $status_class = $row['archived'] ? "status-inactive" : "status-active";
                        $status_text = $row['archived'] ? "Inactive" : "Active";
                        $status_icon = $row['archived'] ? "bi-x-circle-fill" : "bi-check-circle-fill";
                    ?>
                    <tr>
                        <td>
                            <div class="subject-code">
                                <i class="bi bi-journal-text"></i>
                                <?= htmlspecialchars($row['subject_code']) ?>
                            </div>
                        </td>
                        <td><?= htmlspecialchars($row['subject_title']) ?></td>
                        <td><?= htmlspecialchars($row['program_name']) ?></td>
                        <td><?= htmlspecialchars($row['curriculum_desc']) ?></td>
                        <td><?= htmlspecialchars($row['year_level']) ?></td>
                        <td><?= htmlspecialchars($row['units']) ?></td>
                        <td><?= htmlspecialchars($row['semester']) ?></td>
                        <td>
                            <span class="status-badge <?= $status_class ?>" 
                                  onclick="toggleArchive(<?= $row['subject_id'] ?>)"
                                  title="Click to toggle status">
                                <i class="bi <?= $status_icon ?>"></i>
                                <?= $status_text ?>
                            </span>
                        </td>
                        <td>
                            <div class="action-buttons">
                                <button class="btn-action btn-edit editSubjectBtn"
                                   data-id="<?= $row['subject_id'] ?>"
                                   data-code="<?= htmlspecialchars($row['subject_code'], ENT_QUOTES) ?>"
                                   data-title="<?= htmlspecialchars($row['subject_title'], ENT_QUOTES) ?>"
                                   data-units="<?= $row['units'] ?>"
                                   data-semester="<?= $row['semester'] ?>"
                                   data-curriculum="<?= $row['curriculum_id'] ?? '' ?>"
                                   data-bs-toggle="modal" 
                                   data-bs-target="#editSubjectModal"
                                   title="Edit Subject">
                                    <i class="bi bi-pencil-square"></i> Edit
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; else: ?>
                    <tr>
                        <td colspan="9">
                            <div class="empty-state">
                                <i class="bi bi-inbox"></i>
                                <h5>No Subjects Found</h5>
                                <p>Start by adding your first subject</p>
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

<!-- Add Subject Modal -->
<div class="modal fade" id="addSubjectModal" tabindex="-1" aria-hidden="true">
<div class="modal-dialog modal-dialog-centered">
<div class="modal-content">
<div class="modal-header bg-success text-white">
<h5 class="modal-title"><i class="bi bi-plus-circle me-2"></i>Add New Subject</h5>
<button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
</div>
<form method="POST" action="subjects.php" id="addSubjectForm">
<input type="hidden" name="action" value="add">
<div class="modal-body">
    <div class="mb-3">
        <label class="form-label">Curriculum</label>
        <select name="curriculum_id" class="form-select" required>
            <option value="">-- Select Curriculum --</option>
            <?php
            $curricula_result->data_seek(0);
            while($c = $curricula_result->fetch_assoc()): ?>
            <option value="<?= $c['curriculum_id'] ?>">
                <?= htmlspecialchars($c['program_name'] . " - " . $c['description'] . " (Year " . $c['year_level'] . ")") ?>
            </option>
            <?php endwhile; ?>
        </select>
    </div>
    <div class="mb-3">
        <label class="form-label">Subject Code</label>
        <input type="text" name="subject_code" class="form-control" placeholder="e.g., CS101" required>
    </div>
    <div class="mb-3">
        <label class="form-label">Subject Title</label>
        <input type="text" name="subject_title" class="form-control" placeholder="e.g., Introduction to Programming" required>
    </div>
    <div class="mb-3">
        <label class="form-label">Units</label>
        <input type="number" step="0.5" name="units" class="form-control" placeholder="e.g., 3" required>
    </div>
    <div class="mb-3">
        <label class="form-label">Semester</label>
        <select name="semester" class="form-select" required>
            <option value="">-- Select Semester --</option>
            <option value="1">1st Semester</option>
            <option value="2">2nd Semester</option>
        </select>
    </div>
</div>
<div class="modal-footer">
<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
<button type="submit" class="btn btn-success">Add Subject</button>
</div>
</form>
</div>
</div>
</div>

<!-- Edit Subject Modal -->
<div class="modal fade" id="editSubjectModal" tabindex="-1" aria-hidden="true">
<div class="modal-dialog modal-dialog-centered">
<div class="modal-content">
<div class="modal-header bg-warning text-white">
<h5 class="modal-title"><i class="bi bi-pencil-square me-2"></i>Edit Subject</h5>
<button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
</div>
<form method="POST" action="subjects.php" id="editSubjectForm">
<input type="hidden" name="action" value="edit">
<input type="hidden" name="subject_id" id="editSubjectId">
<div class="modal-body">
    <div class="mb-3">
        <label class="form-label">Curriculum</label>
        <select name="curriculum_id" class="form-select" id="editCurriculumId" required>
            <option value="">-- Select Curriculum --</option>
            <?php
            $curricula_result->data_seek(0);
            while($c = $curricula_result->fetch_assoc()): ?>
            <option value="<?= $c['curriculum_id'] ?>">
                <?= htmlspecialchars($c['program_name'] . " - " . $c['description'] . " (Year " . $c['year_level'] . ")") ?>
            </option>
            <?php endwhile; ?>
        </select>
    </div>
    <div class="mb-3">
        <label class="form-label">Subject Code</label>
        <input type="text" name="subject_code" class="form-control" id="editSubjectCode" required>
    </div>
    <div class="mb-3">
        <label class="form-label">Subject Title</label>
        <input type="text" name="subject_title" class="form-control" id="editSubjectTitle" required>
    </div>
    <div class="mb-3">
        <label class="form-label">Units</label>
        <input type="number" step="0.5" name="units" class="form-control" id="editUnits" required>
    </div>
    <div class="mb-3">
        <label class="form-label">Semester</label>
        <select name="semester" class="form-select" id="editSemester" required>
            <option value="">-- Select Semester --</option>
            <option value="1">1st Semester</option>
            <option value="2">2nd Semester</option>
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
const subjectsData = <?php echo $subjects_json; ?>;

// ===================================
// SEARCH FILTER
// ===================================
document.getElementById("searchBox").addEventListener("keyup", function() {
    let filter = this.value.toLowerCase();
    document.querySelectorAll("#subjectsTableBody tr").forEach(row => {
        row.style.display = row.innerText.toLowerCase().includes(filter) ? "" : "none";
    });
});

// ===================================
// PREFILL EDIT MODAL
// ===================================
document.querySelectorAll('.editSubjectBtn').forEach(btn => {
    btn.addEventListener('click', function() {
        document.getElementById('editSubjectId').value = this.getAttribute('data-id');
        document.getElementById('editSubjectCode').value = this.getAttribute('data-code');
        document.getElementById('editSubjectTitle').value = this.getAttribute('data-title');
        document.getElementById('editUnits').value = this.getAttribute('data-units');
        document.getElementById('editSemester').value = this.getAttribute('data-semester');

        let curriculumId = this.getAttribute('data-curriculum');
        let options = document.getElementById('editCurriculumId').options;
        for (let i=0; i<options.length; i++) {
            if (options[i].value == curriculumId) { 
                options[i].selected = true; 
                break; 
            }
        }
    });
});

// ===================================
// TOGGLE ARCHIVE
// ===================================
function toggleArchive(id) {
    if(confirm("⚠️ WARNING: Are you sure you want to toggle active/inactive status for this subject?")) {
        window.location.href = "subjects.php?toggle=" + id;
    }
}

// ===================================
// FORM CONFIRMATIONS
// ===================================
document.getElementById('addSubjectForm').addEventListener('submit', function(e) {
    if (!confirm("Are you sure you want to add this subject?")) {
        e.preventDefault();
    }
});

document.getElementById('editSubjectForm').addEventListener('submit', function(e) {
    if (!confirm("Are you sure you want to save changes to this subject?")) {
        e.preventDefault();
    }
});

// ===================================
// FLASH CLEAR HANDLER
// ===================================
document.addEventListener('DOMContentLoaded', function(){
    const closeFlashBtn = document.getElementById('close-flash');
    if (closeFlashBtn) {
        closeFlashBtn.addEventListener('click', function(){
            fetch(window.location.pathname + '?clear_flash=1', {method: 'GET', credentials: 'same-origin'}).catch(()=>{});
        });
    }
});
</script>

</body>
</html>