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
    // SECURITY NOTE: While mysqli_real_escape_string is used, consider switching to prepared statements for security.
    $program_name = mysqli_real_escape_string($conn, $_POST['program_name']);
    $program_code = mysqli_real_escape_string($conn, $_POST['program_code']);
    $program_head = mysqli_real_escape_string($conn, $_POST['program_head']);
    $duration     = (int) $_POST['duration'];
    $description  = mysqli_real_escape_string($conn, $_POST['description']);

    $sql = "INSERT INTO program (program_name, program_code, program_head, duration, description) 
             VALUES ('$program_name', '$program_code', '$program_head', '$duration', '$description')";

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
    // SECURITY NOTE: While mysqli_real_escape_string is used, consider switching to prepared statements for security.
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

// --- Clear Flash Message on User Close (consistent with previous file) ---
if (isset($_GET['clear_flash']) && $_GET['clear_flash'] == '1') {
    unset($_SESSION['message']);
    unset($_SESSION['status_msg']);
    exit();
}

// Retrieve flash messages
$status_msg = $_SESSION['status_msg'] ?? null;
$message = $_SESSION['message'] ?? null;
unset($_SESSION['status_msg']);
unset($_SESSION['message']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Programs</title>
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
        .sort-button {
            border: none;
            background: none;
            color: inherit;
            padding: 0;
            margin-left: 5px;
        }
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
                        <h2 class="mb-0">Programs</h2>
                        <p class="text-muted">Manage academic programs, codes, and department heads.</p>
                    </div>
                    <div>
                        <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addModal">
                            <i class="bi bi-plus-circle"></i> Add Program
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
                        <h4 class="card-title">Program List</h4>
                        
                        <div class="mb-3">
                            <input type="text" id="searchBox" class="form-control w-50" placeholder="Search program name or code...">
                        </div>

                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead class="custom-table-header">
                                    <tr>
                                        <th>Program Name
                                            <button class="sort-button" title="Sort by Name"><i class="bi bi-arrow-down-up"></i></button>
                                        </th>
                                        <th>Program Code</th>
                                        <th>Department</th>
                                        <th>Duration (Yrs)</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="programTable">
                                    <?php
                                    $sql = "SELECT * FROM program ORDER BY program_name ASC"; 
                                    $result = $conn->query($sql);
                                    if ($result->num_rows > 0):
                                        while ($row = $result->fetch_assoc()):
                                    ?>
                                        <tr>
                                            <td><?= htmlspecialchars($row['program_name']) ?></td>
                                            <td><?= htmlspecialchars($row['program_code']) ?></td>
                                            <td><?= htmlspecialchars($row['program_head']) ?></td>
                                            <td><?= htmlspecialchars($row['duration']) ?></td>
                                            <td>
                                                <i class="bi bi-pencil-square action-icon edit-icon" 
                                                   data-bs-toggle="modal" 
                                                   data-bs-target="#editModal"
                                                   data-id="<?= $row['program_id'] ?>"
                                                   data-name="<?= htmlspecialchars($row['program_name'], ENT_QUOTES) ?>"
                                                   data-code="<?= htmlspecialchars($row['program_code'], ENT_QUOTES) ?>"
                                                   data-head="<?= htmlspecialchars($row['program_head'], ENT_QUOTES) ?>"
                                                   data-duration="<?= htmlspecialchars($row['duration'], ENT_QUOTES) ?>"
                                                   data-description="<?= htmlspecialchars($row['description'], ENT_QUOTES) ?>"
                                                   title="Edit Program"></i>
                                                
                                                <i class="bi bi-archive action-icon archive-icon" 
                                                   onclick="archiveProgram(<?= $row['program_id'] ?>, '<?= htmlspecialchars($row['program_name'], ENT_QUOTES) ?>')"
                                                   title="Archive Program"></i>
                                            </td>
                                        </tr>
                                    <?php endwhile; 
                                    else: ?>
                                        <tr><td colspan='5' class='text-center'>No programs found</td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

<div class="modal fade" id="addModal" tabindex="-1" aria-labelledby="addModalLabel" aria-hidden="true">
    <div class="modal-dialog">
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
                        <textarea name="description" id="add_description" class="form-control" placeholder="A brief description of the program."></textarea>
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
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title" id="editModalLabel"><i class="bi bi-pencil-square me-2"></i>Edit Program</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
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
                        <textarea name="description" id="edit_description" class="form-control"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning">Update Program</button>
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
    const editModal = document.getElementById('editModal');
    editModal.addEventListener('show.bs.modal', event => {
        const button = event.relatedTarget; // Button that triggered the modal
        
        // Get values from button data-attributes
        const id = button.getAttribute('data-id');
        const name = button.getAttribute('data-name');
        const code = button.getAttribute('data-code');
        const head = button.getAttribute('data-head');
        const duration = button.getAttribute('data-duration');
        const description = button.getAttribute('data-description');

        // Fill the form fields
        document.getElementById('edit_id').value = id;
        document.getElementById('edit_name').value = name;
        document.getElementById('edit_code').value = code;
        document.getElementById('edit_head').value = head;
        document.getElementById('edit_duration').value = duration;
        document.getElementById('edit_description').value = description;
    });

    // ===================================
    // CLIENT-SIDE CONFIRMATIONS
    // ===================================
    
    // Confirmation for Add Program
    document.getElementById('addForm').addEventListener('submit', function(event) {
        if (!confirm("Are you sure you want to add this program?")) {
            event.preventDefault();
        }
    });

    // Confirmation for Edit Program
    document.getElementById('editForm').addEventListener('submit', function(event) {
        if (!confirm("Are you sure you want to update this program?")) {
            event.preventDefault();
        }
    });

    // Confirmation for Archive Program
    function archiveProgram(id, name) {
        if (confirm(`⚠️ WARNING: Are you sure you want to archive program "${name}"? This action may be irreversible or affect linked data.`)) {
            // Redirect to a handling script (e.g., archive_program.php)
            window.location.href = "archive_program.php?id=" + id;
        }
    }

    // ===================================
    // SEARCH FILTER
    // ===================================
    document.getElementById("searchBox").addEventListener("keyup", function() {
        let filter = this.value.toLowerCase();
        let rows = document.querySelectorAll("#programTable tr");
        rows.forEach(row => {
            // Check if any column text contains the filter text
            row.style.display = row.innerText.toLowerCase().includes(filter) ? "" : "none";
        });
    });

    // ===================================
    // FLASH CLEAR HANDLER (Must be after the content is loaded)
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