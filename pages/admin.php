<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php"); 
    exit(); 
}
include '../db_connect.php';

// Flash helpers
function set_flash($msg, $type = 'success') {
    $_SESSION['message'] = $msg;
    $_SESSION['status_msg'] = $type;
}

// --- Handle Actions ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // ---------------- ADD ADMIN ---------------- 
    if (isset($_POST['action']) && $_POST['action'] === 'add') {
        $first_name = trim($_POST['first_name']);
        $last_name = trim($_POST['last_name']);
        $id_number = trim($_POST['id_number']);
        $email = trim($_POST['email']);
        $raw_password = trim($_POST['password'] ?? '@Admin01'); // Default admin password
        $role_id = intval($_POST['role_id']);

        if (empty($first_name) || empty($last_name) || empty($id_number) || empty($email) || $role_id === 0) {
            set_flash("First Name, Last Name, ID Number, Email, and Role are required.", "danger");
        } else {
            // Check for duplicate ID number
            $check = $conn->prepare("SELECT user_id FROM users WHERE id_number = ?");
            $check->bind_param("s", $id_number);
            $check->execute();
            $check->store_result();
            
            if ($check->num_rows > 0) {
                set_flash("Error: ID Number '{$id_number}' already exists!", "danger");
            } else {
                $password = password_hash($raw_password, PASSWORD_DEFAULT);
                $full_name = $first_name . ' ' . $last_name;
                $stmt = $conn->prepare("INSERT INTO users (first_name, last_name, id_number, email, password, role_id, archived) VALUES (?,?,?,?,?,?,0)");
                $stmt->bind_param("sssssi", $first_name, $last_name, $id_number, $email, $password, $role_id);
                
                if ($stmt->execute()) {
                    set_flash("Admin **{$full_name}** added successfully with default password!", "success");
                } else {
                    set_flash("Error adding admin: " . $stmt->error, "danger");
                }
                $stmt->close();
            }
            $check->close();
        }
        header("Location: admin.php");
        exit();
    }

    // ---------------- EDIT USER (View Only - No actual changes for students/instructors) ----------------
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
            $full_name = $first_name . ' ' . $last_name;
            $stmt = $conn->prepare("UPDATE users SET first_name=?, last_name=?, id_number=?, email=?, role_id=?, archived=? WHERE user_id=?");
            $stmt->bind_param("ssssiii", $first_name, $last_name, $id_number, $email, $role_id, $archived, $user_id);
            
            if ($stmt->execute()) {
                set_flash("User **{$full_name}** updated successfully!", "success");
            } else {
                set_flash("Error updating user: " . $stmt->error, "danger");
            }
            $stmt->close();
        }
        header("Location: admin.php");
        exit();
    }
}

// ---------------- TOGGLE ARCHIVE ----------------
if (isset($_GET['toggle'])) {
    $id = intval($_GET['toggle']);
    $archived = intval($_GET['status']);
    $newStatus = ($archived == 1) ? 0 : 1;
    $action = ($newStatus == 0) ? 'unarchived' : 'archived';

    $name_res = $conn->query("SELECT CONCAT(first_name, ' ', last_name) as full_name FROM users WHERE user_id=$id");
    $name = $name_res->fetch_assoc()['full_name'] ?? 'User';

    $stmt = $conn->prepare("UPDATE users SET archived=? WHERE user_id=?");
    $stmt->bind_param("ii", $newStatus, $id);
    
    if ($stmt->execute()) {
        set_flash("User **{$name}** has been **{$action}** successfully.", "info");
    } else {
        set_flash("Error toggling user status.", "danger");
    }
    $stmt->close();
    header("Location: admin.php");
    exit();
}

// --- Clear Flash Message ---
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

// Fetch roles (only Admin role for adding)
$roles_result = $conn->query("SELECT role_id, role_name FROM roles ORDER BY role_name ASC");

// Fetch all users with section info for display
$sql_users = "SELECT u.user_id, u.first_name, u.last_name, CONCAT(u.first_name, ' ', u.last_name) as full_name, 
              u.email, u.id_number, u.archived, r.role_id, r.role_name,
              s.section_name, s.year_level, p.program_name
              FROM users u 
              LEFT JOIN roles r ON u.role_id = r.role_id
              LEFT JOIN section s ON u.section_id = s.section_id
              LEFT JOIN program p ON s.program_id = p.program_id
              ORDER BY 
                  CASE 
                      WHEN r.role_name LIKE 'Admin%' THEN 0
                      ELSE 1
                  END ASC,
                  u.first_name ASC, 
                  u.last_name ASC";

