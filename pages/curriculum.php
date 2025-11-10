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
        $year_effective = intval($_POST['year_effective']);
        $description = trim($_POST['description']);

        $res = $conn->query("SELECT duration FROM program WHERE program_id = $program_id");
        $row_duration = $res->fetch_assoc();
        $duration = $row_duration['duration'] ?? 4;
        if($year_effective < 1 || $year_effective > $duration){
            set_flash("Invalid year level for this program.", "danger");
            header("Location: curriculum.php");
            exit();
        }

        if ($program_id === 0 || empty($year_effective) || empty($description)) {
            set_flash("Program, Year Effective, and Description are required.", "danger");
        } else {
            $stmt = $conn->prepare("INSERT INTO curriculum (program_id, year_effective, description, archived) VALUES (?, ?, ?, 0)");
            $stmt->bind_param("iis", $program_id, $year_effective, $description);
            if ($stmt->execute()) {
                set_flash("Curriculum added successfully!", "success");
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
        $year_effective = intval($_POST['year_effective']);
        $description = trim($_POST['description']);

        $res = $conn->query("SELECT duration FROM program WHERE program_id = $program_id");
        $row_duration = $res->fetch_assoc();
        $duration = $row_duration['duration'] ?? 4;
        if($year_effective < 1 || $year_effective > $duration){
            set_flash("Invalid year level for this program.", "danger");
            header("Location: curriculum.php");
            exit();
        }

        if ($curriculum_id === 0 || $program_id === 0 || empty($year_effective) || empty($description)) {
            set_flash("Invalid data for updating curriculum.", "danger");
        } else {
            $stmt = $conn->prepare("UPDATE curriculum SET program_id=?, year_effective=?, description=? WHERE curriculum_id=?");
            $stmt->bind_param("iisi", $program_id, $year_effective, $description, $curriculum_id);
            if ($stmt->execute()) {
                set_flash("Curriculum updated successfully!", "success");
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
    $res = $conn->query("SELECT description, archived FROM curriculum WHERE curriculum_id=$id");
    $row = $res->fetch_assoc();
    $newStatus = $row['archived'] == 1 ? 0 : 1;
    $stmt = $conn->prepare("UPDATE curriculum SET archived=? WHERE curriculum_id=?");
    $stmt->bind_param("ii", $newStatus, $id);
    $stmt->execute();
    set_flash("Curriculum **{$row['description']}** has been " . ($newStatus ? "archived" : "activated") . ".", "info");
    $stmt->close();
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
unset($_SESSION['status_msg']);
unset($_SESSION['message']);

// Fetch programs for dropdown
$programs_result = $conn->query("SELECT program_id, program_name, duration FROM program ORDER BY program_name ASC");

// Fetch all curricula
$sql_curricula = "SELECT c.curriculum_id, c.description, c.year_effective, c.archived, p.program_name, p.duration 
                  FROM curriculum c 
                  LEFT JOIN program p ON c.program_id = p.program_id
                  ORDER BY p.program_name, c.year_effective DESC";
$result_curricula = $conn->query($sql_curricula);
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
:root { --primary-color: #4472C4; }
body { background-color: #f8f9fa; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
.custom-table-header { background: linear-gradient(135deg, var(--primary-color) 0%, #5a8dd4 100%); color: white; font-weight: 600; }
.custom-table-header th { border: none; padding: 1rem; }
.table-hover tbody tr:hover { background-color: #f1f3f5; cursor: pointer; }
#searchBox { border-radius: 25px; padding: 0.7rem 1.5rem; border: 2px solid #e9ecef; transition: all 0.3s; }
#searchBox:focus { border-color: var(--primary-color); box-shadow: 0 0 0 0.2rem rgba(68, 114, 196, 0.25); }
.status-badge { cursor: pointer; font-size: 1.2rem; }
.action-icon { cursor: pointer; font-size: 1.2rem; margin-left: 10px; }
.status-active { color: #198754; }
.status-archived { color: #dc3545; }
</style>
</head>
<body>

<?php include '../menu-header-sidebar/header.php'; ?> 
<div class="d-flex">
<?php include '../menu-header-sidebar/adminsidebar1.php'; ?> 

<div class="flex-grow-1 p-4">
<div class="container-fluid">

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-0"><i class="bi bi-book-half text-primary me-2"></i>Curriculum Overview</h2>
        <p class="text-muted">View and manage all curricula</p>
    </div>
    <div>
        <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addCurriculumModal">
            <i class="bi bi-plus-circle me-2"></i>Add Curriculum
        </button>
    </div>
</div>

<?php if ($status_msg): ?>
<div class="alert alert-<?php echo htmlspecialchars($status_msg); ?> alert-dismissible fade show">
    <?php echo nl2br($message); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="card">
<div class="card-body">
<div class="d-flex justify-content-between align-items-center mb-3">
    <div class="w-50">
        <input type="text" id="searchBox" class="form-control" placeholder="Search by program or description...">
    </div>
</div>

<div class="table-responsive">
<table class="table table-hover align-middle mb-0">
<thead class="custom-table-header">
<tr>
    <th>Program</th>
    <th>Description</th>
    <th>Year Effective</th>
    <th>Actions</th>
</tr>
</thead>
<tbody id="curriculumTableBody">
<?php if ($result_curricula->num_rows > 0):
while($row = $result_curricula->fetch_assoc()):
    $archived = $row['archived'] ? true : false;
    $status_class = $archived ? "status-archived" : "status-active";
    $status_icon = $archived ? "bi-x-circle-fill" : "bi-check-circle-fill";
?>
<tr class="curriculum-row" data-id="<?= $row['curriculum_id'] ?>">
    <td><?= htmlspecialchars($row['program_name']) ?></td>
    <td><?= htmlspecialchars($row['description']) ?></td>
    <td><?= htmlspecialchars($row['year_effective']) ?></td>
    <td>
        <i class="bi <?= $status_icon ?> action-icon <?= $status_class ?>" 
           title="<?= $archived ? 'Archived' : 'Active' ?>" 
           onclick="toggleArchived(event, <?= $row['curriculum_id'] ?>)"></i>
        <i class="bi bi-pencil-square action-icon text-warning editBtn" 
           data-id="<?= $row['curriculum_id'] ?>"
           data-program="<?= $row['program_name'] ?>"
           data-year="<?= $row['year_effective'] ?>"
           data-duration="<?= $row['duration'] ?>"
           data-desc="<?= htmlspecialchars($row['description'], ENT_QUOTES) ?>"
           data-bs-toggle="modal" data-bs-target="#editCurriculumModal"
           title="Edit Curriculum"></i>
    </td>
</tr>
<?php endwhile; else: ?>
<tr><td colspan="4" class="text-center py-4">No curricula found.</td></tr>
<?php endif; ?>
</tbody>
</table>
</div>
</div>
</div>

</div>
</div>
</div>
<!-- Add Curriculum Modal -->
<div class="modal fade" id="addCurriculumModal" tabindex="-1">
<div class="modal-dialog">
<div class="modal-content">
<div class="modal-header bg-success text-white">
<h5 class="modal-title">Add Curriculum</h5>
<button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
</div>
<form method="POST" action="curriculum.php">
<input type="hidden" name="action" value="add">
<div class="modal-body">
    <div class="mb-3">
        <label>Program</label>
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
        <label>Year Effective</label>
        <select name="year_effective" class="form-select" id="addYearSelect" required>
            <option value="">-- Select Year Level --</option>
        </select>
    </div>
    <div class="mb-3">
        <label>Description</label>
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

<!-- Edit Curriculum Modal -->
<div class="modal fade" id="editCurriculumModal" tabindex="-1">
<div class="modal-dialog">
<div class="modal-content">
<div class="modal-header bg-warning text-dark">
<h5 class="modal-title">Edit Curriculum</h5>
<button type="button" class="btn-close" data-bs-dismiss="modal"></button>
</div>
<form method="POST" action="curriculum.php">
<input type="hidden" name="action" value="edit">
<input type="hidden" name="curriculum_id" id="editCurriculumId">
<div class="modal-body">
    <div class="mb-3">
        <label>Program</label>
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
        <label>Year Effective</label>
        <select name="year_effective" class="form-select" id="editYearSelect" required>
            <option value="">-- Select Year Level --</option>
        </select>
    </div>
    <div class="mb-3">
        <label>Description</label>
        <input type="text" name="description" id="editDescription" class="form-control" required>
    </div>
</div>
<div class="modal-footer">
<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
<button type="submit" class="btn btn-warning">Save Changes</button>
</div>
</form>
</div>
</div>
</div>

<!-- Subjects Modal -->
<div class="modal fade" id="subjectsModal" tabindex="-1">
<div class="modal-dialog modal-lg">
<div class="modal-content">
<div class="modal-header bg-primary text-white">
<h5 class="modal-title">Subjects under Curriculum</h5>
<button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
</div>
<div class="modal-body" id="subjectsModalBody">
<!-- Subjects will be loaded here -->
<div class="text-center text-muted">Loading...</div>
</div>
<div class="modal-footer">
<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
</div>
</div>
</div>
</div>

<!-- Add/Edit Curriculum Modals (keep as in your code) -->
<!-- ... -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Search filter
document.getElementById("searchBox").addEventListener("keyup", function() {
    let filter = this.value.toLowerCase();
    document.querySelectorAll("#curriculumTableBody tr").forEach(row => {
        row.style.display = row.innerText.toLowerCase().includes(filter) ? "" : "none";
    });
});

// Populate year levels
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

// Add modal year select
let addProgramSelect = document.querySelector('#addProgramSelect');
let addYearSelect = document.querySelector('#addYearSelect');
addProgramSelect.addEventListener('change', function() {
    populateYearLevels(addProgramSelect, addYearSelect);
});

// Prefill edit modal
document.querySelectorAll('.editBtn').forEach(btn => {
    btn.addEventListener('click', function(e) {
        e.stopPropagation();
        document.getElementById('editCurriculumId').value = this.getAttribute('data-id');
        document.getElementById('editDescription').value = this.getAttribute('data-desc');
        let programName = this.getAttribute('data-program');
        let programDuration = this.getAttribute('data-duration');
        let year = this.getAttribute('data-year');
        let options = document.getElementById('editProgramSelect').options;
        for (let i=0; i<options.length; i++) {
            if (options[i].text === programName) { options[i].selected = true; break; }
        }
        populateYearLevels(document.getElementById('editProgramSelect'), document.getElementById('editYearSelect'), year);
    });
});

// Toggle Archived
function toggleArchived(e, id) {
    e.stopPropagation();
    if(confirm("Are you sure you want to toggle archived status?")) {
        window.location.href = "curriculum.php?toggle=" + id;
    }
}

// --- Subjects Modal ---
document.querySelectorAll('.curriculum-row').forEach(row => {
    row.addEventListener('click', function() {
        let curriculumId = this.dataset.id;
        let subjectsBody = document.getElementById('subjectsModalBody');
        subjectsBody.innerHTML = '<div class="text-center text-muted">Loading...</div>';
        fetch('get_subjects.php?curriculum_id=' + curriculumId)
        .then(res => res.text())
        .then(html => { subjectsBody.innerHTML = html; })
        .catch(err => { subjectsBody.innerHTML = '<p class="text-danger">Error loading subjects.</p>'; console.error(err); });
        let modal = new bootstrap.Modal(document.getElementById('subjectsModal'));
        modal.show();
    });
});
</script>
</body>
</html>
