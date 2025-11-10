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
        set_flash("Student **{$name}** {$action}!", "info");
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
unset($_SESSION['status_msg'], $_SESSION['message']);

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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Students</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root { --primary-color: #4472C4; }
        body { background-color: #f8f9fa; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .custom-table-header { background: linear-gradient(135deg, var(--primary-color) 0%, #5a8dd4 100%); color: white; font-weight: 600; }
        .custom-table-header th { border: none; padding: 1rem; }
        .action-icon { cursor: pointer; font-size: 1.2rem; margin: 0 5px; transition: all 0.2s; }
        .action-icon:hover { transform: scale(1.2); }
        .edit-icon { color: #ff9800; }
        .edit-icon:hover { color: #f57c00; }
        .archive-icon { color: #dc3545; }
        .archive-icon:hover { color: #bd2130; }
        .unarchive-icon { color: #0d6efd; }
        .unarchive-icon:hover { color: #0a58ca; }
        .status-badge-active { background-color: #d1e7dd; color: #0f5132; padding: 0.5rem 1rem; border-radius: 20px; font-weight: 500; }
        .status-badge-archived { background-color: #fff3cd; color: #664d03; padding: 0.5rem 1rem; border-radius: 20px; font-weight: 500; }
        .card { border: none; border-radius: 15px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        .btn { border-radius: 8px; padding: 0.5rem 1.2rem; font-weight: 500; transition: all 0.3s; }
        .btn:hover { transform: translateY(-2px); box-shadow: 0 4px 8px rgba(0,0,0,0.2); }
        .program-badge { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 0.5rem 1rem; border-radius: 20px; font-size: 0.85rem; font-weight: 600; }
        .page-title { color: #2c3e50; font-weight: 700; margin-bottom: 0.5rem; }
        .page-subtitle { color: #6c757d; font-size: 1rem; }
        #searchBox { border-radius: 25px; padding: 0.7rem 1.5rem; border: 2px solid #e9ecef; }
        .import-instructions { background-color: #e7f3ff; border-left: 4px solid var(--primary-color); padding: 1rem; border-radius: 8px; }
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
                    <h2 class="page-title"><i class="bi bi-mortarboard-fill text-primary me-2"></i>Student Management</h2>
                    <p class="page-subtitle">Manage student accounts, programs, and sections</p>
                </div>
                <div class="d-flex align-items-center flex-wrap gap-2">
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#importExcelModal"><i class="bi bi-upload me-2"></i>Import Students</button>
                    <div class="dropdown">
                        <button class="btn btn-outline-success dropdown-toggle" type="button" id="exportDropdown" data-bs-toggle="dropdown"><i class="bi bi-download me-2"></i>Export Students</button>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item export-option" href="#" data-type="all"><i class="bi bi-file-earmark-spreadsheet me-2"></i>All Students</a></li>
                            <li><a class="dropdown-item export-option" href="#" data-type="active"><i class="bi bi-file-earmark-check me-2"></i>Active Only</a></li>
                        </ul>
                    </div>
                    <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addStudentModal"><i class="bi bi-person-plus-fill me-2"></i>Add Student</button>
                </div>
            </div>
            <?php if ($status_msg): ?>
                <div class="alert alert-<?= $status_msg ?> alert-dismissible fade show">
                    <strong><i class="bi bi-<?= $status_msg === 'success' ? 'check-circle' : 'info-circle' ?> me-2"></i></strong>
                    <?= nl2br($message) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" id="close-flash"></button>
                </div>
            <?php endif; ?>
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h4 class="card-title mb-0"><i class="bi bi-list-ul me-2"></i>Student Directory</h4>
                        <div class="w-50">
                            <input type="text" id="searchBox" class="form-control" placeholder="Search...">
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="custom-table-header">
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
                                <?php if ($result_students->num_rows > 0):
                                    while ($row = $result_students->fetch_assoc()):
                                        $is_archived = (int)$row['archived'] === 1;
                                        $status_class = $is_archived ? "status-badge-archived" : "status-badge-active";
                                        $archive_icon = $is_archived ? "bi-box-arrow-in-down unarchive-icon" : "bi-archive archive-icon";
                                        $program_display = $row['program_code'] ?? $row['program_name'] ?? '-';
                                        $year_section = ($row['year_level'] ?? '-') . ' - ' . ($row['section_name'] ?? '-');
                                ?>
                                    <tr>
                                        <td><strong><?= htmlspecialchars($row['full_name']) ?></strong></td>
                                        <td><?= htmlspecialchars($row['id_number']) ?></td>
                                        <td><?= htmlspecialchars($row['email']) ?></td>
                                        <td><span class="program-badge"><?= htmlspecialchars($program_display) ?></span></td>
                                        <td><?= htmlspecialchars($year_section) ?></td>
                                        <td><span class="badge <?= $status_class ?>"><?= $is_archived ? 'Archived' : 'Active' ?></span></td>
                                        <td>
                                            <i class="bi bi-pencil-square action-icon edit-icon" data-bs-toggle="modal" data-bs-target="#editStudentModal"
                                               data-id="<?= $row['user_id'] ?>" data-firstname="<?= htmlspecialchars($row['first_name'], ENT_QUOTES) ?>"
                                               data-lastname="<?= htmlspecialchars($row['last_name'], ENT_QUOTES) ?>" data-email="<?= htmlspecialchars($row['email'], ENT_QUOTES) ?>"
                                               data-idnum="<?= htmlspecialchars($row['id_number'], ENT_QUOTES) ?>" data-sectionid="<?= $row['section_id'] ?>"
                                               data-programid="<?= $row['program_id'] ?>" data-yearlevel="<?= htmlspecialchars($row['year_level'], ENT_QUOTES) ?>"
                                               data-status="<?= $row['archived'] ?>"></i>
                                            <i class="bi <?= $archive_icon ?> action-icon" onclick="toggleArchive(<?= $row['user_id'] ?>, <?= $row['archived'] ?>, '<?= htmlspecialchars($row['full_name'], ENT_QUOTES) ?>')"></i>
                                        </td>
                                    </tr>
                                <?php endwhile; else: ?>
                                    <tr><td colspan='7' class='text-center py-4'><i class="bi bi-inbox display-4 text-muted"></i><p class="text-muted mt-2">No students found</p></td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="importExcelModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><i class="bi bi-upload me-2"></i>Import Students</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="import_students.php" enctype="multipart/form-data" id="importForm">
                <div class="modal-body">
                    <div class="alert alert-success">
                        <div class="d-flex justify-content-between align-items-center">
                            <div><h6 class="mb-1"><i class="bi bi-file-earmark-arrow-down me-2"></i>Need a Template?</h6></div>
                            <a href="download_student_template.php" class="btn btn-success btn-sm"><i class="bi bi-download me-2"></i>Download</a>
                        </div>
                    </div>
                    <div class="import-instructions">
                        <h6><i class="bi bi-info-circle me-2"></i>Required Columns:</h6>
                        <ol>
                            <li>ID Number (Required)</li>
                            <li>First Name (Required)</li>
                            <li>Last Name (Required)</li>
                            <li>Email (Optional)</li>
                            <li>Section ID (Required)</li>
                        </ol>
                    </div>
                    <input type="file" name="excel_file" id="excel_file" accept=".xlsx,.xls" class="form-control" required>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-cloud-upload me-2"></i>Import</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="addStudentModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title"><i class="bi bi-person-plus-fill me-2"></i>Add Student</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="students.php" id="addForm">
                <input type="hidden" name="action" value="add">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3"><label>First Name</label><input type="text" name="first_name" class="form-control" required></div>
                        <div class="col-md-6 mb-3"><label>Last Name</label><input type="text" name="last_name" class="form-control" required></div>
                    </div>
                    <div class="mb-3"><label>Student ID</label><input type="text" name="id_number" class="form-control" required></div>
                    <div class="mb-3"><label>Email</label><input type="email" name="email" class="form-control" required></div>
                    <div class="mb-3">
                        <label>Program</label>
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
                    <div class="mb-3"><label>Year Level</label><select id="add_year" class="form-select" disabled required><option value="">-- Select Program First --</option></select></div>
                    <div class="mb-3"><label>Section</label><select name="section_id" id="add_section" class="form-select" disabled required><option value="">-- Select Year First --</option></select></div>
                    <div class="alert alert-info"><i class="bi bi-info-circle me-2"></i>Password: <code>@Student01</code></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">Create</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="editStudentModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title"><i class="bi bi-pencil-square me-2"></i>Edit Student</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="students.php" id="editForm">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="user_id" id="edit_id">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3"><label>First Name</label><input type="text" name="first_name" id="edit_firstname" class="form-control" required></div>
                        <div class="col-md-6 mb-3"><label>Last Name</label><input type="text" name="last_name" id="edit_lastname" class="form-control" required></div>
                    </div>
                    <div class="mb-3"><label>Student ID</label><input type="text" name="id_number" id="edit_idnum" class="form-control" required></div>
                    <div class="mb-3"><label>Email</label><input type="email" name="email" id="edit_email" class="form-control" required></div>
                    <div class="mb-3">
                        <label>Program</label>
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
                    <div class="mb-3"><label>Year Level</label><select id="edit_year" class="form-select" required><option value="">-- Select Program First --</option></select></div>
                    <div class="mb-3"><label>Section</label><select name="section_id" id="edit_section" class="form-select" required><option value="">-- Select Year First --</option></select></div>
                    <div class="mb-3"><label>Status</label><select name="archived" id="edit_status" class="form-select"><option value="0">Active</option><option value="1">Archived</option></select></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning">Update</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function toggleArchive(id, archived, name) {
    if (confirm(archived == 1 ? `Reactivate "${name}"?` : `Archive "${name}"?`)) {
        window.location.href = `students.php?toggle=${id}&status=${archived}`;
    }
}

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
            yearSelect.innerHTML = '<option value="">-- Select Year --</option>';
            data.forEach(year => yearSelect.innerHTML += `<option value="${year}">${year}</option>`);
            yearSelect.disabled = false;
        });
});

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
            data.forEach(s => sectionSelect.innerHTML += `<option value="${s.section_id}">${s.section_name}</option>`);
            sectionSelect.disabled = false;
        });
});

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
            yearSelect.innerHTML = '<option value="">-- Select Year --</option>';
            data.forEach(year => yearSelect.innerHTML += `<option value="${year}">${year}</option>`);
            yearSelect.disabled = false;
        });
});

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
            data.forEach(s => sectionSelect.innerHTML += `<option value="${s.section_id}">${s.section_name}</option>`);
            sectionSelect.disabled = false;
        });
});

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
    fetch(`get_year_levels.php?program_id=${programId}`)
        .then(r => r.json())
        .then(data => {
            const yearSelect = document.getElementById('edit_year');
            yearSelect.innerHTML = '<option value="">-- Select Year --</option>';
            data.forEach(year => yearSelect.innerHTML += `<option value="${year}" ${year == yearLevel ? 'selected' : ''}>${year}</option>`);
            yearSelect.disabled = false;
            return fetch(`get_sections.php?program_id=${programId}&year_level=${yearLevel}`);
        })
        .then(r => r.json())
        .then(data => {
            const sectionSelect = document.getElementById('edit_section');
            sectionSelect.innerHTML = '<option value="">-- Select Section --</option>';
            data.forEach(s => sectionSelect.innerHTML += `<option value="${s.section_id}" ${s.section_id == sectionId ? 'selected' : ''}>${s.section_name}</option>`);
            sectionSelect.disabled = false;
        });
});

document.getElementById("searchBox").addEventListener("keyup", function() {
    let filter = this.value.toLowerCase();
    document.querySelectorAll("#studentTableBody tr").forEach(row => {
        row.style.display = row.innerText.toLowerCase().includes(filter) ? "" : "none";
    });
});

document.querySelectorAll('.export-option').forEach(btn => {
    btn.addEventListener('click', function (e) {
        e.preventDefault();
        const exportType = this.getAttribute('data-type');
        window.location.href = `export_students.php?type=${exportType}`;
    });
});

document.getElementById('addForm').addEventListener('submit', function(e) {
    if (!confirm("Create this student?")) e.preventDefault();
});

document.getElementById('editForm').addEventListener('submit', function(e) {
    if (!confirm("Save changes?")) e.preventDefault();
});

document.getElementById('importForm').addEventListener('submit', function(e) {
    if (!confirm("Import students from Excel?")) e.preventDefault();
});

document.getElementById('close-flash')?.addEventListener('click', function() {
    fetch(window.location.pathname + '?clear_flash=1').catch(()=>{});
});
</script>
</body>
</html>