<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

// Enable mysqli exception mode
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

include '../db_connect.php';
include '../auth.php';
restrict_access(['admin']);

// Flash helper
function set_flash($msg, $type = 'success') {
    $_SESSION['message'] = $msg;
    $_SESSION['status_msg'] = $type;
}

// --- Handle Add Program form ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_program'])) {
    $program_name = mysqli_real_escape_string($conn, $_POST['program_name']);
    $program_code = mysqli_real_escape_string($conn, $_POST['program_code']);
    $program_head = mysqli_real_escape_string($conn, $_POST['program_head']);
    $duration     = (int) $_POST['duration'];
    $description  = mysqli_real_escape_string($conn, $_POST['description']);

    $sql = "INSERT INTO program (program_name, program_code, program_head, duration, description) 
            VALUES ('$program_name', '$program_code', '$program_head', '$duration', '$description')";

    try {
        if ($conn->query($sql) === TRUE) {
            set_flash("Program {$program_name} added successfully!", "success");
        } else {
            set_flash("Error adding program: " . $conn->error, "danger");
        }
    } catch (mysqli_sql_exception $e) {
        // Check for duplicate entry
        if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
            if (strpos($e->getMessage(), 'program_code') !== false) {
                set_flash("Error: A program with code '{$program_code}' already exists.", "danger");
            } else {
                set_flash("Error: A program with this name already exists.", "danger");
            }
        } else {
            set_flash("Error adding program: " . $e->getMessage(), "danger");
        }
    }

    header("Location: programs.php");
    exit();
}

// --- Handle Edit Program form ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit_program'])) {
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

    try {
        if ($conn->query($sql) === TRUE) {
            set_flash("Program {$program_name} updated successfully!", "success");
        } else {
            set_flash("Error updating program: " . $conn->error, "danger");
        }
    } catch (mysqli_sql_exception $e) {
        // Check for duplicate entry
        if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
            if (strpos($e->getMessage(), 'program_code') !== false) {
                set_flash("Error: A program with code '{$program_code}' already exists.", "danger");
            } else {
                set_flash("Error: A program with this name already exists.", "danger");
            }
        } else {
            set_flash("Error updating program: " . $e->getMessage(), "danger");
        }
    }

    header("Location: programs.php");
    exit();
}

// --- Handle Archive Program ---
if (isset($_GET['archive_id'])) {
    $program_id = (int) $_GET['archive_id'];

    $conn->begin_transaction();
    try {
        // Get program name for flash message
        $result = $conn->query("SELECT program_name FROM program WHERE program_id = $program_id");
        $program = $result->fetch_assoc();
        $program_name = $program['program_name'];

        // Count sections that will be archived
        $count_result = $conn->query("SELECT COUNT(*) as count FROM section WHERE program_id = $program_id AND status = 'Active'");
        $count_data = $count_result->fetch_assoc();
        $sections_count = $count_data['count'];

        // Archive program
        $sql_program = "UPDATE program SET archived = 1 WHERE program_id = $program_id";
        if(!$conn->query($sql_program)) throw new Exception($conn->error);

        // Archive all sections under this program
        $sql_section = "UPDATE section SET status = 'Inactive' WHERE program_id = $program_id";
        if(!$conn->query($sql_section)) throw new Exception($conn->error);

        $conn->commit();
        
        if ($sections_count > 0) {
            set_flash("Program {$program_name} and {$sections_count} section(s) have been archived successfully!", "warning");
        } else {
            set_flash("Program {$program_name} has been archived successfully!", "warning");
        }
    } catch (Exception $e) {
        $conn->rollback();
        set_flash("Error archiving program or sections: " . $e->getMessage(), "danger");
    }

    header("Location: programs.php");
    exit();
}

// --- Clear Flash Message on User Close ---
if (isset($_GET['clear_flash']) && $_GET['clear_flash'] == '1') {
    unset($_SESSION['message']);
    unset($_SESSION['status_msg']);
    exit();
}

// Fetch all programs
$sql = "SELECT * FROM program WHERE archived = 0 ORDER BY program_name ASC"; 
$result = $conn->query($sql);
$programs = [];
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $programs[] = $row;
    }
}

// Calculate statistics
$totalPrograms = count($programs);
$programs_json = json_encode($programs);

