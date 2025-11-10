<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}
include '../db_connect.php';

// Flash helpers (keeping your original flash logic)
function set_flash($msg, $type = 'success') {
    // Standardizing to the names used in your other files for consistency
    $_SESSION['status_msg'] = $type; 
    $_SESSION['message'] = $msg;
}

// NOTE: We don't need a get_flash function if we check session variables directly on the page, 
// which is cleaner and aligns with the previous file's structure.

// Handle Add/Edit errors and which modal to reopen (if validation fails)
$errors = [];
$openModal = ''; // values: 'add' or 'edit' or ''

// --- Handle Add ---
if (isset($_POST['add_roomtype'])) {
    $name = trim($_POST['room_type_name'] ?? '');
    $desc = trim($_POST['description'] ?? '');
    $visibility = ($_POST['visibility'] ?? 'Active') === 'Inactive' ? 'Inactive' : 'Active';

    // Server-side validation
    if ($name === '') $errors[] = "Room Type Name is required.";
    if ($desc === '') $errors[] = "Description is required.";

    if (empty($errors)) {
        // Using prepared statements is highly recommended over string escaping for security
        $stmt = $conn->prepare("INSERT INTO roomtype (room_type_name, description, visibility) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $name, $desc, $visibility);

        if ($stmt->execute()) {
            set_flash("Room Type **{$name}** added successfully.", 'success');
            header("Location: " . $_SERVER['PHP_SELF']);
            exit();
        } else {
            $errors[] = "Database error while adding room type: " . $stmt->error;
            $openModal = 'add';
        }
        $stmt->close();
    } else {
        $openModal = 'add';
    }
}

// --- Handle Edit ---
if (isset($_POST['edit_roomtype'])) {
    $id = intval($_POST['room_type_id'] ?? 0);
    $name = trim($_POST['room_type_name'] ?? '');
    $desc = trim($_POST['description'] ?? '');
    $visibility = ($_POST['visibility'] ?? 'Active') === 'Inactive' ? 'Inactive' : 'Active';

    if ($id <= 0) $errors[] = "Invalid Room Type ID.";
    if ($name === '') $errors[] = "Room Type Name is required.";
    if ($desc === '') $errors[] = "Description is required.";

    if (empty($errors)) {
        // Using prepared statements
        $stmt = $conn->prepare("UPDATE roomtype SET room_type_name=?, description=?, visibility=? WHERE room_type_id=?");
        $stmt->bind_param("sssi", $name, $desc, $visibility, $id);
        
        if ($stmt->execute()) {
            set_flash("Room Type **{$name}** updated successfully.", 'success');
            header("Location: " . $_SERVER['PHP_SELF']);
            exit();
        } else {
            $errors[] = "Database error while updating room type: " . $stmt->error;
            $openModal = 'edit';
        }
        $stmt->close();
    } else {
        $openModal = 'edit';
    }
}

// --- Handle Toggle (via GET) ---
if (isset($_GET['toggle_id'])) {
    $id = intval($_GET['toggle_id']);
    if ($id > 0) {
        $res = $conn->query("SELECT room_type_name, visibility FROM roomtype WHERE room_type_id=$id");
        if ($res && $row = $res->fetch_assoc()) {
            $name = $row['room_type_name'];
            $new = ($row['visibility'] === 'Active') ? 'Inactive' : 'Active';
            
            $stmt = $conn->prepare("UPDATE roomtype SET visibility=? WHERE room_type_id=?");
            $stmt->bind_param("si", $new, $id);

            if ($stmt->execute()) {
                $type = ($new === 'Active') ? 'success' : 'warning';
                set_flash("Visibility for **{$name}** changed to **{$new}**.", $type);
            } else {
                set_flash("Failed to change visibility for **{$name}**.", 'danger');
            }
            $stmt->close();
        } else {
            set_flash("Room Type not found.", 'danger');
        }
    } else {
        set_flash("Invalid Room Type ID.", 'danger');
    }
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

// --- Clear Flash Message on User Close ---
if (isset($_GET['clear_flash']) && $_GET['clear_flash'] == '1') {
    unset($_SESSION['message']);
    unset($_SESSION['status_msg']);
    exit();
}


// --- SEARCH / FILTER / SORT ---
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'All';
$allowed_filters = ['All','Active','Inactive'];
if (!in_array($filter, $allowed_filters)) $filter = 'All';

$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Sorting
$allowed_sort_by = ['room_type_name', 'visibility', 'room_type_id'];
$sort_by = isset($_GET['sort_by']) && in_array($_GET['sort_by'], $allowed_sort_by) ? $_GET['sort_by'] : 'room_type_name';
$sort_dir = (isset($_GET['sort_dir']) && strtolower($_GET['sort_dir']) === 'desc') ? 'DESC' : 'ASC';

// Toggle sort direction helper for links
function toggle_dir($dir) {
    return (strtoupper($dir) === 'ASC') ? 'desc' : 'asc';
}

// Build query
$query = "SELECT * FROM roomtype WHERE 1";
$params = [];
$types = '';

if ($filter !== 'All') {
    $query .= " AND visibility = ?";
    $params[] = $filter;
    $types .= 's';
}
if ($search !== '') {
    // Search both name and description
    $query .= " AND (room_type_name LIKE ? OR description LIKE ?)";
    $search_pattern = "%{$search}%";
    $params[] = $search_pattern;
    $params[] = $search_pattern;
    $types .= 'ss';
}
$query .= " ORDER BY $sort_by $sort_dir";

// Execute query using prepared statements for search/filter
$result = null;
if (!empty($params)) {
    $stmt = $conn->prepare($query);
    if ($stmt) {
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
    }
} else {
    $result = $conn->query($query);
}

// Check for flash messages
$status_msg = $_SESSION['status_msg'] ?? null;
$message = $_SESSION['message'] ?? null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Room Types</title>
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
        .toggle-icon { color: #dc3545; }
        .sortable-link {
            text-decoration: none;
            color: inherit;
        }
        .sort-indicator { font-size: 0.9rem; margin-left: 6px; }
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
                        <h2 class="mb-0">Room Types</h2>
                        <p class="text-muted">Manage types of rooms (e.g., Lecture, Lab, Office)</p>
                    </div>
                    <div>
                        <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addModal">
                            <i class="bi bi-plus-circle"></i> Add Room Type
                        </button>
                    </div>
                </div>

                <?php if ($status_msg): ?>
                    <div class="alert alert-<?php echo htmlspecialchars($status_msg); ?> alert-dismissible fade show" role="alert">
                        <?php echo nl2br(htmlspecialchars($message)); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close" id="close-flash"></button>
                    </div>
                <?php endif; ?>
                
                <div class="card shadow-sm">
                    <div class="card-body">
                        <h4 class="card-title">Type List</h4>
                        
                        <form method="get" class="row mb-3 align-items-center" id="filterForm">
                            <div class="col-md-4">
                                <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" class="form-control" placeholder="Search name or description..." aria-label="Search room type">
                            </div>
                            <div class="col-md-3">
                                <select name="filter" class="form-select" onchange="document.getElementById('filterForm').submit()">
                                    <option value="All" <?= ($filter=='All'?'selected':'') ?>>All Visibility</option>
                                    <option value="Active" <?= ($filter=='Active'?'selected':'') ?>>Active</option>
                                    <option value="Inactive" <?= ($filter=='Inactive'?'selected':'') ?>>Inactive</option>
                                </select>
                            </div>
                            <input type="hidden" name="sort_by" value="<?= htmlspecialchars($sort_by) ?>">
                            <input type="hidden" name="sort_dir" value="<?= htmlspecialchars(strtolower($sort_dir)) ?>">
                            <div class="col-md-1">
                                <button type="submit" class="btn btn-outline-secondary"><i class="bi bi-search"></i></button>
                            </div>
                        </form>

                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead class="custom-table-header">
                                    <tr>
                                        <th>
                                            <a href="<?= htmlspecialchars($_SERVER['PHP_SELF'] . '?' . http_build_query(array_merge($_GET, ['sort_by' => 'room_type_name', 'sort_dir' => toggle_dir($sort_dir)])))?>"
                                               class="sortable-link">
                                                Room Type
                                                <?php if ($sort_by === 'room_type_name'): ?>
                                                    <span class="sort-indicator"><i class="bi bi-sort-<?= ($sort_dir === 'ASC') ? 'up-alt' : 'down-alt' ?>"></i></span>
                                                <?php endif; ?>
                                            </a>
                                        </th>
                                        <th>Description</th>
                                        <th>
                                            <a href="<?= htmlspecialchars($_SERVER['PHP_SELF'] . '?' . http_build_query(array_merge($_GET, ['sort_by' => 'visibility', 'sort_dir' => toggle_dir($sort_dir)]))) ?>"
                                               class="sortable-link">
                                                Visibility
                                                <?php if ($sort_by === 'visibility'): ?>
                                                    <span class="sort-indicator"><i class="bi bi-sort-<?= ($sort_dir === 'ASC') ? 'up-alt' : 'down-alt' ?>"></i></span>
                                                <?php endif; ?>
                                            </a>
                                        </th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php if ($result && $result->num_rows > 0): ?>
                                    <?php while ($row = $result->fetch_assoc()): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($row['room_type_name']) ?></td>
                                            <td><?= htmlspecialchars($row['description']) ?></td>
                                            <td>
                                                <?php if ($row['visibility'] == 'Active'): ?>
                                                    <span class="badge bg-success">Active</span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary">Inactive</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <i class="bi bi-pencil-square action-icon edit-icon"
                                                   data-bs-toggle="modal"
                                                   data-bs-target="#editModal"
                                                   data-id="<?= $row['room_type_id'] ?>"
                                                   data-name="<?= htmlspecialchars($row['room_type_name']) ?>"
                                                   data-desc="<?= htmlspecialchars($row['description']) ?>"
                                                   data-visibility="<?= $row['visibility'] ?>"
                                                   title="Edit"></i>

                                                <a href="<?= htmlspecialchars($_SERVER['PHP_SELF'] . '?' . http_build_query(array_merge($_GET, ['toggle_id' => $row['room_type_id']]))) ?>"
                                                   class="text-decoration-none toggle-btn"
                                                   data-name="<?= htmlspecialchars($row['room_type_name']) ?>"
                                                   data-current-vis="<?= htmlspecialchars($row['visibility']) ?>"
                                                   title="Toggle Visibility">
                                                    <i class="bi bi-power action-icon <?= ($row['visibility'] == 'Active') ? 'text-danger' : 'text-success' ?>"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4" class="text-center">No room types found.</td>
                                    </tr>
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
                <h5 class="modal-title" id="addModalLabel"><i class="bi bi-plus-circle me-2"></i>Add New Room Type</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="post" id="addForm">
                <div class="modal-body">
                    <?php if ($openModal === 'add' && !empty($errors)): ?>
                        <div class="alert alert-danger">
                            <i class="bi bi-exclamation-triangle-fill me-2"></i>
                            <strong>Error:</strong>
                            <?php foreach ($errors as $e) echo "<div>" . htmlspecialchars($e) . "</div>"; ?>
                        </div>
                    <?php endif; ?>
                    
                    <input type="hidden" name="add_roomtype" value="1">
                    
                    <div class="mb-3">
                        <label for="add_name" class="form-label">Room Type Name</label>
                        <input type="text" name="room_type_name" id="add_name" class="form-control" value="<?= $openModal === 'add' ? htmlspecialchars($_POST['room_type_name'] ?? '') : '' ?>" required>
                    </div>
                    <div class="mb-3">
                        <label for="add_desc" class="form-label">Description</label>
                        <textarea name="description" id="add_desc" class="form-control" required><?= $openModal === 'add' ? htmlspecialchars($_POST['description'] ?? '') : '' ?></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="add_visibility" class="form-label">Visibility</label>
                        <select name="visibility" id="add_visibility" class="form-select">
                            <option value="Active" selected>Active</option>
                            <option value="Inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success" id="addSaveBtn">Save Room Type</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="editModal" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title" id="editModalLabel"><i class="bi bi-pencil-square me-2"></i>Edit Room Type</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="post" id="editForm">
                <div class="modal-body">
                    <?php if ($openModal === 'edit' && !empty($errors)): ?>
                        <div class="alert alert-danger">
                            <i class="bi bi-exclamation-triangle-fill me-2"></i>
                            <strong>Error:</strong>
                            <?php foreach ($errors as $e) echo "<div>" . htmlspecialchars($e) . "</div>"; ?>
                        </div>
                    <?php endif; ?>

                    <input type="hidden" name="edit_roomtype" value="1">
                    <input type="hidden" name="room_type_id" id="edit_id">
                    
                    <div class="mb-3">
                        <label for="edit_name" class="form-label">Room Type Name</label>
                        <input type="text" name="room_type_name" id="edit_name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label for="edit_desc" class="form-label">Description</label>
                        <textarea name="description" id="edit_desc" class="form-control" required></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="edit_visibility" class="form-label">Visibility</label>
                        <select name="visibility" id="edit_visibility" class="form-select">
                            <option value="Active">Active</option>
                            <option value="Inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning" id="editSaveBtn">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // ===================================
    // CLIENT-SIDE CONFIRMATIONS
    // ===================================

    // 1. Add/Edit Form Confirmation
    document.getElementById('addForm').addEventListener('submit', function (e) {
        if (!confirm("Are you sure you want to add this new Room Type?")) {
            e.preventDefault();
        }
    });

    document.getElementById('editForm').addEventListener('submit', function (e) {
        if (!confirm("Are you sure you want to save changes to this Room Type?")) {
            e.preventDefault();
        }
    });
    
    // 2. Toggle Visibility Confirmation
    document.querySelectorAll('.toggle-btn').forEach(function(el) {
        el.addEventListener('click', function(e){
            const name = el.getAttribute('data-name') || 'this item';
            const currentVis = el.getAttribute('data-current-vis');
            const newVis = currentVis === 'Active' ? 'Inactive' : 'Active';
            
            // Note the use of '⚠️ WARNING' for clarity on the change
            const confirmed = confirm(`⚠️ WARNING: Are you sure you want to change visibility for "${name}" from ${currentVis} to ${newVis}?`);
            if (!confirmed) {
                e.preventDefault();
            }
        });
    });

    // 3. Clear Flash on Close
    const closeFlashBtn = document.getElementById('close-flash');
    if (closeFlashBtn) {
        closeFlashBtn.addEventListener('click', function(){
            // Call the endpoint to clear session flash message
            fetch(window.location.pathname + '?clear_flash=1', {method: 'GET', credentials: 'same-origin'}).catch(()=>{});
        });
    }

    // ===================================
    // EDIT MODAL PREFILL
    // ===================================
    var editModalEl = document.getElementById('editModal');
    if (editModalEl) {
        editModalEl.addEventListener('show.bs.modal', function (event) {
            var button = event.relatedTarget;
            document.getElementById('edit_id').value = button.getAttribute('data-id') || '';
            document.getElementById('edit_name').value = button.getAttribute('data-name') || '';
            document.getElementById('edit_desc').value = button.getAttribute('data-desc') || '';
            document.getElementById('edit_visibility').value = button.getAttribute('data-visibility') || 'Active';
        });
    }

    // ===================================
    // REOPEN MODAL ON VALIDATION ERROR
    // ===================================
    <?php if ($openModal === 'add'): ?>
        var addModal = new bootstrap.Modal(document.getElementById('addModal'));
        addModal.show();
    <?php elseif ($openModal === 'edit'): ?>
        var editModal = new bootstrap.Modal(document.getElementById('editModal'));
        editModal.show();
    <?php endif; ?>

</script>

</body>
</html>