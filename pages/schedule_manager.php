<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}
include '../db_connect.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Schedule Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="schedule_manager.css">
</head>
<body>
    <div class="container-fluid py-3">
        <h2 class="mb-4">Schedule Management System</h2>
        
        <!-- Control Panel -->
        <div class="card mb-3">
            <div class="card-body">
                <div class="row g-2">
                    <!-- Row 1 -->
                    <div class="col-md-2">
                        <label class="form-label">Program</label>
                        <select id="program" class="form-select form-select-sm">
                            <option value="">Select Program</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Year Level</label>
                        <select id="yearLevel" class="form-select form-select-sm" disabled>
                            <option value="">Select Year</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Section</label>
                        <select id="section" class="form-select form-select-sm" disabled>
                            <option value="">Select Section</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Semester</label>
                        <select id="semester" class="form-select form-select-sm" disabled>
                            <option value="">Select Semester</option>
                            <option value="1">1st Semester</option>
                            <option value="2">2nd Semester</option>
                            <option value="3">Summer</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Curriculum</label>
                        <select id="curriculum" class="form-select form-select-sm" disabled>
                            <option value="">Select Curriculum</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Specialization</label>
                        <select id="specialization" class="form-select form-select-sm" disabled>
                            <option value="">All Specializations</option>
                        </select>
                    </div>
                </div>
                
                <hr class="my-3">
                
                <!-- Row 2 -->
                <div class="row g-2">
                    <div class="col-md-2">
                        <label class="form-label">Day</label>
                        <select id="day" class="form-select form-select-sm" disabled>
                            <option value="">Select Day</option>
                            <option value="Monday">Monday</option>
                            <option value="Tuesday">Tuesday</option>
                            <option value="Wednesday">Wednesday</option>
                            <option value="Thursday">Thursday</option>
                            <option value="Friday">Friday</option>
                            <option value="Saturday">Saturday</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Start Time</label>
                        <select id="startTime" class="form-select form-select-sm" disabled>
                            <option value="">Select Start</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">End Time</label>
                        <select id="endTime" class="form-select form-select-sm" disabled>
                            <option value="">Select End</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Room</label>
                        <select id="room" class="form-select form-select-sm" disabled>
                            <option value="">Select Room</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Instructor</label>
                        <select id="instructor" class="form-select form-select-sm" disabled>
                            <option value="">Select Instructor</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Subject</label>
                        <select id="subject" class="form-select form-select-sm" disabled>
                            <option value="">Select Subject</option>
                        </select>
                    </div>
                </div>
                
                <div class="mt-3 d-flex justify-content-between align-items-center">
                    <div>
                        <button id="addToList" class="btn btn-primary btn-sm" disabled>
                            <i class="bi bi-plus-circle"></i> Add to List
                        </button>
                        <button id="undoBtn" class="btn btn-outline-secondary btn-sm" disabled>
                            <i class="bi bi-arrow-counterclockwise"></i> Undo (Ctrl+Z)
                        </button>
                        <button id="redoBtn" class="btn btn-outline-secondary btn-sm" disabled>
                            <i class="bi bi-arrow-clockwise"></i> Redo (Ctrl+Y)
                        </button>
                    </div>
                    <div>
                        <span class="badge bg-info me-2">Schedules Added: <span id="scheduleCount">0</span></span>
                        <button id="saveAll" class="btn btn-success btn-sm" disabled>
                            <i class="bi bi-save"></i> Save All Schedules
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Schedule Grid and List -->
        <div class="row">
            <div class="col-lg-9">
                <div class="card">
                    <div class="card-header">
                        <strong>Schedule Grid</strong>
                        <small class="text-muted ms-2">(Click cells or drag to select time, click schedule blocks to edit)</small>
                    </div>
                    <div class="card-body p-2">
                        <div id="scheduleGrid"></div>
                    </div>
                </div>
            </div>
            <div class="col-lg-3">
                <div class="card mb-3">
                    <div class="card-header"><strong>Color Legend</strong></div>
                    <div class="card-body p-2">
                        <div id="colorLegend"></div>
                    </div>
                </div>
                <div class="card">
                    <div class="card-header"><strong>Schedule List</strong></div>
                    <div class="card-body p-2">
                        <div id="scheduleList"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="schedule_manager.js"></script>
</body>
</html>