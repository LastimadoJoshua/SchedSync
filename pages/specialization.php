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

// --- Clear Flash Message on User Close ---
if (isset($_GET['clear_flash']) && $_GET['clear_flash'] == '1') {
    unset($_SESSION['message']);
    unset($_SESSION['status_msg']);
    exit();
}

// Retrieve flash messages (Clear after use)
$status_msg = $_SESSION['status_msg'] ?? null;
$message = $_SESSION['message'] ?? null;

// Fetch all programs for the Add Modal dropdown
$programs_res = $conn->query("SELECT program_id, program_name FROM program ORDER BY program_name ASC");

// Fetch all active specializations for the table
$sql_table = "SELECT s.specialization_id, s.specialization_name, s.description, p.program_name 
              FROM specialization s 
              JOIN program p ON s.program_id = p.program_id
              WHERE s.archived = 0 ORDER BY p.program_name, s.specialization_name ASC";
$result_table = $conn->query($sql_table);

$specializations = [];
if ($result_table && $result_table->num_rows > 0) {
    while ($row = $result_table->fetch_assoc()) {
        $specializations[] = $row;
    }
}

// Calculate statistics
$totalSpecializations = count($specializations);

$specializations_json = json_encode($specializations);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Specialization Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
    <style>  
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

        body {
            background-color: var(--light-bg);
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            margin-top: 20px;
            margin-left:10px;
        }

        /* ================== HEADER STYLE ================== */
        .date-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem;
            background: #fff;
            border-radius: 0.5rem;
            flex-wrap: nowrap;
            overflow-x: auto;
            white-space: nowrap;
            position: relative;
            margin-top: 20px;
            margin-left:10px;
        }
        
        .date-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, var(--primary-green), var(--dark-green), #f97c7cff);
            border-radius: 16px 16px 0 0;
        }

        .date-container h2 {
            font-size: 1.25rem;
            font-weight: 600;
            margin-bottom: 0.3rem;
        }

        .date-container p {
            font-size: 0.9rem;
            color: #6c757d;
        }

        /* ======================== STATS CARDS ======================== */
        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            border-radius: 0.75rem;
            padding: 1.5rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            border-left: 4px solid var(--primary-green);
            transition: transform 0.2s, box-shadow 0.2s;
        }

        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 6px rgba(16, 185, 129, 0.2);
        }

        .stat-card .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 0.5rem;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin-bottom: 0.75rem;
            background: rgba(16, 185, 129, 0.1);
            color: var(--primary-green);
        }

        .stat-card .stat-value {
            font-size: 2rem;
            font-weight: 700;
            color: var(--dark-color);
            line-height: 1;
            margin-bottom: 0.25rem;
        }

        .stat-card .stat-label {
            color: #6b7280;
            font-size: 0.875rem;
            font-weight: 500;
        }

        /* ======================== MAIN CARD ======================== */
        .main-card {
            background: white;
            border-radius: 1rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }

        .card-header-custom {
            background: linear-gradient(135deg, #f9fafb 0%, #f3f4f6 100%);
            padding: 1.5rem;
            border-bottom: 1px solid var(--border-color);
        }

        .card-header-custom h4 {
            margin: 0;
            font-weight: 600;
            color: var(--dark-color);
        }

        /* ======================== SEARCH BAR ======================== */
        .search-bar {
            padding: 1.5rem;
            background: white;
            border-bottom: 1px solid var(--border-color);
        }

        .search-box {
            position: relative;
        }

        .search-box input {
            padding-left: 2.5rem;
            border-radius: 0.5rem;
            border: 1px solid var(--border-color);
            transition: all 0.2s;
        }

        .search-box input:focus {
            border-color: var(--primary-green);
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.1);
        }

        .search-box i {
            position: absolute;
            left: 0.875rem;
            top: 50%;
            transform: translateY(-50%);
            color: #9ca3af;
        }

        /* ======================== TABLE ======================== */
        .table-custom {
            margin: 0;
        }

        .table-custom thead {
            background: var(--light-green);
            border-bottom: 2px solid var(--primary-green);
        }

        .table-custom thead th {
            font-weight: 600;
            color: var(--dark-green);
            text-transform: uppercase;
            font-size: 0.75rem;
            letter-spacing: 0.05em;
            padding: 1rem;
            border: none;
        }

        .table-custom tbody tr {
            border-bottom: 1px solid var(--border-color);
            transition: background-color 0.2s;
        }

        .table-custom tbody tr:hover {
            background-color: #f0fdf4;
        }

        .table-custom tbody td {
            padding: 1rem;
            vertical-align: middle;
        }

        .specialization-name {
            font-weight: 600;
            color: var(--dark-color);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .specialization-name i {
            color: var(--primary-green);
        }

        .description-text {
            color: #6b7280;
            font-size: 0.875rem;
        }

        /* ======================== ACTION BUTTONS ======================== */
        .action-buttons {
            display: flex;
            gap: 0.5rem;
        }

        .btn-action {
            padding: 0.5rem 0.75rem;
            border-radius: 0.5rem;
            border: none;
            cursor: pointer;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 0.375rem;
            font-size: 0.875rem;
            font-weight: 500;
            text-decoration: none;
        }

        .btn-action:hover {
            transform: translateY(-1px);
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .btn-edit {
            background: rgba(16, 185, 129, 0.1);
            color: var(--dark-green);
        }

        .btn-edit:hover {
            background: rgba(16, 185, 129, 0.2);
            color: var(--dark-green);
        }

        .btn-archive {
            background: rgba(239, 68, 68, 0.1);
            color: #dc2626;
        }

        .btn-archive:hover {
            background: rgba(239, 68, 68, 0.2);
            color: #dc2626;
        }

        /* ======================== BUTTONS ======================== */
        .btn-primary {
            background: var(--primary-green) !important;
            border: none;
        }

        .btn-primary:hover {
            background: var(--dark-green) !important;
            transform: translateY(-1px);
        }

        .btn-success {
            background: var(--success-green) !important;
            border: none;
        }

        .btn-success:hover {
            background: var(--dark-green) !important;
        }

        /* ======================== MODALS ======================== */
        .modal-header.bg-success {
            background: linear-gradient(135deg, var(--success-green) 0%, var(--primary-green) 100%) !important;
        }

        .modal-header.bg-warning {
            background: linear-gradient(135deg, var(--primary-green) 0%, var(--success-green) 100%) !important;
            color: white !important;
        }

        .modal-header.bg-warning .btn-close {
            filter: brightness(0) invert(1);
        }

        /* ======================== SORTABLE HEADERS ======================== */
        .sortable-header {
            cursor: pointer;
            user-select: none;
            transition: color 0.2s;
            text-decoration: none;
            color: var(--dark-green);
            display: inline-flex;
            align-items: center;
            gap: 0.375rem;
        }

        .sortable-header:hover {
            color: var(--primary-green);
        }

        .sort-icon {
            opacity: 0.5;
            transition: opacity 0.2s;
            font-size: 0.875rem;
        }

        .sortable-header:hover .sort-icon {
            opacity: 1;
        }

        /* ======================== ALERTS ======================== */
        .alert {
            border-radius: 0.75rem;
            border: none;
            padding: 1rem 1.25rem;
        }

        /* ======================== EMPTY STATE ======================== */
        .empty-state {
            text-align: center;
            padding: 3rem 1rem;
        }

        .empty-state i {
            font-size: 4rem;
            color: #d1d5db;
            margin-bottom: 1rem;
        }

        .empty-state h5 {
            color: var(--dark-color);
            margin-bottom: 0.5rem;
        }

        .empty-state p {
            color: #6b7280;
        }

        /* ======================== FORM CONTROLS ======================== */
        .form-control:focus, .form-select:focus {
            border-color: var(--primary-green);
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.1);
        }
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
                    <!-- Left Side -->
                    <div class="date-left">
                        <h2 class="h5 d-flex align-items-center mb-1">
                            <i class="bi bi-star-fill me-2"></i>Specialization Management
                        </h2>
                        <p id="todayDate" class="mb-2 text-muted">Manage academic specializations linked to specific programs</p>
                    </div>
                    <!-- Right Side -->
                    <div>
                        <div class="date-right text-end">
                            <button class="btn btn-light" data-bs-toggle="modal" data-bs-target="#addSpecializationModal">
                                <i class="bi bi-plus-circle me-2"></i>Add Specialization
                            </button>
                        </div>
                    </div>             
                </div>
            </div>

            <div class="container-fluid px-4">
                <!-- Flash Alert -->
                <?php if ($status_msg): ?>
                    <div class="alert alert-<?php echo htmlspecialchars($status_msg); ?> alert-dismissible fade show" role="alert">
                        <?php echo nl2br($message); ?>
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
                            <i class="bi bi-star-fill"></i>
                        </div>
                        <div class="stat-value"><?= $totalSpecializations ?></div>
                        <div class="stat-label">Total Specializations</div>
                    </div>
                </div>

                <!-- Main Card -->
                <div class="main-card">
                    <div class="card-header-custom">
                        <h4><i class="bi bi-list-ul me-2"></i>All Specializations</h4>
                    </div>

                    <!-- Search Bar -->
                    <div class="search-bar">
                        <div class="search-box">
                            <i class="bi bi-search"></i>
                            <input type="text" id="searchBox" class="form-control" placeholder="Search specializations, programs...">
                        </div>
                    </div>

                    <!-- Table -->
                    <div class="table-responsive">
                        <table class="table table-custom">
                            <thead>
                                <tr>
                                    <th>
                                        <span class="sortable-header" onclick="sortTable(0)">
                                            Specialization Name
                                            <i class="bi bi-arrow-down-up sort-icon" id="arrow-0"></i>
                                        </span>
                                    </th>
                                    <th>
                                        <span class="sortable-header" onclick="sortTable(1)">
                                            Description
                                            <i class="bi bi-arrow-down-up sort-icon" id="arrow-1"></i>
                                        </span>
                                    </th>
                                    <th>
                                        <span class="sortable-header" onclick="sortTable(2)">
                                            Program
                                            <i class="bi bi-arrow-down-up sort-icon" id="arrow-2"></i>
                                        </span>
                                    </th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="specializationTable">
                                <?php if (count($specializations) > 0): ?>
                                    <?php foreach ($specializations as $row): ?>
                                        <tr>
                                            <td>
                                                <div class="specialization-name">
                                                    <i class="bi bi-star-fill"></i>
                                                    <?= htmlspecialchars($row['specialization_name']) ?>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="description-text"><?= htmlspecialchars($row['description']) ?></span>
                                            </td>
                                            <td><?= htmlspecialchars($row['program_name']) ?></td>
                                            <td>
                                                <div class="action-buttons">
                                                    <button class="btn-action btn-edit" 
                                                       data-bs-toggle="modal" 
                                                       data-bs-target="#editSpecializationModal" 
                                                       data-id="<?= $row['specialization_id'] ?>" 
                                                       data-name="<?= htmlspecialchars($row['specialization_name'], ENT_QUOTES) ?>" 
                                                       data-desc="<?= htmlspecialchars($row['description'], ENT_QUOTES) ?>"
                                                       title="Edit Specialization">
                                                        <i class="bi bi-pencil-square"></i> Edit
                                                    </button>
                                                    
                                                    <button class="btn-action btn-archive archive-btn" 
                                                       data-id="<?= $row['specialization_id'] ?>"
                                                       data-name="<?= htmlspecialchars($row['specialization_name'], ENT_QUOTES) ?>"
                                                       title="Archive Specialization">
                                                        <i class="bi bi-archive"></i> Archive
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4">
                                            <div class="empty-state">
                                                <i class="bi bi-inbox"></i>
                                                <h5>No Specializations Found</h5>
                                                <p>Start by adding your first specialization</p>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

<!-- Add Specialization Modal -->
<div class="modal fade" id="addSpecializationModal" tabindex="-1" aria-labelledby="addModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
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
                        <input type="text" name="specialization_name" id="add_name" class="form-control" placeholder="e.g., Artificial Intelligence" required>
                    </div>
                    <div class="mb-3">
                        <label for="add_desc" class="form-label">Description</label>
                        <textarea name="description" id="add_desc" class="form-control" rows="3" placeholder="Describe the specialization..." required></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="add_program_id" class="form-label">Program</label>
                        <select name="program_id" id="add_program_id" class="form-select" required>
                            <option value="">Select Program</option>
                            <?php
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

<!-- Edit Specialization Modal -->
<div class="modal fade" id="editSpecializationModal" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-warning text-white">
                <h5 class="modal-title" id="editModalLabel"><i class="bi bi-pencil-square me-2"></i>Edit Specialization</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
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
                        <textarea name="description" id="editSpecializationDesc" class="form-control" rows="3" required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    const specializationsData = <?php echo $specializations_json; ?>;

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
    });

    // ===================================
    // CLIENT-SIDE CONFIRMATIONS
    // ===================================
    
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
    
    // Archive Confirmation Handler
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
    // SEARCH FILTER
    // ===================================
    document.getElementById("searchBox").addEventListener("keyup", function() {
        let filter = this.value.toLowerCase();
        let rows = document.querySelectorAll("#specializationTable tr");
        rows.forEach(row => {
            row.style.display = row.innerText.toLowerCase().includes(filter) ? "" : "none";
        });
    });

    // ===================================
    // SORTING LOGIC
    // ===================================
    let sortDirections = [true, true, true]; // true = ascending

    function sortTable(colIndex) {
        const table = document.getElementById("specializationTable");
        const rows = Array.from(table.rows);
        let asc = sortDirections[colIndex];
        
        rows.sort((a, b) => {
            let valA = a.cells[colIndex].innerText.trim().toLowerCase();
            let valB = b.cells[colIndex].innerText.trim().toLowerCase();
            
            return asc ? valA.localeCompare(valB) : valB.localeCompare(valA);
        });
        
        table.innerHTML = "";
        rows.forEach(r => table.appendChild(r));
        sortDirections[colIndex] = !asc;

        // Update Arrow Icons
        document.querySelectorAll(".sort-icon").forEach((icon, i) => {
            icon.classList.remove("bi-caret-up-fill", "bi-caret-down-fill", "bi-arrow-down-up");
            if (i === colIndex) {
                icon.classList.add(asc ? "bi-caret-up-fill" : "bi-caret-down-fill");
            } else {
                icon.classList.add("bi-arrow-down-up");
            }
        });
    }

    // ===================================
    // FLASH CLEAR HANDLER
    // ===================================
    document.addEventListener('DOMContentLoaded', function(){
        const closeFlashBtn = document.getElementById('close-flash');
        if (closeFlashBtn) {
            closeFlashBtn.addEventListener('click', function(){
                fetch(window.location.pathname + '?clear_flash=1', {method: 'GET', credentials: 'same-origin'}).catch(()=>{});
            });
        }
    });
</script>

</body>
</html>