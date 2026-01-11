<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include '../db_connect.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php"); 
    exit(); 
}

$user_id = $_SESSION['user_id'];

// ===================== GET INSTRUCTOR INFO ===================== //
$stmt = $conn->prepare("
    SELECT i.instructor_id, u.first_name, u.last_name, u.name
    FROM instructors i
    JOIN users u ON i.user_id = u.user_id
    WHERE u.user_id = ?
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$instructor = $result->fetch_assoc();
$stmt->close();

if (!$instructor) {
    die("You are not registered as an instructor.");
}

$instructor_id = $instructor['instructor_id'];

// ===================== GET SUMMARY COUNTS ===================== //
// Count sections the instructor teaches
$stmt = $conn->prepare("
    SELECT COUNT(DISTINCT s.section_id) as section_count
    FROM schedules s
    WHERE s.instructor_id = ?
");
$stmt->bind_param("i", $instructor_id);
$stmt->execute();
$result = $stmt->get_result();
$sectionCount = $result->fetch_assoc()['section_count'] ?? 0;
$stmt->close();

// Count subjects the instructor teaches
$stmt = $conn->prepare("
    SELECT COUNT(DISTINCT s.subject_id) as subject_count
    FROM schedules s
    WHERE s.instructor_id = ?
");
$stmt->bind_param("i", $instructor_id);
$stmt->execute();
$result = $stmt->get_result();
$subjectCount = $result->fetch_assoc()['subject_count'] ?? 0;
$stmt->close();

// Count available rooms
$stmt = $conn->prepare("SELECT COUNT(*) as room_count FROM rooms WHERE status = 'available'");
$stmt->execute();
$result = $stmt->get_result();
$availableRooms = $result->fetch_assoc()['room_count'] ?? 0;
$stmt->close();

// Count occupied rooms
$stmt = $conn->prepare("SELECT COUNT(*) as room_count FROM rooms WHERE status = 'occupied'");
$stmt->execute();
$result = $stmt->get_result();
$occupiedRooms = $result->fetch_assoc()['room_count'] ?? 0;
$stmt->close();

// ===================== FETCH INSTRUCTOR'S SCHEDULES (ALL SECTIONS) ===================== //
$stmt = $conn->prepare("
    SELECT 
        sch.schedule_id,
        sch.day_of_week,
        sch.time_start,
        sch.time_end,
        subj.subject_code,
        subj.subject_title,
        sec.section_code,
        sec.section_name,
        p.program_code,
        r.room_code,
        TIME_FORMAT(sch.time_start, '%H:%i') as start_time_formatted,
        TIME_FORMAT(sch.time_end, '%H:%i') as end_time_formatted,
        HOUR(TIMEDIFF(sch.time_end, sch.time_start)) as duration_hours
    FROM schedules sch
    JOIN subjects subj ON sch.subject_id = subj.subject_id
    JOIN section sec ON sch.section_id = sec.section_id
    JOIN program p ON sec.program_id = p.program_id
    JOIN rooms r ON sch.room_id = r.room_id
    WHERE sch.instructor_id = ?
    ORDER BY 
        FIELD(sch.day_of_week, 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'),
        sch.time_start
");
$stmt->bind_param("i", $instructor_id);
$stmt->execute();
$result = $stmt->get_result();
$schedules = [];
while ($row = $result->fetch_assoc()) {
    $schedules[] = $row;
}
$stmt->close();

// ===================== TIMETABLE CONFIG ===================== //
$days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
$timeSlots = [];
for ($hour = 7; $hour <= 21; $hour++) {
    $timeSlots[] = sprintf("%02d:00", $hour);
}

// Convert database schedules to classes array
$classes = [];
foreach ($schedules as $schedule) {
    $classes[] = [
        'day' => $schedule['day_of_week'],
        'start_time' => $schedule['start_time_formatted'],
        'duration' => (int)$schedule['duration_hours'],
        'subject_code' => $schedule['subject_code'],
        'subject_title' => $schedule['subject_title'],
        'section' => $schedule['program_code'] . ' ' . $schedule['section_code'],
        'room' => $schedule['room_code']
    ];
}

// Map for quick lookup
$classMap = [];
foreach ($classes as $class) {
    $classMap[$class['day']][$class['start_time']] = $class;
}

// Track occupied slots for multi-hour classes
$occupied = [];
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Teacher Dashboard - <?= htmlspecialchars($instructor['name']) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
<style>
/* ===================== FULL CSS ===================== */
:root {
    --primary-green: #1a571c;
    --olive-dark: #60592cff;
    --light-green: #f7fff7ff;
    --accent-cream: #e7e5d1ff;
    --mint-green: #deead2ff;
    --coral-red: #f97c7cff;
    --coral-dark: #c93c3cff;
    --border-color: #bccdbeff;
    --shadow-sm: 0 2px 8px rgba(0, 0, 0, 0.08);
    --shadow-md: 0 4px 16px rgba(0, 0, 0, 0.12);
    --shadow-lg: 0 8px 24px rgba(0, 0, 0, 0.15);
}
* {
    box-sizing: border-box;
}
/* ================== SUMMARY CARDS ================== */
.summary-cards {
    margin-bottom: 2rem;
}
.summary-cards .card {
    margin-left: auto;
    margin-right: auto;
    max-width: 1200px;
    padding: 0;
    border: none;
    border-radius: 16px;
    transition: all 0.3s ease;
    background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
    box-shadow: var(--shadow-sm);
    overflow: hidden;
    position: relative;
}
.summary-cards .card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 4px;
    height: 100%;
    background: linear-gradient(180deg, var(--primary-green), var(--olive-dark));
    opacity: 0;
    transition: opacity 0.3s ease;
}
.summary-cards .card:hover {
    transform: translateY(-5px);
    box-shadow: var(--shadow-lg);
}
.summary-cards .card:hover::before {
    opacity: 1;
}
.summary-cards .card-body {
    display: flex;
    align-items: center;
    justify-content: flex-start;
    gap: clamp(10px, 1.5vw, 18px);
    padding: 1.2rem 1.5rem;
}
.summary-cards .card-body i {
    font-size: clamp(1.5rem, 3vw, 2.5rem);
    color: var(--primary-green);
    flex-shrink: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    width: 50px;
    height: 50px;
    background: linear-gradient(135deg, var(--mint-green), var(--accent-cream));
    border-radius: 12px;
    transition: all 0.3s ease;
}
.summary-cards .card:hover i {
    transform: scale(1.1) rotate(5deg);
    background: linear-gradient(135deg, var(--primary-green), var(--olive-dark));
    color: white;
}
.summary-cards .card-body .text-container h5 {
    font-size: clamp(0.9rem, 1.5vw, 1.2rem);
    font-weight: 700;
    margin-bottom: 4px;
    color: #2c3e50;
    letter-spacing: -0.3px;
}
.summary-cards .card-body .text-container p {
    font-size: clamp(0.75rem, 1.2vw, 1rem);
    color: #6c757d;
    margin-bottom: 0;
    font-weight: 500;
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
}
.date-container::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 3px;
    background: linear-gradient(90deg, var(--primary-green), var(--olive-dark), var(--coral-red));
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
.date-container .current-time {
    font-size: 1rem;
    font-weight: 600;
}
.export-btn button {
    background-color: #f97c7cff;
    color: white;
    border: none;
    padding: 8px 16px;
    border-radius: 5px;
    font-size: 0.95em;
    cursor: pointer;
    transition: background 0.3s;
}
.export-btn button:hover {
    background-color: #c93c3cff;
    color:white;
}
/* ================== TIMETABLE GRID ================== */
.timetable {
    display: grid;
    grid-template-columns: 80px repeat(6, 1fr);
    border: 1px solid var(--border-color);
    background: #fff;
}
.timetable div {
    border: 1px solid var(--border-color);
    padding: 5px;
    box-sizing: border-box;
    text-align: center;
}
.time-slot {
    background-color: #f7fff7ff;
    font-weight: bold;
    display: flex;
    justify-content: center; 
    text-align: center;
}
.timecontainer p {
    margin: 0;
}
.timecontainer {
    padding: 0;
    font-weight: bold;
    background-color: #60592cff;
    color: white;
    display: flex;
    justify-content: center;
    align-items: center;
    text-align: center;
    grid-column: 1 / 2;
    grid-row: 1;
    min-width: 100%;
}
.day-header, .timecontainer {
    background-color: #60592cff;
    color: white;
    font-weight: bold;
    position: relative;
    display: flex;
    justify-content: center;
    align-items: center;
    text-align: center;
}
.class-box {
    background-color: #deead2ff;
    margin: 2px;
    padding: 5px;
    border-radius: 5px;
    font-size: 0.9em;
    display: flex;
    flex-direction: column;
    justify-content: center; 
    align-items: center;     
    text-align: center;
    cursor: pointer;
    transition: all 0.2s;
}
.class-box:hover {
    background-color: #c8ddb8ff;
    transform: scale(1.02);
}
.class-box[data-duration="2"] { grid-row: span 2; }
.class-box[data-duration="3"] { grid-row: span 3; }
.class-box[data-duration="4"] { grid-row: span 4; }
/* ================== MOBILE & RESPONSIVE ================== */
@media (max-width: 820px) {
    .summary-cards .card-body {
        gap: 8px;
        padding: 1rem;
    }
    .summary-cards .card-body i {
        font-size: 1.2rem;
    }
    .summary-cards .card-body .text-container h5 { font-size: 0.8rem; text-wrap:nowrap; }
    .summary-cards .card-body .text-container p { font-size: 0.7rem; }
    .summary-cards .col-6 { padding: 0.4rem; }
}

     /*============== HEADER CONTAINER: MOBILE VIEW ============= */
     @media (max-width: 576px) {
        .date-container {
            padding: 0.5rem;
            gap: 0.5rem;
        }
        .date-container h2 {
            font-size: 0.9rem;
        }
        .date-container p,
        .date-container .current-time {
            font-size: 0.75rem;
        }
        .date-container .export-btn button {
            padding: 3px 8px;
            font-size: 0.75rem;
        }
    }
    /*============ TIME TABLE (CONVERT INTO CARD) : MOBILE VIEW =============*/
     @media (max-width: 768px) {
        .timetable { display: none; }

        .day-scroll {
            display: flex;
            overflow-x: auto;
            gap: 12px;
            padding: 16px 8px;
            scroll-behavior: smooth;
            -webkit-overflow-scrolling: touch;
            background: linear-gradient(135deg, var(--light-green), white);
            border-radius: 16px;
            margin-bottom: 1.5rem;
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--border-color);
        }

        .day-scroll button {
            flex: 0 0 auto;
            padding: 10px 20px;
            border: 2px solid var(--border-color);
            border-radius: 25px;
            background: white;
            color: var(--olive-dark);
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            white-space: nowrap;
            box-shadow: 0 2px 6px rgba(0,0,0,0.05);
        }

        .day-scroll button:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-sm);
        }

        .day-scroll button.active {
            background: linear-gradient(135deg, var(--olive-dark), var(--primary-green));
            color: white;
            border-color: var(--primary-green);
            box-shadow: 0 4px 12px rgba(26, 87, 28, 0.3);
        }

        .mobile-timetable-container {
            display: block !important;
        }

        .timetable-card-view {
            display: block;
        }

        .class-card {
            display: none;
            background: linear-gradient(135deg, white, var(--light-green));
            border: 2px solid var(--border-color);
            border-radius: 16px;
            padding: 1.5rem;
            margin-bottom: 1rem;
            box-shadow: var(--shadow-sm);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .class-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 5px;
            height: 100%;
            background: linear-gradient(180deg, var(--primary-green), var(--coral-red));
        }

        .class-card.active {
            display: block;
            animation: slideIn 0.3s ease;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .class-card:hover {
            transform: translateX(5px);
            box-shadow: var(--shadow-md);
            border-color: var(--primary-green);
        }

        .class-card.no-class {
            text-align: center;
            background: linear-gradient(135deg, #fafafa, var(--accent-cream));
            color: #888;
            border: 2px dashed var(--border-color);
        }

        .class-card h5 {
            margin: 0 0 1rem 0;
            font-size: 1.2rem;
            color: var(--primary-green);
            font-weight: 700;
            display: inline-block;
            padding: 6px 14px;
            background: var(--mint-green);
            border-radius: 20px;
        }

        .class-card h6 {
            font-size: 1.1rem;
            color: var(--olive-dark);
            font-weight: 700;
            margin-bottom: 0.8rem;
        }

        .class-card p {
            margin: 0.5rem 0;
            font-size: 0.95rem;
            color: #555;
            font-weight: 500;
        }

        .class-card p strong {
            color: var(--olive-dark);
            font-weight: 700;
        }

        .class-card small {
            color: #888;
            font-size: 0.8rem;
        }
     }

     @media (min-width: 993px) {
        .mobile-timetable-container {
            display: none !important;
        }
     }

    /* Scrollbar styling */
     .day-scroll::-webkit-scrollbar {
        height: 6px;
     }

     .day-scroll::-webkit-scrollbar-track {
        background: var(--accent-cream);
        border-radius: 10px;
     }

     .day-scroll::-webkit-scrollbar-thumb {
        background: var(--olive-dark);
        border-radius: 10px;
     }

     .day-scroll::-webkit-scrollbar-thumb:hover {
        background: var(--primary-green);
     }
</style>
</head>
<body>
<?php include '../menu-header-sidebar/header.php'; ?>
<div class="d-flex">
    <?php include '../teacher_components/sidebar.php'; ?>
    <div class="flex-grow-1 p-4">
 <!-- SUMMARY CARDS -->
    <div class="row g-4 mb-4 summary-cards">
        <div class="col-6 col-md-3">
            
                <div class="card text-start shadow-sm h-100">
                    <div class="card-body d-flex align-items-center">
                        <i class="bi bi-clipboard"></i>
                        <div class="text-container ms-3">
                            <h5 class="card-title mb-1"><?= $sectionCount ?></h5>
                            <p class="card-text mb-0">Section<?= $sectionCount != 1 ? 's' : '' ?> Handle</p>
                        </div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-6 col-md-3">
            <a href="subjectandsection.php" class="text-decoration-none">
                <div class="card text-start shadow-sm h-100">
                    <div class="card-body d-flex align-items-center">
                        <i class="bi bi-book"></i>
                        <div class="text-container ms-3">
                            <h5 class="card-title mb-1"><?= $subjectCount ?></h5>
                            <p class="card-text mb-0">Subject<?= $subjectCount != 1 ? 's' : '' ?> Handle</p>
                        </div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-6 col-md-3">
            <a href="roomoverview.php" class="text-decoration-none">
                <div class="card text-start shadow-sm h-100">
                    <div class="card-body d-flex align-items-center">
                        <i class="bi bi-door-open"></i>
                        <div class="text-container ms-3">
                            <h5 class="card-title mb-1"><?= $availableRooms ?></h5>
                            <p class="card-text mb-0">Rooms Available</p>
                        </div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-6 col-md-3">
            <div class="card text-start shadow-sm h-100">
                <div class="card-body d-flex align-items-center">
                    <i class="bi bi-door-closed-fill"></i>
                    <div class="text-container ms-3">
                        <h5 class="card-title mb-1"><?= $occupiedRooms ?></h5>
                        <p class="card-text mb-0">Rooms In Use</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- HEADER CONTAINER -->
    <div id="formContainer" class="p-1 border bg-white rounded mb-4">
        <div class="date-container d-flex justify-content-between align-items-center p-3 shadow-sm rounded">
            <!-- Left Side -->
            <div class="date-left">
                <h2 class="h5 d-flex align-items-center mb-1">
                    <i class="bi bi-calendar3 me-2"></i>My Teaching Schedule
                </h2>
                <p id="todayDate" class="mb-2 text-muted"></p>
            </div>
            <!-- EXPORT BUTTON -->
             <div>
                 <div class="date-right text-end">
                     <div class="current-time mb-2" id="currentTime"></div>
                 </div>
                 <div class="export-btn">
                     <button type="button" onclick="window.print()"><i class="bi bi-file-earmark-pdf me-2"></i> Export to PDF</button>
                 </div>
             </div>             
        </div>
    </div>

    <!-- TIMETABLE -->
    <div class="timetable">
        <!-- Top-left empty corner -->
        <div class="timecontainer">
            <p>Time</p>
        </div>

        <!-- Day headers -->
        <?php foreach ($days as $day): ?>
            <div class="day-header" data-short="<?= substr($day,0,3) ?>"><span><?= $day ?></span></div>
        <?php endforeach; ?>

        <!-- Time slots -->
        <?php foreach ($timeSlots as $time): ?>
            <div class="time-slot"><?= $time ?></div>
            <?php foreach ($days as $day): ?>
                <?php
                if (isset($occupied[$day][$time])) continue;

                if (isset($classMap[$day][$time])):
                    $cls = $classMap[$day][$time];
                    $slotHour = (int)explode(':', $time)[0];
                    for ($i = 1; $i < $cls['duration']; $i++) {
                        $nextTime = sprintf("%02d:00", $slotHour + $i);
                        $occupied[$day][$nextTime] = true;
                    }
                ?>
                    <div class="class-box" data-duration="<?= $cls['duration'] ?>"
                         title="<?= htmlspecialchars($cls['subject_title']) ?>">
                        <strong><?= htmlspecialchars($cls['subject_code']) ?></strong><br>
                        <small><?= htmlspecialchars($cls['section']) ?></small><br>
                        <small><?= htmlspecialchars($cls['room']) ?></small>
                    </div>
                <?php else: ?>
                    <div></div>
                <?php endif; ?>
            <?php endforeach; ?>
        <?php endforeach; ?>
    </div>

    <!-- MOBILE TIMETABLE: CARD VIEW -->
    <div class="mobile-timetable-container d-md-none">
        <!-- Scrollable Days -->
        <div class="day-scroll">
            <?php foreach ($days as $index => $day): ?>
                <button class="day-btn<?= $index === 0 ? ' active' : '' ?>" data-day="<?= $day ?>">
                    <?= substr($day, 0, 3) ?>
                </button>
            <?php endforeach; ?>
        </div>

        <!-- Class Cards -->
        <div class="timetable-card-view">
            <?php foreach ($days as $day): ?>
                <?php
                    // Filter classes for this specific day
                    $dayClasses = array_filter($classes, fn($c) => $c['day'] === $day);
                ?>
                <?php if (!empty($dayClasses)): ?>
                    <?php foreach ($dayClasses as $class): ?>
                        <div class="class-card" data-day="<?= $class['day'] ?>">
                            <h5><?= $class['start_time'] ?> - 
                                <?= sprintf("%02d:00", (int)explode(':', $class['start_time'])[0] + $class['duration']) ?>
                            </h5>
                            <h6><?= htmlspecialchars($class['subject_code']) ?></h6>
                            <p class="text-muted mb-1"><?= htmlspecialchars($class['subject_title']) ?></p>
                            <p><strong>Section:</strong> <?= htmlspecialchars($class['section']) ?></p>
                            <p><strong>Room:</strong> <?= htmlspecialchars($class['room']) ?></p>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <!-- Show message card if no schedule -->
                    <div class="class-card no-class" data-day="<?= $day ?>">
                        <h6><?= $day ?></h6>
                        <p class="text-muted mb-0">No scheduled classes for this day</p>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
    </div>
</div>
    </div>
</div>
<script>
/*===================== UPDATE DATE AND TIME ==============================*/ 
function updateDateTime() {
    const now = new Date();
    
    // Update date
    const options = { weekday: 'long', year: 'numeric', month: 'short', day: 'numeric' };
    document.getElementById('todayDate').textContent = now.toLocaleDateString('en-US', options);
    
    // Update time
    let hours = now.getHours();
    const minutes = now.getMinutes();
    const ampm = hours >= 12 ? 'PM' : 'AM';
    hours = hours % 12 || 12;
    const timeString = `${hours}:${minutes.toString().padStart(2, '0')} ${ampm}`;
    document.getElementById('currentTime').textContent = timeString;
}

// Update immediately and every minute
updateDateTime();
setInterval(updateDateTime, 60000);

/*===================== TIMETABLE MOBILE VIEW ==============================*/ 
document.addEventListener('DOMContentLoaded', function() {
    const dayButtons = document.querySelectorAll('.day-btn');
    const classCards = document.querySelectorAll('.class-card');

    function showDay(day) {
        classCards.forEach(card => {
            card.classList.toggle('active', card.dataset.day === day);
        });
    }

    dayButtons.forEach(btn => {
        btn.addEventListener('click', () => {
            dayButtons.forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            showDay(btn.dataset.day);
        });
    });

    if (dayButtons.length > 0) showDay(dayButtons[0].dataset.day);
});
</script>
</body>
</html>