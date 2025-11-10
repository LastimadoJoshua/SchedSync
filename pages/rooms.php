<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php"); 
    exit(); 
}
include '../db_connect.php';

// Function to fetch room types (moved from inline PHP for cleaner code)
function getRoomTypes($conn) {
    $types = [];
    $result = $conn->query("SELECT room_type_id, room_type_name FROM roomtype WHERE visibility=1 ORDER BY room_type_name");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $types[] = $row;
        }
    }
    return $types;
}
$roomTypes = getRoomTypes($conn);


// --- Handle Form Submissions (Add, Edit, Maintenance) ---

// Handle Add Room (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_room'])) {
    $room_code = trim($_POST['room_code']);
    $room_type_id = intval($_POST['room_type_id']);

    if ($room_code !== "" && $room_type_id > 0) {
        $stmt = $conn->prepare("INSERT INTO rooms (room_code, room_type_id, status) VALUES (?, ?, 'available')");
        $stmt->bind_param("si", $room_code, $room_type_id);
        if ($stmt->execute()) {
            $_SESSION['status_msg'] = 'success';
            $_SESSION['message'] = "Room **{$room_code}** added successfully.";
        } else {
            $_SESSION['status_msg'] = 'danger';
            $_SESSION['message'] = "Error adding room: " . $stmt->error;
        }
    } else {
        $_SESSION['status_msg'] = 'danger';
        $_SESSION['message'] = "Please provide all required fields.";
    }
    header("Location: rooms.php");
    exit();
}

// Handle Edit Room (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_room'])) {
    $room_id = intval($_POST['room_id']);
    $room_code = trim($_POST['room_code']);
    $room_type_id = intval($_POST['room_type_id']);
    $status = $_POST['status'];

    if ($room_code !== "" && $room_type_id > 0 && $status !== "") {
        $stmt = $conn->prepare("UPDATE rooms SET room_code=?, room_type_id=?, status=? WHERE room_id=?");
        $stmt->bind_param("sisi", $room_code, $room_type_id, $status, $room_id);
        if ($stmt->execute()) {
            $_SESSION['status_msg'] = 'success';
            $_SESSION['message'] = "Room **{$room_code}** updated successfully.";
        } else {
            $_SESSION['status_msg'] = 'danger';
            $_SESSION['message'] = "Error updating room: " . $stmt->error;
        }
    } else {
        $_SESSION['status_msg'] = 'danger';
        $_SESSION['message'] = "Please provide all required fields.";
    }
    header("Location: rooms.php");
    exit();
}

// Handle Maintenance Toggle (GET - Redirected to POST style)
if (isset($_GET['maintenance_id'])) {
    $room_id = intval($_GET['maintenance_id']);
    $room_code_res = $conn->query("SELECT room_code FROM rooms WHERE room_id=$room_id")->fetch_assoc();
    $room_code = $room_code_res['room_code'] ?? 'Unknown Room';

    $result = $conn->query("UPDATE rooms SET status='maintenance' WHERE room_id=$room_id");
    
    if ($result) {
        $_SESSION['status_msg'] = 'warning';
        $_SESSION['message'] = "Room **{$room_code}** set to **Maintenance** mode.";
    } else {
        $_SESSION['status_msg'] = 'danger';
        $_SESSION['message'] = "Error setting room to Maintenance.";
    }
    header("Location: rooms.php");
    exit();
}

// --- Data Fetching ---
$roomsData = [];
$sql = "SELECT r.room_id, r.room_code, r.room_type_id, r.status, t.room_type_name 
        FROM rooms r
        LEFT JOIN roomtype t ON r.room_type_id = t.room_type_id
        ORDER BY r.room_code"; // Initial sort