// Retrieve flash messages
$status_msg = $_SESSION['status_msg'] ?? null;
$message = $_SESSION['message'] ?? null;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Program Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        /* ===================== FULL ORIGINAL CSS KEPT ===================== */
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
        body { background-color: var(--light-bg); font-family: 'Inter', sans-serif; margin-top: 20px; margin-left:10px; }
        .date-container { display: flex; justify-content: space-between; align-items: center; padding: 1rem; background: #fff; border-radius: 0.5rem; flex-wrap: nowrap; overflow-x: auto; white-space: nowrap; position: relative; margin-top: 20px; margin-left:10px; }
        .date-container::before { content: ''; position: absolute; top: 0; left: 0; right: 0; height: 3px; background: linear-gradient(90deg, var(--primary-green), var(--dark-green), #f97c7cff); border-radius: 16px 16px 0 0; }
        .date-container h2 { font-size: 1.25rem; font-weight: 600; margin-bottom: 0.3rem; }
        .date-container p { font-size: 0.9rem; color: #6c757d; }
        .stats-container { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 2rem; }
        .stat-card { background: white; border-radius: 0.75rem; padding: 1.5rem; box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1); border-left: 4px solid var(--primary-green); transition: transform 0.2s, box-shadow 0.2s; }
        .stat-card:hover { transform: translateY(-2px); box-shadow: 0 4px 6px rgba(16, 185, 129, 0.2); }
        .stat-card .stat-icon { width: 48px; height: 48px; border-radius: 0.5rem; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; margin-bottom: 0.75rem; background: rgba(16, 185, 129, 0.1); color: var(--primary-green); }
        .stat-card .stat-value { font-size: 2rem; font-weight: 700; color: var(--dark-color); line-height: 1; margin-bottom: 0.25rem; }
        .stat-card .stat-label { color: #6b7280; font-size: 0.875rem; font-weight: 500; }
        .main-card { background: white; border-radius: 1rem; box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1); overflow: hidden; }
        .card-header-custom { background: linear-gradient(135deg, #f9fafb 0%, #f3f4f6 100%); padding: 1.5rem; border-bottom: 1px solid var(--border-color); }
        .card-header-custom h4 { margin: 0; font-weight: 600; color: var(--dark-color); }
        .search-bar { padding: 1.5rem; background: white; border-bottom: 1px solid var(--border-color); }
        .search-box { position: relative; }
        .search-box input { padding-left: 2.5rem; border-radius: 0.5rem; border: 1px solid var(--border-color); transition: all 0.2s; }
        .search-box input:focus { border-color: var(--primary-green); box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.1); }
        .search-box i { position: absolute; left: 0.875rem; top: 50%; transform: translateY(-50%); color: #9ca3af; }
        .table-custom { margin: 0; }
        .table-custom thead { background: var(--light-green); border-bottom: 2px solid var(--primary-green); }
        .table-custom thead th { font-weight: 600; color: var(--dark-green); text-transform: uppercase; font-size: 0.75rem; letter-spacing: 0.05em; padding: 1rem; border: none; }
        .table-custom tbody tr { border-bottom: 1px solid var(--border-color); transition: background-color 0.2s; }
        .table-custom tbody tr:hover { background-color: #f0fdf4; }
        .table-custom tbody td { padding: 1rem; vertical-align: middle; }
        .program-name { font-weight: 600; color: var(--dark-color); display: flex; align-items: center; gap: 0.5rem; }
        .program-name i { color: var(--primary-green); }
        .program-code-badge { display: inline-block; padding: 0.25rem 0.75rem; border-radius: 0.375rem; background: rgba(16, 185, 129, 0.1); color: var(--dark-green); font-weight: 600; font-size: 0.875rem; }
        .action-buttons { display: flex; gap: 0.5rem; }
        .btn-action { padding: 0.5rem 0.75rem; border-radius: 0.5rem; border: none; cursor: pointer; transition: all 0.2s; display: inline-flex; align-items: center; gap: 0.375rem; font-size: 0.875rem; font-weight: 500; text-decoration: none; }
        .btn-action:hover { transform: translateY(-1px); box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1); }
        .btn-edit { background: rgba(245, 158, 11, 0.1); color: #d97706; }
        .btn-edit:hover { background: rgba(245, 158, 11, 0.2); color: #d97706; }
        .btn-archive { background: rgba(239, 68, 68, 0.1); color: #dc2626; }
        .btn-archive:hover { background: rgba(239, 68, 68, 0.2); color: #dc2626; }
        .btn-primary { background: var(--primary-green) !important; border: none; }
        .btn-primary:hover { background: var(--dark-green) !important; transform: translateY(-1px); }
        .btn-success { background: var(--success-green) !important; border: none; }
        .btn-success:hover { background: var(--dark-green) !important; }
        .btn-warning-custom { background: #f59e0b !important; border: none; color: white !important; }
        .btn-warning-custom:hover { background: #d97706 !important; color: white !important; }
        .modal-header.bg-success { background: linear-gradient(135deg, var(--success-green) 0%, var(--primary-green) 100%) !important; color: white !important; }
        .modal-header.bg-warning-custom { background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%) !important; color: white !important; }
        .modal-header.bg-warning-custom .btn-close { filter: brightness(0) invert(1); }
        .modal-header.bg-success .btn-close { filter: brightness(0) invert(1); }
        .sortable-header { cursor: pointer; user-select: none; transition: color 0.2s; text-decoration: none; color: var(--dark-green); display: inline-flex; align-items: center; gap: 0.375rem; }
        .sortable-header:hover { color: var(--primary-green); }
        .sort-icon { opacity: 0.5; transition: opacity 0.2s; font-size: 0.875rem; }
        .sortable-header:hover .sort-icon { opacity: 1; }
        .alert { border-radius: 0.75rem; border: none; padding: 1rem 1.25rem; }
        .empty-state { text-align: center; padding: 3rem 1rem; }
        .empty-state i { font-size: 4rem; color: #d1d5db; margin-bottom: 1rem; }
        .empty-state h5 { color: var(--dark-color); margin-bottom: 0.5rem; }
        .empty-state p { color: #6b7280; }
        .form-control:focus, .form-select:focus { border-color: var(--primary-green); box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.1); }
    </style>
</head>
<body>
<?php include '../menu-header-sidebar/header.php'; ?> 

<div class="d-flex">
    <?php include '../menu-header-sidebar/adminsidebar1.php'; ?> 

    <div class="flex-grow-1">
        <!-- HEADER CONTAINER -->
        <div id="formContainer" class="p-1 border bg-white rounded mb-4">
            <div class="date-container d-flex justify-content-between align-items-center p-3 shadow-sm rounded">
                <div class="date-left">
                    <h2 class="h5 d-flex align-items-center mb-1">
                        <i class="bi bi-mortarboard-fill me-2"></i>Program Management
                    </h2>
                    <p id="todayDate" class="mb-2 text-muted">Manage academic programs, codes, and department heads</p>
                </div>
                <div>
                    <div class="date-right text-end">
                        <button class="btn btn-light" data-bs-toggle="modal" data-bs-target="#addModal">
                            <i class="bi bi-plus-circle me-2"></i>Add Program
                        </button>
                    </div>
                </div>             
            </div>
        </div>

        <div class="container-fluid px-4">
            <!-- Flash Alert -->
            <?php if ($status_msg): ?>
                <div class="alert alert-<?php echo htmlspecialchars($status_msg); ?> alert-dismissible fade show" role="alert">
                    <?php echo nl2br(htmlspecialchars($message)); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close" id="close-flash"></button>
                </div>
                <?php 
                unset($_SESSION['status_msg']);
                unset($_SESSION['message']);
                ?>
            <?php endif; ?>

            <!-- Stats Card -->
            <div class="stats-container">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="bi bi-mortarboard-fill"></i>
                    </div>
                    <div class="stat-value"><?= $totalPrograms ?></div>
                    <div class="stat-label">Total Programs</div>
                </div>
            </div>

            <!-- Main Card -->
            <div class="main-card">
                <div class="card-header-custom">
                    <h4><i class="bi bi-list-ul me-2"></i>All Programs</h4>
                </div>

                <!-- Search Bar -->
                <div class="search-bar">
                    <div class="search-box">
                        <i class="bi bi-search"></i>
                        <input type="text" id="searchBox" class="form-control" placeholder="Search program name or code...">
                    </div>
                </div>

                <!-- Table -->
                <div class="table-responsive">
                    <table class="table table-custom">
                        <thead>
                            <tr>
                                <th>
                                    <span class="sortable-header" onclick="sortTable(0)">
                                        Program Name
                                        <i class="bi bi-arrow-down-up sort-icon" id="arrow-0"></i>
                                    </span>
                                </th>
                                <th>
                                    <span class="sortable-header" onclick="sortTable(1)">
                                        Program Code
                                        <i class="bi bi-arrow-down-up sort-icon" id="arrow-1"></i>
                                    </span>
                                </th>
                                <th>
                                    <span class="sortable-header" onclick="sortTable(2)">
                                        Department
                                        <i class="bi bi-arrow-down-up sort-icon" id="arrow-2"></i>
                                    </span>
                                </th>
                                <th>
                                    <span class="sortable-header" onclick="sortTable(3)">
                                        Duration (Yrs)
                                        <i class="bi bi-arrow-down-up sort-icon" id="arrow-3"></i>
                                    </span>
                                </th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="programTable">
                            <?php if (count($programs) > 0): ?>
                                <?php foreach ($programs as $row): ?>
                                    <tr>
                                        <td>
                                            <div class="program-name">
                                                <i class="bi bi-mortarboard-fill"></i>
                                                <?= htmlspecialchars($row['program_name']) ?>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="program-code-badge"><?= htmlspecialchars($row['program_code']) ?></span>
                                        </td>
                                        <td><?= htmlspecialchars($row['program_head']) ?></td>
                                        <td><?= htmlspecialchars($row['duration']) ?></td>
                                        <td>
                                            <div class="action-buttons">
                                                <button class="btn-action btn-edit" data-bs-toggle="modal" data-bs-target="#editModal<?= $row['program_id'] ?>">
                                                    <i class="bi bi-pencil-square"></i>Edit
                                                </button>
                                                <a href="?archive_id=<?= $row['program_id'] ?>" class="btn-action btn-archive" onclick="return confirmArchive('<?= htmlspecialchars($row['program_name'], ENT_QUOTES) ?>');">
                                                    <i class="bi bi-archive"></i>Archive
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="text-center text-muted">No programs available.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add Modal -->
<div class="modal fade" id="addModal" tabindex="-1" aria-labelledby="addModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" class="modal-content">
            <div class="modal-header bg-success">
                <h5 class="modal-title text-white">Add Program</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Program Name</label>
                    <input type="text" name="program_name" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Program Code</label>
                    <input type="text" name="program_code" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Department Head</label>
                    <input type="text" name="program_head" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Duration (Years)</label>
                    <input type="number" name="duration" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Description</label>
                    <textarea name="description" class="form-control"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" name="add_program" class="btn btn-success">Add Program</button>
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Modals -->
<?php foreach ($programs as $row): ?>
<div class="modal fade" id="editModal<?= $row['program_id'] ?>" tabindex="-1" aria-labelledby="editModalLabel<?= $row['program_id'] ?>" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" class="modal-content">
            <input type="hidden" name="program_id" value="<?= $row['program_id'] ?>">
            <div class="modal-header bg-warning-custom">
                <h5 class="modal-title text-white">Edit Program</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Program Name</label>
                    <input type="text" name="program_name" class="form-control" value="<?= htmlspecialchars($row['program_name']) ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Program Code</label>
                    <input type="text" name="program_code" class="form-control" value="<?= htmlspecialchars($row['program_code']) ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Department Head</label>
                    <input type="text" name="program_head" class="form-control" value="<?= htmlspecialchars($row['program_head']) ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Duration (Years)</label>
                    <input type="number" name="duration" class="form-control" value="<?= htmlspecialchars($row['duration']) ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Description</label>
                    <textarea name="description" class="form-control"><?= htmlspecialchars($row['description']) ?></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" name="edit_program" class="btn btn-warning-custom">Save Changes</button>
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
            </div>
        </form>
    </div>
</div>
<?php endforeach; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Archive confirmation with program name
    function confirmArchive(programName) {
        return confirm("⚠️ WARNING: Archiving the program '" + programName + "' will automatically archive ALL sections under it.\n\nThis action will:\n• Set the program to archived status\n• Set all active sections under this program to inactive\n\nDo you want to continue?");
    }

    // Simple search filter
    const searchBox = document.getElementById('searchBox');
    searchBox.addEventListener('input', () => {
        const filter = searchBox.value.toLowerCase();
        const rows = document.querySelectorAll('#programTable tr');
        rows.forEach(row => {
            const name = row.cells[0]?.innerText.toLowerCase();
            const code = row.cells[1]?.innerText.toLowerCase();
            row.style.display = (name.includes(filter) || code.includes(filter)) ? '' : 'none';
        });
    });

    // Sort table
    function sortTable(colIndex) {
        const table = document.querySelector('.table-custom tbody');
        const rows = Array.from(table.rows);
        let asc = table.dataset.sortDir !== 'asc';
        rows.sort((a,b) => {
            let valA = a.cells[colIndex].innerText.toLowerCase();
            let valB = b.cells[colIndex].innerText.toLowerCase();
            return (valA > valB ? 1 : valA < valB ? -1 : 0) * (asc ? 1 : -1);
        });
        table.dataset.sortDir = asc ? 'asc' : 'desc';
        rows.forEach(r => table.appendChild(r));
    }

    // Auto-dismiss flash alert
    const flashCloseBtn = document.getElementById('close-flash');
    if(flashCloseBtn) flashCloseBtn.addEventListener('click', () => {
        fetch('programs.php?clear_flash=1');
    });
</script>
</body>
</html>