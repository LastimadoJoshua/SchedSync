<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php"); 
    exit(); 
}
include '../db_connect.php';

// Fetch Programs
$programs_query = "SELECT program_id, program_code, program_name FROM program WHERE archived = 0 ORDER BY program_name";
$programs_result = mysqli_query($conn, $programs_query);

// Generate time slots (7:00 AM to 9:00 PM)
$time_slots = [];
for ($hour = 7; $hour <= 21; $hour++) {
    $time_24 = sprintf("%02d:00", $hour);
    $time_12 = date("g:00 A", strtotime($time_24));
    $time_slots[] = ['value' => $time_24, 'label' => $time_12];
}

// Days of the week
$days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

// Semesters
$semesters = [
    ['value' => '1', 'label' => '1st Semester'],
    ['value' => '2', 'label' => '2nd Semester']
];

// Year Levels
$year_levels = [
    ['value' => '1', 'label' => '1st Year'],
    ['value' => '2', 'label' => '2nd Year'],
    ['value' => '3', 'label' => '3rd Year'],
    ['value' => '4', 'label' => '4th Year']
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Admin Dashboard - Schedule Management</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
  <style>
    :root {
      --primary-green: #09573dff;
      --dark-green: #059669;
      --light-bg: #f9fafb;
      --highlight-day: #fff3cd;
      --highlight-time: #d1ecf1;
      --selected-cell: #007bff;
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

    .date-left h2 {
      display: flex;
      align-items: center;
      gap: 0.5rem;
    }

    .date-right .badge {
      font-size: 0.875rem;
    }

    .controls-section {
      display: flex;
      justify-content: space-between;
      align-items: center;
      flex-wrap: wrap;
      gap: 15px;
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
    }

    .btn-manage:hover {
      background-color: #4cae4c;
      transform: translateY(-2px);
      box-shadow: 0 4px 8px rgba(0,0,0,0.2);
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

    .schedule-table {
      background: white;
      border-radius: 10px;
      overflow: hidden;
      box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }

    .schedule-table table {
      margin: 0;
    }

    .schedule-table th {
      background-color: #f8f9fa;
      border: 1px solid #dee2e6;
      padding: 12px;
      text-align: center;
      font-weight: bold;
      white-space: nowrap;
    }

    .schedule-table th.highlight-day {
      background-color: var(--highlight-day);
      font-weight: bold;
    }

    .schedule-table td {
      border: 1px solid #dee2e6;
      padding: 8px;
      text-align: center;
      vertical-align: middle;
      height: 60px;
      cursor: pointer;
      transition: background-color 0.2s;
    }

    .schedule-table td:first-child {
      font-weight: bold;
      background-color: #f8f9fa;
      cursor: default;
    }

    .schedule-table td:not(:first-child):hover {
      background-color: #e9ecef;
    }

    .schedule-table td.highlight-day {
      background-color: var(--highlight-day) !important;
    }

    .schedule-table td.highlight-time {
      background-color: var(--highlight-time) !important;
    }

    .schedule-table td.selected-cell {
      background-color: var(--selected-cell) !important;
      color: white;
      font-weight: bold;
    }

    .schedule-grid td.highlight-day {
      background-color: var(--highlight-day) !important;
    }

    .schedule-grid td.highlight-time {
      background-color: var(--highlight-time) !important;
    }

    .schedule-grid td.selected-cell {
      background-color: var(--selected-cell) !important;
      color: white;
      font-weight: bold;
    }

    .schedule-block {
      padding: 8px;
      border-radius: 5px;
      font-size: 11px;
      font-weight: bold;
      height: 100%;
      display: flex;
      flex-direction: column;
      justify-content: center;
      cursor: pointer;
      transition: transform 0.2s;
    }

    .schedule-block:hover {
      transform: scale(1.05);
      box-shadow: 0 2px 8px rgba(0,0,0,0.2);
    }

    .schedule-red {
      background-color: #ffcccb;
      color: #d9534f;
    }

    .schedule-blue {
      background-color: #cce5ff;
      color: #0275d8;
    }

    .schedule-green {
      background-color: #d4edda;
      color: #5cb85c;
    }

    .schedule-yellow {
      background-color: #fff3cd;
      color: #f0ad4e;
    }

    .form-page {
      display: none;
    }

    .form-page.active {
      display: block;
    }

    .form-container {
      background: white;
      padding: 30px;
      border-radius: 10px;
      box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }

    .form-row {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
      gap: 15px;
      margin-bottom: 15px;
    }

    .form-group label {
      font-weight: bold;
      margin-bottom: 5px;
      display: block;
    }

    .form-group select,
    .form-group input {
      width: 100%;
      padding: 8px;
      border: 1px solid #ced4da;
      border-radius: 5px;
      background-color: #f8f9fa;
    }

    .form-group select:disabled,
    .form-group input:disabled {
      background-color: #e9ecef;
      cursor: not-allowed;
    }

    .schedule-grid {
      margin-top: 20px;
      background: white;
      padding: 20px;
      border-radius: 10px;
      box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }

    .schedule-grid table {
      width: 100%;
    }

    .schedule-grid th,
    .schedule-grid td {
      border: 1px solid #dee2e6;
      padding: 10px;
      text-align: center;
    }

    .schedule-grid th {
      background-color: #f8f9fa;
      font-weight: bold;
    }

    .action-buttons {
      display: flex;
      gap: 10px;
      justify-content: flex-end;
      margin-top: 20px;
    }

    .btn-add {
      background-color: #5cb85c;
      color: white;
      border: none;
      padding: 10px 30px;
      border-radius: 5px;
      cursor: pointer;
      font-weight: bold;
    }

    .btn-add:hover {
      background-color: #4cae4c;
      transform: translateY(-2px);
      box-shadow: 0 4px 8px rgba(0,0,0,0.2);
    }

    .btn-add:disabled {
      background-color: #ccc;
      cursor: not-allowed;
      transform: none;
    }

    .btn-clear {
      background-color: white;
      color: #333;
      border: 1px solid #ced4da;
      padding: 10px 30px;
      border-radius: 5px;
      cursor: pointer;
      font-weight: bold;
    }

    .btn-clear:hover {
      background-color: #f8f9fa;
    }

    .btn-save {
      background-color: #0275d8;
      color: white;
      border: none;
      padding: 10px 30px;
      border-radius: 5px;
      cursor: pointer;
      font-weight: bold;
    }

    .btn-save:hover {
      background-color: #025aa5;
      transform: translateY(-2px);
      box-shadow: 0 4px 8px rgba(0,0,0,0.2);
    }

    .btn-back {
      background-color: #6c757d;
      color: white;
      border: none;
      padding: 10px 20px;
      border-radius: 5px;
      cursor: pointer;
      margin-bottom: 20px;
      transition: all 0.3s;
    }

    .btn-back:hover {
      background-color: #5a6268;
      transform: translateY(-2px);
    }

    .overview-page.hidden {
      display: none;
    }

    .form-section-title {
      color: #333;
      font-size: 18px;
      font-weight: bold;
      margin-bottom: 20px;
      padding-bottom: 10px;
      border-bottom: 2px solid #667eea;
    }

    .alert {
      padding: 10px 15px;
      margin-bottom: 15px;
      border-radius: 5px;
    }

    .alert-info {
      background-color: #d1ecf1;
      color: #0c5460;
      border: 1px solid #bee5eb;
    }

    .alert-warning {
      background-color: #fff3cd;
      color: #856404;
      border: 1px solid #ffeaa7;
    }

    .schedule-list {
      max-height: 400px;
      overflow-y: auto;
      margin-top: 20px;
    }

    .schedule-item {
      background: #f8f9fa;
      padding: 10px;
      margin-bottom: 10px;
      border-radius: 5px;
      border-left: 4px solid #5cb85c;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }

    .schedule-item-details {
      flex: 1;
      font-size: 12px;
    }

    .schedule-item-delete {
      background-color: #d9534f;
      color: white;
      border: none;
      padding: 5px 10px;
      border-radius: 3px;
      cursor: pointer;
      font-size: 12px;
    }

    .schedule-item-delete:hover {
      background-color: #c9302c;
    }
  </style>
</head>
<body>

  <?php include '../menu-header-sidebar/header.php'; ?> 

  <div class="d-flex">
      <?php include '../menu-header-sidebar/adminsidebar1.php'; ?> 

      <div class="flex-grow-1 p-4">
        
        <!-- Schedule Overview Page -->
        <div id="overviewPage" class="overview-page">
          <div class="p-1 border bg-white rounded mb-4">
            <div class="date-container d-flex justify-content-between align-items-center p-3 shadow-sm rounded">
              <div class="date-left">
                <h2 class="h5 d-flex align-items-center mb-1">
                  <i class="bi bi-calendar-week me-2"></i>Schedule Management
                </h2>
                <p class="mb-0 text-muted">Manage and organize class schedules</p>
              </div>
              <div class="date-right text-end">
                <span class="badge bg-success px-3 py-2">
                  <i class="bi bi-check-circle me-1"></i> System Active
                </span>
              </div>             
            </div>
          </div>

          <div class="controls-section mb-3">
            <div class="d-flex gap-2 flex-wrap">
              <select class="form-select" id="overviewProgram" style="width: auto;">
                <option value="">Choose Program ▼</option>
                <?php 
                mysqli_data_seek($programs_result, 0);
                while($program = mysqli_fetch_assoc($programs_result)): ?>
                  <option value="<?php echo $program['program_id']; ?>">
                    <?php echo htmlspecialchars($program['program_code'] . ' - ' . $program['program_name']); ?>
                  </option>
                <?php endwhile; ?>
              </select>
              
              <select class="form-select" id="overviewYearLevel" style="width: auto;">
                <option value="">Choose Year Level ▼</option>
                <?php foreach($year_levels as $year): ?>
                  <option value="<?php echo $year['value']; ?>">
                    <?php echo $year['label']; ?>
                  </option>
                <?php endforeach; ?>
              </select>
              
              <select class="form-select" id="overviewSection" style="width: auto;">
                <option value="">Choose Section ▼</option>
              </select>
              
              <button class="btn-export" onclick="exportScheduleToPDF()">↓ Export to PDF</button>
            </div>
            <button class="btn-manage" onclick="showFormPage()">+ Manage Schedule</button>
          </div>

          <div class="schedule-table">
            <table class="table table-bordered mb-0">
              <thead>
                <tr>
                  <th>Time</th>
                  <th>Monday</th>
                  <th>Tuesday</th>
                  <th>Wednesday</th>
                  <th>Thursday</th>
                  <th>Friday</th>
                  <th>Saturday</th>
                </tr>
              </thead>
              <tbody>
                <?php for ($hour = 7; $hour <= 21; $hour++): ?>
                <tr>
                  <td><?php echo date("g:00 A", strtotime("$hour:00")); ?></td>
                  <td></td>
                  <td></td>
                  <td></td>
                  <td></td>
                  <td></td>
                  <td></td>
                </tr>
                <?php endfor; ?>
              </tbody>
            </table>
          </div>
        </div>

        <!-- Form Page -->
        <div id="formPage" class="form-page">
          <button class="btn-back" onclick="showOverviewPage()">← Back to Overview</button>
          
          <div id="curriculumAlert" class="alert alert-info" style="display: none;"></div>
          
          <!-- Top row for Program, Section, Semester, Curriculum -->
          <div class="form-container mb-4" style="width: 100%;">
            <div class="form-row">
              <div class="form-group">
                <label>Program *</label>
                <select id="programSelect" name="program_id" class="form-select" required>
                  <option value="">Select Program</option>
                  <?php 
                  mysqli_data_seek($programs_result, 0);
                  while($program = mysqli_fetch_assoc($programs_result)): ?>
                    <option value="<?php echo $program['program_id']; ?>">
                      <?php echo htmlspecialchars($program['program_code'] . ' - ' . $program['program_name']); ?>
                    </option>
                  <?php endwhile; ?>
                </select>
              </div>
              
              <div class="form-group">
                <label>Year Level *</label>
                <select id="yearLevelSelect" name="year_level" class="form-select" required>
                  <option value="">Select Year Level</option>
                  <?php foreach($year_levels as $year): ?>
                    <option value="<?php echo $year['value']; ?>">
                      <?php echo $year['label']; ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>
              
              <div class="form-group">
                <label>Section *</label>
                <select id="sectionSelect" name="section_id" class="form-select" required>
                  <option value="">Select Section</option>
                </select>
              </div>

              <div class="form-group">
                <label>Semester *</label>
                <select id="semesterSelect" name="semester" class="form-select" required>
                  <option value="">Select Semester</option>
                  <?php foreach($semesters as $semester): ?>
                    <option value="<?php echo $semester['value']; ?>">
                      <?php echo $semester['label']; ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>

            <div class="form-row">
              <div class="form-group">
                <label>Curriculum *</label>
                <select id="curriculumSelect" name="curriculum_id" class="form-select" required>
                  <option value="">Select Curriculum</option>
                </select>
              </div>

              <div class="form-group">
                <label>Specialization</label>
                <select id="specializationSelect" name="specialization_id" class="form-select">
                  <option value="">Select Specialization (Optional)</option>
                </select>
              </div>
            </div>
          </div>

          <div class="d-flex gap-4">
            <!-- Schedule Table (Left) -->
            <div class="schedule-grid flex-grow-1">
              <div class="alert alert-info">
                <strong>Click on a cell</strong> to select start time, then click another cell to select end time. Click instructions below for schedule entry.
              </div>
              <table class="table table-bordered" id="scheduleTable">
                <thead>
                  <tr>
                    <th>Time</th>
                    <th data-day="Monday">Monday</th>
                    <th data-day="Tuesday">Tuesday</th>
                    <th data-day="Wednesday">Wednesday</th>
                    <th data-day="Thursday">Thursday</th>
                    <th data-day="Friday">Friday</th>
                    <th data-day="Saturday">Saturday</th>
                  </tr>
                </thead>
                <tbody id="scheduleGridBody">
                  <?php for ($hour = 7; $hour <= 21; $hour++): 
                    $time_24 = sprintf("%02d:00", $hour);
                  ?>
                  <tr data-time="<?php echo $time_24; ?>">
                    <td><?php echo date("g:00 A", strtotime($time_24)); ?></td>
                    <td data-day="Monday" data-time="<?php echo $time_24; ?>"></td>
                    <td data-day="Tuesday" data-time="<?php echo $time_24; ?>"></td>
                    <td data-day="Wednesday" data-time="<?php echo $time_24; ?>"></td>
                    <td data-day="Thursday" data-time="<?php echo $time_24; ?>"></td>
                    <td data-day="Friday" data-time="<?php echo $time_24; ?>"></td>
                    <td data-day="Saturday" data-time="<?php echo $time_24; ?>"></td>
                  </tr>
                  <?php endfor; ?>
                </tbody>
              </table>
              
              <!-- Schedule List -->
              <div class="schedule-list" id="scheduleList">
                <h5>Added Schedules (0)</h5>
              </div>

              <div class="action-buttons mt-3">
                <button class="btn-save" onclick="saveAllSchedules()">Save All Schedules</button>
              </div>
            </div>

            <!-- Right-side Form -->
            <div class="form-container" style="width: 380px;">
              <h3 class="form-section-title text-center">Add Schedule Entry</h3>

              <div class="form-row">
                <div class="form-group">
                  <label>Day *</label>
                  <select id="daySelect" name="day" class="form-select" required>
                    <option value="">Select Day</option>
                    <?php foreach($days as $day): ?>
                      <option value="<?php echo $day; ?>"><?php echo $day; ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="form-group">
                  <label>Start Time *</label>
                  <input type="text" id="timeStartDisplay" class="form-control" readonly placeholder="Click on table">
                  <input type="hidden" id="timeStartSelect" name="time_start">
                </div>
                <div class="form-group">
                  <label>End Time *</label>
                  <input type="text" id="timeEndDisplay" class="form-control" readonly placeholder="Click on table">
                  <input type="hidden" id="timeEndSelect" name="time_end">
                </div>
              </div>

              <div class="form-row">
                <div class="form-group">
                  <label>Room *</label>
                  <select id="roomSelect" name="room_id" class="form-select" required>
                    <option value="">Select Room</option>
                  </select>
                </div>
                <div class="form-group">
                  <label>Teacher *</label>
                  <select id="instructorSelect" name="instructor_id" class="form-select" required>
                    <option value="">Select Teacher</option>
                  </select>
                </div>
                <div class="form-group">
                  <label>Subject *</label>
                  <select id="subjectSelect" name="subject_id" class="form-select" required>
                    <option value="">Select Subject</option>
                  </select>
                </div>
              </div>

              <div class="action-buttons mt-4 justify-content-between">
                <button class="btn-clear" onclick="clearScheduleForm()">Clear</button>
                <button class="btn-add" id="btnAddSchedule" onclick="addScheduleToList()" disabled>Add to List</button>
              </div>
            </div>
          </div>
        </div>

      </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.31/jspdf.plugin.autotable.min.js"></script>
  <script>
    // Global variables
    let scheduleData = [];
    let selectedTimeStart = null;
    let selectedTimeEnd = null;
    let curriculumLocked = false;

    function showFormPage() {
      document.getElementById('overviewPage').classList.add('hidden');
      document.getElementById('formPage').classList.add('active');
    }

    function showOverviewPage() {
      document.getElementById('formPage').classList.remove('active');
      document.getElementById('overviewPage').classList.remove('hidden');
      resetFormPage();
    }

    function resetFormPage() {
      scheduleData = [];
      selectedTimeStart = null;
      selectedTimeEnd = null;
      curriculumLocked = false;
      clearHighlights();
      updateScheduleList();
      clearScheduleForm();
    }

    // Program change - load year levels, curricula, and specializations
    document.getElementById('programSelect').addEventListener('change', function() {
      const programId = this.value;
      loadFormYearLevels(programId);
      loadSpecializations(programId);
      
      // Reset dependent fields
      document.getElementById('curriculumSelect').innerHTML = '<option value="">Select Curriculum</option>';
      document.getElementById('sectionSelect').innerHTML = '<option value="">Select Section</option>';
    });

    // Year level change - load sections and curricula
    document.getElementById('yearLevelSelect').addEventListener('change', function() {
      const programId = document.getElementById('programSelect').value;
      const yearLevel = this.value;
      
      if (programId && yearLevel) {
        loadFormSections(programId, yearLevel);
        loadCurricula(programId, yearLevel);
      }
    });

    // Section change - check if curriculum is locked
    document.getElementById('sectionSelect').addEventListener('change', function() {
      const sectionId = this.value;
      if (sectionId) {
        checkSectionCurriculum(sectionId);
      }
    });

    // Semester change - reload subjects
    document.getElementById('semesterSelect').addEventListener('change', function() {
      loadSubjects();
    });

    // Curriculum change - reload subjects
    document.getElementById('curriculumSelect').addEventListener('change', function() {
      loadSubjects();
    });

    // Specialization change - reload instructors and subjects
    document.getElementById('specializationSelect').addEventListener('change', function() {
      loadInstructors();
      loadSubjects();
    });

    // Day change - highlight day column
    document.getElementById('daySelect').addEventListener('change', function() {
      highlightDayColumn(this.value);
      loadRooms();
      loadInstructors();
    });

    function loadFormYearLevels(programId) {
      if (!programId) return;
      
      fetch(`get_year_levels.php?program_id=${programId}`)
        .then(response => response.json())
        .then(data => {
          const yearLevelSelect = document.getElementById('yearLevelSelect');
          yearLevelSelect.innerHTML = '<option value="">Select Year Level</option>';
          
          data.forEach(yearLevel => {
            const option = document.createElement('option');
            option.value = yearLevel;
            option.textContent = getYearLevelLabel(yearLevel);
            yearLevelSelect.appendChild(option);
          });
        })
        .catch(error => console.error('Error loading year levels:', error));
    }

    function loadFormSections(programId, yearLevel) {
      if (!programId || !yearLevel) return;
      
      fetch(`get_sections.php?program_id=${programId}&year_level=${yearLevel}`)
        .then(response => response.json())
        .then(data => {
          const sectionSelect = document.getElementById('sectionSelect');
          sectionSelect.innerHTML = '<option value="">Select Section</option>';
          
          data.forEach(section => {
            const option = document.createElement('option');
            option.value = section.section_id;
            option.textContent = section.section_code;
            sectionSelect.appendChild(option);
          });
        })
        .catch(error => console.error('Error loading sections:', error));
    }

    function loadCurricula(programId, yearLevel) {
      if (!programId || !yearLevel) return;
      
      fetch(`get_curricula.php?program_id=${programId}&year_level=${yearLevel}`)
        .then(response => response.json())
        .then(data => {
          const curriculumSelect = document.getElementById('curriculumSelect');
          curriculumSelect.innerHTML = '<option value="">Select Curriculum</option>';
          
          data.forEach(curriculum => {
            const option = document.createElement('option');
            option.value = curriculum.curriculum_id;
            option.textContent = `${curriculum.description || curriculum.curriculum_name} (${curriculum.year_effective})`;
            curriculumSelect.appendChild(option);
          });
        })
        .catch(error => console.error('Error loading curricula:', error));
    }

    function loadSpecializations(programId) {
      if (!programId) return;
      
      fetch(`get_specializations.php?program_id=${programId}`)
        .then(response => response.json())
        .then(data => {
          const specializationSelect = document.getElementById('specializationSelect');
          specializationSelect.innerHTML = '<option value="">Select Specialization (Optional)</option>';
          
          data.forEach(spec => {
            const option = document.createElement('option');
            option.value = spec.specialization_id;
            option.textContent = spec.specialization_name;
            specializationSelect.appendChild(option);
          });
        })
        .catch(error => console.error('Error loading specializations:', error));
    }

    function checkSectionCurriculum(sectionId) {
      if (!sectionId) return;
      
      fetch(`check_section_curriculum.php?section_id=${sectionId}`)
        .then(response => response.json())
        .then(data => {
          const curriculumSelect = document.getElementById('curriculumSelect');
          const semesterSelect = document.getElementById('semesterSelect');
          const alertDiv = document.getElementById('curriculumAlert');
          
          if (data.has_curriculum) {
            // Lock curriculum
            curriculumLocked = true;
            curriculumSelect.value = data.curriculum_id;
            curriculumSelect.disabled = true;
            semesterSelect.value = data.semester;
            semesterSelect.disabled = true;
            
            alertDiv.style.display = 'block';
            alertDiv.className = 'alert alert-warning';
            alertDiv.innerHTML = '<strong>Notice:</strong> Curriculum and semester are locked for this section and cannot be changed.';
            
            // Load subjects automatically
            loadSubjects();
          } else {
            // Unlock curriculum
            curriculumLocked = false;
            curriculumSelect.disabled = false;
            semesterSelect.disabled = false;
            
            alertDiv.style.display = 'block';
            alertDiv.className = 'alert alert-info';
            alertDiv.innerHTML = '<strong>Info:</strong> This is the first schedule for this section. Select curriculum and semester to proceed.';
          }
        })
        .catch(error => console.error('Error checking section curriculum:', error));
    }

    function loadSubjects() {
      const curriculumId = document.getElementById('curriculumSelect').value;
      const semester = document.getElementById('semesterSelect').value;
      const specializationId = document.getElementById('specializationSelect').value || 0;
      
      if (!curriculumId || !semester) {
        document.getElementById('subjectSelect').innerHTML = '<option value="">Select Subject</option>';
        return;
      }
      
      fetch(`get_subjects_by_curriculum.php?curriculum_id=${curriculumId}&semester=${semester}&specialization_id=${specializationId}`)
        .then(response => response.json())
        .then(data => {
          const subjectSelect = document.getElementById('subjectSelect');
          subjectSelect.innerHTML = '<option value="">Select Subject</option>';
          
          data.forEach(subject => {
            const option = document.createElement('option');
            option.value = subject.subject_id;
            option.textContent = `${subject.subject_code} - ${subject.subject_title} (${subject.units} units)`;
            subjectSelect.appendChild(option);
          });
        })
        .catch(error => console.error('Error loading subjects:', error));
    }

    function loadInstructors() {
      const specializationId = document.getElementById('specializationSelect').value;
      const programId = document.getElementById('programSelect').value;
      const day = document.getElementById('daySelect').value;
      const timeStart = document.getElementById('timeStartSelect').value;
      const timeEnd = document.getElementById('timeEndSelect').value;
      
      if (!specializationId || !programId) {
        document.getElementById('instructorSelect').innerHTML = '<option value="">Select Teacher</option>';
        return;
      }
      
      let url = `get_instructors_by_specialization.php?specialization_id=${specializationId}&program_id=${programId}`;
      if (day && timeStart && timeEnd) {
        url += `&day=${day}&time_start=${timeStart}&time_end=${timeEnd}`;
      }
      
      fetch(url)
        .then(response => response.json())
        .then(data => {
          const instructorSelect = document.getElementById('instructorSelect');
          instructorSelect.innerHTML = '<option value="">Select Teacher</option>';
          
          data.forEach(instructor => {
            const option = document.createElement('option');
            option.value = instructor.instructor_id;
            option.textContent = instructor.name;
            instructorSelect.appendChild(option);
          });
        })
        .catch(error => console.error('Error loading instructors:', error));
    }

    function loadRooms() {
      const day = document.getElementById('daySelect').value;
      const timeStart = document.getElementById('timeStartSelect').value;
      const timeEnd = document.getElementById('timeEndSelect').value;
      
      let url = 'get_available_rooms.php';
      if (day && timeStart && timeEnd) {
        url += `?day=${day}&time_start=${timeStart}&time_end=${timeEnd}`;
      }
      
      fetch(url)
        .then(response => response.json())
        .then(data => {
          const roomSelect = document.getElementById('roomSelect');
          roomSelect.innerHTML = '<option value="">Select Room</option>';
          
          data.forEach(room => {
            const option = document.createElement('option');
            option.value = room.room_id;
            option.textContent = room.room_code + (room.room_type_name ? ` (${room.room_type_name})` : '');
            roomSelect.appendChild(option);
          });
        })
        .catch(error => console.error('Error loading rooms:', error));
    }

    function highlightDayColumn(day) {
      // Clear previous highlights but keep schedule blocks
      document.querySelectorAll('#scheduleTable th').forEach(th => {
        th.classList.remove('highlight-day');
      });
      document.querySelectorAll('#scheduleTable td[data-day]').forEach(td => {
        td.classList.remove('highlight-day');
      });
      
      if (day) {
        // Highlight header
        const header = document.querySelector(`#scheduleTable th[data-day="${day}"]`);
        if (header) header.classList.add('highlight-day');
        
        // Highlight column cells (only empty ones)
        document.querySelectorAll(`#scheduleTable td[data-day="${day}"]`).forEach(td => {
          if (!td.querySelector('.schedule-block')) {
            td.classList.add('highlight-day');
          }
        });
      }
    }

    function clearHighlights() {
      document.querySelectorAll('#scheduleTable th').forEach(th => {
        th.classList.remove('highlight-day');
      });
      document.querySelectorAll('#scheduleTable td[data-day]').forEach(td => {
        td.classList.remove('highlight-day', 'highlight-time', 'selected-cell');
      });
    }

    function highlightTimeRange() {
      // Clear previous time highlights but keep day highlights
      document.querySelectorAll('#scheduleTable td[data-day]').forEach(td => {
        td.classList.remove('highlight-time', 'selected-cell');
      });
      
      const day = document.getElementById('daySelect').value;
      if (!day || !selectedTimeStart || !selectedTimeEnd) return;
      
      const startHour = parseInt(selectedTimeStart.split(':')[0]);
      const endHour = parseInt(selectedTimeEnd.split(':')[0]);
      
      // Highlight time range
      for (let hour = startHour; hour < endHour; hour++) {
        const time = `${hour.toString().padStart(2, '0')}:00`;
        const cell = document.querySelector(`#scheduleTable td[data-day="${day}"][data-time="${time}"]`);
        if (cell && !cell.querySelector('.schedule-block')) {
          cell.classList.remove('highlight-day');
          cell.classList.add('selected-cell');
        }
      }
    }

    // Make table cells clickable for time selection
    document.getElementById('scheduleGridBody').addEventListener('click', function(e) {
      const cell = e.target.closest('td[data-time]');
      if (!cell) return;
      
      const day = document.getElementById('daySelect').value;
      if (!day) {
        alert('Please select a day first');
        return;
      }
      
      const clickedDay = cell.getAttribute('data-day');
      if (clickedDay !== day) {
        alert('Please click on the selected day column');
        return;
      }
      
      const time = cell.getAttribute('data-time');
      
      // Check if clicking on existing schedule
      if (cell.querySelector('.schedule-block')) {
        // Load schedule for editing (optional feature)
        return;
      }
      
      // First click - set start time
      if (!selectedTimeStart) {
        selectedTimeStart = time;
        document.getElementById('timeStartSelect').value = time;
        document.getElementById('timeStartDisplay').value = formatTime(time);
        cell.classList.add('selected-cell');
        return;
      }
      
      // Second click on same cell - cancel selection
      if (selectedTimeStart === time && !selectedTimeEnd) {
        selectedTimeStart = null;
        document.getElementById('timeStartSelect').value = '';
        document.getElementById('timeStartDisplay').value = '';
        clearHighlights();
        highlightDayColumn(day);
        return;
      }
      
      // Second click - set end time
      if (!selectedTimeEnd) {
        const startHour = parseInt(selectedTimeStart.split(':')[0]);
        const endHour = parseInt(time.split(':')[0]);
        
        if (endHour <= startHour) {
          alert('End time must be after start time');
          return;
        }
        
        selectedTimeEnd = time;
        document.getElementById('timeEndSelect').value = time;
        document.getElementById('timeEndDisplay').value = formatTime(time);
        highlightTimeRange();
        
        // Load available rooms and instructors
        loadRooms();
        loadInstructors();
        
        // Enable add button if all fields are filled
        validateAddButton();
        return;
      }
      
      // If both times are set, clicking again resets
      selectedTimeStart = time;
      selectedTimeEnd = null;
      document.getElementById('timeStartSelect').value = time;
      document.getElementById('timeStartDisplay').value = formatTime(time);
      document.getElementById('timeEndSelect').value = '';
      document.getElementById('timeEndDisplay').value = '';
      clearHighlights();
      highlightDayColumn(day);
      highlightTimeRange();
    });

    function formatTime(time24) {
      const [hour] = time24.split(':');
      const h = parseInt(hour);
      const ampm = h >= 12 ? 'PM' : 'AM';
      const h12 = h % 12 || 12;
      return `${h12}:00 ${ampm}`;
    }

    function validateAddButton() {
      const program = document.getElementById('programSelect').value;
      const section = document.getElementById('sectionSelect').value;
      const semester = document.getElementById('semesterSelect').value;
      const curriculum = document.getElementById('curriculumSelect').value;
      const day = document.getElementById('daySelect').value;
      const timeStart = document.getElementById('timeStartSelect').value;
      const timeEnd = document.getElementById('timeEndSelect').value;
      const room = document.getElementById('roomSelect').value;
      const instructor = document.getElementById('instructorSelect').value;
      const subject = document.getElementById('subjectSelect').value;
      
      const allFilled = program && section && semester && curriculum && day && 
                       timeStart && timeEnd && room && instructor && subject;
      
      document.getElementById('btnAddSchedule').disabled = !allFilled;
    }

    // Add validation listeners
    ['roomSelect', 'instructorSelect', 'subjectSelect'].forEach(id => {
      document.getElementById(id).addEventListener('change', validateAddButton);
    });

    function addScheduleToList() {
      const program = document.getElementById('programSelect').value;
      const section = document.getElementById('sectionSelect').value;
      const semester = document.getElementById('semesterSelect').value;
      const curriculum = document.getElementById('curriculumSelect').value;
      const specialization = document.getElementById('specializationSelect').value || null;
      const day = document.getElementById('daySelect').value;
      const timeStart = document.getElementById('timeStartSelect').value;
      const timeEnd = document.getElementById('timeEndSelect').value;
      const room = document.getElementById('roomSelect').value;
      const instructor = document.getElementById('instructorSelect').value;
      const subject = document.getElementById('subjectSelect').value;
      
      // Get display names
      const roomText = document.getElementById('roomSelect').options[document.getElementById('roomSelect').selectedIndex].text;
      const instructorText = document.getElementById('instructorSelect').options[document.getElementById('instructorSelect').selectedIndex].text;
      const subjectText = document.getElementById('subjectSelect').options[document.getElementById('subjectSelect').selectedIndex].text;
      const subjectCode = subjectText.split(' - ')[0]; // Extract subject code
      
      // Check for conflicts in already added schedules
      const hasConflict = scheduleData.some(item => {
        if (item.day_of_week !== day) return false;
        
        const existingStart = parseInt(item.time_start.split(':')[0]);
        const existingEnd = parseInt(item.time_end.split(':')[0]);
        const newStart = parseInt(timeStart.split(':')[0]);
        const newEnd = parseInt(timeEnd.split(':')[0]);
        
        // Check time overlap
        const timeOverlap = (newStart < existingEnd && newEnd > existingStart);
        
        if (timeOverlap) {
          // Check if same room or same instructor
          if (item.room_id == room) {
            alert(`Conflict: Room ${roomText} is already used on ${day} from ${formatTime(item.time_start)} to ${formatTime(item.time_end)}`);
            return true;
          }
          if (item.instructor_id == instructor) {
            alert(`Conflict: Instructor ${instructorText} is already scheduled on ${day} from ${formatTime(item.time_start)} to ${formatTime(item.time_end)}`);
            return true;
          }
        }
        return false;
      });
      
      if (hasConflict) return;
      
      // Add to schedule data array
      const scheduleItem = {
        day_of_week: day,
        time_start: timeStart,
        time_end: timeEnd,
        room_id: room,
        instructor_id: instructor,
        subject_id: subject,
        room_text: roomText,
        instructor_text: instructorText,
        subject_text: subjectText,
        subject_code: subjectCode
      };
      
      scheduleData.push(scheduleItem);
      
      // Add visual block to the table
      addScheduleBlockToTable(scheduleItem);
      
      // Update display
      updateScheduleList();
      
      // Clear form for next entry
      clearScheduleForm();
      
      alert('Schedule added to list! Add more or click "Save All Schedules" when done.');
    }

    function addScheduleBlockToTable(item) {
      const startHour = parseInt(item.time_start.split(':')[0]);
      const endHour = parseInt(item.time_end.split(':')[0]);
      const duration = endHour - startHour;
      
      // Find the first cell for this schedule
      const firstCell = document.querySelector(`#scheduleTable td[data-day="${item.day_of_week}"][data-time="${item.time_start}"]`);
      if (!firstCell) return;
      
      // Create schedule block
      const block = document.createElement('div');
      block.className = 'schedule-block schedule-blue';
      block.innerHTML = `
        <strong>${item.subject_code}</strong><br>
        <small>${item.instructor_text.split(' ').map(n => n[0]).join('')}</small><br>
        <small>${item.room_text}</small>
      `;
      
      // Clear the cell and add the block
      firstCell.innerHTML = '';
      firstCell.appendChild(block);
      firstCell.style.position = 'relative';
      
      // If duration > 1 hour, span multiple cells
      if (duration > 1) {
        // Hide cells below
        for (let i = 1; i < duration; i++) {
          const nextHour = startHour + i;
          const nextTime = `${nextHour.toString().padStart(2, '0')}:00`;
          const nextCell = document.querySelector(`#scheduleTable td[data-day="${item.day_of_week}"][data-time="${nextTime}"]`);
          if (nextCell) {
            nextCell.style.display = 'none';
          }
        }
        
        // Adjust the height of the first cell
        firstCell.rowSpan = duration;
      }
    }

    function removeScheduleBlocksFromTable() {
      // Reset all cells
      document.querySelectorAll('#scheduleTable td[data-day]').forEach(td => {
        td.style.display = '';
        td.rowSpan = 1;
        td.innerHTML = '';
      });
    }

    function redrawAllScheduleBlocks() {
      removeScheduleBlocksFromTable();
      scheduleData.forEach(item => {
        addScheduleBlockToTable(item);
      });
    }

    function updateScheduleList() {
      const listContainer = document.getElementById('scheduleList');
      listContainer.innerHTML = `<h5>Added Schedules (${scheduleData.length})</h5>`;
      
      scheduleData.forEach((item, index) => {
        const scheduleItem = document.createElement('div');
        scheduleItem.className = 'schedule-item';
        scheduleItem.innerHTML = `
          <div class="schedule-item-details">
            <strong>${item.day_of_week}</strong> ${formatTime(item.time_start)} - ${formatTime(item.time_end)}<br>
            <small>
              Subject: ${item.subject_text}<br>
              Teacher: ${item.instructor_text}<br>
              Room: ${item.room_text}
            </small>
          </div>
          <button class="schedule-item-delete" onclick="removeScheduleFromList(${index})">Delete</button>
        `;
        listContainer.appendChild(scheduleItem);
      });
    }

    function removeScheduleFromList(index) {
      if (confirm('Remove this schedule from the list?')) {
        scheduleData.splice(index, 1);
        updateScheduleList();
        redrawAllScheduleBlocks();
      }
    }

    function clearScheduleForm() {
      document.getElementById('daySelect').value = '';
      selectedTimeStart = null;
      selectedTimeEnd = null;
      document.getElementById('timeStartSelect').value = '';
      document.getElementById('timeStartDisplay').value = '';
      document.getElementById('timeEndSelect').value = '';
      document.getElementById('timeEndDisplay').value = '';
      document.getElementById('roomSelect').innerHTML = '<option value="">Select Room</option>';
      document.getElementById('instructorSelect').innerHTML = '<option value="">Select Teacher</option>';
      document.getElementById('subjectSelect').value = '';
      
      clearHighlights();
      validateAddButton();
    }

    function saveAllSchedules() {
      if (scheduleData.length === 0) {
        alert('Please add at least one schedule entry');
        return;
      }
      
      const program = document.getElementById('programSelect').value;
      const section = document.getElementById('sectionSelect').value;
      const semester = document.getElementById('semesterSelect').value;
      const curriculum = document.getElementById('curriculumSelect').value;
      const specialization = document.getElementById('specializationSelect').value || null;
      
      const payload = {
        program_id: program,
        section_id: section,
        semester: semester,
        curriculum_id: curriculum,
        specialization_id: specialization,
        schedules: scheduleData
      };
      
      fetch('save_schedule.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
        },
        body: JSON.stringify(payload)
      })
      .then(response => response.json())
      .then(data => {
        if (data.success) {
          alert('Schedules saved successfully!');
          showOverviewPage();
        } else {
          alert('Error saving schedules: ' + data.message);
        }
      })
      .catch(error => {
        console.error('Error:', error);
        alert('An error occurred while saving schedules');
      });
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

    // Overview page functions
    document.getElementById('overviewProgram').addEventListener('change', function() {
      loadOverviewYearLevels();
    });
    
    document.getElementById('overviewYearLevel').addEventListener('change', function() {
      loadOverviewSections();
    });

    function loadOverviewYearLevels() {
      const programId = document.getElementById('overviewProgram').value;
      const yearLevelSelect = document.getElementById('overviewYearLevel');
      const sectionSelect = document.getElementById('overviewSection');
      
      yearLevelSelect.innerHTML = '<option value="">Choose Year Level ▼</option>';
      sectionSelect.innerHTML = '<option value="">Choose Section ▼</option>';
      
      if (programId) {
        fetch(`get_year_levels.php?program_id=${programId}`)
          .then(response => response.json())
          .then(data => {
            data.forEach(yearLevel => {
              const option = document.createElement('option');
              option.value = yearLevel;
              option.textContent = getYearLevelLabel(yearLevel);
              yearLevelSelect.appendChild(option);
            });
          })
          .catch(error => console.error('Error loading year levels:', error));
      }
    }

    function loadOverviewSections() {
      const programId = document.getElementById('overviewProgram').value;
      const yearLevel = document.getElementById('overviewYearLevel').value;
      const sectionSelect = document.getElementById('overviewSection');
      
      sectionSelect.innerHTML = '<option value="">Choose Section ▼</option>';
      
      if (programId && yearLevel) {
        fetch(`get_sections.php?program_id=${programId}&year_level=${yearLevel}`)
          .then(response => response.json())
          .then(data => {
            data.forEach(section => {
              const option = document.createElement('option');
              option.value = section.section_id;
              option.textContent = section.section_code;
              sectionSelect.appendChild(option);
            });
          })
          .catch(error => console.error('Error loading sections:', error));
      }
    }

    function exportScheduleToPDF() {
      const programSelect = document.getElementById('overviewProgram');
      const yearLevelSelect = document.getElementById('overviewYearLevel');
      const sectionSelect = document.getElementById('overviewSection');
      
      if (!programSelect.value || !yearLevelSelect.value || !sectionSelect.value) {
        alert('Please select Program, Year Level, and Section first');
        return;
      }

      const programText = programSelect.options[programSelect.selectedIndex].text;
      const yearLevelText = yearLevelSelect.options[yearLevelSelect.selectedIndex].text;
      const sectionText = sectionSelect.options[sectionSelect.selectedIndex].text;

      const table = document.querySelector('.schedule-table table');
      const { jsPDF } = window.jspdf;
      const doc = new jsPDF('l', 'mm', 'a4');
      
      doc.setFontSize(16);
      doc.text('Class Schedule', 14, 15);
      
      doc.setFontSize(10);
      doc.text(`Program: ${programText}`, 14, 22);
      doc.text(`Year Level: ${yearLevelText}`, 14, 27);
      doc.text(`Section: ${sectionText}`, 14, 32);
      
      const headers = [];
      const rows = [];
      
      const headerCells = table.querySelectorAll('thead th');
      headerCells.forEach(cell => {
        headers.push(cell.textContent.trim());
      });
      
      const bodyRows = table.querySelectorAll('tbody tr');
      bodyRows.forEach(row => {
        const rowData = [];
        const cells = row.querySelectorAll('td');
        cells.forEach(cell => {
          const scheduleBlock = cell.querySelector('.schedule-block');
          if (scheduleBlock) {
            rowData.push(scheduleBlock.textContent.trim());
          } else {
            rowData.push(cell.textContent.trim());
          }
        });
        rows.push(rowData);
      });
      
      doc.autoTable({
        head: [headers],
        body: rows,
        startY: 38,
        theme: 'grid',
        styles: {
          fontSize: 8,
          cellPadding: 3,
          overflow: 'linebreak',
          halign: 'center',
          valign: 'middle'
        },
        headStyles: {
          fillColor: [248, 249, 250],
          textColor: [0, 0, 0],
          fontStyle: 'bold',
          halign: 'center'
        },
        columnStyles: {
          0: { fontStyle: 'bold', fillColor: [248, 249, 250] }
        }
      });
      
      const filename = `Schedule_${programText.replace(/[^a-z0-9]/gi, '_')}_${yearLevelText.replace(/[^a-z0-9]/gi, '_')}_${sectionText.replace(/[^a-z0-9]/gi, '_')}.pdf`;
      doc.save(filename);
    }
  </script>
</body>
</html>