$result = $conn->query($sql);

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $roomsData[] = $row;
    }
}
$rooms_json = json_encode($roomsData);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Rooms</title>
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
        .maintenance-icon { color: #ffc107; }
        .status-badge { 
            font-weight: bold; 
            color: white !important; 
            padding: 0.35em 0.65em;
            border-radius: 0.25rem;
            font-size: 0.75em;
        }
        .status-available { background-color: #198754; } /* Green */
        .status-occupied { background-color: #dc3545; } /* Red */
        .status-maintenance { 
            background-color: #ffc107; 
            color: #212529 !important; 
        } /* Yellow/Warning */
        
        .sortable-link {
            text-decoration: none;
            color: inherit;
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
                        <h2 class="mb-0">Room Management</h2>
                        <p class="text-muted">Manage all physical and virtual rooms</p>
                    </div>
                    <div>
                        <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addModal">
                            <i class="bi bi-plus-circle"></i> Add Room
                        </button>
                    </div>
                </div>

                <?php if (isset($_SESSION['status_msg'])): ?>
                    <div class="alert alert-<?php echo htmlspecialchars($_SESSION['status_msg']); ?> alert-dismissible fade show" role="alert">
                        <?php echo nl2br(htmlspecialchars($_SESSION['message'])); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                    <?php 
                    unset($_SESSION['status_msg']);
                    unset($_SESSION['message']);
                    ?>
                <?php endif; ?>

                <div class="card shadow-sm">
                    <div class="card-body">
                        <h4 class="card-title">Room List</h4>
                        <div class="d-flex justify-content-end mb-3">
                            <input type="text" id="searchInput" class="form-control w-25" placeholder="Search Room Code or Type...">
                        </div>

                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead class="custom-table-header">
                                    <tr>
                                        <th scope="col"><span class="sortable-link" onclick="sortTable(0)">Room Code <i class="bi bi-sort-down arrow" id="arrow-0"></i></span></th>
                                        <th scope="col"><span class="sortable-link" onclick="sortTable(1)">Room Type <i class="bi bi-sort-down arrow" id="arrow-1"></i></span></th>
                                        <th scope="col"><span class="sortable-link" onclick="sortTable(2)">Status <i class="bi bi-sort-down arrow" id="arrow-2"></i></span></th>
                                        <th scope="col">Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="roomTable">
                                    <?php if (!empty($roomsData)): ?>
                                        <?php foreach ($roomsData as $room): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($room['room_code']); ?></td>
                                            <td><?= htmlspecialchars($room['room_type_name']); ?></td>
                                            <td>
                                                <?php 
                                                    $status = strtolower($room['status']);
                                                    $statusClass = 'status-available';
                                                    if ($status === 'occupied') { $statusClass = 'status-occupied'; }
                                                    if ($status === 'maintenance') { $statusClass = 'status-maintenance'; }
                                                ?>
                                                <span class="status-badge <?= $statusClass ?>"><?= ucfirst($room['status']); ?></span>
                                            </td>
                                            <td>
                                                <i class="bi bi-pencil-square action-icon edit-icon editBtn" 
                                                   data-bs-toggle="modal" 
                                                   data-bs-target="#editModal"
                                                   data-id="<?= $room['room_id']; ?>" 
                                                   data-code="<?= $room['room_code']; ?>" 
                                                   data-type="<?= $room['room_type_id']; ?>" 
                                                   data-status="<?= $room['status']; ?>"
                                                   title="Edit Room"></i>

                                                <a href="rooms.php?maintenance_id=<?= $room['room_id']; ?>" 
                                                   class="text-warning text-decoration-none" 
                                                   onclick="return confirm('⚠️ WARNING: Are you sure you want to set room <?= $room['room_code']; ?> to MAINTENANCE mode?')">
                                                    <i class="bi bi-tools action-icon maintenance-icon" title="Set to Maintenance"></i>
                                                </a>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="4" class="text-center">No rooms found in the database.</td>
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
                <h5 class="modal-title" id="addModalLabel"><i class="bi bi-plus-circle me-2"></i>Add New Room</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="post" id="addRoomForm">
                <div class="modal-body">
                    <input type="hidden" name="add_room" value="1">
                    <div class="mb-3">
                        <label for="addRoomCode" class="form-label">Room Code</label>
                        <input type="text" name="room_code" id="addRoomCode" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label for="addRoomType" class="form-label">Room Type</label>
                        <select name="room_type_id" id="addRoomType" class="form-select" required>
                            <option value="" disabled selected>-- Select Room Type --</option>
                            <?php foreach ($roomTypes as $t): ?>
                                <option value="<?= $t['room_type_id']; ?>"><?= htmlspecialchars($t['room_type_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">Save Room</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="editModal" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title" id="editModalLabel"><i class="bi bi-pencil-square me-2"></i>Edit Room</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="post" id="editRoomForm">
                <div class="modal-body">
                    <input type="hidden" name="edit_room" value="1">
                    <input type="hidden" name="room_id" id="editRoomId">
                    <div class="mb-3">
                        <label for="editRoomCode" class="form-label">Room Code</label>
                        <input type="text" name="room_code" id="editRoomCode" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label for="editRoomType" class="form-label">Room Type</label>
                        <select name="room_type_id" id="editRoomType" class="form-select" required>
                            <?php 
                            // Re-run the list for the edit modal to ensure options are available
                            foreach ($roomTypes as $t): 
                            ?>
                                <option value="<?= $t['room_type_id']; ?>"><?= htmlspecialchars($t['room_type_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="editRoomStatus" class="form-label">Status</label>
                        <select name="status" id="editRoomStatus" class="form-select" required>
                            <option value="available">Available</option>
                            <option value="occupied">Occupied</option>
                            <option value="maintenance">Maintenance</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Data retrieved from PHP and encoded into JavaScript
    const roomsData = <?= $rooms_json ?>;

    // ===================================
    // CONFIRMATION DIALOGS
    // ===================================
    document.getElementById('addRoomForm').addEventListener('submit', function (e) {
        if (!confirm("Are you sure you want to add this room? It will be set to 'Available' by default.")) {
            e.preventDefault();
        }
    });

    document.getElementById('editRoomForm').addEventListener('submit', function (e) {
        if (!confirm("Are you sure you want to save changes to this room?")) {
            e.preventDefault();
        }
    });

    // ===================================
    // SEARCH FILTER
    // ===================================
    document.getElementById("searchInput").addEventListener("keyup", function() {
        let filter = this.value.toLowerCase();
        let rows = document.querySelectorAll("#roomTable tr");
        rows.forEach(row => {
            row.style.display = row.innerText.toLowerCase().includes(filter) ? "" : "none";
        });
    });

    // ===================================
    // SORTING LOGIC (Enhanced with icons)
    // ===================================
    let sortDirections = [true, false, false]; // Default: Code ASC, others DESC to start
    const arrowIcons = ["bi-sort-alpha-down", "bi-sort-alpha-up", "bi-sort-down", "bi-sort-up"];

    function sortTable(colIndex) {
        const table = document.getElementById("roomTable");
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
        document.querySelectorAll(".arrow").forEach((icon, i) => {
            icon.classList.remove(...arrowIcons);
            icon.classList.add("bi-sort-down"); // Default appearance
            if (i === colIndex) {
                icon.classList.remove("bi-sort-down");
                icon.classList.add(asc ? "bi-sort-down-alt" : "bi-sort-up-alt");
            }
        });
    }

    // Call sortTable on load to apply default sort and set initial icons
    document.addEventListener('DOMContentLoaded', () => {
        // Initial sorting to ensure consistent view, matching the PHP query (Room Code ASC)
        sortTable(0);
        sortTable(0); // Call twice to set it to ASC for the initial page load, and apply the icon
    });

    // ===================================
    // EDIT MODAL PREFILL
    // ===================================
    document.querySelectorAll(".editBtn").forEach(btn => {
        btn.addEventListener("click", function() {
            const id = this.dataset.id;
            const room = roomsData.find(r => r.room_id == id);
            
            if (room) {
                document.getElementById("editRoomId").value = room.room_id;
                document.getElementById("editRoomCode").value = room.room_code;
                document.getElementById("editRoomType").value = room.room_type_id; 
                document.getElementById("editRoomStatus").value = room.status;
            }
        });
    });
</script>

</body>
</html>