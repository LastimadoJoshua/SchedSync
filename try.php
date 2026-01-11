<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Room Overview - Example</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <h2 class="mb-4">Room Overview</h2>
        
        <!-- Example Room Cards -->
        <div class="row">
            <!-- Room 1 -->
            <div class="col-md-4 mb-3">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">
                            <i class="bi bi-door-open text-primary"></i> NTTLAB
                        </h5>
                        <p class="card-text">Computer Laboratory</p>
                        <p class="text-muted mb-3">
                            <small>Status: <span class="badge bg-success">Available</span></small>
                        </p>
                        
                        <!-- VIEW SCHEDULE BUTTON -->
                        <button class="btn btn-primary btn-sm" 
                                onclick="openRoomScheduleModal(1, 'NTTLAB')">
                            <i class="bi bi-calendar-week me-1"></i> View Schedule
                        </button>
                    </div>
                </div>
            </div>
            
            <!-- Room 2 -->
            <div class="col-md-4 mb-3">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">
                            <i class="bi bi-door-open text-primary"></i> RM01
                        </h5>
                        <p class="card-text">Lecture Room</p>
                        <p class="text-muted mb-3">
                            <small>Status: <span class="badge bg-success">Available</span></small>
                        </p>
                        
                        <!-- VIEW SCHEDULE BUTTON -->
                        <button class="btn btn-primary btn-sm" 
                                onclick="openRoomScheduleModal(2, 'RM01')">
                            <i class="bi bi-calendar-week me-1"></i> View Schedule
                        </button>
                    </div>
                </div>
            </div>
            
            <!-- Room 3 -->
            <div class="col-md-4 mb-3">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">
                            <i class="bi bi-door-closed text-warning"></i> COM LAB 1
                        </h5>
                        <p class="card-text">Computer Laboratory</p>
                        <p class="text-muted mb-3">
                            <small>Status: <span class="badge bg-warning">Maintenance</span></small>
                        </p>
                        
                        <!-- VIEW SCHEDULE BUTTON -->
                        <button class="btn btn-primary btn-sm" 
                                onclick="openRoomScheduleModal(4, 'COM LAB 1')">
                            <i class="bi bi-calendar-week me-1"></i> View Schedule
                        </button>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Or use it in a table -->
        <h3 class="mt-5 mb-3">Room Table Example</h3>
        <table class="table table-striped">
            <thead>
                <tr>
                    <th>Room Code</th>
                    <th>Room Type</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>NTTLAB</td>
                    <td>Computer Laboratory</td>
                    <td><span class="badge bg-success">Available</span></td>
                    <td>
                        <button class="btn btn-sm btn-outline-primary" 
                                onclick="openRoomScheduleModal(1, 'NTTLAB')">
                            <i class="bi bi-calendar-week"></i> Schedule
                        </button>
                    </td>
                </tr>
                <tr>
                    <td>RM01</td>
                    <td>Lecture Room</td>
                    <td><span class="badge bg-success">Available</span></td>
                    <td>
                        <button class="btn btn-sm btn-outline-primary" 
                                onclick="openRoomScheduleModal(2, 'RM01')">
                            <i class="bi bi-calendar-week"></i> Schedule
                        </button>
                    </td>
                </tr>
                <tr>
                    <td>RM02</td>
                    <td>Lecture Room</td>
                    <td><span class="badge bg-success">Available</span></td>
                    <td>
                        <button class="btn btn-sm btn-outline-primary" 
                                onclick="openRoomScheduleModal(3, 'RM02')">
                            <i class="bi bi-calendar-week"></i> Schedule
                        </button>
                    </td>
                </tr>
            </tbody>
        </table>
        
        <!-- Or as a simple link -->
        <h3 class="mt-5 mb-3">As a Link Example</h3>
        <p>
            Check the schedule for 
            <a href="#" onclick="openRoomScheduleModal(1, 'NTTLAB'); return false;">
                NTTLAB
            </a>
        </p>
    </div>
    
    <!-- ============================================ -->
    <!-- INCLUDE THE ROOM SCHEDULE MODAL COMPONENT   -->
    <!-- ============================================ -->
    <?php include 'room_schedule_modal.php'; ?>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<!-- 
================================================================================
QUICK IMPLEMENTATION GUIDE:
================================================================================

1. SAVE THE MODAL FILE:
   Save the first artifact as: room_schedule_modal.php

2. SAVE THE API FILE:
   Save the second artifact as: get_room_schedule.php

3. INCLUDE IN YOUR PAGE:
   Add this line anywhere in your page (usually near the bottom before </body>):
   <?php include 'room_schedule_modal.php'; ?>

4. ADD BUTTONS:
   Use this format anywhere you want to show the schedule:
   
   <button onclick="openRoomScheduleModal(ROOM_ID, 'ROOM_CODE')">
       View Schedule
   </button>
   
   Replace:
   - ROOM_ID with the actual room_id from your database
   - ROOM_CODE with the room code (e.g., 'NTTLAB')

5. EXAMPLES:
   
   Simple button:
   <button class="btn btn-primary" onclick="openRoomScheduleModal(1, 'NTTLAB')">
       View Schedule
   </button>
   
   With icon:
   <button class="btn btn-primary" onclick="openRoomScheduleModal(1, 'NTTLAB')">
       <i class="bi bi-calendar-week"></i> View Schedule
   </button>
   
   As a link:
   <a href="#" onclick="openRoomScheduleModal(1, 'NTTLAB'); return false;">
       View Schedule
   </a>
   
   In a table:
   <td>
       <button class="btn btn-sm btn-outline-primary" 
               onclick="openRoomScheduleModal(<?= $room['room_id'] ?>, '<?= $room['room_code'] ?>')">
           Schedule
       </button>
   </td>

6. DYNAMIC PHP EXAMPLE:
   If you're looping through rooms from database:
   
   <?php foreach ($rooms as $room): ?>
       <button onclick="openRoomScheduleModal(<?= $room['room_id'] ?>, '<?= htmlspecialchars($room['room_code']) ?>')">
           View Schedule - <?= $room['room_code'] ?>
       </button>
   <?php endforeach; ?>

================================================================================
-->