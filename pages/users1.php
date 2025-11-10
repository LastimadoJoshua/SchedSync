<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php"); 
    exit(); 
}
include '../db_connect.php';
require __DIR__ . '/../vendor/autoload.php';
use PhpOffice\PhpSpreadsheet\IOFactory;

// Flash helpers
function set_flash($msg, $type = 'success') {
    $_SESSION['message'] = $msg;
    $_SESSION['status_msg'] = $type;
}

// --- Handle Actions ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // ---------------- ADD USER ---------------- 
    if (isset($_POST['action']) && $_POST['action'] === 'add') {
        $first_name = trim($_POST['first_name']);
        $last_name = trim($_POST['last_name']);
        $id_number = trim($_POST['id_number']);
        $email = trim($_POST['email']);
        $raw_password = $_POST['password'];
        $role_id = intval($_POST['role_id']);

        if (empty($first_name) || empty($last_name) || empty($id_number) || empty($email) || empty($raw_password) || $role_id === 0) {
            set_flash("All fields are required for adding a user.", "danger");
        } else {
            $password = password_hash($raw_password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (first_name, last_name, id_number, email, password, role_id, archived) VALUES (?,?,?,?,?,0)");
            $stmt->bind_param("ssssi", $first_name, $last_name, $id_number, $email, $password);
            
            if ($stmt->execute()) {
                set_flash("User **{$first_name} {$last_name}** added successfully!", "success");
            } else {
                set_flash("Error adding user: " . $stmt->error, "danger");
            }
            $stmt->close();
        }
        header("Location: users.php");
        exit();
    }

    // ---------------- EDIT USER ----------------
    if (isset($_POST['action']) && $_POST['action'] === 'edit') {
        $user_id = intval($_POST['user_id']);
        $first_name = trim($_POST['first_name']);
        $last_name = trim($_POST['last_name']);
        $id_number = trim($_POST['id_number']);
        $email = trim($_POST['email']);
        $role_id = intval($_POST['role_id']);
        $archived = intval($_POST['archived']);

        if ($user_id === 0 || empty($first_name) || empty($last_name) || empty($id_number) || empty($email) || $role_id === 0) {
            set_flash("Invalid data for updating user.", "danger");
        } else {
            $stmt = $conn->prepare("UPDATE users SET first_name=?, last_name=?, id_number=?, email=?, role_id=?, archived=? WHERE user_id=?");
            $stmt->bind_param("ssssi", $first_name, $last_name, $id_number, $email, $role_id, $archived, $user_id);
            
            if ($stmt->execute()) {
                set_flash("User **{$first_name} {$last_name}** updated successfully!", "success");
            } else {
                set_flash("Error updating user: " . $stmt->error, "danger");
            }
            $stmt->close();
        }
        header("Location: users.php");
        exit();
    }

    // ---------------- IMPORT USERS FROM EXCEL ----------------
    if (isset($_POST['import_users']) && isset($_FILES['excel_file'])) {
        $file = $_FILES['excel_file']['tmp_name'];
        $imported_count = 0;

        if ($file && $_FILES['excel_file']['error'] == UPLOAD_ERR_OK) {
            try {
                $spreadsheet = IOFactory::load($file);
                $sheet = $spreadsheet->getActiveSheet();
                $rows = $sheet->toArray();

                // Start transaction for efficiency
                $conn->begin_transaction(); 
                $stmt = $conn->prepare("INSERT INTO users (id_number, first_name, last_name, email, password, role_id, archived) VALUES (?, ?, ?, ?, ?, 0)");

                // Skip the first row (headers)
                foreach ($rows as $index => $row) {
                    if ($index == 0 || empty($row[0])) continue; // Skip header and empty rows

                    $id_number = trim($row[0] ?? '');
                    $first_name = trim($row[1] ?? '');
                    $last_name = trim($row[2] ?? '');
                    $email = trim($row[3] ?? '');
                    $raw_password = trim($row[4] ?? 'password'); // Use a default password if missing
                    $role_id = intval($row[5] ?? 0);
                    $password = password_hash($raw_password, PASSWORD_DEFAULT);

                    // Skip row if essential data is missing or role is invalid
                    if (empty($id_number) || empty($first_name) || empty($last_name) || $role_id === 0) continue; 

                    $stmt->bind_param("ssssi", $id_number, $first_name, $last_name, $email, $password, $role_id);
                    $stmt->execute();
                    
                    if ($stmt->affected_rows > 0) {
                        $imported_count++;
                    }
                }
                $stmt->close();
                $conn->commit();
                
                set_flash("Successfully imported **{$imported_count}** users from Excel!", "success");

            } catch (\Exception $e) {
                $conn->rollback();
                set_flash("Excel import failed: " . $e->getMessage(), "danger");
            }

        } else {
            set_flash("Please upload a valid Excel file.", "danger");
        }
        header("Location: users.php");
        exit();
    }
}

