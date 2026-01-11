<?php
session_start();
date_default_timezone_set('Asia/Manila');
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php"); 
    exit(); 
}
include '../db_connect.php';

if (!isset($_SESSION['instructor_id'])) {
    $user_id = $_SESSION['user_id'];
    $instructor_query = "SELECT instructor_id FROM instructors WHERE user_id = $user_id";
    $instructor_result = $conn->query($instructor_query);
    if ($instructor_result && $instructor_result->num_rows > 0) {
        $instructor_row = $instructor_result->fetch_assoc();
        $_SESSION['instructor_id'] = $instructor_row['instructor_id'];
    }
}

// Get current day and time for real-time schedule
$current_day = date("l"); // Monday, Tuesday, etc.
$current_time = date("H:i:s"); // Current time in 24-hour format

// Query to get real-time room data (same as admin dashboard)
$sql = "
SELECT 
    r.room_id,
    r.room_code, 
    rt.room_type_name, 
    s.section_code, 
    sch.time_start, 
    sch.time_end,
    sch.day_of_week,
    u.name AS instructor,
    r.status,
    CASE 
        WHEN sch.schedule_id IS NOT NULL 
        AND sch.day_of_week = '$current_day' 
        AND '$current_time' BETWEEN sch.time_start AND sch.time_end 
        THEN 'occupied'
        ELSE r.status
    END AS computed_status
FROM rooms r
LEFT JOIN roomtype rt ON r.room_type_id = rt.room_type_id
LEFT JOIN schedules sch ON sch.room_id = r.room_id AND sch.day_of_week = '$current_day'
LEFT JOIN section s ON sch.section_id = s.section_id
LEFT JOIN instructors i ON sch.instructor_id = i.instructor_id
LEFT JOIN users u ON i.user_id = u.user_id
WHERE r.status IN ('available', 'occupied', 'maintenance')
ORDER BY r.room_code
";
$result = $conn->query($sql);

