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

// --- Add instructor ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $id_number = trim($_POST['id_number']);
    $password = trim($_POST['password']);
    $specializations = $_POST['specialization_id'] ?? [];
    $programs = $_POST['program_id'] ?? [];
    $availability = $_POST['availability'] ?? [];
    
    // Use default password if not provided
    if (empty($password)) {
        $password = '@Instructor01';
    }
    
    $conn->begin_transaction();
    try {
        // 1. Create user account with instructor role (role_id = 2)
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $stmt_user = $conn->prepare("INSERT INTO users (first_name, last_name, id_number, email, password, role_id, archived) VALUES (?, ?, ?, ?, ?, 2, 0)");
        $stmt_user->bind_param("sssss", $first_name, $last_name, $id_number, $email, $hashed_password);
        if (!$stmt_user->execute()) throw new Exception("Failed to create user account.");
        $user_id = $conn->insert_id;
        $stmt_user->close();
        
        // 2. Create instructor record
        $stmt_instructor = $conn->prepare("INSERT INTO instructors (user_id, archived) VALUES (?, 0)");
        $stmt_instructor->bind_param("i", $user_id);
        if (!$stmt_instructor->execute()) throw new Exception("Failed to create instructor record.");
        $instructor_id = $conn->insert_id;
        $stmt_instructor->close();
        
        // 3. Add specializations
        $stmt_spec = $conn->prepare("INSERT INTO instructor_specializations (instructor_id, specialization_id) VALUES (?, ?)");
        foreach ($specializations as $spec_id) {
            $spec_id = intval($spec_id);
            $stmt_spec->bind_param("ii", $instructor_id, $spec_id);
            $stmt_spec->execute();
        }
        $stmt_spec->close();
        
        // 4. Add programs
        $stmt_prog = $conn->prepare("INSERT INTO instructor_programs (instructor_id, program_id) VALUES (?, ?)");
        foreach ($programs as $prog_id) {
            $prog_id = intval($prog_id);
            $stmt_prog->bind_param("ii", $instructor_id, $prog_id);
            $stmt_prog->execute();
        }
        $stmt_prog->close();
        
        // 5. Add availability
        $stmt_avail = $conn->prepare("INSERT INTO availability (instructor_id, day_of_week) VALUES (?, ?)");
        foreach ($availability as $day) {
            $stmt_avail->bind_param("is", $instructor_id, $day);
            $stmt_avail->execute();
        }
        $stmt_avail->close();
        
        $conn->commit();
        $full_name = $first_name . ' ' . $last_name;
        set_flash("Instructor **{$full_name}** added successfully!", "success");
    } catch (Exception $e) {
        $conn->rollback();
        set_flash("Error adding instructor: " . $e->getMessage(), "danger");
    }
    
    header("Location: instructors.php");
    exit();
}

