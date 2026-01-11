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

    // ---------------- ADD CURRICULUM ---------------- 
    if (isset($_POST['action']) && $_POST['action'] === 'add') {
        $program_id = intval($_POST['program_id']);
        $year_level = intval($_POST['year_level']); // RENAMED VARIABLE
        $description = trim($_POST['description']);

        // SECURITY FIX/IMPROVEMENT: Use prepared statement for fetching duration
        $stmt_duration = $conn->prepare("SELECT duration FROM program WHERE program_id = ?");
        $stmt_duration->bind_param("i", $program_id);
        $stmt_duration->execute();
        $res = $stmt_duration->get_result();
        $row_duration = $res->fetch_assoc();
        $duration = $row_duration['duration'] ?? 4;
        $stmt_duration->close();

    

        if ($program_id === 0 || empty($year_level) || empty($description)) {
            set_flash("Program, Year Level, and Description are required.", "danger");
        } else {
            // SQL QUERY UPDATED: year_effective changed to year_level
            $stmt = $conn->prepare("INSERT INTO curriculum (program_id, year_level, description, archived) VALUES (?, ?, ?, 0)");
            $stmt->bind_param("iis", $program_id, $year_level, $description);
            if ($stmt->execute()) {
                set_flash("Curriculum **{$description}** added successfully!", "success");
            } else {
                set_flash("Error adding curriculum: " . $stmt->error, "danger");
            }
            $stmt->close();
        }
        header("Location: curriculum.php");
        exit();
    }

    // ---------------- EDIT CURRICULUM ---------------- 
    if (isset($_POST['action']) && $_POST['action'] === 'edit') {
        $curriculum_id = intval($_POST['curriculum_id']);
        $program_id = intval($_POST['program_id']);
        $year_level = intval($_POST['year_level']); // RENAMED VARIABLE
        $description = trim($_POST['description']);

        // SECURITY FIX/IMPROVEMENT: Use prepared statement for fetching duration
        $stmt_duration = $conn->prepare("SELECT duration FROM program WHERE program_id = ?");
        $stmt_duration->bind_param("i", $program_id);
        $stmt_duration->execute();
        $res = $stmt_duration->get_result();
        $row_duration = $res->fetch_assoc();
        $duration = $row_duration['duration'] ?? 4;
        $stmt_duration->close();
        
    

        if ($curriculum_id === 0 || $program_id === 0 || empty($year_level) || empty($description)) {
            set_flash("Invalid data for updating curriculum.", "danger");
        } else {
            // SQL QUERY UPDATED: year_effective changed to year_level
            $stmt = $conn->prepare("UPDATE curriculum SET program_id=?, year_level=?, description=? WHERE curriculum_id=?");
            $stmt->bind_param("iisi", $program_id, $year_level, $description, $curriculum_id);
            if ($stmt->execute()) {
                set_flash("Curriculum **{$description}** updated successfully!", "success");
            } else {
                set_flash("Error updating curriculum: " . $stmt->error, "danger");
            }
            $stmt->close();
        }
        header("Location: curriculum.php");
        exit();
    }
}

