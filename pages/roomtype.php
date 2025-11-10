<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}
include '../db_connect.php';

// Flash helpers
function set_flash($msg, $type = 'success') {
    $_SESSION['flash_message'] = $msg;
    $_SESSION['flash_type'] = $type;
}
function get_flash() {
    if (isset($_SESSION['flash_message'])) {
        $m = ['msg' => $_SESSION['flash_message'], 'type' => $_SESSION['flash_type']];
        // Do NOT clear here if you want it to persist until user closes the alert in UI.
        // We'll clear only when user explicitly closes alert via JS (client-side).
        return $m;
    }
    return null;
}

// Keep errors and which modal to reopen (if validation fails)
$errors = [];
$openModal = ''; // values: 'add' or 'edit' or ''

// Handle Add
if (isset($_POST['add_roomtype'])) {
    $name = trim($_POST['room_type_name'] ?? '');
    $desc = trim($_POST['description'] ?? '');
    $visibility = ($_POST['visibility'] ?? 'Active') === 'Inactive' ? 'Inactive' : 'Active';

    // Server-side validation
    if ($name === '') $errors[] = "Room Type Name is required.";
    if ($desc === '') $errors[] = "Description is required.";

    if (empty($errors)) {
        $name_e = $conn->real_escape_string($name);
        $desc_e = $conn->real_escape_string($desc);
        $vis_e = $conn->real_escape_string($visibility);

        $sql = "INSERT INTO roomtype (room_type_name, description, visibility) VALUES ('$name_e', '$desc_e', '$vis_e')";
        if ($conn->query($sql)) {
            set_flash("Room Type added successfully.", 'success');
            header("Location: " . $_SERVER['PHP_SELF']);
            exit();
        } else {
            $errors[] = "Database error while adding room type.";
            $openModal = 'add';
        }
    } else {
        $openModal = 'add';
    }
}

// Handle Edit
if (isset($_POST['edit_roomtype'])) {
    $id = intval($_POST['room_type_id'] ?? 0);
    $name = trim($_POST['room_type_name'] ?? '');
    $desc = trim($_POST['description'] ?? '');
    $visibility = ($_POST['visibility'] ?? 'Active') === 'Inactive' ? 'Inactive' : 'Active';

    if ($id <= 0) $errors[] = "Invalid Room Type ID.";
    if ($name === '') $errors[] = "Room Type Name is required.";
    if ($desc === '') $errors[] = "Description is required.";

    if (empty($errors)) {
        $id_i = intval($id);
        $name_e = $conn->real_escape_string($name);
        $desc_e = $conn->real_escape_string($desc);
        $vis_e = $conn->real_escape_string($visibility);

        $sql = "UPDATE roomtype SET room_type_name='$name_e', description='$desc_e', visibility='$vis_e' WHERE room_type_id=$id_i";
        if ($conn->query($sql)) {
            set_flash("Room Type updated successfully.", 'success');
            header("Location: " . $_SERVER['PHP_SELF']);
            exit();
        } else {
            $errors[] = "Database error while updating room type.";
            $openModal = 'edit';
        }
    } else {
        $openModal = 'edit';
    }
}