// Function to get next available time for a room
function getNextAvailability($conn, $room_id, $current_day, $current_time) {
    $next_sql = "
    SELECT time_end 
    FROM schedules 
    WHERE room_id = $room_id 
    AND day_of_week = '$current_day' 
    AND time_end > '$current_time'
    ORDER BY time_start ASC 
    LIMIT 1
    ";
    $next_result = $conn->query($next_sql);
    if ($next_result && $next_result->num_rows > 0) {
        $row = $next_result->fetch_assoc();
        return date("h:i A", strtotime($row['time_end']));
    }
    return "-";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Room Overview</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">

  <style>
    /* ================== ROOM OVERVIEW SECTION ================ */
     /* Header */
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
    
     /* Search Bar */
     .search-bar {
        max-width: 300px;
        width: 100%;
     }

     .search-bar input {
        border: 1px solid #d6e9c6;
        border-radius: 20px;
        padding: 0.5rem 1rem;
        font-size: 0.9rem;
        transition: all 0.3s ease;
     }

     .search-bar input:focus {
        outline: none;
        border-color: #60592cff;
        box-shadow: 0 0 0 0.2rem rgba(96, 89, 44, 0.15);
     }

     /* Room Table */
     .room-table-container {
        background: #fff;
        border-radius: 10px;
        overflow: hidden;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.08);
        border: 1px solid #bccdbeff;
     }

     .room-table {
        width: 100%;
        margin: 0;
        border-collapse: collapse;
     }

     .room-table thead {
        background-color: #60592cff;
        color: white;
     }

     .room-table thead th {
        padding: 1rem;
        font-weight: 600;
        text-align: left;
        border: none;
        white-space: nowrap;
     }

     .room-table tbody tr {
        border-bottom: 1px solid #e9ecef;
        transition: background-color 0.2s ease;
     }

     .room-table tbody tr:hover {
        background-color: #f7fff7ff;
     }

     .room-table tbody tr:last-child {
        border-bottom: none;
     }

     .room-table tbody td {
        padding: 1rem;
        color: #333;
        vertical-align: middle;
     }

     .room-table tbody td:first-child {
        font-weight: 600;
        color: #1a571c;
     }

     /* Status Badges */
     .status-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 110px;
        height: 32px;
        padding: 0;
        border-radius: 20px;
        font-size: 0.85rem;
        font-weight: 600;
        text-align: center;
        white-space: nowrap;
     }

     /* Status Colors */
     .status-occupied {
        background-color: #f97c7c;
        color: #fff;
     }

     .status-available {
        background-color: #1a571c;
        color: #fff;
     }

     .status-maintenance {
        background-color: #ffc107;
        color: #333;
     }

     /* Request Button */
     .btn-request {
        background-color: #1a571c;
        color: white;
        border: none;
        padding: 0.4rem 1rem;
        border-radius: 20px;
        font-size: 0.85rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s ease;
        white-space: nowrap;
     }

     .btn-request:hover {
        background-color: #0f3d14;
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(26, 87, 28, 0.3);
     }

     .btn-request:disabled {
        background-color: #ccc;
        cursor: not-allowed;
        transform: none;
     }

    /*================== Mobile Responsiveness=========================*/
     @media (max-width: 992px) {
        .room-table thead th,
        .room-table tbody td {
            padding: 0.75rem;
            font-size: 0.9rem;
        }

        .room-overview-header h4 {
            font-size: 1.1rem;
        }

        .room-overview-header .current-time {
            font-size: 0.85rem;
        }
     }

     @media (max-width: 768px) {
        .room-table-container {
            display: none;
        }

        .room-cards-container {
            display: block !important;
        }

        .room-overview-header {
            padding: 0.75rem;
        }

        .room-overview-header h4 {
            font-size: 1rem;
        }

        .room-overview-header .current-time {
            font-size: 0.75rem;
        }
        
        .date-container {
            flex-direction: column;
            align-items: flex-start !important;
            gap: 1rem;
        }
        
        .search-bar {
            max-width: 100%;
        }
     }

    /* Mobile Card View */
     .room-cards-container {
        display: none;
     }

     .room-card {
        background: #fff;
        border: 1px solid #d6e9c6;
        border-radius: 10px;
        padding: 1rem;
        margin-bottom: 1rem;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.05);
        transition: transform 0.2s ease, box-shadow 0.2s ease;
     }

     .room-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
     }

     .room-card-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 1rem;
        padding-bottom: 0.75rem;
        border-bottom: 2px solid #d6e9c6;
        gap: 0.5rem;
     }

     .room-card-left {
        display: flex;
        flex-direction: column;
        gap: 0.25rem;
     }

     .room-card-title {
        margin: 0;
        font-size: 1.1rem;
        font-weight: 600;
        color: #333;
     }

     .room-card-type {
        font-size: 0.85rem;
        color: #6c757d;
        background: #f7fff7ff;
        padding: 0.25rem 0.5rem;
        border-radius: 5px;
        display: inline-block;
        width: fit-content;
     }

     .room-card-body {
        display: flex;
        flex-direction: column;
        gap: 0.5rem;
     }

     .room-card-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        font-size: 0.9rem;
     }

     .room-card-label {
        color: #6c757d;
        font-weight: 500;
     }

     .room-card-value {
        color: #333;
        text-align: right;
     }

     .room-card-footer {
        margin-top: 1rem;
        padding-top: 0.75rem;
        border-top: 1px solid #e9ecef;
     }

     @media (max-width: 576px) {
        .room-card {
            padding: 0.75rem;
        }

        .room-card-title {
            font-size: 1rem;
        }

        .room-card-row {
            font-size: 0.85rem;
        }
     }

     /* Modal Styles */
     .modal-header {
        background-color: #60592cff;
        color: white;
     }

     .modal-header .btn-close {
        filter: invert(1);
     }
  </style>
</head>
<body>

  <!-- Full-width header -->
  <?php include '../menu-header-sidebar/header.php'; ?> 

  <div class="d-flex">
      <!-- Sidebar -->
      <?php include '../teacher_components/sidebar.php'; ?> 

      <!-- Main content -->
      <div class="flex-grow-1 p-4">
        <!-- Under Development Alert (Dismissible) -->
