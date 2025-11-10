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

// Function to get default password based on role
function get_default_password_by_role($role_id, $conn) {
    $stmt = $conn->prepare("SELECT role_name FROM roles WHERE role_id = ?");
    $stmt->bind_param("i", $role_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        $role_name = strtolower(trim($row['role_name']));
        
        // Match role names (case-insensitive)
        if (strpos($role_name, 'admin') !== false) {
            return '@Admin01';
        } elseif (strpos($role_name, 'student') !== false) {
            return '@Student01';
        } elseif (strpos($role_name, 'teacher') !== false || strpos($role_name, 'instructor') !== false) {
            return '@Instructor01';
        } else {
            return '@User01'; // Default fallback
        }
    }
    $stmt->close();
    return '@User01'; // If role not found
}

// --- Handle Actions ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // ---------------- ADD USER ---------------- 
    if (isset($_POST['action']) && $_POST['action'] === 'add') {
        $first_name = trim($_POST['first_name']);
        $last_name = trim($_POST['last_name']);
        $id_number = trim($_POST['id_number']);
        $email = trim($_POST['email']);
        $raw_password = trim($_POST['password'] ?? ''); // Allow empty password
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
                // Use role-based default password if not provided
                if (empty($raw_password)) {
                    $raw_password = get_default_password_by_role($role_id, $conn);
                }
                
                $password = password_hash($raw_password, PASSWORD_DEFAULT);
                $full_name = $first_name . ' ' . $last_name;
                $stmt = $conn->prepare("INSERT INTO users (first_name, last_name, id_number, email, password, role_id, archived) VALUES (?,?,?,?,?,?,0)");
                $stmt->bind_param("sssssi", $first_name, $last_name, $id_number, $email, $password, $role_id);
                
                if ($stmt->execute()) {
                    set_flash("User **{$full_name}** added successfully with default password!", "success");
                } else {
                    set_flash("Error adding user: " . $stmt->error, "danger");
                }
                $stmt->close();
            }
            $check->close();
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
        header("Location: users.php");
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
    header("Location: users.php");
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

// Fetch roles
$roles_result = $conn->query("SELECT role_id, role_name FROM roles ORDER BY role_name ASC");

