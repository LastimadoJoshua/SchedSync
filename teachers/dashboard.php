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

     /* ================== SUMMARY CARDS ================ */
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
        overflow-x: auto; /* Prevent wrapping, allow scroll if needed */
        white-space: nowrap;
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
    /*================ SUMMARY CARDS: MOBILE VIEW=================*/
     @media (max-width: 820px) {
         .summary-cards .card-body {
            gap: 8px;
            padding: 1rem;
        }
    
        .summary-cards .card-body i {
            font-size: 1.2rem;
        }

        .summary-cards .card-body .text-container h5 {
            font-size: 0.8rem;
            text-wrap:nowrap;
        }

        .summary-cards .card-body .text-container p {
            font-size: 0.7rem;
        }

        .summary-cards .col-6 {
            padding: 0.4rem;
        }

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

<div class="">
    <!-- SUMMARY CARDS -->
    <div class="row g-4 mb-4 summary-cards">
        <div class="col-6 col-md-3">
            <a href="../pages/programs.php" class="text-decoration-none">
                <div class="card text-start shadow-sm h-100">
                    <div class="card-body d-flex align-items-center">
                        <i class="bi bi-clipboard"></i>
                        <div class="text-container ms-3">
                            <h5 class="card-title mb-1 ">Section</h5>
                            <p class="card-text mb-0">Handle</p>
                        </div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-6 col-md-3">
            <a href="../pages/subjects.php" class="text-decoration-none">
                <div class="card text-start shadow-sm h-100">
                    <div class="card-body d-flex align-items-center">
                        <i class="bi bi-book"></i>
                        <div class="text-container ms-3">
                            <h5 class="card-title mb-1">Subjects</h5>
                            <p class="card-text mb-0">Handle</p>
                        </div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-6 col-md-3">
            <a href="../pages/rooms.php" class="text-decoration-none">
                <div class="card text-start shadow-sm h-100">
                    <div class="card-body d-flex align-items-center">
                        <i class="bi bi-door-open"></i>
                        <div class="text-container ms-3">
                            <h5 class="card-title mb-1">Rooms</h5>
                            <p class="card-text mb-0">Available</p>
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
                        <h5 class="card-title mb-1">Rooms</h5>
                        <p class="card-text mb-0">In Use</p>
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
