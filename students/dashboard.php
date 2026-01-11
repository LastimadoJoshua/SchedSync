<?php
// ===================== ERROR DISPLAY (optional, remove on production) ===================== //
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// ===================== DATABASE CONNECTION & SESSION ===================== //
// Start session only if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include '../db_connect.php'; // expects $conn (MySQLi)

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo "<script>window.location.href='../login.php';</script>";
    exit();
}

$user_id = (int) $_SESSION['user_id'];

// ===================== GET STUDENT INFO AND SECTION ===================== //
$stmt = $conn->prepare("
    SELECT u.*, s.section_code, s.section_name, s.year_level, 
           p.program_name, p.program_code, s.section_id
    FROM users u
    LEFT JOIN section s ON u.section_id = s.section_id
    LEFT JOIN program p ON s.program_id = p.program_id
    WHERE u.user_id = ?
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$student = $result->fetch_assoc();
$stmt->close();

if (!$student) {
    die("User not found.");
}

// If no section assigned, show empty schedule
if (!$student['section_id']) {
    $schedules = [];
} else {
    // Fetch schedules for the student's section (single query)
    $stmt = $conn->prepare("
        SELECT 
            s.schedule_id,
            s.day_of_week,
            s.time_start,
            s.time_end,
            subj.subject_code,
            subj.subject_title,
            CONCAT(u.first_name, ' ', u.last_name) as instructor_name,
            r.room_code,
            TIME_FORMAT(s.time_start, '%H:%i') as start_time_formatted,
            TIME_FORMAT(s.time_end, '%H:%i') as end_time_formatted,
            HOUR(TIMEDIFF(s.time_end, s.time_start)) as duration_hours
        FROM schedules s
        JOIN subjects subj ON s.subject_id = subj.subject_id
        JOIN instructors i ON s.instructor_id = i.instructor_id
        JOIN users u ON i.user_id = u.user_id
        JOIN rooms r ON s.room_id = r.room_id
        WHERE s.section_id = ?
        ORDER BY 
            FIELD(s.day_of_week, 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'),
            s.time_start
    ");
    $section_id = (int)$student['section_id'];
    $stmt->bind_param("i", $section_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $schedules = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

// ===================== TIMETABLE CONFIG (30-MINUTE SLOTS) ===================== //
// Days of the week (now includes Saturday)
$days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

// Time slots (7 AM to 9 PM) - 30 minute intervals
$timeSlots = [];
for ($hour = 7; $hour <= 21; $hour++) {
    for ($min = 0; $min < 60; $min += 30) {
        if ($hour == 21 && $min > 0) break; // Stop at 9:00 PM
        $timeSlots[] = sprintf("%02d:%02d", $hour, $min);
    }
}

// Convert database schedules to classes array with 30-min slot duration
$classes = [];
foreach ($schedules as $schedule) {
    $start = substr($schedule['start_time_formatted'], 0, 5);
    $end = substr($schedule['end_time_formatted'], 0, 5);
    
    // Calculate duration in 30-minute slots
    $duration = (strtotime($end) - strtotime($start)) / (30 * 60);
    
    $classes[] = [
        'day' => $schedule['day_of_week'],
        'start_time' => $start,
        'duration' => max(1, (int)$duration),
        'subject_code' => $schedule['subject_code'],
        'subject_title' => $schedule['subject_title'],
        'professor' => $schedule['instructor_name'],
        'room' => $schedule['room_code'],
        'time_end' => $end
    ];
}

// Map for quick lookup
$classMap = [];
foreach ($classes as $class) {
    $classMap[$class['day']][$class['start_time']] = $class;
}

// Track occupied slots for multi-hour classes
$occupied = [];

function getStudentFullName($student) {
    $first = $student['first_name'] ?? '';
    $last = $student['last_name'] ?? '';
    $full = trim($first . ' ' . $last);
    return $full !== '' ? $full : 'Student';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Schedule - <?= htmlspecialchars(getStudentFullName($student)) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    
    <!-- jsPDF libraries for PDF export -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.31/jspdf.plugin.autotable.min.js"></script>
    
    <style>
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

        .section-info {
            background-color: #e7f3ff;
            padding: 0.5rem 1rem;
            border-radius: 5px;
            margin-bottom: 0.5rem;
        }

        /* ================== TIMETABLE GRID ================== */
         .timetable {
            display: grid;
            grid-template-columns: 80px repeat(6, 1fr);
            border: 1px solid #bccdbeff;
            background: #fff;
         }

         .timetable div {
            border: 1px solid #bccdbeff;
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

         /* Multi-row spanning for various durations */
         .class-box[data-duration="2"] { grid-row: span 2; }
         .class-box[data-duration="3"] { grid-row: span 3; }
         .class-box[data-duration="4"] { grid-row: span 4; }
         .class-box[data-duration="5"] { grid-row: span 5; }
         .class-box[data-duration="6"] { grid-row: span 6; }
         .class-box[data-duration="7"] { grid-row: span 7; }
         .class-box[data-duration="8"] { grid-row: span 8; }

        
        /************ MOBILE VIEW ADJUSTMENTS **********************/
        /*============ TIME TABLE (CONVERT INTO CARD) : MOBILE VIEW =============*/
         @media (max-width: 768px) {
            .timetable { display: none; }

            .day-scroll {
                display: flex;
                overflow-x: auto;
                gap: 10px;
                padding: 10px 5px;
                scroll-behavior: smooth;
                -webkit-overflow-scrolling: touch;
                background-color: #f7fff7ff;
                border-radius: 10px;
                margin-bottom: 1rem;
            }

            .day-scroll button {
                flex: 0 0 auto;
                padding: 8px 14px;
                border: none;
                border-radius: 20px;
                background-color: #e7e5d1ff;
                color: #333;
                font-weight: 600;
                cursor: pointer;
                transition: background 0.2s ease;
                white-space: nowrap;
            }

            .day-scroll button.active {
                background-color: #60592cff;
                color: white;
            }

            .mobile-timetable-container {
                display: block !important;
            }

            .timetable-card-view {
                display: block;
            }

            .class-card {
                display: none;
                background-color: #ffffff;
                border: 1px solid #d6e9c6;
                border-radius: 10px;
                padding: 1rem;
                margin-bottom: 10px;
                box-shadow: 0 2px 6px rgba(0,0,0,0.05);
                transition: transform 0.2s ease, box-shadow 0.2s ease;
            }

            .class-card.active {
                display: block;
            }

            .class-card.no-class {
                text-align: center;
                background-color: #fafafa;
                color: #888;
                border: 1px dashed #ccc;
            }

            .class-card h5 {
                margin: 0 0 0.5rem 0;
                font-size: 1rem;
                color: #1a571c;
                font-weight: 600;
            }

            .class-card h6 {
                margin: 0.25rem 0;
                font-size: 0.95rem;
                color: #333;
            }

            .class-card p {
                margin: 0.25rem 0;
                font-size: 0.85rem;
                color: #555;
            }

            .class-card small {
                color: #888;
                font-size: 0.75rem;
            }
         }

         /* Desktop (large screens) show only the grid */
         @media (min-width: 993px) {
            .mobile-timetable-container {
                display: none !important;
            }
        }
    </style>
</head>
<body>
<div class="container-fluid p-3">
    <!-- HEADER CONTAINER -->
    <div id="formContainer" class="p-1 border bg-white rounded mb-4">
        <div class="date-container d-flex justify-content-between align-items-center p-3 shadow-sm rounded">
            <!-- Left Side -->
            <div class="date-left">
                <h2 class="h5 d-flex align-items-center mb-1">
                    <i class="bi bi-calendar3 me-2"></i>Weekly Class Schedule
                </h2>
                <p id="todayDate" class="mb-2 text-muted"></p>
                <?php if ($student['section_id']): ?>
                <div class="section-info">
                    <strong><?= htmlspecialchars($student['program_code']) ?> - <?= htmlspecialchars($student['section_code']) ?></strong>
                    <span class="text-muted ms-2">Year <?= htmlspecialchars($student['year_level']) ?></span>
                </div>
                <?php else: ?>
                <div class="section-info bg-warning">
                    <small>⚠️ No section assigned. Please contact the administrator.</small>
                </div>
                <?php endif; ?>
            </div>
            <!-- EXPORT BUTTON -->
             <div>
                 <div class="date-right text-end">
                     <div class="current-time mb-2" id="currentTime"></div>
                 </div>
                 <div class="export-btn">
                     <button type="button" onclick="exportToPDF()">
                        <i class="bi bi-file-earmark-pdf me-2"></i> Export to PDF
                     </button>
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
            <div class="time-slot"><?= date("g:i A", strtotime($time)) ?></div>
            <?php foreach ($days as $day): ?>
                <?php
                // Skip if this slot is already occupied by a multi-slot class
                if (isset($occupied[$day][$time])) continue;

                if (isset($classMap[$day][$time])):
                    $cls = $classMap[$day][$time];
                    
                    // Mark subsequent slots as occupied
                    $timeIndex = array_search($time, $timeSlots);
                    for ($i = 1; $i < $cls['duration']; $i++) {
                        if (isset($timeSlots[$timeIndex + $i])) {
                            $occupied[$day][$timeSlots[$timeIndex + $i]] = true;
                        }
                    }
                ?>
                    <div class="class-box" data-duration="<?= $cls['duration'] ?>" 
                         title="<?= htmlspecialchars($cls['subject_title']) ?>">
                        <strong><?= htmlspecialchars($cls['subject_code']) ?></strong><br>
                        <small><?= htmlspecialchars($cls['professor']) ?></small><br>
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
                            <h5><?= date("g:i A", strtotime($class['start_time'])) ?> - 
                                <?= date("g:i A", strtotime($class['time_end'])) ?>
                            </h5>
                            <h6><?= htmlspecialchars($class['subject_code']) ?></h6>
                            <p class="text-muted mb-1"><?= htmlspecialchars($class['subject_title']) ?></p>
                            <p><strong>Professor:</strong> <?= htmlspecialchars($class['professor']) ?></p>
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

<script>
    // Pass PHP data to JavaScript
    const classes = <?= json_encode($classes) ?>;
    const timeSlots = <?= json_encode($timeSlots) ?>;
    const days = <?= json_encode($days) ?>;
    const studentInfo = {
        programCode: <?= json_encode($student['program_code']) ?>,
        sectionCode: <?= json_encode($student['section_code']) ?>,
        yearLevel: <?= json_encode($student['year_level']) ?>
    };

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
                if (card.dataset.day === day) {
                    card.classList.add('active');
                } else {
                    card.classList.remove('active');
                }
            });
        }

        dayButtons.forEach(btn => {
            btn.addEventListener('click', () => {
                dayButtons.forEach(b => b.classList.remove('active'));
                btn.classList.add('active');
                showDay(btn.dataset.day);
            });
        });

        // Show first day by default
        if (dayButtons.length > 0) showDay(dayButtons[0].dataset.day);
    });

    /*===================== EXPORT TO PDF ==============================*/ 
    function exportToPDF() {
        const { jsPDF } = window.jspdf;
        const doc = new jsPDF('p', 'mm', 'a4');

        // Header
        doc.setFont('helvetica', 'bold');
        doc.setFontSize(12);
        doc.text('BULACAN POLYTECHNIC COLLEGE', 105, 10, { align: 'center' });
        doc.setFontSize(9);
        doc.text('POWERED BY SCHEDSYNC', 105, 16, { align: 'center' });

        // Section Info
        doc.autoTable({
            startY: 18,
            theme: 'grid',
            styles: { fontSize: 8, halign: 'center' },
            body: [[
                'SECTION',
                `${studentInfo.programCode} - ${studentInfo.sectionCode} (Year ${studentInfo.yearLevel})`
            ]],
            columnStyles: { 0: { cellWidth: 35 }, 1: { cellWidth: 160 } }
        });

        // Build grid with proper ordering
        const grid = {};
        classes.forEach(c => {
            grid[`${c.day}-${c.start_time}`] = c;
        });

        const body = [];
        const skip = {};

        // Iterate through time slots in order
        timeSlots.forEach(time => {
            const row = [{ content: formatTime(time), styles: { fontStyle: 'bold' } }];
            
            days.forEach(day => {
                const key = `${day}-${time}`;
                
                // Skip if already occupied by a multi-row span
                if (skip[key]) {
                    row.push('');
                    return;
                }
                
                // Check if there's a class at this time/day
                if (grid[key]) {
                    const c = grid[key];
                    const startIndex = timeSlots.indexOf(c.start_time);
                    
                    // Mark subsequent slots as occupied
                    for (let i = 1; i < c.duration; i++) {
                        if (timeSlots[startIndex + i]) {
                            skip[`${day}-${timeSlots[startIndex + i]}`] = true;
                        }
                    }
                    
                    // Generate random pastel color for this class
                    const randomColor = getRandomPastelColor();
                    
                    // Format time range
                    const timeRange = `${formatTime(c.start_time)} - ${formatTime(c.time_end)}`;
                    
                    row.push({
                        content: `${c.subject_code}\n${timeRange}\n${c.professor}\n${c.room}`,
                        rowSpan: c.duration,
                        styles: { 
                            fontSize: 6.5, 
                            halign: 'center', 
                            valign: 'middle',
                            fillColor: randomColor
                        }
                    });
                } else {
                    row.push('');
                }
            });
            
            body.push(row);
        });

        // Generate table
        doc.autoTable({
            startY: doc.lastAutoTable.finalY + 2,
            head: [['TIME', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat']],
            body: body,
            theme: 'grid',
            styles: { fontSize: 7, cellPadding: 1 },
            columnStyles: {
                0: { cellWidth: 18 },
                1: { cellWidth: 29 },
                2: { cellWidth: 29 },
                3: { cellWidth: 29 },
                4: { cellWidth: 29 },
                5: { cellWidth: 29 },
                6: { cellWidth: 29 }
            },
            margin: { left: 7, right: 7 }
        });

        // Footer
        doc.setFontSize(6);
        doc.text('Generated by SchedSync', 105, 292, { align: 'center' });
        
        doc.save('My_Schedule.pdf');
    }

    function formatTime(time) {
        const [h, m] = time.split(':').map(Number);
        const period = h >= 12 ? 'PM' : 'AM';
        const hour = h % 12 || 12;
        return `${hour}:${m.toString().padStart(2, '0')} ${period}`;
    }

    // Generate random pastel colors for PDF blocks
    function getRandomPastelColor() {
        const hue = Math.floor(Math.random() * 360);
        const saturation = 40 + Math.floor(Math.random() * 30); // 40-70%
        const lightness = 75 + Math.floor(Math.random() * 15); // 75-90%
        
        // Convert HSL to RGB
        const h = hue / 360;
        const s = saturation / 100;
        const l = lightness / 100;
        
        let r, g, b;
        if (s === 0) {
            r = g = b = l;
        } else {
            const hue2rgb = (p, q, t) => {
                if (t < 0) t += 1;
                if (t > 1) t -= 1;
                if (t < 1/6) return p + (q - p) * 6 * t;
                if (t < 1/2) return q;
                if (t < 2/3) return p + (q - p) * (2/3 - t) * 6;
                return p;
            };
            const q = l < 0.5 ? l * (1 + s) : l + s - l * s;
            const p = 2 * l - q;
            r = hue2rgb(p, q, h + 1/3);
            g = hue2rgb(p, q, h);
            b = hue2rgb(p, q, h - 1/3);
        }
        
        return [
            Math.round(r * 255),
            Math.round(g * 255),
            Math.round(b * 255)
        ];
    }

    /*============================================================================*/ 
</script>
</body>
</html>