// ---------------- EXPORT USERS ----------------
if (isset($_POST['export_users'])) {
    // Logic to export users based on search or all
    // This could be implemented using PHPSpreadsheet or similar libraries
}

// ---------------- TOGGLE ARCHIVE ----------------
if (isset($_GET['toggle'])) {
    $id = intval($_GET['toggle']);
    $archived = intval($_GET['status']); // Current status
    $newStatus = ($archived == 1) ? 0 : 1; // Target status
    $action = ($newStatus == 0) ? 'unarchived' : 'archived';

    // Fetch name for flash message
    $name_res = $conn->query("SELECT CONCAT(first_name, ' ', last_name) AS full_name FROM users WHERE user_id=$id");
    $name = $name_res->fetch_assoc()['full_name'] ?? 'User';

    $stmt = $conn->prepare("UPDATE users SET archived=? WHERE user_id=?");
    $stmt->bind_param("ii", $newStatus, $id);
    
    if ($stmt->execute()) {
        set_flash("User **{$name}** has been **{$action}** successfully.", "info");
    } else {
        set_flash("Error toggling user status.", "danger");
    }
    $stmt->close();
    header("Location: users.php");
    exit();
}

// --- Clear Flash Message on User Close ---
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

// Fetch roles once for modals
$roles_result = $conn->query("SELECT role_id, role_name FROM roles ORDER BY role_name ASC");

// Fetch all users for the table
$sql_users = "SELECT u.user_id, CONCAT(u.first_name, ' ', u.last_name) AS full_name, u.email, u.id_number, u.archived, r.role_id, r.role_name 
              FROM users u 
              LEFT JOIN roles r ON u.role_id = r.role_id
              ORDER BY u.first_name ASC, u.last_name ASC";
