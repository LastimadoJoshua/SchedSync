<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php"); 
    exit(); 
}
include '../db_connect.php';

// Fetch Programs
$stmt = $conn->query("SELECT program_id, program_code, program_name FROM program WHERE archived = 0 ORDER BY program_name");
$programs = $stmt->fetch_all(MYSQLI_ASSOC);

// Initialize variables
$selectedSection = null;
$schedules = [];

// Check if section is selected
if (isset($_GET['section_id']) && !empty($_GET['section_id'])) {
    $section_id = $_GET['section_id'];
    
    // Fetch section details
    $stmt = $conn->prepare("
        SELECT s.*, p.program_code, p.program_name 
        FROM section s
        JOIN program p ON s.program_id = p.program_id
        WHERE s.section_id = ?
    ");
    $stmt->bind_param("i", $section_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $selectedSection = $result->fetch_assoc();
    
    // Fetch schedules for the section
    if ($selectedSection) {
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
                TIMESTAMPDIFF(MINUTE, s.time_start, s.time_end) / 60 as duration_hours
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
        $stmt->bind_param("i", $section_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $schedules = $result->fetch_all(MYSQLI_ASSOC);
    }
}

// Process schedules for display
$days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
$timeSlots = [];
for ($hour = 7; $hour <= 21; $hour++) {
    $timeSlots[] = sprintf("%02d:00", $hour);
    if ($hour < 21) {
        $timeSlots[] = sprintf("%02d:30", $hour);
    }
}

// Create class map for grid display (supporting 30-min slots)
$classMap = [];
$occupied = [];
foreach ($schedules as $schedule) {
    $day = $schedule['day_of_week'];
    $startTime = $schedule['start_time_formatted'];
    
    // Calculate duration in 30-min slots
    $startMinutes = timeToMinutes($startTime);
    $endMinutes = timeToMinutes($schedule['end_time_formatted']);
    $durationMinutes = $endMinutes - $startMinutes;
    $duration = ceil($durationMinutes / 30); // Number of 30-min slots
    
    $classMap[$day][$startTime] = [
        'subject_code' => $schedule['subject_code'],
        'subject_title' => $schedule['subject_title'],
        'instructor' => $schedule['instructor_name'],
        'room' => $schedule['room_code'],
        'duration' => $duration
    ];
    
    // Mark occupied slots (30-min increments)
    for ($i = 1; $i < $duration; $i++) {
        $nextMinutes = $startMinutes + ($i * 30);
        $nextHour = floor($nextMinutes / 60);
        $nextMin = $nextMinutes % 60;
        $nextTime = sprintf("%02d:%02d", $nextHour, $nextMin);
        $occupied[$day][$nextTime] = true;
    }
}

// Helper function to convert time to minutes
function timeToMinutes($time) {
    list($hours, $minutes) = explode(':', $time);
    return (int)$hours * 60 + (int)$minutes;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Schedule Overview</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
  <style>
    :root {
      --primary-green: #09573dff;
      --dark-green: #059669;
      --light-bg: #f9fafb;
    }

    body {
      font-family: 'Courier New', monospace;
      background-color: var(--light-bg);
    }

    .date-container {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 1rem;
      background: #fff;
      border-radius: 0.5rem;
      flex-wrap: wrap;
      position: relative;
      margin-bottom: 30px;
    }
    
    .date-container::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      right: 0;
      height: 3px;
      background: linear-gradient(90deg, var(--primary-green), var(--dark-green), #f97c7cff);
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
      margin-bottom: 0;
    }

    .section-info {
      background-color: #e7f3ff;
      padding: 0.75rem 1rem;
      border-radius: 5px;
      margin-top: 0.5rem;
    }

    .controls-section {
      display: flex;
      justify-content: space-between;
      align-items: center;
      flex-wrap: wrap;
      gap: 15px;
      margin-bottom: 20px;
    }

    .btn-manage {
      background-color: #5cb85c;
      color: white;
      border: none;
      padding: 10px 20px;
      border-radius: 5px;
      font-weight: bold;
      cursor: pointer;
      transition: all 0.3s;
      text-decoration: none;
      display: inline-block;
    }

    .btn-manage:hover {
      background-color: #4cae4c;
      transform: translateY(-2px);
      box-shadow: 0 4px 8px rgba(0,0,0,0.2);
      color: white;
    }

    .btn-export {
      background-color: #d9534f;
      color: white;
      border: none;
      padding: 8px 16px;
      border-radius: 5px;
      cursor: pointer;
      transition: all 0.3s;
    }

    .btn-export:hover {
      background-color: #c9302c;
    }

    .timetable-container {
      background: white;
      border-radius: 10px;
      overflow: hidden;
      box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }

    .timetable {
      display: grid;
      grid-template-columns: 80px repeat(6, 1fr);
      border: 1px solid #bccdbeff;
      background: #fff;
    }

    .timetable div {
      border: 1px solid #bccdbeff;
      padding: 6px;
      box-sizing: border-box;
      text-align: center;
      min-height: 35px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 0.8em;
    }

    .time-slot {
      background-color: #f7fff7ff;
      font-weight: bold;
      font-size: 0.75em;
    }

    .timecontainer {
      background-color: #60592cff;
      color: white;
      font-weight: bold;
      grid-column: 1 / 2;
      grid-row: 1;
    }

    .day-header {
      background-color: #60592cff;
      color: white;
      font-weight: bold;
    }

    .class-box {
      background-color: #deead2ff;
      margin: 2px;
      padding: 6px;
      border-radius: 5px;
      font-size: 0.75em;
      display: flex;
      flex-direction: column;
      justify-content: center;
      cursor: pointer;
      transition: all 0.2s;
    }

    .class-box:hover {
      background-color: #c8ddb8ff;
      transform: scale(1.02);
      box-shadow: 0 2px 8px rgba(0,0,0,0.15);
    }

    .class-box strong {
      font-size: 1em;
      margin-bottom: 2px;
    }

    .class-box small {
      display: block;
      margin: 1px 0;
      font-size: 0.9em;
    }

    .class-box[data-duration="2"] { grid-row: span 2; }
    .class-box[data-duration="3"] { grid-row: span 3; }
    .class-box[data-duration="4"] { grid-row: span 4; }
    .class-box[data-duration="5"] { grid-row: span 5; }
    .class-box[data-duration="6"] { grid-row: span 6; }

    .empty-state {
      text-align: center;
      padding: 3rem;
      color: #6c757d;
    }

    .empty-state i {
      font-size: 3rem;
      margin-bottom: 1rem;
      opacity: 0.5;
    }

    @media print {
      .controls-section, .btn-manage, .btn-export {
        display: none !important;
      }
    }
  </style>
</head>
<body>

  <?php include '../menu-header-sidebar/header.php'; ?> 

  <div class="d-flex">
      <?php include '../menu-header-sidebar/adminsidebar1.php'; ?> 

      <div class="flex-grow-1 p-4">
        
        <div class="p-1 border bg-white rounded mb-4">
          <div class="date-container d-flex justify-content-between align-items-center p-3 shadow-sm rounded">
            <div class="date-left">
              <h2 class="h5 d-flex align-items-center mb-1">
                <i class="bi bi-calendar-week me-2"></i>Schedule Management
              </h2>
              <p class="mb-0 text-muted">View and manage class schedules</p>
              
              <?php if ($selectedSection): ?>
              <div class="section-info">
                <strong><?= htmlspecialchars($selectedSection['program_code']) ?> - <?= htmlspecialchars($selectedSection['section_code']) ?></strong>
                <span class="text-muted ms-2">Year <?= $selectedSection['year_level'] ?></span>
              </div>
              <?php endif; ?>
            </div>
            <div class="date-right text-end">
              <span class="badge bg-success px-3 py-2">
                <i class="bi bi-check-circle me-1"></i> System Active
              </span>
              <div class="mt-2">
                <small class="text-muted" id="currentDateTime"></small>
              </div>
            </div>             
          </div>
        </div>

        <div class="controls-section mb-3">
          <form method="GET" class="d-flex gap-2 flex-wrap" id="scheduleForm">
            <select class="form-select" id="programSelect" name="program_id" style="width: auto;" required>
              <option value="">Choose Program ▼</option>
              <?php foreach($programs as $program): ?>
                <option value="<?= $program['program_id'] ?>" 
                        <?= (isset($_GET['program_id']) && $_GET['program_id'] == $program['program_id']) ? 'selected' : '' ?>>
                  <?= htmlspecialchars($program['program_code'] . ' - ' . $program['program_name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
            
            <select class="form-select" id="yearLevelSelect" name="year_level" style="width: auto;" required>
              <option value="">Choose Year Level ▼</option>
            </select>
            
            <select class="form-select" id="sectionSelect" name="section_id" style="width: auto;" required>
              <option value="">Choose Section ▼</option>
            </select>
            
            <button type="submit" class="btn btn-primary">
              <i class="bi bi-eye"></i> View Schedule
            </button>
            
            <?php if ($selectedSection && !empty($schedules)): ?>
            <button type="button" class="btn-export" onclick="window.print()">
              <i class="bi bi-file-earmark-pdf"></i> Export to PDF
            </button>
            <?php endif; ?>
          </form>
          
          <a href="schedule_manage.php" class="btn-manage">+ Manage Schedule</a>
        </div>

        <?php if ($selectedSection): ?>
          <?php if (!empty($schedules)): ?>
          <div class="timetable-container">
            <div class="timetable">
              <!-- Header corner -->
              <div class="timecontainer">Time</div>
              
              <!-- Day headers -->
              <?php foreach ($days as $day): ?>
              <div class="day-header"><?= $day ?></div>
              <?php endforeach; ?>
              
              <!-- Time slots and classes -->
              <?php foreach ($timeSlots as $time): ?>
                <div class="time-slot">
                  <?php
                  list($h, $m) = explode(':', $time);
                  echo date("g:i A", strtotime($time));
                  ?>
                </div>
                
                <?php foreach ($days as $day): ?>
                  <?php if (isset($occupied[$day][$time])): ?>
                    <!-- Skip occupied slot -->
                  <?php elseif (isset($classMap[$day][$time])): ?>
                    <?php $class = $classMap[$day][$time]; ?>
                    <div class="class-box" 
                         data-duration="<?= $class['duration'] ?>"
                         title="<?= htmlspecialchars($class['subject_title']) ?>">
                      <strong><?= htmlspecialchars($class['subject_code']) ?></strong>
                      <small><?= htmlspecialchars($class['instructor']) ?></small>
                      <small><?= htmlspecialchars($class['room']) ?></small>
                    </div>
                  <?php else: ?>
                    <div></div>
                  <?php endif; ?>
                <?php endforeach; ?>
              <?php endforeach; ?>
            </div>
          </div>
          <?php else: ?>
          <div class="empty-state">
            <i class="bi bi-calendar-x"></i>
            <h4>No Schedules Found</h4>
            <p>This section doesn't have any schedules yet.</p>
            <a href="schedule_manage.php" class="btn btn-primary mt-3">
              <i class="bi bi-plus-circle"></i> Create Schedule
            </a>
          </div>
          <?php endif; ?>
        <?php else: ?>
          <div class="empty-state">
            <i class="bi bi-calendar-week"></i>
            <h4>Select a Section</h4>
            <p>Please select a program, year level, and section to view the schedule.</p>
          </div>
        <?php endif; ?>

      </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    // Update date/time
    function updateDateTime() {
      const now = new Date();
      const options = { weekday: 'short', year: 'numeric', month: 'short', day: 'numeric', 
                       hour: '2-digit', minute: '2-digit' };
      document.getElementById('currentDateTime').textContent = now.toLocaleDateString('en-US', options);
    }
    updateDateTime();
    setInterval(updateDateTime, 60000);

    // Elements
    const programSelect = document.getElementById('programSelect');
    const yearLevelSelect = document.getElementById('yearLevelSelect');
    const sectionSelect = document.getElementById('sectionSelect');

    // Load year levels when program changes
    programSelect.addEventListener('change', function() {
      loadYearLevels();
      // Clear sections when program changes
      sectionSelect.innerHTML = '<option value="">Choose Section ▼</option>';
    });

    // Load sections when year level changes
    yearLevelSelect.addEventListener('change', function() {
      loadSections();
    });

    // Load year levels based on program
    async function loadYearLevels() {
      const programId = programSelect.value;
      
      yearLevelSelect.innerHTML = '<option value="">Choose Year Level ▼</option>';
      sectionSelect.innerHTML = '<option value="">Choose Section ▼</option>';
      
      if (!programId) return;
      
      try {
        const response = await fetch(`get_year_levels.php?program_id=${programId}`);
        const yearLevels = await response.json();
        
        yearLevels.forEach(yearLevel => {
          const option = document.createElement('option');
          option.value = yearLevel;
          option.textContent = getYearLevelLabel(yearLevel);
          
          // Keep selected year level if reloading
          <?php if (isset($_GET['year_level'])): ?>
          if (yearLevel == <?= $_GET['year_level'] ?>) {
            option.selected = true;
          }
          <?php endif; ?>
          
          yearLevelSelect.appendChild(option);
        });
        
        // If we have a selected year level from URL, load sections
        <?php if (isset($_GET['year_level'])): ?>
        if (yearLevelSelect.value) {
          loadSections();
        }
        <?php endif; ?>
        
      } catch (error) {
        console.error('Error loading year levels:', error);
      }
    }

    // Load sections based on program and year level
    async function loadSections() {
      const programId = programSelect.value;
      const yearLevel = yearLevelSelect.value;
      
      sectionSelect.innerHTML = '<option value="">Choose Section ▼</option>';
      
      if (!programId || !yearLevel) return;
      
      try {
        const response = await fetch(`get_sections.php?program_id=${programId}&year_level=${yearLevel}`);
        const sections = await response.json();
        
        sections.forEach(section => {
          const option = document.createElement('option');
          option.value = section.section_id;
          option.textContent = section.section_code;
          
          // Keep selected section if reloading
          <?php if (isset($_GET['section_id'])): ?>
          if (section.section_id == <?= $_GET['section_id'] ?>) {
            option.selected = true;
          }
          <?php endif; ?>
          
          sectionSelect.appendChild(option);
        });
      } catch (error) {
        console.error('Error loading sections:', error);
      }
    }

    function getYearLevelLabel(yearLevel) {
      const labels = {
        '1': '1st Year',
        '2': '2nd Year',
        '3': '3rd Year',
        '4': '4th Year',
        '5': '5th Year'
      };
      return labels[yearLevel] || `${yearLevel} Year`;
    }

    // Load year levels on page load if program is selected
    if (programSelect.value) {
      loadYearLevels();
    }
  </script>
</body>
</html>