<div class="alert alert-warning alert-dismissible fade show m-3" role="alert" style="border-left: 5px solid #ffc107;">
    <h5 class="alert-heading">
        <i class="bi bi-tools me-2"></i>Under Development
    </h5>
    <p class="mb-0">
        <i class="bi bi-info-circle me-1"></i>
        This feature is currently being developed. Some functionality may be incomplete or not working as expected.
    </p>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>

        <!-- ========================= ROOM OVERVIEW SECTION ========================= -->
        <div class="container-fluid mt-4">
            <!-- Header -->
            <div id="formContainer" class="p-1 border bg-white rounded mb-4">
                <div class="date-container d-flex justify-content-between align-items-center shadow-sm rounded">
                    <!-- Left Side -->
                    <div class="date-left">
                        <h2 class="h5 d-flex align-items-center mb-1">
                            <i class="bi bi-door-open me-2"></i> Real-time Room Overview (<?= $current_day ?>)
                        </h2>                  
                    </div>     
                    <!-- Searchbar --> 
                    <div class="search-bar">
                        <input type="text" id="roomSearch" class="form-control" placeholder="Search rooms...">
                    </div>
                </div>
            </div>

            <!-- Desktop Table View -->
            <div class="room-table-container">
                <table class="room-table">
                    <thead>
                        <tr>
                            <th>Room Name</th>
                            <th>Room Type</th>
                            <th>Status</th>
                            <th>Occupied By</th>
                            <th>Instructor</th>
                            <th>Schedule Time</th>
                            <th>Next Availability</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody id="roomTable">
                        <?php
                        if ($result && $result->num_rows > 0) {
                            while($room = $result->fetch_assoc()) {
                                $badgeClass = match($room["computed_status"]) {
                                    "occupied" => "status-occupied",
                                    "available" => "status-available",
                                    "maintenance" => "status-maintenance",
                                    default => "status-badge"
                                };
                                
                                $statusText = ucfirst($room["computed_status"]);
                                $occupiedBy = $room['section_code'] ?? '-';
                                $instructor = $room['instructor'] ?? '-';
                                
                                $scheduleTime = "-";
                                if ($room['time_start'] && $room['time_end']) {
                                    $scheduleTime = date("h:i A", strtotime($room['time_start'])) . " - " . date("h:i A", strtotime($room['time_end']));
                                }
                                
                                $nextAvail = getNextAvailability($conn, $room['room_id'], $current_day, $current_time);
                                
                                echo "
                                <tr data-room-name='{$room['room_code']}' data-status='{$room['computed_status']}' data-room-type='{$room['room_type_name']}'>
                                    <td>{$room['room_code']}</td>
                                    <td>{$room['room_type_name']}</td>
                                    <td><span class='status-badge {$badgeClass}'>{$statusText}</span></td>
                                    <td>{$occupiedBy}</td>
                                    <td>{$instructor}</td>
                                    <td>{$scheduleTime}</td>
                                    <td>{$nextAvail}</td>
                                    <td>";
                                
                            if ($room['computed_status'] == 'available') {
    echo "<button class='btn-request' data-room-id='{$room['room_id']}' onclick='requestRoom(\"{$room['room_code']}\")'>
            <i class='bi bi-send me-1'></i> Request
          </button>";
} else {
    echo "<button class='btn-request' disabled>
            <i class='bi bi-x-circle me-1'></i> Unavailable
          </button>";
}
                                
                                echo "</td>
                                </tr>";
                            }
                        } else {
                            echo "<tr><td colspan='8' class='text-center text-muted py-4'>No rooms available</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>

            <!-- Mobile Card View -->
            <div class="room-cards-container">
                <?php
                $result->data_seek(0); // Reset result pointer
                if ($result && $result->num_rows > 0) {
                    while($room = $result->fetch_assoc()) {
                        $badgeClass = match($room["computed_status"]) {
                            "occupied" => "status-occupied",
                            "available" => "status-available",
                            "maintenance" => "status-maintenance",
                            default => "status-badge"
                        };
                        
                        $statusText = ucfirst($room["computed_status"]);
                        $occupiedBy = $room['section_code'] ?? '-';
                        $instructor = $room['instructor'] ?? '-';
                        
                        $scheduleTime = "-";
                        if ($room['time_start'] && $room['time_end']) {
                            $scheduleTime = date("h:i A", strtotime($room['time_start'])) . " - " . date("h:i A", strtotime($room['time_end']));
                        }
                        
                        $nextAvail = getNextAvailability($conn, $room['room_id'], $current_day, $current_time);
                        
                        echo "
                        <div class='room-card' data-room-name='{$room['room_code']}' data-status='{$room['computed_status']}' data-room-type='{$room['room_type_name']}'>
                            <div class='room-card-header'>
                                <div class='room-card-left'>
                                    <h5 class='room-card-title'>{$room['room_code']}</h5>
                                    <span class='room-card-type'>{$room['room_type_name']}</span>
                                </div>
                                <span class='status-badge {$badgeClass}'>{$statusText}</span>
                            </div>
                            <div class='room-card-body'>
                                <div class='room-card-row'>
                                    <span class='room-card-label'>Occupied By:</span>
                                    <span class='room-card-value'>{$occupiedBy}</span>
                                </div>
                                <div class='room-card-row'>
                                    <span class='room-card-label'>Instructor:</span>
                                    <span class='room-card-value'>{$instructor}</span>
                                </div>
                                <div class='room-card-row'>
                                    <span class='room-card-label'>Schedule:</span>
                                    <span class='room-card-value'>{$scheduleTime}</span>
                                </div>
                                <div class='room-card-row'>
                                    <span class='room-card-label'>Next Available:</span>
                                    <span class='room-card-value'>{$nextAvail}</span>
                                </div>
                            </div>
                            <div class='room-card-footer'>";
                        
                        if ($room['computed_status'] == 'available') {
    echo "<button class='btn-request w-100' data-room-id='{$room['room_id']}' onclick='requestRoom(\"{$room['room_code']}\")'>
            <i class='bi bi-send me-1'></i> Request Room
          </button>";
} else {
    echo "<button class='btn-request w-100' disabled>
            <i class='bi bi-x-circle me-1'></i> Room Unavailable
          </button>";
}
                        
                        echo "</div>
                        </div>";
                    }
                }
                ?>
            </div>
        </div>

      </div>
  </div>

 <!-- Room Request Modal -->
<div class="modal fade" id="requestModal" tabindex="-1" aria-labelledby="requestModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="requestModalLabel">
          <i class="bi bi-send me-2"></i>Request Room
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form id="roomRequestForm">
        <div class="modal-body">
          <!-- Hidden fields -->
          <input type="hidden" id="request_room_id" name="room_id">
          <input type="hidden" id="request_instructor_id" name="instructor_id" value="<?php echo $_SESSION['instructor_id'] ?? ''; ?>">
          <input type="hidden" id="request_date" name="request_date" value="<?php echo date('Y-m-d'); ?>">
          
          <!-- Room Name (Read-only) -->
          <div class="mb-3">
            <label class="form-label fw-bold">
              <i class="bi bi-door-open me-2"></i>Room
            </label>
            <input type="text" id="request_room_name" class="form-control" readonly>
          </div>

          <!-- Current Date & Time Display -->
          <div class="mb-3">
            <label class="form-label fw-bold">
              <i class="bi bi-calendar-check me-2"></i>Request Date & Time
            </label>
            <input type="text" id="display_date_time" class="form-control" readonly value="<?php echo date('F d, Y - h:i A'); ?>">
            <small class="text-muted">Requesting for today, starting from current time</small>
          </div>

          <!-- Available Time Slots -->
          <div class="mb-3">
            <label for="request_time_slot" class="form-label fw-bold">
              <i class="bi bi-clock me-2"></i>Available Time Slots <span class="text-danger">*</span>
            </label>
            <select id="request_time_slot" class="form-select" required>
              <option value="">Loading available times...</option>
            </select>
            <small class="text-muted" id="timeSlotHelp">Only showing times available from now onwards</small>
          </div>

          <!-- Purpose -->
          <div class="mb-3">
            <label for="request_purpose" class="form-label fw-bold">
              <i class="bi bi-chat-left-text me-2"></i>Purpose <span class="text-danger">*</span>
            </label>
            <textarea id="request_purpose" name="purpose" class="form-control" rows="4" required 
                      placeholder="Please describe why you need this room (e.g., Extra practice session for students, Make-up class, etc.)"></textarea>
            <small class="text-muted">Minimum 10 characters</small>
          </div>

          <!-- Loading indicator -->
          <div id="loadingTimeSlots" class="text-center" style="display: none;">
            <div class="spinner-border spinner-border-sm text-primary" role="status">
              <span class="visually-hidden">Loading...</span>
            </div>
            <span class="ms-2 text-muted">Loading available times...</span>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-success">
            <i class="bi bi-send me-1"></i>Submit Request
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Success Modal -->
<div class="modal fade" id="successModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-body text-center py-4">
        <i class="bi bi-check-circle text-success" style="font-size: 4rem;"></i>
        <h5 class="mt-3 mb-2">Request Submitted!</h5>
        <p class="text-muted">Your room request has been sent to the administrators.</p>
        <p class="text-muted small">You'll be notified once your request is reviewed.</p>
      </div>
      <div class="modal-footer justify-content-center">
        <button type="button" class="btn btn-success" data-bs-dismiss="modal">OK</button>
      </div>
    </div>
  </div>
</div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <script>
// Auto-check for room releases every 5 minutes
setInterval(function() {
    fetch('/schedsync/requests/shared/auto_release_rooms.php')
        .then(response => response.text())
        .then(data => console.log('Auto-release check:', data));
}, 300000); // 5 minutes
    function updateDateTime() {
        const now = new Date();

        const dateOptions = { 
            weekday: 'long', 
            year: 'numeric', 
            month: 'short', 
            day: 'numeric'
        };
        const formattedDate = now.toLocaleDateString('en-US', dateOptions);

        const timeOptions = { 
            hour: '2-digit', 
            minute: '2-digit', 
            hour12: true 
        };
        const formattedTime = now.toLocaleTimeString('en-US', timeOptions);

        const dateElement = document.getElementById('todayDate');
        const timeElement = document.getElementById('currentTime');
        
        if (dateElement) dateElement.innerText = formattedDate;
        if (timeElement) timeElement.innerText = formattedTime;
    }

    updateDateTime();
    setInterval(updateDateTime, 60000);

    /* Search Bar */
    window.addEventListener('load', function() {
        const searchInput = document.getElementById('roomSearch');
        
        if (searchInput) {
            searchInput.addEventListener('input', function(e) {
                const searchValue = e.target.value.toLowerCase().trim();
                
                // Search in table (desktop view)
                const tableRows = document.querySelectorAll('#roomTable tr');
                tableRows.forEach(row => {
                    const roomName = (row.dataset.roomName || '').toLowerCase();
                    const status = (row.dataset.status || '').toLowerCase();
                    const roomType = (row.dataset.roomType || '').toLowerCase();
                    const text = row.textContent.toLowerCase();
                    
                    const shouldShow = searchValue === '' || 
                                     roomName.includes(searchValue) ||
                                     status.includes(searchValue) ||
                                     roomType.includes(searchValue) ||
                                     text.includes(searchValue);
                    
                    row.style.display = shouldShow ? '' : 'none';
                });
                
                // Search in cards (mobile view)
                const cards = document.querySelectorAll('.room-card');
                cards.forEach(card => {
                    const roomName = (card.dataset.roomName || '').toLowerCase();
                    const status = (card.dataset.status || '').toLowerCase();
                    const roomType = (card.dataset.roomType || '').toLowerCase();
                    const text = card.textContent.toLowerCase();
                    
                    const shouldShow = searchValue === '' || 
                                     roomName.includes(searchValue) ||
                                     status.includes(searchValue) ||
                                     roomType.includes(searchValue) ||
                                     text.includes(searchValue);
                    
                    card.style.display = shouldShow ? 'block' : 'none';
                });
            });
        }
    });

/* Request Room Function */
function requestRoom(roomCode) {
    // Find room data from the table
    const row = document.querySelector(`tr[data-room-name="${roomCode}"]`) || 
                document.querySelector(`.room-card[data-room-name="${roomCode}"]`);
    
    if (!row) return;
    
    // Get room ID from the button's data attribute
    const roomId = event.target.closest('button').dataset.roomId;
    
    // Set room data in modal
    document.getElementById('request_room_id').value = roomId;
    document.getElementById('request_room_name').value = roomCode;
    
    // Reset form
    document.getElementById('roomRequestForm').reset();
    document.getElementById('request_room_id').value = roomId; // Keep after reset
    document.getElementById('request_room_name').value = roomCode; // Keep after reset
    
    // Immediately load available time slots for TODAY
    loadAvailableTimeSlots(roomId);
    
    // Show the modal
    const modal = new bootstrap.Modal(document.getElementById('requestModal'));
    modal.show();
}

/* Load Available Time Slots for TODAY from CURRENT TIME onwards */
function loadAvailableTimeSlots(roomId) {
    const timeSlotSelect = document.getElementById('request_time_slot');
    const loadingIndicator = document.getElementById('loadingTimeSlots');
    const today = '<?php echo date('Y-m-d'); ?>';
    
    console.log('Loading time slots for room:', roomId); // Debug log
    console.log('Date:', today); // Debug log
    
    // Show loading
    loadingIndicator.style.display = 'block';
    timeSlotSelect.disabled = true;
    timeSlotSelect.innerHTML = '<option value="">Loading...</option>';
    
    // Fetch available time slots via AJAX
    fetch('../requests/teachers/get_available_times.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `room_id=${roomId}&date=${today}`
    })
    .then(response => {
        console.log('Response status:', response.status); // Debug log
        return response.text(); // Get as text first to see what's returned
    })
    .then(text => {
    console.log('=== RAW RESPONSE START ===');
    console.log(text);
    console.log('=== RAW RESPONSE END ===');
    console.log('Response length:', text.length);
    console.log('First 100 chars:', text.substring(0, 100));
    
    loadingIndicator.style.display = 'none';
    
    // Try to parse JSON
    try {
        const data = JSON.parse(text);
        console.log('✅ JSON parsed successfully:', data);
        
        if (data.success && data.slots && data.slots.length > 0) {
            timeSlotSelect.innerHTML = '<option value="">Select a time slot</option>';
            data.slots.forEach(slot => {
                const option = document.createElement('option');
                option.value = `${slot.start}|${slot.end}`;
                option.textContent = slot.display;
                timeSlotSelect.appendChild(option);
            });
            timeSlotSelect.disabled = false;
        } else {
            timeSlotSelect.innerHTML = '<option value="">No available time slots for today</option>';
            timeSlotSelect.disabled = true;
            console.log('No slots available. Message:', data.message);
        }
    } catch (e) {
        console.error('❌ JSON Parse Error:', e.message);
        console.error('Failed to parse:', text);
        
        // Check if response has HTML/PHP errors
        if (text.includes('<!DOCTYPE') || text.includes('<html')) {
            console.error('Response is HTML, not JSON - there might be a PHP error');
            alert('Server error detected. Check console for details.');
        } else if (text.trim().length === 0) {
            console.error('Response is empty');
            alert('Server returned empty response');
        }
        
        timeSlotSelect.innerHTML = '<option value="">Error: Invalid response</option>';
    }
})
    .catch(error => {
        console.error('Fetch Error:', error);
        loadingIndicator.style.display = 'none';
        timeSlotSelect.innerHTML = '<option value="">Error loading times</option>';
    });
}

