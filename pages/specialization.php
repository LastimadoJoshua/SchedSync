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

// --- Handle Add Specialization ---
if (isset($_POST['add_specialization'])) {
    $name = trim($_POST['specialization_name'] ?? '');
    $desc = trim($_POST['description'] ?? '');
    $program_id = intval($_POST['program_id'] ?? 0);

    if (empty($name) || empty($desc) || $program_id === 0) {
        set_flash("All fields are required for adding a specialization.", "danger");
    } else {
        $stmt = $conn->prepare("INSERT INTO specialization (specialization_name, description, program_id) VALUES (?, ?, ?)");
        $stmt->bind_param("ssi", $name, $desc, $program_id);

        if ($stmt->execute()) {
            set_flash("Specialization **{$name}** added successfully!", "success");
        } else {
            set_flash("Error adding specialization: " . $stmt->error, "danger");
        }
        $stmt->close();
    }
    header("Location: specialization.php");
    exit();
}

// --- Handle Edit Specialization ---
if (isset($_POST['edit_specialization'])) {
    $id = intval($_POST['specialization_id'] ?? 0);
    $name = trim($_POST['specialization_name'] ?? '');
    $desc = trim($_POST['description'] ?? '');

    if ($id === 0 || empty($name) || empty($desc)) {
        set_flash("Invalid data for updating specialization.", "danger");
    } else {
        $stmt = $conn->prepare("UPDATE specialization SET specialization_name=?, description=? WHERE specialization_id=?");
        $stmt->bind_param("ssi", $name, $desc, $id);

        if ($stmt->execute()) {
            set_flash("Specialization **{$name}** updated successfully!", "success");
        } else {
            set_flash("Error updating specialization: " . $stmt->error, "danger");
        }
        $stmt->close();
    }
    header("Location: specialization.php");
    exit();
}

// --- Handle Archive Specialization ---
if (isset($_GET['archive_id'])) {
    $id = intval($_GET['archive_id']);
    
    // Fetch name for flash message
    $name_res = $conn->query("SELECT specialization_name FROM specialization WHERE specialization_id=$id AND archived=0");
    $name = $name_res->fetch_assoc()['specialization_name'] ?? 'Item';

    $stmt = $conn->prepare("UPDATE specialization SET archived=1 WHERE specialization_id=?");
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        set_flash("Specialization **{$name}** archived successfully.", "warning");
    } else {
        set_flash("Error archiving specialization.", "danger");
    }
    $stmt->close();
    header("Location: specialization.php");
    exit();
}

// --- Clear Flash Message on User Close (consistent with previous file) ---
if (isset($_GET['clear_flash']) && $_GET['clear_flash'] == '1') {
    unset($_SESSION['message']);
    unset($_SESSION['status_msg']);
    exit();
}

// Retrieve flash messages (Clear after use)
$status_msg = $_SESSION['status_msg'] ?? null;
$message = $_SESSION['message'] ?? null;
unset($_SESSION['status_msg']);
unset($_SESSION['message']);

// Fetch all programs for the Add Modal dropdown
$programs_res = $conn->query("SELECT program_id, program_name FROM program ORDER BY program_name ASC");

// Fetch all active specializations for the table
$sql_table = "SELECT s.specialization_id, s.specialization_name, s.description, p.program_name 
              FROM specialization s 
              JOIN program p ON s.program_id = p.program_id
              WHERE s.archived = 0 ORDER BY p.program_name, s.specialization_name ASC";
