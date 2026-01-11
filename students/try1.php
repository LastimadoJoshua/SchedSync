<?php
session_start();if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php"); 
    exit(); 
}
include '../db_connect.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Admin Dashboard</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body>

  <!-- Full-width header -->
  <?php include '../menu-header-sidebar/header.php'; ?> 

  <div class="d-flex">
      <!-- Sidebar -->
      <?php include '../menu-header-sidebar/adminsidebar1.php'; ?> 

      <!-- Main content -->
      <div class="flex-grow-1 p-4">
        <?php
    // ===================== TIMETABLE CONFIG ===================== //
    // Days of the week (now includes Saturday)
    $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

    // Time slots (7 AM to 9 PM)
    $timeSlots = [];
    for ($hour = 7; $hour <= 21; $hour++) {
        $timeSlots[] = sprintf("%02d:00", $hour);
    }

    // Classes array (sample data)
    $classes = [
        ['day' => 'Monday', 'start_time' => '08:00', 'duration' => 2, 'subject_code' => 'COMP101', 'professor' => 'Dr. Smith', 'room' => 'Room 201'],
        ['day' => 'Monday', 'start_time' => '10:00', 'duration' => 1, 'subject_code' => 'CS102', 'professor' => 'Prof. Johnson', 'room' => 'Room 202'],
        ['day' => 'Tuesday', 'start_time' => '09:00', 'duration' => 1, 'subject_code' => 'PHY101', 'professor' => 'Dr. Brown', 'room' => 'Room 301'],
        ['day' => 'Thursday', 'start_time' => '08:00', 'duration' => 1, 'subject_code' => 'MATH102', 'professor' => 'Prof. Lee', 'room' => 'Room 105'],
        ['day' => 'Saturday', 'start_time' => '10:00', 'duration' => 2, 'subject_code' => 'ENG201', 'professor' => 'Dr. White', 'room' => 'Room 303'],
    ];

    // Map for quick lookup
    $classMap = [];
    foreach ($classes as $class) {
        $classMap[$class['day']][$class['start_time']] = $class;
    }

    // Track occupied slots for multi-hour classes
    $occupied = [];
?>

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
        overflow-x: auto; /* Prevent wrapping, allow scroll if needed */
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
    /* ================== TIMETABLE GRID ================== */
     .timetable {
        display: grid;
        grid-template-columns: 80px repeat(6, 1fr); /* now 6 days */
        border: 1px solid #bccdbeff;
        background: #fff;
     }

     .timetable div {
        border: 1px solid #bccdbeff;
        padding: 5px;
        box-sizing: border-box;
        text-align: center;
     }

     .time-slot {  background-color: #f7fff7ff;
        font-weight: bold; display: flex;
        justify-content: center; 
        text-align: center;
     }
     .timecontainer p {
        margin: 0; /* remove default top/bottom margin from <p> */
     }

     .timecontainer {
        padding: 0; /* or set equal padding */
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
        /* background-color: #d1e7dd; */
        /* background-color: #e7e5d1ff; */
        background-color: #deead2ff;
        margin: 2px;
        padding: 5px;
        border-radius: 5px;
        font-size: 0.9em;

        /* Center text horizontally and vertically */
        display: flex;
        flex-direction: column;
        justify-content: center; 
        align-items: center;     
        text-align: center;     
     }

     /* Multi-row spanning */
     .class-box[data-duration="2"] { grid-row: span 2; }
     .class-box[data-duration="3"] { grid-row: span 3; }


    
    
    
    
    /************ MOBILE VIEW ADJUSTMENTS **********************/
    /*============ TIME TABLE (CONVERT INTO CARD) : MOBILE VIEW =============*/
     /* Show scrollable card view on mobile + tablet, show grid only on desktop */
     @media (max-width: 768px) {
        .timetable { display: none; } /* Hide the full table */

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

<div class="">
    <!-- HEADER CONTAINER -->
    <div id="formContainer" class="p-1 border bg-white rounded mb-4">
        <div class="date-container d-flex justify-content-between align-items-center p-3 shadow-sm rounded">
            <!-- Left Side -->
            <div class="date-left">
                <h2 class="h5 d-flex align-items-center mb-1">
                    <i class="bi bi-calendar3 me-2"></i>Weekly Class Scheduled
                </h2>
                <p id="todayDate" class="mb-2 text-muted">Tuesday, Nov 4, 2025</p>
            </div>
            <!-- EXPORT BUTTON -->
             <div>
                 <div class="date-right text-end">
                     <div class="current-time mb-2" id="currentTime">9:06 A.M</div>
                 </div>
                 <div class="export-btn">
                     <button type="button"><i class="bi bi-file-earmark-pdf mr-3"></i> Export to PDF</button>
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
            <div class="time-slot"><?= $time ?>
            </div>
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
                    <div class="class-box" data-duration="<?= $cls['duration'] ?>">
                        <?= $cls['subject_code'] ?><br>
                        <?= $cls['professor'] ?><br>
                        <?= $cls['room'] ?>
                    </div>
                <?php else: ?>
                    <div>
                    </div>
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
                                <div>
                                    <h5><?= $class['start_time'] ?> -
                                        <?= sprintf("%02d:00", (int)explode(':', $class['start_time'])[0] + $class['duration']) ?>
                                    </h5>
                                    </div>
                                    <h6><?= $class['subject_code'] ?></h6>
                                    <p><strong>Professor:</strong> <?= $class['professor'] ?></p>
                                    <p><strong>Room:</strong> <?= $class['room'] ?></p>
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
    /*=====================TIME TABLE MOBILE VIEW==============================*/ 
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

    /*============================================================================*/ 
</script>