// --- Archive instructor ---
if (isset($_GET['archive_id'])) {
    $archive_id = intval($_GET['archive_id']);
    
    $name_stmt = $conn->prepare("
        SELECT CONCAT(u.first_name, ' ', u.last_name) as full_name FROM instructors i 
        JOIN users u ON i.user_id = u.user_id 
        WHERE i.instructor_id = ?
    ");
    $name_stmt->bind_param("i", $archive_id);
    $name_stmt->execute();
    $name_res = $name_stmt->get_result();
    $name = $name_res->fetch_assoc()['full_name'] ?? 'Instructor';
    $name_stmt->close();

    $stmt = $conn->prepare("UPDATE instructors SET archived=1 WHERE instructor_id=?");
    $stmt->bind_param("i", $archive_id);
    
    if ($stmt->execute()) {
        set_flash("Instructor **{$name}** archived successfully!", "warning");
    } else {
        set_flash("Error archiving instructor.", "danger");
    }
    $stmt->close();
    header("Location: instructors.php");
    exit();
}

// --- Edit instructor ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_instructor_id'])) {
    $instructor_id = intval($_POST['edit_instructor_id']);
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $id_number = trim($_POST['id_number']);
    $specializations = $_POST['specialization_id'] ?? [];
    $programs = $_POST['program_id'] ?? [];
    $availability = $_POST['availability'] ?? [];

    $conn->begin_transaction();
    
    try {
        // 1. Update users table
        $stmt_user = $conn->prepare("
            UPDATE users u 
            JOIN instructors i ON u.user_id = i.user_id 
            SET u.first_name=?, u.last_name=?, u.email=?, u.id_number=? 
            WHERE i.instructor_id=?
        ");
        $stmt_user->bind_param("ssssi", $first_name, $last_name, $email, $id_number, $instructor_id);
        if (!$stmt_user->execute()) throw new Exception("User update failed.");
        $stmt_user->close();

        // 2. Update specializations
        $conn->query("DELETE FROM instructor_specializations WHERE instructor_id=$instructor_id");
        $stmt_spec = $conn->prepare("INSERT INTO instructor_specializations (instructor_id, specialization_id) VALUES (?, ?)");
        foreach ($specializations as $spec_id) {
            $spec_id = intval($spec_id);
            $stmt_spec->bind_param("ii", $instructor_id, $spec_id);
            $stmt_spec->execute();
        }
        $stmt_spec->close();

        // 3. Update programs
        $conn->query("DELETE FROM instructor_programs WHERE instructor_id=$instructor_id");
        $stmt_prog = $conn->prepare("INSERT INTO instructor_programs (instructor_id, program_id) VALUES (?, ?)");
        foreach ($programs as $prog_id) {
            $prog_id = intval($prog_id);
            $stmt_prog->bind_param("ii", $instructor_id, $prog_id);
            $stmt_prog->execute();
        }
        $stmt_prog->close();

        // 4. Update availability
        $conn->query("DELETE FROM availability WHERE instructor_id=$instructor_id");
        $stmt_avail = $conn->prepare("INSERT INTO availability (instructor_id, day_of_week) VALUES (?, ?)");
        foreach ($availability as $day) {
            $stmt_avail->bind_param("is", $instructor_id, $day);
            $stmt_avail->execute();
        }
        $stmt_avail->close();

        $conn->commit();
        $full_name = $first_name . ' ' . $last_name;
        set_flash("Instructor **{$full_name}** updated successfully!", "success");

    } catch (Exception $e) {
        $conn->rollback();
        set_flash("Error updating instructor: " . $e->getMessage(), "danger");
    }

    header("Location: instructors.php");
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

// Fetch all active Specializations and Programs for Modals
$specResult = $conn->query("SELECT specialization_id, specialization_name FROM specialization WHERE archived=0 ORDER BY specialization_name ASC");
$progResult = $conn->query("SELECT program_id, program_name FROM program WHERE archived=0 ORDER BY program_name ASC");
$days = ["Monday","Tuesday","Wednesday","Thursday","Friday","Saturday"];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Instructors</title>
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
                        <i class="bi bi-person-video3 text-primary me-2"></i>Instructors Management
                    </h2>
                    <p class="page-subtitle">Manage instructor details, specializations, programs, and availability</p>
                </div>
                
                <!-- Action Buttons -->
                <div class="d-flex align-items-center flex-wrap btn-group-custom">
                    <!-- Import Button -->
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#importExcelModal">
                        <i class="bi bi-upload me-2"></i>Import Instructors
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
                            <i class="bi bi-download me-2"></i>Export Instructors
                        </button>
                        <ul class="dropdown-menu" aria-labelledby="exportDropdown">
                            <li><a class="dropdown-item export-option" href="#" data-type="all">
                                <i class="bi bi-file-earmark-spreadsheet me-2"></i>All Instructors
                            </a></li>
                            <li><a class="dropdown-item export-option" href="#" data-type="active">
                                <i class="bi bi-file-earmark-check me-2"></i>Active Instructors Only
                            </a></li>
                        </ul>
                    </div>

                    <!-- Add Instructor Button -->
                    <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addInstructorModal">
                        <i class="bi bi-person-plus-fill me-2"></i>Add Instructor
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

            <!-- Instructors Table Card -->
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h4 class="card-title mb-0">
                            <i class="bi bi-list-ul me-2"></i>Instructor Directory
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
                                    <th style="width: 15%;"><i class="bi bi-person me-2"></i>Name</th>
                                    <th style="width: 25%;"><i class="bi bi-bookmark me-2"></i>Specializations</th>
                                    <th style="width: 20%;"><i class="bi bi-mortarboard me-2"></i>Programs</th>
                                    <th style="width: 20%;"><i class="bi bi-calendar-week me-2"></i>Availability</th>
                                    <th style="width: 10%;"><i class="bi bi-toggle-on me-2"></i>Status</th>
                                    <th style="width: 10%;"><i class="bi bi-gear me-2"></i>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="instructorTableBody">
                                <?php
                                $sql = "
                                SELECT 
                                    i.instructor_id,
                                    u.first_name,
                                    u.last_name,
                                    CONCAT(u.first_name, ' ', u.last_name) as full_name,
                                    u.email,
                                    u.id_number,
                                    GROUP_CONCAT(DISTINCT s.specialization_name ORDER BY s.specialization_name SEPARATOR ', ') AS specializations,
                                    GROUP_CONCAT(DISTINCT s.specialization_id) AS specialization_ids,
                                    GROUP_CONCAT(DISTINCT p.program_name ORDER BY p.program_name SEPARATOR ', ') AS programs,
                                    GROUP_CONCAT(DISTINCT p.program_id) AS program_ids,
                                    GROUP_CONCAT(DISTINCT a.day_of_week ORDER BY FIELD(a.day_of_week, 'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday') SEPARATOR ', ') AS availability,
                                    CASE WHEN i.archived = 1 THEN 'Archived' ELSE 'Active' END AS status
                                FROM instructors i
                                JOIN users u ON i.user_id = u.user_id
                                LEFT JOIN instructor_specializations isp ON i.instructor_id = isp.instructor_id
                                LEFT JOIN specialization s ON isp.specialization_id = s.specialization_id
                                LEFT JOIN instructor_programs ip ON i.instructor_id = ip.instructor_id
                                LEFT JOIN program p ON ip.program_id = p.program_id
                                LEFT JOIN availability a ON i.instructor_id = a.instructor_id
                                WHERE i.archived=0
                                GROUP BY i.instructor_id, u.first_name, u.last_name, u.email, u.id_number, i.archived
                                ORDER BY u.first_name ASC, u.last_name ASC";

                                $result = $conn->query($sql);
                                if ($result && $result->num_rows > 0):
                                    while ($row = $result->fetch_assoc()):
                                        $spec_ids = $row['specialization_ids'] ? explode(',', $row['specialization_ids']) : [];
                                        $prog_ids = $row['program_ids'] ? explode(',', $row['program_ids']) : [];
                                        $avail_days = $row['availability'] ? explode(', ', $row['availability']) : [];
                                        $avail_string = implode(', ', $avail_days);

                                        $data_specs = htmlspecialchars(implode(',', $spec_ids), ENT_QUOTES);
                                        $data_progs = htmlspecialchars(implode(',', $prog_ids), ENT_QUOTES);
                                        $data_avail = htmlspecialchars($avail_string, ENT_QUOTES);
                                ?>
                                    <tr>
                                        <td>
                                            <strong><?= htmlspecialchars($row['full_name']) ?></strong><br>
                                            <small class="text-muted"><?= htmlspecialchars($row['id_number']) ?> | <?= htmlspecialchars($row['email']) ?></small>
                                        </td>
                                        <td><?= htmlspecialchars($row['specializations'] ?? '-') ?></td>
                                        <td><?= htmlspecialchars($row['programs'] ?? '-') ?></td>
                                        <td><?= htmlspecialchars($row['availability'] ?? '-') ?></td>
                                        <td><span class="badge bg-success"><?= htmlspecialchars($row['status']) ?></span></td>
                                        <td>
                                            <i class="bi bi-pencil-square action-icon edit-icon" 
                                               data-bs-toggle='modal' 
                                               data-bs-target='#editInstructorModal'
                                               data-id='<?= $row['instructor_id'] ?>'
                                               data-firstname='<?= htmlspecialchars($row['first_name'], ENT_QUOTES) ?>'
                                               data-lastname='<?= htmlspecialchars($row['last_name'], ENT_QUOTES) ?>'
                                               data-email='<?= htmlspecialchars($row['email'], ENT_QUOTES) ?>'
                                               data-idnum='<?= htmlspecialchars($row['id_number'], ENT_QUOTES) ?>'
                                               data-specs='<?= $data_specs ?>'
                                               data-progs='<?= $data_progs ?>'
                                               data-avail='<?= $data_avail ?>'
                                               title="Edit Instructor"></i>
                                            
                                            <i class="bi bi-archive archive-icon action-icon archive-btn"
                                               data-id="<?= $row['instructor_id'] ?>"
                                               data-name="<?= htmlspecialchars($row['full_name'], ENT_QUOTES) ?>"
                                               title="Archive Instructor"></i>
                                        </td>
                                    </tr>
                                <?php 
                                    endwhile; 
                                else: ?>
                                    <tr><td colspan='6' class='text-center py-4'>
                                        <i class="bi bi-inbox display-4 text-muted"></i>
                                        <p class="text-muted mt-2">No active instructors found</p>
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
                    <i class="bi bi-upload me-2"></i>Import Instructors from Excel
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="import_instructors.php" enctype="multipart/form-data" id="importForm">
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
                            <a href="download_instructor_template.php" class="btn btn-success btn-sm" download>
                                <i class="bi bi-download me-2"></i>Download Template
                            </a>
                        </div>
                    </div>

                    <div class="import-instructions">
                        <h6 class="mb-2"><i class="bi bi-info-circle me-2"></i>Excel File Format Requirements</h6>
                        <p class="mb-2">Your Excel file must have the following columns:</p>
                        <ol class="mb-2">
                            <li><strong>ID Number</strong> (Required)</li>
                            <li><strong>First Name</strong> (Required)</li>
                            <li><strong>Last Name</strong> (Required)</li>
                            <li><strong>Email</strong> (Required)</li>
                            <li><strong>Password</strong> (Required)</li>
                            <li><strong>Specializations</strong> (Comma-separated IDs)</li>
                            <li><strong>Programs</strong> (Comma-separated IDs)</li>
                            <li><strong>Availability</strong> (Comma-separated days)</li>
                        </ol>
                        <p class="text-danger mb-0"><i class="bi bi-exclamation-triangle me-1"></i>Note: First row should contain headers and will be skipped during import.</p>
                    </div>
                    
                    <div class="mb-3 mt-4">
                        <label for="excel_file" class="form-label"><strong><i class="bi bi-file-earmark-spreadsheet me-2"></i>Select Excel File</strong></label>
                        <input type="file" name="excel_file" id="excel_file" accept=".xlsx,.xls" class="form-control" required>
                        <div class="form-text">Accepted formats: .xlsx, .xls (Maximum file size: 5MB)</div>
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

<!-- Add Instructor Modal -->
<div class="modal fade" id="addInstructorModal" tabindex="-1" aria-labelledby="addInstructorModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title" id="addInstructorModalLabel"><i class="bi bi-person-plus me-2"></i>Add New Instructor</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="instructors.php" id="addForm">
                <input type="hidden" name="action" value="add">
                <div class="modal-body">
                    <p class="text-muted"><small><i class="bi bi-info-circle me-1"></i>Note: Adding an instructor also creates a new user account.</small></p>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label"><i class="bi bi-person me-2"></i>First Name</label>
                            <input type="text" name="first_name" class="form-control" placeholder="Enter first name" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label"><i class="bi bi-person me-2"></i>Last Name</label>
                            <input type="text" name="last_name" class="form-control" placeholder="Enter last name" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label"><i class="bi bi-credit-card me-2"></i>ID Number</label>
                            <input type="text" name="id_number" class="form-control" placeholder="Employee ID" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label"><i class="bi bi-envelope me-2"></i>Email</label>
                            <input type="email" name="email" class="form-control" placeholder="instructor@example.com" required>
                        </div>

                        <div class="col-md-12">
                            <label class="form-label"><i class="bi bi-key me-2"></i>Initial Password</label>
                            <input type="password" name="password" class="form-control" placeholder="Enter initial password">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label"><i class="bi bi-bookmark me-2"></i>Specializations (Hold CTRL/CMD)</label>
                            <select name="specialization_id[]" class="form-select" multiple size="5" required>
                                <?php
                                if ($specResult->num_rows > 0) {
                                    $specResult->data_seek(0);
                                    while ($spec = $specResult->fetch_assoc()) {
                                        echo "<option value='{$spec['specialization_id']}'>".htmlspecialchars($spec['specialization_name'])."</option>";
                                    }
                                }
                                ?>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label"><i class="bi bi-mortarboard me-2"></i>Programs (Hold CTRL/CMD)</label>
                            <select name="program_id[]" class="form-select" multiple size="5" required>
                                <?php
                                if ($progResult->num_rows > 0) {
                                    $progResult->data_seek(0);
                                    while ($prog = $progResult->fetch_assoc()) {
                                        echo "<option value='{$prog['program_id']}'>".htmlspecialchars($prog['program_name'])."</option>";
                                    }
                                }
                                ?>
                            </select>
                        </div>

                        <div class="col-12">
                            <label class="form-label"><i class="bi bi-calendar-week me-2"></i>Availability (Select days available)</label><br>
                            <?php
                            foreach ($days as $day) {
                                echo "<div class='form-check form-check-inline'>
                                         <input class='form-check-input add-day-check' type='checkbox' name='availability[]' value='{$day}'>
                                         <label class='form-check-label'>{$day}</label>
                                       </div>";
                            }
                            ?>
                            <div class="form-check mt-2">
                                <input type="checkbox" class="form-check-input" id="everydayCheck">
                                <label class="form-check-label" for="everydayCheck">Select All Days</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">
                        <i class="bi bi-check-circle me-2"></i>Create Instructor
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Instructor Modal -->
<div class="modal fade" id="editInstructorModal" tabindex="-1" aria-labelledby="editInstructorModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title" id="editInstructorModalLabel"><i class="bi bi-pencil-square me-2"></i>Edit Instructor Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="post" action="instructors.php" id="editForm">
                <div class="modal-body">
                    <input type="hidden" name="edit_instructor_id" id="edit_instructor_id">

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">First Name</label>
                            <input type="text" name="first_name" id="edit_firstname" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Last Name</label>
                            <input type="text" name="last_name" id="edit_lastname" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" id="edit_email" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">ID Number</label>
                            <input type="text" name="id_number" id="edit_idnum" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Specializations (Hold CTRL/CMD)</label>
                            <select name="specialization_id[]" id="edit_specializations" class="form-select" multiple size="5">
                                <?php
                                if ($specResult->num_rows > 0) {
                                    $specResult->data_seek(0);
                                    while ($spec = $specResult->fetch_assoc()) {
                                        echo "<option value='{$spec['specialization_id']}'>".htmlspecialchars($spec['specialization_name'])."</option>";
                                    }
                                }
                                ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Programs (Hold CTRL/CMD)</label>
                            <select name="program_id[]" id="edit_programs" class="form-select" multiple size="5">
                                <?php
                                if ($progResult->num_rows > 0) {
                                    $progResult->data_seek(0);
                                    while ($prog = $progResult->fetch_assoc()) {
                                        echo "<option value='{$prog['program_id']}'>".htmlspecialchars($prog['program_name'])."</option>";
                                    }
                                }
                                ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Availability (Select days available)</label><br>
                            <?php
                            foreach ($days as $day) {
                                echo "<div class='form-check form-check-inline'>
                                         <input class='form-check-input edit-day-check' type='checkbox' name='availability[]' value='{$day}'>
                                         <label class='form-check-label'>{$day}</label>
                                       </div>";
                            }
                            ?>
                            <div class="form-check mt-2">
                                <input type="checkbox" class="form-check-input" id="edit_everydayCheck">
                                <label class="form-check-label" for="edit_everydayCheck">Select All Days</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning">
                        <i class="bi bi-save me-2"></i>Update Instructor
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Edit Modal Prefill
const editModal = document.getElementById('editInstructorModal');
editModal.addEventListener('show.bs.modal', function (event) {
    let button = event.relatedTarget;
    let id = button.getAttribute('data-id');
    let firstname = button.getAttribute('data-firstname');
    let lastname = button.getAttribute('data-lastname');
    let email = button.getAttribute('data-email');
    let idnum = button.getAttribute('data-idnum');
    
    let specs = button.getAttribute('data-specs')?.split(',') || [];
    let progs = button.getAttribute('data-progs')?.split(',') || [];
    let avail = button.getAttribute('data-avail')?.split(', ') || [];

    document.getElementById('edit_instructor_id').value = id;
    document.getElementById('edit_firstname').value = firstname;
    document.getElementById('edit_lastname').value = lastname;
    document.getElementById('edit_email').value = email;
    document.getElementById('edit_idnum').value = idnum;

    // Pre-select specializations
    let specSelect = document.getElementById('edit_specializations');
    for (let opt of specSelect.options) {
        opt.selected = specs.includes(opt.value);
    }
    
    // Pre-select programs
    let progSelect = document.getElementById('edit_programs');
    for (let opt of progSelect.options) {
        opt.selected = progs.includes(opt.value);
    }

    // Pre-select availability
    let dayChecks = document.querySelectorAll('#editInstructorModal .edit-day-check');
    let allChecked = true;
    dayChecks.forEach(cb => {
        const isChecked = avail.includes(cb.value);
        cb.checked = isChecked;
        if (!isChecked) {
            allChecked = false;
        }
    });
    document.getElementById('edit_everydayCheck').checked = allChecked && dayChecks.length > 0;
});

// Archive Handler
document.querySelectorAll('.archive-btn').forEach(function(el) {
    el.addEventListener('click', function(e){
        e.preventDefault();
        const id = el.getAttribute('data-id');
        const name = el.getAttribute('data-name') || 'this instructor';
        
        if (confirm(`⚠️ WARNING: Are you sure you want to archive instructor "${name}"? This action will disable their access.`)) {
            window.location.href = `instructors.php?archive_id=${id}`;
        }
    });
});

// Form Confirmations
document.getElementById('addForm').addEventListener('submit', function(event) {
    if (!confirm("Confirm instructor creation? A new user account will also be generated.")) {
        event.preventDefault();
    }
});

document.getElementById('editForm').addEventListener('submit', function(event) {
    if (!confirm("Confirm updates to this instructor's details and capabilities?")) {
        event.preventDefault();
    }
});

document.getElementById('importForm').addEventListener('submit', function(e) {
    if (!confirm("⚠️ Import instructors from Excel? This may add multiple instructors.")) e.preventDefault();
});

// Everyday Checkbox Handlers
document.getElementById('everydayCheck').addEventListener('change', function() {
    document.querySelectorAll('#addInstructorModal .add-day-check').forEach(cb => cb.checked = this.checked);
});

document.getElementById('edit_everydayCheck').addEventListener('change', function() {
    document.querySelectorAll('#editInstructorModal .edit-day-check').forEach(cb => cb.checked = this.checked);
});

document.querySelectorAll('#editInstructorModal .edit-day-check').forEach(cb => {
    cb.addEventListener('change', function() {
        let allChecked = true;
        document.querySelectorAll('#editInstructorModal .edit-day-check').forEach(c => {
            if (!c.checked) allChecked = false;
        });
        document.getElementById('edit_everydayCheck').checked = allChecked;
    });
});

// Search Filter
document.getElementById("searchBox").addEventListener("keyup", function() {
    let filter = this.value.toLowerCase();
    let rows = document.querySelectorAll("#instructorTableBody tr");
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
        let url = 'export_instructors.php?type=' + exportType;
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