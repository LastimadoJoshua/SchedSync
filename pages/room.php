<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php"); 
    exit(); 
}
include '../db_connect.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Room Management</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
  <style>
    .sortable { cursor: pointer; user-select: none; }
    .arrow { font-size: 0.8em; margin-left: 4px; color: #6c757d; }
    .status-available { background-color: #198754 !important; }
    .status-occupied { background-color: #dc3545 !important; }
    .status-maintenance { background-color: #ffc107 !important; color: #000; }
  </style>
</head>
<body>

<?php include '../menu-header-sidebar/header.php'; ?> 

<div class="d-flex">
  <?php include '../menu-header-sidebar/adminsidebar1.php'; ?> 

  <div class="flex-grow-1 p-4">
    <div class="container">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
          <h4>Rooms</h4>
          <small>Manage system rooms</small>
        </div>
        <div>
          <!-- Add Room Button -->
          <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addModal">
            <i class="bi bi-plus-circle"></i> Add Room
          </button>
        </div>
      </div>

      <!-- Search -->
      <div class="mb-3">
        <input type="text" id="searchInput" class="form-control" placeholder="Search Room Code...">
      </div>

      <!-- Rooms Table -->
      <table class="table table-bordered align-middle">
        <thead class="table-light">
          <tr>
            <th><span class="sortable" onclick="sortTable(0)">Room Code <span class="arrow" id="arrow-0">▲▼</span></span></th>
            <th><span class="sortable" onclick="sortTable(1)">Room Type <span class="arrow" id="arrow-1">▲▼</span></span></th>
            <th><span class="sortable" onclick="sortTable(2)">Status <span class="arrow" id="arrow-2">▲▼</span></span></th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody id="roomTable">
          <?php
          $sql = "SELECT r.room_id, r.room_code, r.status, t.room_type_name, r.room_type_id
                  FROM rooms r
                  LEFT JOIN roomtype t ON r.room_type_id = t.room_type_id";
          $result = $conn->query($sql);
          if ($result->num_rows > 0):
            while ($row = $result->fetch_assoc()):
              $statusClass = $row['status'] === 'available' ? 'status-available' : ($row['status'] === 'occupied' ? 'status-occupied' : 'status-maintenance');
          ?>
          <tr>
            <td><?= htmlspecialchars($row['room_code']); ?></td>
            <td><?= htmlspecialchars($row['room_type_name']); ?></td>
            <td><span class="badge <?= $statusClass ?>"><?= ucfirst($row['status']); ?></span></td>
            <td>
              <!-- Edit Button -->
              <button class="btn btn-warning btn-sm editBtn"
                      data-id="<?= $row['room_id']; ?>"
                      data-code="<?= $row['room_code']; ?>"
                      data-type="<?= $row['room_type_id']; ?>"
                      data-status="<?= $row['status']; ?>">
                <i class="bi bi-pencil-square"></i>
              </button>
              <!-- Maintenance Button -->
              <a href="rooms.php?maintenance_id=<?= $row['room_id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Set this room to Maintenance?')">
                <i class="bi bi-tools"></i>
              </a>
            </td>
          </tr>
          <?php endwhile; else: ?>
            <tr><td colspan="4" class="text-center">No rooms found</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Add Room Modal -->
<div class="modal fade" id="addModal" tabindex="-1">
  <div class="modal-dialog">
    <form method="post" class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Add Room</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="mb-3">
          <label class="form-label">Room Code</label>
          <input type="text" name="room_code" class="form-control" required>
        </div>
        <div class="mb-3">
          <label class="form-label">Room Type</label>
          <select name="room_type_id" class="form-select" required>
            <option value="">-- Select Room Type --</option>
            <?php
            $types = $conn->query("SELECT * FROM roomtype WHERE visibility=1");
            while ($t = $types->fetch_assoc()):
            ?>
              <option value="<?= $t['room_type_id']; ?>"><?= htmlspecialchars($t['room_type_name']); ?></option>
            <?php endwhile; ?>
          </select>
        </div>
      </div>
      <div class="modal-footer">
        <button type="submit" name="add_room" class="btn btn-success">Save</button>
      </div>
    </form>
  </div>
</div>

<!-- Edit Room Modal -->
<div class="modal fade" id="editModal" tabindex="-1">
  <div class="modal-dialog">
    <form method="post" class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Edit Room</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="room_id" id="editRoomId">
        <div class="mb-3">
          <label class="form-label">Room Code</label>
          <input type="text" name="room_code" id="editRoomCode" class="form-control" required>
        </div>
        <div class="mb-3">
          <label class="form-label">Room Type</label>
          <select name="room_type_id" id="editRoomType" class="form-select" required>
            <?php
            $types = $conn->query("SELECT * FROM roomtype WHERE visibility=1");
            while ($t = $types->fetch_assoc()):
            ?>
              <option value="<?= $t['room_type_id']; ?>"><?= htmlspecialchars($t['room_type_name']); ?></option>
            <?php endwhile; ?>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label">Status</label>
          <select name="status" id="editRoomStatus" class="form-select" required>
            <option value="available">Available</option>
            <option value="occupied">Occupied</option>
            <option value="maintenance">Maintenance</option>
          </select>
        </div>
      </div>
      <div class="modal-footer">
        <button type="submit" name="edit_room" class="btn btn-warning">Update</button>
      </div>
    </form>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
  // Search filter
  document.getElementById("searchInput").addEventListener("keyup", function() {
    let filter = this.value.toLowerCase();
    document.querySelectorAll("#roomTable tr").forEach(row => {
      row.style.display = row.innerText.toLowerCase().includes(filter) ? "" : "none";
    });
  });

  // Sort table
  let sortDirections = [true, true, true];
  function sortTable(colIndex) {
    const table = document.getElementById("roomTable");
    const rows = Array.from(table.rows);
    const asc = sortDirections[colIndex];
    rows.sort((a, b) => {
      let valA = a.cells[colIndex].innerText.trim().toLowerCase();
      let valB = b.cells[colIndex].innerText.trim().toLowerCase();
      return asc ? valA.localeCompare(valB) : valB.localeCompare(valA);
    });
    table.innerHTML = "";
    rows.forEach(r => table.appendChild(r));
    sortDirections[colIndex] = !asc;
    document.querySelectorAll(".arrow").forEach((arrow, i) => {
      arrow.textContent = "▲▼";
      if (i === colIndex) arrow.textContent = asc ? "▲" : "▼";
    });
  }

  // Edit modal prefill
  document.querySelectorAll(".editBtn").forEach(btn => {
    btn.addEventListener("click", function() {
      document.getElementById("editRoomId").value = this.dataset.id;
      document.getElementById("editRoomCode").value = this.dataset.code;
      document.getElementById("editRoomType").value = this.dataset.type;
      document.getElementById("editRoomStatus").value = this.dataset.status;
      new bootstrap.Modal(document.getElementById('editModal')).show();
    });
  });
</script>
</body>
</html>
