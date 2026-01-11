<?php
// ==============================================================================
// 1. PHP/BACKEND LOGIC (schedules.php - Simulating API Endpoints)
// ==============================================================================

session_start();
// Include the database connection file (assuming it defines $conn)
include 'db_connect.php';

// Check for session login (CRITICAL REQUIREMENT)
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php"); // Redirect to your login page
    exit;
}

// Function to handle API requests (Simulates separate files)
function handle_api_request($conn) {
    if (isset($_GET['action'])) {
        $action = $_GET['action'];
        header('Content-Type: application/json');

        // Helper function for the CRITICAL CONFLICT CHECKING LOGIC
        function get_conflict_query($type) {
            $column = ($type === 'room') ? 'room_id' : 'instructor_id';
            return "
                SELECT COUNT(*) as conflict_count
                FROM schedules
                WHERE {$column} = ? AND day_of_week = ?
                AND (
                    (time_start < ? AND time_end > ?)
                    OR (time_start >= ? AND time_start < ?)
                    OR (time_end > ? AND time_end <= ?)
                    OR (time_start <= ? AND time_end >= ?)
                )
            ";
        }

        // --- 1. get_year_levels.php ---
        if ($action === 'get_year_levels' && isset($_GET['program_id'])) {
            $program_id = $_GET['program_id'];
            // Fetch only year levels that have an existing section
            $stmt = $conn->prepare("SELECT DISTINCT s.year_level FROM section s WHERE s.program_id = ? ORDER BY s.year_level ASC");
            $stmt->bind_param("i", $program_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $data = [];
            while ($row = $result->fetch_assoc()) {
                $data[] = $row;
            }
            echo json_encode(['success' => true, 'data' => $data]);
            exit;
        }

        // --- 2. get_sections.php ---
        if ($action === 'get_sections' && isset($_GET['program_id']) && isset($_GET['year_level'])) {
            $program_id = $_GET['program_id'];
            $year_level = $_GET['year_level'];
            $stmt = $conn->prepare("SELECT section_id, section_code FROM section WHERE program_id = ? AND year_level = ?");
            $stmt->bind_param("is", $program_id, $year_level);
            $stmt->execute();
            $result = $stmt->get_result();
            $data = [];
            while ($row = $result->fetch_assoc()) {
                $data[] = $row;
            }
            echo json_encode(['success' => true, 'data' => $data]);
            exit;
        }

        // --- 8. check_section_curriculum.php ---
        if ($action === 'check_section_curriculum' && isset($_GET['section_id'])) {
            $section_id = $_GET['section_id'];
            $stmt = $conn->prepare("SELECT curriculum_id, semester FROM section WHERE section_id = ?");
            $stmt->bind_param("i", $section_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $section = $result->fetch_assoc();
            
            $is_locked = ($section['curriculum_id'] !== NULL || $section['semester'] !== NULL);
            echo json_encode([
                'success' => true, 
                'is_locked' => $is_locked,
                'curriculum_id' => $section['curriculum_id'],
                'semester' => $section['semester']
            ]);
            exit;
        }

        // --- 3. get_curricula.php ---
        if ($action === 'get_curricula' && isset($_GET['program_id']) && isset($_GET['year_level'])) {
            $program_id = $_GET['program_id'];
            $year_level = $_GET['year_level'];
            $stmt = $conn->prepare("SELECT curriculum_id, description FROM curriculum WHERE program_id = ? AND year_level = ?");
            $stmt->bind_param("is", $program_id, $year_level);
            $stmt->execute();
            $result = $stmt->get_result();
            $data = [];
            while ($row = $result->fetch_assoc()) {
                $data[] = $row;
            }
            echo json_encode(['success' => true, 'data' => $data]);
            exit;
        }

        // --- 4. get_specializations.php ---
        if ($action === 'get_specializations' && isset($_GET['program_id'])) {
            $program_id = $_GET['program_id'];
            $stmt = $conn->prepare("SELECT specialization_id, specialization_name FROM specialization WHERE program_id = ?");
            $stmt->bind_param("i", $program_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $data = [];
            while ($row = $result->fetch_assoc()) {
                $data[] = $row;
            }
            echo json_encode(['success' => true, 'data' => $data]);
            exit;
        }

        // --- 5. get_subjects_by_curriculum.php ---
        if ($action === 'get_subjects' && isset($_GET['curriculum_id']) && isset($_GET['semester'])) {
            $curriculum_id = $_GET['curriculum_id'];
            $semester = $_GET['semester'];
            $specialization_id = isset($_GET['specialization_id']) && $_GET['specialization_id'] !== '' ? $_GET['specialization_id'] : NULL;
            
            $sql = "SELECT subject_id, subject_code, subject_title, units FROM subjects 
                    WHERE curriculum_id = ? AND semester = ?";
            
            // Add specialization filter if provided
            if ($specialization_id !== NULL) {
                $sql .= " AND (specialization_id = ? OR specialization_id IS NULL)";
            }

            $stmt = $conn->prepare($sql);
            
            if ($specialization_id !== NULL) {
                $stmt->bind_param("iis", $curriculum_id, $semester, $specialization_id);
            } else {
                $stmt->bind_param("is", $curriculum_id, $semester);
            }

            $stmt->execute();
            $result = $stmt->get_result();
            $data = [];
            while ($row = $result->fetch_assoc()) {
                $data[] = $row;
            }
            echo json_encode(['success' => true, 'data' => $data]);
            exit;
        }

        // --- 6. get_available_rooms.php ---
        if ($action === 'get_available_rooms' && isset($_GET['day']) && isset($_GET['start']) && isset($_GET['end'])) {
            $day = $_GET['day'];
            $time_start = $_GET['start'];
            $time_end = $_GET['end'];
            
            // 1. Get all rooms
            $all_rooms_stmt = $conn->query("SELECT room_id, room_code FROM rooms WHERE status = 1");
            $all_rooms = $all_rooms_stmt->fetch_all(MYSQLI_ASSOC);

            $available_rooms = [];
            foreach ($all_rooms as $room) {
                // 2. CRITICAL CONFLICT CHECKING LOGIC
                $sql = get_conflict_query('room');
                $stmt = $conn->prepare($sql);
                // The room_id is the primary constraint
                $stmt->bind_param("issssssss", $room['room_id'], $day, $time_start, $time_end, $time_start, $time_end, $time_start, $time_end, $time_start, $time_end);
                $stmt->execute();
                $conflict = $stmt->get_result()->fetch_assoc();
                
                $room['is_occupied'] = ($conflict['conflict_count'] > 0);
                $available_rooms[] = $room;
            }
            echo json_encode(['success' => true, 'data' => $available_rooms]);
            exit;
        }

        // --- 7. get_instructors_by_specialization.php ---
        if ($action === 'get_instructors' && isset($_GET['day']) && isset($_GET['start']) && isset($_GET['end']) && isset($_GET['specialization_id'])) {
            $day = $_GET['day'];
            $time_start = $_GET['start'];
            $time_end = $_GET['end'];
            $specialization_id = $_GET['specialization_id'];
            
            // 1. Get all instructors who teach this specialization (or no specialization linked)
            $sql = "SELECT DISTINCT i.instructor_id, u.first_name, u.last_name 
                    FROM instructors i
                    JOIN users u ON i.user_id = u.user_id
                    LEFT JOIN instructor_specializations isp ON i.instructor_id = isp.instructor_id
                    WHERE isp.specialization_id = ? OR isp.specialization_id IS NULL";
            $all_instructors_stmt = $conn->prepare($sql);
            $all_instructors_stmt->bind_param("i", $specialization_id);
            $all_instructors_stmt->execute();
            $all_instructors_result = $all_instructors_stmt->get_result();
            $all_instructors = $all_instructors_result->fetch_all(MYSQLI_ASSOC);

            $available_instructors = [];
            foreach ($all_instructors as $instructor) {
                // 2. Check for instructor availability based on 'availability' table (soft constraint)
                $availability_stmt = $conn->prepare("SELECT COUNT(*) as available_count FROM availability WHERE instructor_id = ? AND day_of_week = ?");
                $availability_stmt->bind_param("is", $instructor['instructor_id'], $day);
                $availability_stmt->execute();
                $is_available = $availability_stmt->get_result()->fetch_assoc()['available_count'] > 0;

                // 3. CRITICAL CONFLICT CHECKING LOGIC (Hard Constraint)
                $sql = get_conflict_query('instructor');
                $stmt = $conn->prepare($sql);
                // The instructor_id is the primary constraint
                $stmt->bind_param("issssssss", $instructor['instructor_id'], $day, $time_start, $time_end, $time_start, $time_end, $time_start, $time_end, $time_start, $time_end);
                $stmt->execute();
                $conflict = $stmt->get_result()->fetch_assoc();
                
                $instructor['is_occupied'] = ($conflict['conflict_count'] > 0);
                $instructor['is_unavailable_day'] = !$is_available; // Unavailability based on availability table
                $available_instructors[] = $instructor;
            }
            echo json_encode(['success' => true, 'data' => $available_instructors]);
            exit;
        }

        // --- 9. save_schedule.php --- (POST Request Logic)
        if ($action === 'save_schedule' && $_SERVER["REQUEST_METHOD"] == "POST") {
            $schedules = json_decode(file_get_contents('php://input'), true);

            if (empty($schedules)) {
                echo json_encode(['success' => false, 'message' => 'No schedules provided.']);
                exit;
            }

            // Extract section metadata from the first schedule entry
            $section_id = $schedules[0]['section_id'];
            $curriculum_id = $schedules[0]['curriculum_id'];
            $semester = $schedules[0]['semester'];

            $conn->begin_transaction();
            try {
                // 1. Start transaction (done above)

                // 2. Update section table with curriculum_id and semester (if not set)
                $update_stmt = $conn->prepare("UPDATE section SET curriculum_id = ?, semester = ? WHERE section_id = ? AND (curriculum_id IS NULL OR semester IS NULL)");
                $update_stmt->bind_param("isi", $curriculum_id, $semester, $section_id);
                $update_stmt->execute();

                // 3. For each schedule in the array:
                $insert_sql = "INSERT INTO schedules (day_of_week, time_start, time_end, instructor_id, program_id, section_id, room_id, subject_id, curriculum_id, specialization_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                $insert_stmt = $conn->prepare($insert_sql);

                foreach ($schedules as $schedule) {
                    $day = $schedule['day_of_week'];
                    $start = $schedule['time_start'];
                    $end = $schedule['time_end'];
                    $room_id = $schedule['room_id'];
                    $instructor_id = $schedule['instructor_id'];

                    // Do final conflict check for room
                    $sql_room = get_conflict_query('room');
                    $stmt_room = $conn->prepare($sql_room);
                    $stmt_room->bind_param("issssssss", $room_id, $day, $start, $end, $start, $end, $start, $end, $start, $end);
                    $stmt_room->execute();
                    $conflict_room = $stmt_room->get_result()->fetch_assoc();
                    if ($conflict_room['conflict_count'] > 0) {
                        $conn->rollback();
                        echo json_encode(['success' => false, 'message' => 'Final Room conflict detected. Rollback initiated.']);
                        exit;
                    }

                    // Do final conflict check for instructor
                    $sql_inst = get_conflict_query('instructor');
                    $stmt_inst = $conn->prepare($sql_inst);
                    $stmt_inst->bind_param("issssssss", $instructor_id, $day, $start, $end, $start, $end, $start, $end, $start, $end);
                    $stmt_inst->execute();
                    $conflict_inst = $stmt_inst->get_result()->fetch_assoc();
                    if ($conflict_inst['conflict_count'] > 0) {
                        $conn->rollback();
                        echo json_encode(['success' => false, 'message' => 'Final Instructor conflict detected. Rollback initiated.']);
                        exit;
                    }

                    // Insert schedule
                    $insert_stmt->bind_param("sssiiiiiii", 
                        $day, $start, $end, $instructor_id, 
                        $schedule['program_id'], $section_id, 
                        $room_id, $schedule['subject_id'], 
                        $curriculum_id, $schedule['specialization_id']
                    );
                    $insert_stmt->execute();
                }

                // 4. Commit transaction
                $conn->commit();
                echo json_encode(['success' => true, 'message' => 'All schedules saved successfully.']);
                exit;

            } catch (Exception $e) {
                // 5. Rollback and return error
                $conn->rollback();
                echo json_encode(['success' => false, 'message' => 'Database Error: ' . $e->getMessage()]);
                exit;
            }
        }
    }
}

// Check if an API action was requested and handle it
if (isset($_GET['action']) || $_SERVER["REQUEST_METHOD"] == "POST" && isset($_GET['action']) && $_GET['action'] === 'save_schedule') {
    handle_api_request($conn);
}

// Load initial data for the first dropdown (Program)
$programs_result = $conn->query("SELECT program_id, program_code FROM program ORDER BY program_code");
$programs = $programs_result->fetch_all(MYSQLI_ASSOC);

// Define days and time slots
$days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
$start_time = strtotime('07:00');
$end_time = strtotime('21:00');
$time_slots = [];
while ($start_time <= $end_time) {
    $time_slots[] = date('H:i', $start_time);
    $start_time = strtotime('+30 minutes', $start_time);
}

// ==============================================================================
// 2. HTML STRUCTURE (Front-end)
// ==============================================================================
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SchedSync - Schedule Builder</title>
    <link href="assets/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    
    <style>
    <?php include 'styles.css'; // Simulate inclusion of separate CSS file ?>
    </style>
</head>
<body>

    <div class="container-fluid pt-3 h-100 d-flex flex-column">
        <header class="mb-3">
            <h1 class="h3"><i class="bi bi-calendar-check me-2"></i>Schedule Builder</h1>
            <p class="text-muted">Building Schedule for: <span id="schedule-title-display" class="fw-bold">...</span></p>
        </header>

        <div class="row mb-3 gx-2">
            <div class="col-lg-10 col-md-12">
                <div class="card p-3 shadow-sm">
                    <div class="row gx-3 align-items-end">
                        <div class="col-md-2 mb-2">
                            <label for="program_id" class="form-label small">Program</label>
                            <select id="program_id" class="form-select form-select-sm" required>
                                <option value="">Select Program</option>
                                <?php foreach ($programs as $p): ?>
                                <option value="<?= $p['program_id'] ?>"><?= htmlspecialchars($p['program_code']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-1 mb-2">
                            <label for="year_level" class="form-label small">Year</label>
                            <select id="year_level" class="form-select form-select-sm" disabled required>
                                <option value="">...</option>
                            </select>
                        </div>
                        <div class="col-md-2 mb-2">
                            <label for="section_id" class="form-label small">Section</label>
                            <select id="section_id" class="form-select form-select-sm" disabled required>
                                <option value="">...</option>
                            </select>
                        </div>
                        <div class="col-md-2 mb-2">
                            <label for="semester" class="form-label small">Semester</label>
                            <select id="semester" class="form-select form-select-sm" disabled required>
                                <option value="">...</option>
                                <option value="1">1st Semester</option>
                                <option value="2">2nd Semester</option>
                            </select>
                        </div>
                        <div class="col-md-3 mb-2">
                            <label for="curriculum_id" class="form-label small">Curriculum</label>
                            <select id="curriculum_id" class="form-select form-select-sm" disabled required>
                                <option value="">...</option>
                            </select>
                        </div>
                        <div class="col-md-2 mb-2">
                            <label for="specialization_id" class="form-label small">Specialization (Optional)</label>
                            <select id="specialization_id" class="form-select form-select-sm" disabled>
                                <option value="">None</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-2 col-md-12">
                <button id="save-all-btn" class="btn btn-success w-100 h-100" disabled>
                    <i class="bi bi-save me-1"></i> Save All Schedules (<span id="schedule-count">0</span>)
                </button>
            </div>
        </div>

        <div class="row flex-grow-1 overflow-hidden">
            <div class="col-xl-7 col-lg-8 h-100">
                <div class="card shadow-sm h-100">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center p-2">
                        <small class="text-muted"><i class="bi bi-grid me-1"></i>Drag/Click to Select Time</small>
                        <div>
                            <button id="undo-btn" class="btn btn-sm btn-outline-secondary" disabled title="Undo (Ctrl+Z)"><i class="bi bi-arrow-counterclockwise"></i></button>
                            <button id="redo-btn" class="btn btn-sm btn-outline-secondary" disabled title="Redo (Ctrl+Y)"><i class="bi bi-arrow-clockwise"></i></button>
                        </div>
                    </div>
                    <div class="card-body p-0 overflow-auto schedule-grid-container">
                        <table id="schedule-grid" class="table table-bordered table-sm table-fixed mb-0">
                            <thead>
                                <tr>
                                    <th class="time-header text-center">Time</th>
                                    <?php foreach ($days as $day): ?>
                                    <th class="day-header" data-day="<?= $day ?>"><?= substr($day, 0, 3) ?></th>
                                    <?php endforeach; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $day_index = 0;
                                foreach ($time_slots as $index => $slot): 
                                    if ($index < count($time_slots) - 1): // Stop before the last slot
                                ?>
                                <tr data-time="<?= $slot ?>" data-slot-index="<?= $index ?>">
                                    <td class="time-slot"><?= $slot ?></td>
                                    <?php foreach ($days as $day): ?>
                                    <td class="grid-cell" 
                                        data-day="<?= $day ?>" 
                                        data-start="<?= $slot ?>" 
                                        data-end="<?= $time_slots[$index + 1] ?>"
                                        data-day-index="<?= $day_index++ % 6 ?>"
                                        data-slot-index="<?= $index ?>">
                                    </td>
                                    <?php endforeach; ?>
                                </tr>
                                <?php endif; endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-xl-5 col-lg-4 h-100">
                <div class="d-flex flex-column h-100">
                    <div class="card shadow-sm mb-3">
                        <div class="card-header bg-white p-3">
                            <h5 class="mb-0 small"><i class="bi bi-input-cursor me-1"></i>Schedule Details</h5>
                        </div>
                        <div class="card-body p-3">
                            <div id="alert-container"></div>
                            <div class="row gx-2">
                                <div class="col-md-3">
                                    <label for="day" class="form-label small">Day</label>
                                    <select id="day" class="form-select form-select-sm" required>
                                        <option value="">Day</option>
                                        <?php foreach ($days as $day): ?>
                                        <option value="<?= $day ?>"><?= $day ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label for="time_start" class="form-label small">Start Time</label>
                                    <select id="time_start" class="form-select form-select-sm" required>
                                        <option value="">Start</option>
                                        <?php foreach ($time_slots as $slot): ?>
                                        <option value="<?= $slot ?>"><?= $slot ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label for="time_end" class="form-label small">End Time</label>
                                    <select id="time_end" class="form-select form-select-sm" required>
                                        <option value="">End</option>
                                        <?php foreach ($time_slots as $slot): ?>
                                        <option value="<?= $slot ?>"><?= $slot ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-3 d-flex align-items-end">
                                    <button id="add-to-list-btn" class="btn btn-primary btn-sm w-100" disabled>
                                        <i class="bi bi-plus-circle me-1"></i>Add to List
                                    </button>
                                </div>
                            </div>

                            <div class="row gx-2 mt-2">
                                <div class="col-md-6">
                                    <label for="subject_id" class="form-label small">Subject</label>
                                    <select id="subject_id" class="form-select form-select-sm" required disabled>
                                        <option value="">...</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label for="room_id" class="form-label small">Room</label>
                                    <select id="room_id" class="form-select form-select-sm" required disabled>
                                        <option value="">...</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="row gx-2 mt-2">
                                <div class="col-md-12">
                                    <label for="instructor_id" class="form-label small">Instructor</label>
                                    <select id="instructor_id" class="form-select form-select-sm" required disabled>
                                        <option value="">...</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="card shadow-sm flex-grow-1 overflow-hidden">
                        <div class="card-header bg-white p-3">
                            <h5 class="mb-0 small"><i class="bi bi-list-task me-1"></i>Schedules Added</h5>
                        </div>
                        <div class="card-body p-2 overflow-auto">
                            <div id="schedule-list-container">
                                <p class="text-muted small text-center mt-3">No schedules added yet.</p>
                            </div>
                            <div id="color-legend" class="mt-3 border-top pt-2">
                                <h6 class="small fw-bold">Color Legend</h6>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <script src="assets/js/bootstrap.bundle.min.js"></script>
    <script>
    <?php include 'script.js'; // Simulate inclusion of separate JS file ?>
    </script>
</body>
</html>

<?php ob_end_flush(); ?>