$result_table = $conn->query($sql_table);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Specializations</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .custom-table-header {
            background-color: #f8f9fa;
        }
        .action-icon {
            cursor: pointer;
            font-size: 1.1rem;
            margin: 0 3px;
        }
        .edit-icon { color: orange; }
        .archive-icon { color: #dc3545; }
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
                        <h2 class="mb-0">Specializations</h2>
                        <p class="text-muted">Manage academic specializations linked to specific programs.</p>
                    </div>
                    <div>
                        <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addSpecializationModal">
                            <i class="bi bi-plus-circle"></i> Add Specialization
                        </button>
                    </div>
                </div>

                <?php if ($status_msg): ?>
                    <div class="alert alert-<?php echo htmlspecialchars($status_msg); ?> alert-dismissible fade show" role="alert">
                        <?php echo nl2br($message); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close" id="close-flash"></button>
                    </div>
                <?php endif; ?>

                <div class="card shadow-sm">
                    <div class="card-body">
                        <h4 class="card-title">Specialization List</h4>

                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead class="custom-table-header">
                                    <tr>
                                        <th style="width: 5%;">ID</th>
                                        <th style="width: 25%;">Specialization Name</th>
                                        <th style="width: 35%;">Description</th>
                                        <th style="width: 25%;">Program</th>
                                        <th style="width: 10%;">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    if ($result_table && $result_table->num_rows > 0):
                                        while ($row = $result_table->fetch_assoc()):
                                    ?>
                                        <tr>
                                            <td><?= htmlspecialchars($row['specialization_id']) ?></td>
                                            <td><?= htmlspecialchars($row['specialization_name']) ?></td>
                                            <td><?= htmlspecialchars($row['description']) ?></td>
                                            <td><?= htmlspecialchars($row['program_name']) ?></td>
                                            <td>
                                                <i class="bi bi-pencil-square action-icon edit-icon" 
                                                   data-bs-toggle="modal" 
                                                   data-bs-target="#editSpecializationModal" 
                                                   data-id="<?= $row['specialization_id'] ?>" 
                                                   data-name="<?= htmlspecialchars($row['specialization_name'], ENT_QUOTES) ?>" 
                                                   data-desc="<?= htmlspecialchars($row['description'], ENT_QUOTES) ?>"
                                                   title="Edit Specialization"></i>
                                                
                                                <i class="bi bi-archive action-icon archive-icon archive-btn" 
                                                   data-id="<?= $row['specialization_id'] ?>"
                                                   data-name="<?= htmlspecialchars($row['specialization_name'], ENT_QUOTES) ?>"
                                                   title="Archive Specialization"></i>
                                            </td>
                                        </tr>
                                    <?php endwhile; 
                                    else: ?>
                                        <tr><td colspan='5' class='text-center'>No specializations found.</td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

<div class="modal fade" id="addSpecializationModal" tabindex="-1" aria-labelledby="addModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title" id="addModalLabel"><i class="bi bi-plus-circle me-2"></i>Add New Specialization</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" id="addForm">
                <div class="modal-body">
                    <input type="hidden" name="add_specialization" value="1">
                    
                    <div class="mb-3">
                        <label for="add_name" class="form-label">Specialization Name</label>
                        <input type="text" name="specialization_name" id="add_name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label for="add_desc" class="form-label">Description</label>
                        <textarea name="description" id="add_desc" class="form-control" required></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="add_program_id" class="form-label">Program</label>
                        <select name="program_id" id="add_program_id" class="form-select" required>
                            <option value="">Select Program</option>
                            <?php
                            // Rewind and display programs
                            if ($programs_res && $programs_res->num_rows > 0) {
                                $programs_res->data_seek(0);
                                while ($p = $programs_res->fetch_assoc()) {
                                    echo "<option value='".$p['program_id']."'>".htmlspecialchars($p['program_name'])."</option>";
                                }
                            }
                            ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">Save Specialization</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="editSpecializationModal" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title" id="editModalLabel"><i class="bi bi-pencil-square me-2"></i>Edit Specialization</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" id="editForm">
                <div class="modal-body">
                    <input type="hidden" name="edit_specialization" value="1">
                    <input type="hidden" name="specialization_id" id="editSpecializationId">
                    
                    <div class="mb-3">
                        <label for="editSpecializationName" class="form-label">Specialization Name</label>
                        <input type="text" name="specialization_name" id="editSpecializationName" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label for="editSpecializationDesc" class="form-label">Description</label>
                        <textarea name="description" id="editSpecializationDesc" class="form-control" required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning">Update Specialization</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // ===================================
    // EDIT MODAL PREFILL
    // ===================================
    var editModal = document.getElementById('editSpecializationModal');
    editModal.addEventListener('show.bs.modal', function (event) {
        var button = event.relatedTarget;
        var id = button.getAttribute('data-id');
        var name = button.getAttribute('data-name');
        var desc = button.getAttribute('data-desc');

        document.getElementById('editSpecializationId').value = id;
        document.getElementById('editSpecializationName').value = name;
        document.getElementById('editSpecializationDesc').value = desc;
        // If you were to add Program ID editing, you'd pre-select the program here
    });

    // ===================================
    // CLIENT-SIDE CONFIRMATIONS
    // ===================================
    
    // 1. Add/Edit Form Confirmation
    document.getElementById('addForm').addEventListener('submit', function(event) {
        if (!confirm("Are you sure you want to add this new Specialization?")) {
            event.preventDefault();
        }
    });

    document.getElementById('editForm').addEventListener('submit', function(event) {
        if (!confirm("Are you sure you want to save changes to this Specialization?")) {
            event.preventDefault();
        }
    });
    
    // 2. Archive Confirmation Handler
    document.querySelectorAll('.archive-btn').forEach(function(el) {
        el.addEventListener('click', function(e){
            e.preventDefault();
            const id = el.getAttribute('data-id');
            const name = el.getAttribute('data-name') || 'this specialization';
            
            if (confirm(`⚠️ WARNING: Are you sure you want to archive specialization "${name}"? This action may affect linked records.`)) {
                window.location.href = `specialization.php?archive_id=${id}`;
            }
        });
    });

    // ===================================
    // FLASH CLEAR HANDLER
    // ===================================
    document.addEventListener('DOMContentLoaded', function(){
        const closeFlashBtn = document.getElementById('close-flash');
        if (closeFlashBtn) {
            closeFlashBtn.addEventListener('click', function(){
                // Call the endpoint to clear session flash message
                fetch(window.location.pathname + '?clear_flash=1', {method: 'GET', credentials: 'same-origin'}).catch(()=>{});
            });
        }
    });
</script>

</body>
</html>