$result_users = $conn->query($sql_users);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Users</title>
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
        .unarchive-icon { color: #0d6efd; }
        .status-badge-active { background-color: #d1e7dd; color: #0f5132; }
        .status-badge-archived { background-color: #fff3cd; color: #664d03; }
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
                    <h2 class="mb-0">System Users</h2>
                    <p class="text-muted">Manage user accounts, roles, and access status.</p>
                </div>
                <div>
                    <button class="btn btn-primary me-2" data-bs-toggle="modal" data-bs-target="#importExcelModal">
                        <i class="bi bi-upload"></i> Import Users
                    </button>
                    <button class="btn btn-success me-2" data-bs-toggle="modal" data-bs-target="#addUserModal">
                        <i class="bi bi-person-plus-fill"></i> Add User
                    </button>
                    <form method="POST" action="users.php" style="display:inline;">
                        <button type="submit" name="export_users" class="btn btn-info">
                            <i class="bi bi-download"></i> Export Users
                        </button>
                    </form>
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
                    <h4 class="card-title">User List</h4>
                    
                    <div class="mb-3">
                        <input type="text" id="searchBox" class="form-control w-50" placeholder="Search by name, ID number, or email...">
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="custom-table-header">
                                <tr>
                                    <th>Name</th>
                                    <th>Role</th>
                                    <th>ID Number</th>
                                    <th>Email</th>
                                    <th>Status</th>
                                    <th style="width: 100px;">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="userTableBody">
                                <?php
                                if ($result_users->num_rows > 0):
                                    while ($row = $result_users->fetch_assoc()):
                                        $is_archived = (int)$row['archived'] === 1;
                                        $status_text = $is_archived ? "Archived" : "Active";
                                        $status_class = $is_archived ? "status-badge-archived" : "status-badge-active";
                                        $archive_icon = $is_archived ? "bi-box-arrow-in-down unarchive-icon" : "bi-archive archive-icon";
                                        $archive_title = $is_archived ? "Unarchive User" : "Archive User";
                                ?>
                                    <tr>
                                        <td><?= htmlspecialchars($row['full_name']) ?></td>
                                        <td><?= htmlspecialchars($row['role_name']) ?></td>
                                        <td><?= htmlspecialchars($row['id_number']) ?></td>
                                        <td><?= htmlspecialchars($row['email']) ?></td>
                                        <td><span class="badge <?= $status_class ?>"><?= $status_text ?></span></td>
                                        <td>
                                            <i class="bi bi-pencil-square action-icon edit-icon" 
                                               data-bs-toggle="modal" 
                                               data-bs-target="#editUserModal"
                                               data-id="<?= $row['user_id'] ?>"
                                               data-firstname="<?= htmlspecialchars($row['first_name'], ENT_QUOTES) ?>"
                                               data-lastname="<?= htmlspecialchars($row['last_name'], ENT_QUOTES) ?>"
                                               data-email="<?= htmlspecialchars($row['email'], ENT_QUOTES) ?>"
                                               data-idnum="<?= htmlspecialchars($row['id_number'], ENT_QUOTES) ?>"
                                               data-role="<?= $row['role_id'] ?>"
                                               data-status="<?= $row['archived'] ?>"
                                               title="Edit User"></i>
                                            
                                            <i class="bi <?= $archive_icon ?> action-icon" 
                                               onclick="toggleArchive(<?= $row['user_id'] ?>, <?= $row['archived'] ?>, '<?= htmlspecialchars($row['full_name'], ENT_QUOTES) ?>')"
                                               title="<?= $archive_title ?>"></i>
                                        </td>
                                    </tr>
                                <?php endwhile; 
                                else: ?>
                                    <tr><td colspan='6' class='text-center'>No users found</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="importExcelModal" tabindex="-1" aria-labelledby="importModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="importModalLabel"><i class="bi bi-upload me-2"></i>Import Users from Excel</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="users.php" enctype="multipart/form-data" id="importForm">
                <div class="modal-body">
                    <p class="text-muted">Ensure your Excel file columns are in this exact order: **ID Number**, **First Name**, **Last Name**, **Email**, **Password (plain text)**, **Role ID**.</p>
                    <input type="file" name="excel_file" accept=".xlsx,.xls" class="form-control" required>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="import_users" class="btn btn-primary">Upload & Import</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="addUserModal" tabindex="-1" aria-labelledby="addModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title" id="addModalLabel"><i class="bi bi-person-plus-fill me-2"></i>Add New User</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="users.php" id="addForm">
                <input type="hidden" name="action" value="add">
                <div class="modal-body">
                    <input type="text" name="first_name" class="form-control mb-3" placeholder="First Name" required>
                    <input type="text" name="last_name" class="form-control mb-3" placeholder="Last Name" required>
                    <input type="text" name="id_number" class="form-control mb-3" placeholder="ID Number (e.g., Employee ID or Student ID)" required>
                    <input type="email" name="email" class="form-control mb-3" placeholder="Email Address" required>
                    <input type="password" name="password" class="form-control mb-3" placeholder="Initial Password" required>
                    <select name="role_id" class="form-select" required>
                        <option value="">Select Role</option>
                        <?php
                          // Rewind roles result for reuse
                          if ($roles_result->num_rows > 0) {
                              $roles_result->data_seek(0);
                              while ($r = $roles_result->fetch_assoc()) {
                                  echo "<option value='".$r['role_id']."'>".htmlspecialchars($r['role_name'])."</option>";
                              }
                          }
                        ?>
                    </select>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">Save User</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="editUserModal" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title" id="editModalLabel"><i class="bi bi-pencil-square me-2"></i>Edit User</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="users.php" id="editForm">
                <input type="hidden" name="action" value="edit">
                <div class="modal-body">
                    <input type="hidden" name="user_id" id="edit_id">
                    <div class="mb-3">
                        <label class="form-label">First Name</label>
                        <input type="text" name="first_name" id="edit_first_name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Last Name</label>
                        <input type="text" name="last_name" id="edit_last_name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">ID Number</label>
                        <input type="text" name="id_number" id="edit_idnum" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" id="edit_email" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">User Role</label>
                        <select name="role_id" id="edit_role" class="form-select" required>
                            <?php
                              // Rewind roles result for reuse
                              if ($roles_result->num_rows > 0) {
                                  $roles_result->data_seek(0);
                                  while ($r = $roles_result->fetch_assoc()) {
                                      echo "<option value='".$r['role_id']."'>".htmlspecialchars($r['role_name'])."</option>";
                                  }
                              }
                            ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Account Status</label>
                        <select name="archived" id="edit_status" class="form-select">
                            <option value="0">Active</option>
                            <option value="1">Archived</option>
                        </select>
                    </div>
                    <p class="text-muted"><small>*Password can only be reset/changed on the user's profile page.</small></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning">Update User</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// ===================================
// ARCHIVE TOGGLE FUNCTION
// ===================================
function toggleArchive(id, archived, name) {
    let action = archived == 1 ? "unarchive" : "archive";
    let message = archived == 1 
        ? `Are you sure you want to reactivate user "${name}"?`
        : `⚠️ WARNING: Are you sure you want to archive user "${name}"? This will disable their access.`;
    
    if (confirm(message)) {
        window.location.href = `users.php?toggle=${id}&status=${archived}`;
    }
}

// ===================================
// EDIT MODAL PREFILL
// ===================================
var editUserModal = document.getElementById('editUserModal');
editUserModal.addEventListener('show.bs.modal', function (event) {
    var button = event.relatedTarget;
    
    document.getElementById('edit_id').value = button.getAttribute('data-id');
    document.getElementById('edit_first_name').value = button.getAttribute('data-firstname');
    document.getElementById('edit_last_name').value = button.getAttribute('data-lastname');
    document.getElementById('edit_email').value = button.getAttribute('data-email');
    document.getElementById('edit_idnum').value = button.getAttribute('data-idnum');
    document.getElementById('edit_role').value = button.getAttribute('data-role');
    document.getElementById('edit_status').value = button.getAttribute('data-status');
});

// ===================================
// CLIENT-SIDE CONFIRMATIONS
// ===================================
document.getElementById('addForm').addEventListener('submit', function(event) {
    if (!confirm("Confirm user creation?")) {
        event.preventDefault();
    }
});

document.getElementById('editForm').addEventListener('submit', function(event) {
    if (!confirm("Confirm user update?")) {
        event.preventDefault();
    }
});

document.getElementById('importForm').addEventListener('submit', function(event) {
    if (!confirm("WARNING: Importing from Excel may add or overwrite many users. Proceed with import?")) {
        event.preventDefault();
    }
});

// ===================================
// SEARCH FILTER
// ===================================
document.getElementById("searchBox").addEventListener("keyup", function() {
    let filter = this.value.toLowerCase();
    let rows = document.querySelectorAll("#userTableBody tr");
    rows.forEach(row => {
        // Check if any column text contains the filter text
        row.style.display = row.innerText.toLowerCase().includes(filter) ? "" : "none";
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