/* Handle Form Submission */
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('roomRequestForm');
    
    if (form) {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            
            // Validate purpose length
            const purpose = document.getElementById('request_purpose').value;
            if (purpose.length < 10) {
                alert('Please provide a more detailed purpose (minimum 10 characters)');
                return;
            }
            
            // Get time slot values
            const timeSlot = document.getElementById('request_time_slot').value;
            if (!timeSlot) {
                alert('Please select a time slot');
                return;
            }
            
            const [timeStart, timeEnd] = timeSlot.split('|');
            
            // Prepare form data
            const formData = new FormData();
            formData.append('room_id', document.getElementById('request_room_id').value);
            formData.append('instructor_id', document.getElementById('request_instructor_id').value);
            formData.append('request_date', document.getElementById('request_date').value);
            formData.append('time_start', timeStart);
            formData.append('time_end', timeEnd);
            formData.append('purpose', purpose);
            
            // Submit via AJAX
            fetch('../requests/teachers/submit_room_request.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Hide request modal
                    bootstrap.Modal.getInstance(document.getElementById('requestModal')).hide();
                    
                    // Show success modal
                    const successModal = new bootstrap.Modal(document.getElementById('successModal'));
                    successModal.show();
                    
                    // Reload page after 2 seconds
                    setTimeout(() => {
                        location.reload();
                    }, 2000);
                } else {
                    alert('Error: ' + (data.message || 'Failed to submit request'));
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred. Please try again.');
            });
        });
    }
});

    // Auto-refresh page every 5 minutes to update room status
    setInterval(function() {
        location.reload();
    }, 300000); // 5 minutes
  </script>
</body>
</html>