// Handle Toggle (via GET) - confirm on client side
if (isset($_GET['toggle_id'])) {
    $id = intval($_GET['toggle_id']);
    if ($id > 0) {
        $res = $conn->query("SELECT visibility FROM roomtype WHERE room_type_id=$id");
        if ($res && $row = $res->fetch_assoc()) {
            $new = ($row['visibility'] === 'Active') ? 'Inactive' : 'Active';
            $new_e = $conn->real_escape_string($new);
            if ($conn->query("UPDATE roomtype SET visibility='$new_e' WHERE room_type_id=$id")) {
                set_flash("Visibility changed to $new.", 'success');
            } else {
                set_flash("Failed to change visibility.", 'danger');
            }
        } else {
            set_flash("Room Type not found.", 'danger');
        }
    } else {
        set_flash("Invalid Room Type ID.", 'danger');
    }
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

// --- SEARCH / FILTER / SORT ---
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'All';
$allowed_filters = ['All','Active','Inactive'];
if (!in_array($filter, $allowed_filters)) $filter = 'All';

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$search_e = $conn->real_escape_string($search);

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
if ($filter !== 'All') {
    $filter_e = $conn->real_escape_string($filter);
    $query .= " AND visibility='$filter_e'";
}
if ($search !== '') {
    $query .= " AND (room_type_name LIKE '%$search_e%' OR description LIKE '%$search_e%')";
}
$query .= " ORDER BY $sort_by $sort_dir";

$result = $conn->query($query);

$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Admin Dashboard - Room Types</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
  <style>
    /* Small styling to make headers look clickable */
    .sortable { cursor: pointer; user-select: none; }
    .sort-indicator { font-size: 0.9rem; margin-left: 6px; }
  </style>
</head>
<body>

  <!-- Full-width header -->
  <?php include '../menu-header-sidebar/header.php'; ?>

  <div class="d-flex">
      <!-- Sidebar -->
      <?php include '../menu-header-sidebar/adminsidebar1.php'; ?>

      <!-- Main content -->
      <div class="flex-grow-1 p-4">

        <!-- Flash Alert area -->
        <div id="flash-area">
          <?php if ($flash): ?>
            <div class="alert alert-<?= htmlspecialchars($flash['type']) ?> alert-dismissible fade show" role="alert">
              <?= htmlspecialchars($flash['msg']) ?>
              <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close" id="close-flash"></button>
            </div>
            <script>
              // Remove flash from session only when user closes the alert (so it stays until they close)
              // We'll attach an event listener to the close button to call a tiny endpoint via fetch to clear session flash.
              document.addEventListener('DOMContentLoaded', function(){
                var closeBtn = document.getElementById('close-flash');
                if (closeBtn) {
                  closeBtn.addEventListener('click', function(){
                    // call a small inline endpoint to clear session flash
                    fetch(window.location.pathname + '?clear_flash=1', {method: 'GET', credentials: 'same-origin'}).catch(()=>{});
                  });
                }
              });
            </script>
          <?php endif; ?>
        </div>

<?php
// Clear flash endpoint (client triggers when they close the alert)
if (isset($_GET['clear_flash']) && $_GET['clear_flash'] == '1') {
    unset($_SESSION['flash_message']);
    unset($_SESSION['flash_type']);
    // No output — just exit so the fetch returns 200
    exit();
}
?>

        <div class="d-flex justify-content-between align-items-center mb-3">
            <h3 class="mb-0">Room Types</h3>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal">
                <i class="bi bi-plus-circle"></i> Add Room Type
            </button>
        </div>

        <!-- Search & Filter (no search button) -->
        <form method="get" class="row mb-3" id="filterForm">
            <div class="col-md-5">
                <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" class="form-control" placeholder="Search room type..." aria-label="Search room type">
            </div>
            <div class="col-md-3">
                <select name="filter" class="form-select" onchange="document.getElementById('filterForm').submit()">
                    <option <?= ($filter=='All'?'selected':'') ?>>All</option>
                    <option <?= ($filter=='Active'?'selected':'') ?>>Active</option>
                    <option <?= ($filter=='Inactive'?'selected':'') ?>>Inactive</option>
                </select>
            </div>
            <!-- Keep sort hidden inputs so search/filter preserve sorting -->
            <input type="hidden" name="sort_by" value="<?= htmlspecialchars($sort_by) ?>">
            <input type="hidden" name="sort_dir" value="<?= htmlspecialchars(strtolower($sort_dir)) ?>">
        </form>

        <!-- Table -->
        <div class="table-responsive">
          <table class="table table-bordered align-middle">
              <thead class="table-light">
                  <tr>
                      <th>
                        <a href="<?= htmlspecialchars($_SERVER['PHP_SELF'] . '?' . http_build_query(array_merge($_GET, ['sort_by' => 'room_type_name', 'sort_dir' => toggle_dir($sort_dir)])))  ?>"
                           class="text-decoration-none text-dark sortable">
                          Room Type
                          <?php if ($sort_by === 'room_type_name'): ?>
                            <span class="sort-indicator"><?= ($sort_dir === 'ASC') ? '<i class="bi bi-caret-up-fill"></i>' : '<i class="bi bi-caret-down-fill"></i>' ?></span>
                          <?php endif; ?>
                        </a>
                      </th>
                      <th>Description</th>
                      <th>
                        <a href="<?= htmlspecialchars($_SERVER['PHP_SELF'] . '?' . http_build_query(array_merge($_GET, ['sort_by' => 'visibility', 'sort_dir' => toggle_dir($sort_dir)])))  ?>"
                           class="text-decoration-none text-dark sortable">
                          Visibility
                          <?php if ($sort_by === 'visibility'): ?>
                            <span class="sort-indicator"><?= ($sort_dir === 'ASC') ? '<i class="bi bi-caret-up-fill"></i>' : '<i class="bi bi-caret-down-fill"></i>' ?></span>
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
                          <button
                            class="btn btn-warning btn-sm"
                            data-bs-toggle="modal"
                            data-bs-target="#editModal"
                            data-id="<?= $row['room_type_id'] ?>"
                            data-name="<?= htmlspecialchars($row['room_type_name']) ?>"
                            data-desc="<?= htmlspecialchars($row['description']) ?>"
                            data-visibility="<?= $row['visibility'] ?>">
                            <i class="bi bi-pencil-square"></i> Edit
                          </button>

                          <a href="<?= htmlspecialchars($_SERVER['PHP_SELF'] . '?' . http_build_query(array_merge($_GET, ['toggle_id' => $row['room_type_id']])))  ?>"
                             class="btn btn-danger btn-sm toggle-btn"
                             data-name="<?= htmlspecialchars($row['room_type_name']) ?>">
                            <i class="bi bi-power"></i>
                            <?= ($row['visibility'] == 'Active') ? 'Set Inactive' : 'Set Active' ?>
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

<!-- Add Modal -->
<div class="modal fade" id="addModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="post" class="modal-content needs-validation" novalidate id="addForm">
            <div class="modal-header">
                <h5 class="modal-title">Add Room Type</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <?php if ($openModal === 'add' && !empty($errors)): ?>
                  <div class="alert alert-danger">
                    <?php foreach ($errors as $e) echo "<div>" . htmlspecialchars($e) . "</div>"; ?>
                  </div>
                <?php endif; ?>

                <div class="mb-3">
                    <label class="form-label">Room Type Name</label>
                    <input type="text" name="room_type_name" class="form-control" required>
                    <div class="invalid-feedback">Room Type Name is required.</div>
                </div>
                <div class="mb-3">
                    <label class="form-label">Description</label>
                    <textarea name="description" class="form-control" required></textarea>
                    <div class="invalid-feedback">Description is required.</div>
                </div>
                <div class="mb-3">
                    <label class="form-label">Visibility</label>
                    <select name="visibility" class="form-select">
                        <option value="Active" selected>Active</option>
                        <option value="Inactive">Inactive</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" name="add_roomtype" class="btn btn-primary" id="addSaveBtn">Save</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Modal -->
<div class="modal fade" id="editModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="post" class="modal-content needs-validation" novalidate id="editForm">
            <div class="modal-header">
                <h5 class="modal-title">Edit Room Type</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <?php if ($openModal === 'edit' && !empty($errors)): ?>
                  <div class="alert alert-danger">
                    <?php foreach ($errors as $e) echo "<div>" . htmlspecialchars($e) . "</div>"; ?>
                  </div>
                <?php endif; ?>

                <input type="hidden" name="room_type_id" id="edit_id">
                <div class="mb-3">
                    <label class="form-label">Room Type Name</label>
                    <input type="text" name="room_type_name" id="edit_name" class="form-control" required>
                    <div class="invalid-feedback">Room Type Name is required.</div>
                </div>
                <div class="mb-3">
                    <label class="form-label">Description</label>
                    <textarea name="description" id="edit_desc" class="form-control" required></textarea>
                    <div class="invalid-feedback">Description is required.</div>
                </div>
                <div class="mb-3">
                    <label class="form-label">Visibility</label>
                    <select name="visibility" id="edit_visibility" class="form-select">
                        <option value="Active">Active</option>
                        <option value="Inactive">Inactive</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" name="edit_roomtype" class="btn btn-success" id="editSaveBtn">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<!-- Inline JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
  // Prefill Edit Modal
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

  // Bootstrap form validation
  (function () {
    'use strict';
    var forms = document.querySelectorAll('.needs-validation');
    Array.prototype.slice.call(forms).forEach(function (form) {
      form.addEventListener('submit', function (event) {
        // ask for confirmation before submitting
        var confirmed = confirm("Are you sure you want to save?");
        if (!confirmed) {
          event.preventDefault();
          event.stopPropagation();
          return;
        }

        if (!form.checkValidity()) {
          event.preventDefault();
          event.stopPropagation();
        }
        form.classList.add('was-validated');
      }, false);
    });
  })();

  // Toggle visibility confirmation for toggle links
  document.querySelectorAll('.toggle-btn').forEach(function(el) {
    el.addEventListener('click', function(e){
      var name = el.getAttribute('data-name') || 'this item';
      var confirmed = confirm("Are you sure you want to change visibility for \"" + name + "\"?");
      if (!confirmed) {
        e.preventDefault();
        return false;
      }
      // otherwise let link proceed (GET with toggle_id)
    });
  });

  // If server-side validation failed and we need to reopen a modal, do it
  <?php if ($openModal === 'add'): ?>
    var addModal = new bootstrap.Modal(document.getElementById('addModal'));
    addModal.show();
  <?php elseif ($openModal === 'edit'): ?>
    var editModal = new bootstrap.Modal(document.getElementById('editModal'));
    editModal.show();
  <?php endif; ?>

  // Keep flash in session until user clicks close (we clear via fetch in PHP)
  // (No code needed beyond the close handler above)
</script>

</body>
</html>