// ---------------- TOGGLE ARCHIVED ----------------
if (isset($_GET['toggle'])) {
    $id = intval($_GET['toggle']);
    
    // SECURITY FIX: Use prepared statement to fetch details before toggling
    $stmt_fetch = $conn->prepare("SELECT description, archived FROM curriculum WHERE curriculum_id=?");
    $stmt_fetch->bind_param("i", $id);
    $stmt_fetch->execute();
    $res = $stmt_fetch->get_result();
    $row = $res->fetch_assoc();
    $stmt_fetch->close();

    if ($row) {
        $newStatus = $row['archived'] == 1 ? 0 : 1;
        $stmt = $conn->prepare("UPDATE curriculum SET archived=? WHERE curriculum_id=?");
        $stmt->bind_param("ii", $newStatus, $id);
        $stmt->execute();
        set_flash("Curriculum **{$row['description']}** has been " . ($newStatus ? "archived" : "activated") . ".", "warning");
        $stmt->close();
    } else {
        set_flash("Curriculum not found.", "danger");
    }

    header("Location: curriculum.php");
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

// Fetch programs for dropdown
$programs_result = $conn->query("SELECT program_id, program_name, duration FROM program ORDER BY program_name ASC");

// Fetch all curricula
// SQL QUERY UPDATED: c.year_effective changed to c.year_level
$sql_curricula = "SELECT c.curriculum_id, c.description, c.year_level, c.archived, c.program_id, p.program_name, p.duration 
                  FROM curriculum c 
                  LEFT JOIN program p ON c.program_id = p.program_id
                  ORDER BY p.program_name, c.year_level DESC";
$result_curricula = $conn->query($sql_curricula);
$curricula = [];
if ($result_curricula->num_rows > 0) {
    while($row = $result_curricula->fetch_assoc()) {
        $curricula[] = $row;
    }
}

// Calculate statistics
$totalCurricula = count($curricula);
$activeCurricula = count(array_filter($curricula, fn($c) => $c['archived'] == 0));
$archivedCurricula = count(array_filter($curricula, fn($c) => $c['archived'] == 1));

$curricula_json = json_encode($curricula);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Curriculum Management</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
<style> 
    /* ================== CSS REMAINS UNCHANGED ================== */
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
        cursor: pointer;
    }

    .table-custom tbody tr:hover {
        background-color: #f0fdf4;
    }

    .table-custom tbody td {
        padding: 1rem;
        vertical-align: middle;
    }

    .curriculum-name {
        font-weight: 600;
        color: var(--dark-color);
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .curriculum-name i {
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
                    <i class="bi bi-book-half me-2"></i>Curriculum Management
                </h2>
                <p id="todayDate" class="mb-2 text-muted">View and manage all curricula</p>
            </div>
            <div>
                <div class="date-right text-end">
                    <button class="btn btn-light" data-bs-toggle="modal" data-bs-target="#addCurriculumModal">
                        <i class="bi bi-plus-circle me-2"></i>Add Curriculum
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
        <?php endif; ?>

        <div class="stats-container">
            <div class="stat-card total">
                <div class="stat-icon">
                    <i class="bi bi-book-half"></i>
                </div>
                <div class="stat-value"><?= $totalCurricula ?></div>
                <div class="stat-label">Total Curricula</div>
            </div>
            <div class="stat-card active">
                <div class="stat-icon">
                    <i class="bi bi-check-circle-fill"></i>
                </div>
                <div class="stat-value"><?= $activeCurricula ?></div>
                <div class="stat-label">Active</div>
            </div>
            <div class="stat-card archived">
                <div class="stat-icon">
                    <i class="bi bi-archive-fill"></i>
                </div>
                <div class="stat-value"><?= $archivedCurricula ?></div>
                <div class="stat-label">Archived</div>
            </div>
        </div>

        <div class="main-card">
            <div class="card-header-custom">
                <h4><i class="bi bi-list-ul me-2"></i>All Curricula</h4>
            </div>

            <div class="search-bar">
                <div class="search-box">
                    <i class="bi bi-search"></i>
                    <input type="text" id="searchBox" class="form-control" placeholder="Search by program or description...">
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-custom">
                    <thead>
                        <tr>
                            <th>Program</th>
                            <th>Description</th>
                            <th>Year Level</th> <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="curriculumTableBody">
                    <?php if (count($curricula) > 0):
                    foreach($curricula as $row):
                        $archived = $row['archived'] ? true : false;
                        $status_class = $archived ? "status-archived" : "status-active";
                        $status_icon = $archived ? "bi-archive-fill" : "bi-check-circle-fill";
                        $status_text = $archived ? "Archived" : "Active";
                    ?>
                    <tr class="curriculum-row" data-id="<?= $row['curriculum_id'] ?>">
                        <td>
                            <div class="curriculum-name">
                                <i class="bi bi-book-half"></i>
                                <?= htmlspecialchars($row['program_name']) ?>
                            </div>
                        </td>
                        <td><?= htmlspecialchars($row['description']) ?></td>
                        <td><?= htmlspecialchars($row['year_level']) ?></td> <td>
                            <span class="status-badge <?= $status_class ?>" 
                                    onclick="toggleArchived(event, <?= $row['curriculum_id'] ?>)" 
                                    title="Click to toggle status">
                                <i class="bi <?= $status_icon ?>"></i>
                                <?= $status_text ?>
                            </span>
                        </td>
                        <td>
                            <div class="action-buttons">
                                <button class="btn-action btn-edit editBtn" 
                                    data-id="<?= $row['curriculum_id'] ?>"
                                    data-program-id="<?= $row['program_id'] ?>"
                                    data-program="<?= htmlspecialchars($row['program_name']) ?>"
                                    data-year-level="<?= $row['year_level'] ?>" data-duration="<?= $row['duration'] ?>"
                                    data-desc="<?= htmlspecialchars($row['description'], ENT_QUOTES) ?>"
                                    data-bs-toggle="modal" 
                                    data-bs-target="#editCurriculumModal"
                                    onclick="event.stopPropagation()"
                                    title="Edit Curriculum">
                                     <i class="bi bi-pencil-square"></i> Edit
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; else: ?>
                    <tr>
                        <td colspan="5">
                            <div class="empty-state">
                                <i class="bi bi-inbox"></i>
                                <h5>No Curricula Found</h5>
                                <p>Start by adding your first curriculum</p>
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

<div class="modal fade" id="addCurriculumModal" tabindex="-1">
<div class="modal-dialog modal-dialog-centered">
<div class="modal-content">
<div class="modal-header bg-success text-white">
<h5 class="modal-title"><i class="bi bi-plus-circle me-2"></i>Add Curriculum</h5>
<button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
</div>
<form method="POST" action="curriculum.php" id="addCurriculumForm">
<input type="hidden" name="action" value="add">
<div class="modal-body">
    <div class="mb-3">
        <label class="form-label">Program</label>
        <select name="program_id" class="form-select" id="addProgramSelect" required>
            <option value="">-- Select Program --</option>
            <?php
            $programs_result->data_seek(0);
            while($p = $programs_result->fetch_assoc()): ?>
            <option value="<?= $p['program_id'] ?>" data-duration="<?= $p['duration'] ?>"><?= htmlspecialchars($p['program_name']) ?></option>
            <?php endwhile; ?>
        </select>
    </div>
    <div class="mb-3">
        <label class="form-label">Year Level</label> <select name="year_level" class="form-select" id="addYearSelect" required> <option value="">-- Select Year Level --</option>
        </select>
    </div>
    <div class="mb-3">
        <label class="form-label">Description</label>
        <input type="text" name="description" class="form-control" placeholder="Curriculum Name" required>
    </div>
</div>
<div class="modal-footer">
<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
<button type="submit" class="btn btn-success">Add Curriculum</button>
</div>
</form>
</div>
</div>
</div>

<div class="modal fade" id="editCurriculumModal" tabindex="-1">
<div class="modal-dialog modal-dialog-centered">
<div class="modal-content">
<div class="modal-header bg-warning text-white">
<h5 class="modal-title"><i class="bi bi-pencil-square me-2"></i>Edit Curriculum</h5>
<button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
</div>
<form method="POST" action="curriculum.php" id="editCurriculumForm">
<input type="hidden" name="action" value="edit">
<input type="hidden" name="curriculum_id" id="editCurriculumId">
<div class="modal-body">
    <div class="mb-3">
        <label class="form-label">Program</label>
        <select name="program_id" class="form-select" id="editProgramSelect" required>
            <option value="">-- Select Program --</option>
            <?php
            $programs_result->data_seek(0);
            while($p = $programs_result->fetch_assoc()): ?>
            <option value="<?= $p['program_id'] ?>" data-duration="<?= $p['duration'] ?>"><?= htmlspecialchars($p['program_name']) ?></option>
            <?php endwhile; ?>
        </select>
    </div>
    <div class="mb-3">
        <label class="form-label">Year Level</label> <select name="year_level" class="form-select" id="editYearSelect" required> <option value="">-- Select Year Level --</option>
        </select>
    </div>
    <div class="mb-3">
        <label class="form-label">Description</label>
        <input type="text" name="description" id="editDescription" class="form-control" required>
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

<div class="modal fade" id="subjectsModal" tabindex="-1">
<div class="modal-dialog modal-lg">
<div class="modal-content">
<div class="modal-header bg-primary text-white">
<h5 class="modal-title"><i class="bi bi-list-check me-2"></i>Subjects under Curriculum</h5>
<button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
</div>
<div class="modal-body" id="subjectsModalBody">
<div class="text-center text-muted">Loading...</div>
</div>
<div class="modal-footer">
<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
</div>
</div>
</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
const curriculaData = <?php echo $curricula_json; ?>;

// ===================================
// SEARCH FILTER
// ===================================
document.getElementById("searchBox").addEventListener("keyup", function() {
    let filter = this.value.toLowerCase();
    document.querySelectorAll("#curriculumTableBody tr").forEach(row => {
        row.style.display = row.innerText.toLowerCase().includes(filter) ? "" : "none";
    });
});

// ===================================
// POPULATE YEAR LEVELS
// ===================================
function populateYearLevels(selectProgram, targetYearSelect, selectedYear = null) {
    let duration = parseInt(selectProgram.options[selectProgram.selectedIndex].dataset.duration) || 4;
    targetYearSelect.innerHTML = '<option value="">-- Select Year Level --</option>';
    for(let i=1; i<=duration; i++){
        let opt = document.createElement('option');
        opt.value = i;
        opt.text = i;
        if(selectedYear && selectedYear == i) opt.selected = true;
        targetYearSelect.add(opt);
    }
}

// ===================================
// ADD MODAL YEAR SELECT
// ===================================
let addProgramSelect = document.querySelector('#addProgramSelect');
let addYearSelect = document.querySelector('#addYearSelect');
addProgramSelect.addEventListener('change', function() {
    populateYearLevels(addProgramSelect, addYearSelect);
});

// ===================================
// EDIT MODAL YEAR SELECT
// ===================================
let editProgramSelect = document.querySelector('#editProgramSelect');
let editYearSelect = document.querySelector('#editYearSelect');
editProgramSelect.addEventListener('change', function() {
    populateYearLevels(editProgramSelect, editYearSelect);
});

// ===================================
// PREFILL EDIT MODAL
// ===================================
document.querySelectorAll('.editBtn').forEach(btn => {
    btn.addEventListener('click', function(e) {
        e.stopPropagation();
        
        document.getElementById('editCurriculumId').value = this.getAttribute('data-id');
        document.getElementById('editDescription').value = this.getAttribute('data-desc');
        
        let programId = this.getAttribute('data-program-id');
        let yearLevel = this.getAttribute('data-year-level'); // RENAMED DATA ATTRIBUTE
        
        // Set the program select
        document.getElementById('editProgramSelect').value = programId;
        
        // Populate and set year levels
        populateYearLevels(document.getElementById('editProgramSelect'), document.getElementById('editYearSelect'), yearLevel);
    });
});

// ===================================
// TOGGLE ARCHIVED
// ===================================
function toggleArchived(e, id) {
    e.stopPropagation();
    if(confirm("⚠️ WARNING: Are you sure you want to toggle the archived status of this curriculum?")) {
        window.location.href = "curriculum.php?toggle=" + id;
    }
}

// ===================================
// SUBJECTS MODAL (ROW CLICK)
// ===================================
document.querySelectorAll('.curriculum-row').forEach(row => {
    row.addEventListener('click', function() {
        let curriculumId = this.dataset.id;
        let subjectsBody = document.getElementById('subjectsModalBody');
        subjectsBody.innerHTML = '<div class="text-center text-muted"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div><p class="mt-2">Loading subjects...</p></div>';
        
        fetch('get_subjects.php?curriculum_id=' + curriculumId)
        .then(res => res.text())
        .then(html => { 
            subjectsBody.innerHTML = html; 
        })
        .catch(err => { 
            subjectsBody.innerHTML = '<div class="alert alert-danger"><i class="bi bi-exclamation-triangle-fill me-2"></i>Error loading subjects.</div>'; 
            console.error(err); 
        });
        
        let modal = new bootstrap.Modal(document.getElementById('subjectsModal'));
        modal.show();
    });
});

// ===================================
// FORM CONFIRMATIONS
// ===================================
document.getElementById('addCurriculumForm').addEventListener('submit', function(e) {
    if (!confirm("Are you sure you want to add this curriculum?")) {
        e.preventDefault();
    }
});

document.getElementById('editCurriculumForm').addEventListener('submit', function(e) {
    if (!confirm("Are you sure you want to save changes to this curriculum?")) {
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