// Fetch all users with concatenated name
$sql_users = "SELECT u.user_id, u.first_name, u.last_name, CONCAT(u.first_name, ' ', u.last_name) as full_name, 
              u.email, u.id_number, u.archived, r.role_id, r.role_name 
              FROM users u 
              LEFT JOIN roles r ON u.role_id = r.role_id
              ORDER BY u.first_name ASC, u.last_name ASC";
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
        
        .btn-group-custom {
            gap: 0.5rem;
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
        
        .dropdown-menu {
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        
        .import-instructions {
            background-color: #e7f3ff;
            border-left: 4px solid var(--primary-color);
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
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
                        <i class="bi bi-people-fill text-primary me-2"></i>System Users
                    </h2>
                    <p class="page-subtitle">Manage user accounts, roles, and access status</p>
                </div>
                
                <!-- Action Buttons -->
                <div class="d-flex align-items-center flex-wrap btn-group-custom">
                    <!-- Import Button -->
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#importExcelModal">
                        <i class="bi bi-upload me-2"></i>Import Users
                    </button>

                    <!-- Export Dropdown -->
                    <div class="dropdown">
                        <button 
                            class="btn btn-outline-success dropdown-toggle" 
                            type="button" 
                            id="exportDropdown" 
                            data-bs-toggle="dropdown" 
                            aria-expanded="false"
                        >
                            <i class="bi bi-download me-2"></i>Export Users
                        </button>
                        <ul class="dropdown-menu" aria-labelledby="exportDropdown">
                            <li><a class="dropdown-item export-option" href="#" data-type="all">
                                <i class="bi bi-file-earmark-spreadsheet me-2"></i>All Users
                            </a></li>
                            <li><a class="dropdown-item export-option" href="#" data-type="active">
                                <i class="bi bi-file-earmark-check me-2"></i>Active Users Only
                            </a></li>
                        </ul>
                    </div>

                    <!-- Add User Button -->
                    <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addUserModal">
                        <i class="bi bi-person-plus-fill me-2"></i>Add User
                    </button>
                </div>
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
                                <input type="text" id="searchBox" class="form-control border-start-0" placeholder="Search by name, ID number, or email...">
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
                                ?>
                                    <tr>
                                        <td><strong><?= htmlspecialchars($row['full_name']) ?></strong></td>
                                        <td><span class="badge bg-primary"><?= htmlspecialchars($row['role_name']) ?></span></td>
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
                                    <tr><td colspan='6' class='text-center py-4'>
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

<!-- Import Modal -->
<div class="modal fade" id="importExcelModal" tabindex="-1" aria-labelledby="importModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="importModalLabel">
                    <i class="bi bi-upload me-2"></i>Import Users from Excel
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="import_users.php" enctype="multipart/form-data" id="importForm">
                <div class="modal-body">
                    <!-- Download Template Section -->
                    <div class="alert alert-success border-0 shadow-sm mb-4">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <h6 class="mb-1">
                                    <i class="bi bi-file-earmark-arrow-down me-2"></i>Need a Template?
                                </h6>
                                <p class="mb-0 small">Download our pre-formatted Excel template with instructions and sample data</p>
                            </div>
                            <a href="download_template.php" class="btn btn-success btn-sm" download>
                                <i class="bi bi-download me-2"></i>Download Template
                            </a>
                        </div>
                    </div>

                    <div class="import-instructions">
                        <h6 class="mb-2"><i class="bi bi-info-circle me-2"></i>Excel File Format Requirements</h6>
                        <p class="mb-2">Your Excel file must have the following columns in this exact order:</p>
                        <ol class="mb-2">
                            <li><strong>ID Number</strong> (Required) - Employee or Student ID</li>
                            <li><strong>First Name</strong> (Required) - User's first name</li>
                            <li><strong>Last Name</strong> (Required) - User's last name</li>
                            <li><strong>Email</strong> (Optional) - Will auto-generate if empty</li>
                            <li><strong>Password</strong> (Optional) - Leave empty for role-based default</li>
                            <li><strong>Role ID</strong> (Required) - Valid role ID from your system</li>
                        </ol>
                        <div class="alert alert-info mb-2">
                            <strong><i class="bi bi-shield-lock me-2"></i>Default Passwords by Role:</strong>
                            <ul class="mb-0 mt-2">
                                <li>Admin: <code>@Admin01</code></li>
                                <li>Student: <code>@Student01</code></li>
                                <li>Teacher/Instructor: <code>@Instructor01</code></li>
                            </ul>
                        </div>
                        <p class="text-danger mb-0"><i class="bi bi-exclamation-triangle me-1"></i>Note: First row should contain headers and will be skipped during import.</p>
                    </div>
                    
                    <div class="mb-3 mt-4">
                        <label for="excel_file" class="form-label"><strong><i class="bi bi-file-earmark-spreadsheet me-2"></i>Select Excel File</strong></label>
                        <input type="file" name="excel_file" id="excel_file" accept=".xlsx,.xls" class="form-control" required>
                        <div class="form-text">Accepted formats: .xlsx, .xls (Maximum file size: 5MB)</div>
                    </div>
                    
                    <div class="alert alert-warning border-0">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i><strong>Before Importing:</strong>
                        <ul class="mb-0 mt-2">
                            <li>Remove any sample data rows from the template</li>
                            <li>Ensure all required columns are filled</li>
                            <li>Verify Role IDs match your system's roles</li>
                            <li>Check for duplicate ID Numbers</li>
                        </ul>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle me-2"></i>Cancel
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-cloud-upload me-2"></i>Upload & Import
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Add User Modal -->
<div class="modal fade" id="addUserModal" tabindex="-1" aria-labelledby="addModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title" id="addModalLabel">
                    <i class="bi bi-person-plus-fill me-2"></i>Add New User
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="users.php" id="addForm">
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
                        <input type="text" name="id_number" class="form-control" placeholder="Employee ID or Student ID" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label"><i class="bi bi-envelope me-2"></i>Email Address</label>
                        <input type="email" name="email" class="form-control" placeholder="user@example.com" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label"><i class="bi bi-award me-2"></i>User Role</label>
                        <select name="role_id" class="form-select" id="add_role" required>
                            <option value="">-- Select Role --</option>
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
                        <label class="form-label"><i class="bi bi-key me-2"></i>Password (Optional)</label>
                        <input type="text" name="password" id="add_password" class="form-control" placeholder="Leave empty for default password">
                        <div class="form-text" id="password-hint">
                            <i class="bi bi-info-circle me-1"></i>Default passwords by role:
                            <ul class="mt-2 mb-0">
                                <li>Admin: <code>@Admin01</code></li>
                                <li>Student: <code>@Student01</code></li>
                                <li>Teacher/Instructor: <code>@Instructor01</code></li>
                            </ul>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">
                        <i class="bi bi-check-circle me-2"></i>Create User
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
            <form method="POST" action="users.php" id="editForm">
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
        window.location.href = `users.php?toggle=${id}&status=${archived}`;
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
    if (!confirm("Create this user?")) e.preventDefault();
});

document.getElementById('editForm').addEventListener('submit', function(e) {
    if (!confirm("Save changes?")) e.preventDefault();
});

document.getElementById('importForm').addEventListener('submit', function(e) {
    if (!confirm("⚠️ Import users from Excel? This may add multiple users.")) e.preventDefault();
});

// Search Filter
document.getElementById("searchBox").addEventListener("keyup", function() {
    let filter = this.value.toLowerCase();
    let rows = document.querySelectorAll("#userTableBody tr");
    rows.forEach(row => {
        row.style.display = row.innerText.toLowerCase().includes(filter) ? "" : "none";
    });
});

// Export Options
document.querySelectorAll('.export-option').forEach(btn => {
    btn.addEventListener('click', function (e) {
        e.preventDefault();
        const exportType = this.getAttribute('data-type');
        const search = document.getElementById('searchBox').value.trim();
        let url = 'export_users.php?type=' + exportType;
        if (search) url += '&search=' + encodeURIComponent(search);
        window.location.href = url;
    });
});

// Flash Message Clear
document.getElementById('close-flash')?.addEventListener('click', function() {
    fetch(window.location.pathname + '?clear_flash=1').catch(()=>{});
});
</script>

</body>
</html>