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
            $stmt->bind_param("sssii", $subject_code, $subject_title, $units, $semester, $curriculum_id);
            if ($stmt->execute()) {
                set_flash("Subject added successfully!", "success");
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
            $stmt->bind_param("sssiii", $subject_code, $subject_title, $units, $semester, $curriculum_id, $subject_id);
            if ($stmt->execute()) {
                set_flash("Subject updated successfully!", "success");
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
    set_flash("Subject **{$row['subject_title']}** has been " . ($newStatus ? "deactivated" : "activated") . ".", "info");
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
unset($_SESSION['status_msg']);
unset($_SESSION['message']);

// Fetch curricula for dropdown
$curricula_result = $conn->query("SELECT c.curriculum_id, p.program_name, c.description, c.year_effective, c.year_level 
                                  FROM curriculum c
                                  JOIN program p ON c.program_id = p.program_id
                                  ORDER BY p.program_name, c.year_level, c.year_effective DESC");

// Fetch all subjects with curriculum info
$sql_subjects = "SELECT s.subject_id, s.subject_code, s.subject_title, s.units, s.semester, s.archived, 
                        c.description AS curriculum_desc, c.year_level, p.program_name
                 FROM subjects s
                 JOIN curriculum c ON s.curriculum_id = c.curriculum_id
                 JOIN program p ON c.program_id = p.program_id
                 ORDER BY p.program_name, c.year_level, s.semester, s.subject_title";
$result_subjects = $conn->query($sql_subjects);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Subjects Management</title>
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
.status-badge { padding: 0.5rem 1rem; border-radius: 20px; font-weight: 500; cursor: pointer; }
.status-badge-active { background-color: #d1e7dd; color: #0f5132; }
.status-badge-inactive { background-color: #fff3cd; color: #664d03; }
.action-icon { cursor: pointer; font-size: 1.2rem; margin-left: 5px; }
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
        <h2 class="mb-0"><i class="bi bi-journal-bookmark text-primary me-2"></i>Subjects Overview</h2>
        <p class="text-muted">View and manage all subjects</p>
    </div>
    <div>
        <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addSubjectModal">
            <i class="bi bi-plus-circle me-2"></i>Add Subject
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
        <input type="text" id="searchBox" class="form-control" placeholder="Search by program, curriculum, or subject...">
    </div>
</div>

<div class="table-responsive">
<table class="table table-hover align-middle mb-0">
<thead class="custom-table-header">
<tr>
    <th>Program</th>
    <th>Curriculum</th>
    <th>Year Level</th>
    <th>Subject Code</th>
    <th>Title</th>
    <th>Units</th>
    <th>Semester</th>
    <th>Status</th>
    <th style="width: 120px;">Actions</th>
</tr>
</thead>
<tbody id="subjectsTableBody">
<?php if ($result_subjects->num_rows > 0):
while($row = $result_subjects->fetch_assoc()):
    $status_class = $row['archived'] ? "status-badge-inactive" : "status-badge-active";
    $status_text = $row['archived'] ? "Inactive" : "Active";
?>
<tr>
    <td><?= htmlspecialchars($row['program_name']) ?></td>
    <td><?= htmlspecialchars($row['curriculum_desc']) ?></td>
    <td><?= htmlspecialchars($row['year_level']) ?></td>
    <td><?= htmlspecialchars($row['subject_code']) ?></td>
    <td><?= htmlspecialchars($row['subject_title']) ?></td>
    <td><?= htmlspecialchars($row['units']) ?></td>
    <td><?= htmlspecialchars($row['semester']) ?></td>
    <td>
        <span class="status-badge <?= $status_class ?>" onclick="toggleArchive(<?= $row['subject_id'] ?>)">
            <?= $status_text ?>
        </span>
    </td>
    <td>
       <i class="bi bi-pencil-square action-icon text-warning editSubjectBtn"
   data-id="<?= $row['subject_id'] ?>"
   data-code="<?= htmlspecialchars($row['subject_code'], ENT_QUOTES) ?>"
   data-title="<?= htmlspecialchars($row['subject_title'], ENT_QUOTES) ?>"
   data-units="<?= $row['units'] ?>"
   data-semester="<?= $row['semester'] ?>"
   data-curriculum="<?= $row['curriculum_id'] ?? '' ?>"
   data-bs-toggle="modal" data-bs-target="#editSubjectModal"
   title="Edit Subject"></i>
    </td>
</tr>
<?php endwhile; else: ?>
<tr><td colspan="9" class="text-center py-4">No subjects found.</td></tr>
<?php endif; ?>
</tbody>
</table>
</div>
</div>
</div>

</div>
</div>
</div>

<!-- Add Subject Modal -->
<div class="modal fade" id="addSubjectModal" tabindex="-1" aria-hidden="true">
<div class="modal-dialog">
<div class="modal-content">
<div class="modal-header bg-success text-white">
<h5 class="modal-title">Add New Subject</h5>
<button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
</div>
<form method="POST" action="subjects.php">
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
        <input type="text" name="subject_code" class="form-control" required>
    </div>
    <div class="mb-3">
        <label class="form-label">Subject Title</label>
        <input type="text" name="subject_title" class="form-control" required>
    </div>
    <div class="mb-3">
        <label class="form-label">Units</label>
        <input type="number" step="0.5" name="units" class="form-control" required>
    </div>
    <div class="mb-3">
        <label class="form-label">Semester</label>
        <input type="number" name="semester" max="2" min="1" class="form-control" required>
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
<div class="modal-dialog">
<div class="modal-content">
<div class="modal-header bg-warning text-dark">
<h5 class="modal-title">Edit Subject</h5>
<button type="button" class="btn-close" data-bs-dismiss="modal"></button>
</div>
<form method="POST" action="subjects.php">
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
        <input type="number" name="semester" max="2" min="1" class="form-control" id="editSemester" required>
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

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Search filter
document.getElementById("searchBox").addEventListener("keyup", function() {
    let filter = this.value.toLowerCase();
    document.querySelectorAll("#subjectsTableBody tr").forEach(row => {
        row.style.display = row.innerText.toLowerCase().includes(filter) ? "" : "none";
    });
});

// Prefill Edit Modal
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
            if (options[i].value == curriculumId) { options[i].selected = true; break; }
        }
    });
});

// Toggle Archive
function toggleArchive(id) {
    if(confirm("Are you sure you want to toggle active/inactive status?")) {
        window.location.href = "subjects.php?toggle=" + id;
    }
}
</script>
</body>
</html>