$result_users = $conn->query($sql_users);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #4472C4;
            --success-color: #28a745;
            --danger-color: #dc3545;
            --warning-color: #ffc107;
        }
        
        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .custom-table-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, #5a8dd4 100%);
            color: white;
            font-weight: 600;
        }
        
        .custom-table-header th {
            border: none;
            padding: 1rem;
        }
        
        .action-icon {
            cursor: pointer;
            font-size: 1.2rem;
            margin: 0 5px;
            transition: all 0.2s;
        }
        
        .action-icon:hover {
            transform: scale(1.2);
        }
        
        .edit-icon { color: #ff9800; }
        .edit-icon:hover { color: #f57c00; }
        .archive-icon { color: #dc3545; }
        .archive-icon:hover { color: #bd2130; }
        .unarchive-icon { color: #0d6efd; }
        .unarchive-icon:hover { color: #0a58ca; }
        
        .status-badge-active { 
            background-color: #d1e7dd; 
            color: #0f5132;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 500;
        }
        
        .status-badge-archived { 
            background-color: #fff3cd; 
            color: #664d03;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 500;
        }
        
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        
        .btn {
            border-radius: 8px;
            padding: 0.5rem 1.2rem;
            font-weight: 500;
            transition: all 0.3s;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
        }
        
        .modal-header {
            border-radius: 15px 15px 0 0;
        }
        
        .table-hover tbody tr:hover {
            background-color: #f1f3f5;
            cursor: pointer;
        }
        
        #searchBox {
            border-radius: 25px;
            padding: 0.7rem 1.5rem;
            border: 2px solid #e9ecef;
            transition: all 0.3s;
        }
        
        #searchBox:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(68, 114, 196, 0.25);
        }
        
        .page-title {
            color: #2c3e50;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }
        
        .page-subtitle {
            color: #6c757d;
            font-size: 1rem;
        }
        
        .alert {
            border-radius: 10px;
            border: none;
        }

        .info-badge {
            background-color: #e7f3ff;
            color: #004085;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.85rem;
        }
    </style>
</head>
<body>

<?php include '../menu-header-sidebar/header.php'; ?> 

<div class="d-flex">
    <?php include '../menu-header-sidebar/adminsidebar1.php'; ?> 

    <div class="flex-grow-1 p-4">
        <div class="container-fluid">
            
            <!-- Page Header -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2 class="page-title">
                        <i class="bi bi-people-fill text-primary me-2"></i>All System Users
                    </h2>
                    <p class="page-subtitle">View all users and manage administrators</p>
                </div>
                
                <!-- Action Buttons -->
                <div class="d-flex align-items-center flex-wrap gap-2">
                    <!-- Add Admin Button -->
                    <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addUserModal">
                        <i class="bi bi-person-plus-fill me-2"></i>Add Admin
                    </button>
                </div>
            </div>

            <!-- Info Alert -->
            <div class="alert alert-info" role="alert">
                <i class="bi bi-info-circle-fill me-2"></i>
                <strong>Note:</strong> This page displays all users for analysis. To manage students, use the <a href="students.php" class="alert-link">Students Management</a> page. To manage instructors, use the <a href="instructors.php" class="alert-link">Instructors Management</a> page.
            </div>

            <!-- Flash Messages -->
            <?php if ($status_msg): ?>
                <div class="alert alert-<?php echo htmlspecialchars($status_msg); ?> alert-dismissible fade show" role="alert">
                    <strong><i class="bi bi-<?php echo $status_msg === 'success' ? 'check-circle' : ($status_msg === 'danger' ? 'exclamation-triangle' : 'info-circle'); ?> me-2"></i></strong>
                    <?php echo nl2br($message); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close" id="close-flash"></button>
                </div>
            <?php endif; ?>

            <!-- Users Table Card -->
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h4 class="card-title mb-0">
                            <i class="bi bi-list-ul me-2"></i>User Directory
                        </h4>
                        <div class="w-50">
                            <div class="input-group">
                                <span class="input-group-text bg-white border-end-0">
                                    <i class="bi bi-search"></i>
                                </span>
                                <input type="text" id="searchBox" class="form-control border-start-0" placeholder="Search by name, ID number, email, or role...">
                            </div>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="custom-table-header">
                                <tr>
                                    <th><i class="bi bi-person me-2"></i>Name</th>
                                    <th><i class="bi bi-award me-2"></i>Role</th>
                                    <th><i class="bi bi-credit-card me-2"></i>ID Number</th>
                                    <th><i class="bi bi-envelope me-2"></i>Email</th>
                                    <th><i class="bi bi-book me-2"></i>Program/Section</th>
                                    <th><i class="bi bi-toggle-on me-2"></i>Status</th>
                                    <th style="width: 120px;"><i class="bi bi-gear me-2"></i>Actions</th>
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
                                        
                                        // Build program/section info
                                        $program_info = '-';
                                        if (!empty($row['program_name']) && !empty($row['year_level']) && !empty($row['section_name'])) {
                                            $program_info = $row['program_name'] . ' ' . $row['year_level'] . '-' . $row['section_name'];
                                        }
                                ?>
                                    <tr>
                                        <td><strong><?= htmlspecialchars($row['full_name']) ?></strong></td>
                                        <td><span class="badge bg-primary"><?= htmlspecialchars($row['role_name']) ?></span></td>
                                        <td><?= htmlspecialchars($row['id_number']) ?></td>
                                        <td><?= htmlspecialchars($row['email']) ?></td>
                                        <td><span class="info-badge"><?= htmlspecialchars($program_info) ?></span></td>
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
                                    <tr><td colspan='7' class='text-center py-4'>
                                        <i class="bi bi-inbox display-4 text-muted"></i>
                                        <p class="text-muted mt-2">No users found</p>
                                    </td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add Admin Modal -->
<div class="modal fade" id="addUserModal" tabindex="-1" aria-labelledby="addModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title" id="addModalLabel">
                    <i class="bi bi-person-plus-fill me-2"></i>Add New Admin
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="admin.php" id="addForm">
                <input type="hidden" name="action" value="add">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label"><i class="bi bi-person me-2"></i>First Name</label>
                            <input type="text" name="first_name" class="form-control" placeholder="Enter first name" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label"><i class="bi bi-person me-2"></i>Last Name</label>
                            <input type="text" name="last_name" class="form-control" placeholder="Enter last name" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label"><i class="bi bi-credit-card me-2"></i>ID Number</label>
                        <input type="text" name="id_number" class="form-control" placeholder="Admin ID" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label"><i class="bi bi-envelope me-2"></i>Email Address</label>
                        <input type="email" name="email" class="form-control" placeholder="admin@example.com" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label"><i class="bi bi-award me-2"></i>Admin Role</label>
                        <select name="role_id" class="form-select" id="add_role" required>
                            <option value="">-- Select Admin Role --</option>
                            <?php
                              if ($roles_result->num_rows > 0) {
                                  $roles_result->data_seek(0);
                                  while ($r = $roles_result->fetch_assoc()) {
                                      // Only show admin-type roles
                                      if (stripos($r['role_name'], 'admin') !== false) {
                                          echo "<option value='".$r['role_id']."'>".htmlspecialchars($r['role_name'])."</option>";
                                      }
                                  }
                              }
                            ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label"><i class="bi bi-key me-2"></i>Password (Optional)</label>
                        <input type="text" name="password" id="add_password" class="form-control" placeholder="Leave empty for default: @Admin01">
                        <div class="form-text">
                            <i class="bi bi-info-circle me-1"></i>Default password: <code>@Admin01</code>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">
                        <i class="bi bi-check-circle me-2"></i>Create Admin
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit User Modal -->
<div class="modal fade" id="editUserModal" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title" id="editModalLabel">
                    <i class="bi bi-pencil-square me-2"></i>Edit User
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="admin.php" id="editForm">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="user_id" id="edit_id">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">First Name</label>
                            <input type="text" name="first_name" id="edit_firstname" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Last Name</label>
                            <input type="text" name="last_name" id="edit_lastname" class="form-control" required>
                        </div>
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
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle me-2"></i>Password can only be reset on the user's profile page.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning">
                        <i class="bi bi-save me-2"></i>Update User
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Archive Toggle
function toggleArchive(id, archived, name) {
    let action = archived == 1 ? "unarchive" : "archive";
    let message = archived == 1 
        ? `Are you sure you want to reactivate "${name}"?`
        : `⚠️ WARNING: Archive "${name}"? This will disable their access.`;
    
    if (confirm(message)) {
        window.location.href = `admin.php?toggle=${id}&status=${archived}`;
    }
}

// Edit Modal Prefill
document.getElementById('editUserModal').addEventListener('show.bs.modal', function (event) {
    var button = event.relatedTarget;
    document.getElementById('edit_id').value = button.getAttribute('data-id');
    document.getElementById('edit_firstname').value = button.getAttribute('data-firstname');
    document.getElementById('edit_lastname').value = button.getAttribute('data-lastname');
    document.getElementById('edit_email').value = button.getAttribute('data-email');
    document.getElementById('edit_idnum').value = button.getAttribute('data-idnum');
    document.getElementById('edit_role').value = button.getAttribute('data-role');
    document.getElementById('edit_status').value = button.getAttribute('data-status');
});

// Form Confirmations
document.getElementById('addForm').addEventListener('submit', function(e) {
    if (!confirm("Create this admin?")) e.preventDefault();
});

document.getElementById('editForm').addEventListener('submit', function(e) {
    if (!confirm("Save changes?")) e.preventDefault();
});

// Search Filter
document.getElementById("searchBox").addEventListener("keyup", function() {
    let filter = this.value.toLowerCase();
    let rows = document.querySelectorAll("#userTableBody tr");
    rows.forEach(row => {
        row.style.display = row.innerText.toLowerCase().includes(filter) ? "" : "none";
    });
});

// Flash Message Clear
document.getElementById('close-flash')?.addEventListener('click', function() {
    fetch(window.location.pathname + '?clear_flash=1').catch(()=>{});
});
</script>

</body>
</html>