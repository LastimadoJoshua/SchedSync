<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php"); 
    exit(); 
}
include '../db_connect.php';
include '../auth.php';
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

    .schedule-color-1 {
      background-color: #ffcccb;
      color: #d9534f;
      border-left: 4px solid #d9534f;
    }

    .schedule-color-2 {
      background-color: #cce5ff;
      color: #0275d8;
      border-left: 4px solid #0275d8;
    }

    .schedule-color-3 {
      background-color: #d4edda;
      color: #5cb85c;
      border-left: 4px solid #5cb85c;
    }

    .schedule-color-4 {
      background-color: #fff3cd;
      color: #f0ad4e;
      border-left: 4px solid #f0ad4e;
    }

    .schedule-color-5 {
      background-color: #e7d4f5;
      color: #9b59b6;
      border-left: 4px solid #9b59b6;
    }

    .schedule-color-6 {
      background-color: #d4f1f4;
      color: #17a2b8;
      border-left: 4px solid #17a2b8;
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
    .schedule-table td.highlight-day {
  background-color: #fff3cd !important;
}

.schedule-table td.highlight-time {
  background-color: #d1ecf1 !important;
}

.schedule-table td.selected-cell {
  background-color: #007bff !important;
  color: white;
  font-weight: bold;
}

#colorLegend .legend-item {
  display: inline-flex;
  align-items: center;
  padding: 4px 8px;
  border-radius: 4px;
  font-size: 0.85em;
  background: white;
  border: 1px solid #dee2e6;
}

#colorLegend .legend-color {
  width: 16px;
  height: 16px;
  border-radius: 3px;
  margin-right: 6px;
  border: 1px solid rgba(0,0,0,0.2);
}

.schedule-block {
  position: relative;
  z-index: 5;
}

option.occupied {
  color: #dc3545;
  font-style: italic;
}
  </style>
</head>
<body>

  <?php include '../menu-header-sidebar/header.php'; ?> 

  <div class="d-flex">
      <?php include '../menu-header-sidebar/adminsidebar1.php'; ?> 

      <div class="flex-grow-1 p-4">
        
        <!-- Schedule Overview Page -->
        <!-- Form Page -->
        <!-- Form Page with Enhanced Features -->
<div id="formPage" class="form-page">
<a href="schedule_overview.php" class="btn-back" style="text-decoration: none; display: inline-block;">← Back to Overview</a>
  <p class="text-muted mt-2 mb-3" style="font-size: 0.9rem;">
  <i class="bi bi-info-circle"></i> <em>Note: This page is currently under maintenance for improvements.</em>
</p>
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
        <select id="yearLevelSelect" name="year_level" class="form-select" disabled required>
          <option value="">Select Year Level</option>
        </select>
      </div>
      
      <div class="form-group">
        <label>Section *</label>
        <select id="sectionSelect" name="section_id" class="form-select" disabled required>
          <option value="">Select Section</option>
        </select>
      </div>

      <div class="form-group">
        <label>Semester *</label>
        <select id="semesterSelect" name="semester" class="form-select" required>
  <option value="">Select Semester</option>
</select>

      </div>
    </div>

    <div class="form-row">
      <div class="form-group">
        <label>Curriculum *</label>
        <select id="curriculumSelect" name="curriculum_id" class="form-select" disabled required>
          <option value="">Select Curriculum</option>
        </select>
      </div>

      <div class="form-group">
        <label>Specialization</label>
        <select id="specializationSelect" name="specialization_id" class="form-select" disabled>
          <option value="">All Specializations</option>
        </select>
      </div>
    </div>
  </div>

  <div class="d-flex gap-4">
    <!-- Schedule Table (Left) -->
    <div class="schedule-grid flex-grow-1">
      <div class="alert alert-info d-flex justify-content-between align-items-center">
        <span><strong>Click cells</strong> to select time range or use drag & drop</span>
        <div>
          <button class="btn btn-sm btn-outline-secondary me-2" id="undoBtn" onclick="undoSchedule()" disabled>
            <i class="bi bi-arrow-counterclockwise"></i> Undo (Ctrl+Z)
          </button>
          <button class="btn btn-sm btn-outline-secondary" id="redoBtn" onclick="redoSchedule()" disabled>
            <i class="bi bi-arrow-clockwise"></i> Redo (Ctrl+Y)
          </button>
        </div>
      </div>
      
      <div style="overflow-x: auto;">
        <table class="table table-bordered" id="scheduleTable" style="font-size: 0.8em;">
          <thead>
            <tr>
              <th style="width: 80px;">Time</th>
              <th data-day="Monday">Monday</th>
              <th data-day="Tuesday">Tuesday</th>
              <th data-day="Wednesday">Wednesday</th>
              <th data-day="Thursday">Thursday</th>
              <th data-day="Friday">Friday</th>
              <th data-day="Saturday">Saturday</th>
            </tr>
          </thead>
          <tbody id="scheduleGridBody">
            <?php 
            // Generate 30-minute intervals from 7:00 AM to 9:00 PM
            for ($hour = 7; $hour <= 21; $hour++): 
              for ($min = 0; $min < 60; $min += 30):
                if ($hour == 21 && $min > 0) break;
                $time_24 = sprintf("%02d:%02d", $hour, $min);
                $time_12 = date("g:i A", strtotime($time_24));
            ?>
            <tr data-time="<?php echo $time_24; ?>">
              <td style="font-size: 0.7em; background-color: #f8f9fa; font-weight: 500;"><?php echo $time_12; ?></td>
              <td data-day="Monday" data-time="<?php echo $time_24; ?>" style="height: 25px; cursor: pointer;"></td>
              <td data-day="Tuesday" data-time="<?php echo $time_24; ?>" style="height: 25px; cursor: pointer;"></td>
              <td data-day="Wednesday" data-time="<?php echo $time_24; ?>" style="height: 25px; cursor: pointer;"></td>
              <td data-day="Thursday" data-time="<?php echo $time_24; ?>" style="height: 25px; cursor: pointer;"></td>
              <td data-day="Friday" data-time="<?php echo $time_24; ?>" style="height: 25px; cursor: pointer;"></td>
              <td data-day="Saturday" data-time="<?php echo $time_24; ?>" style="height: 25px; cursor: pointer;"></td>
            </tr>
            <?php 
              endfor;
            endfor; 
            ?>
          </tbody>
        </table>
      </div>
      
      <!-- Color Legend -->
      <div class="mt-3 p-2 bg-light rounded">
        <strong>Color Legend:</strong>
        <div id="colorLegend" class="d-flex flex-wrap gap-2 mt-2"></div>
      </div>
      
      <!-- Schedule List -->
      <div class="schedule-list mt-3" id="scheduleList">
        <h5>Added Schedules (<span id="scheduleCount">0</span>)</h5>
      </div>

      <div class="action-buttons mt-3">
      <button type="button" class="btn-save" id="saveAllBtn" onclick="saveAllSchedules(event)" disabled>

          <i class="bi bi-save"></i> Save All Schedules
        </button>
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
          <select id="startTimeSelect" class="form-select" disabled required>
            <option value="">Click grid or select</option>
          </select>
        </div>
        <div class="form-group">
          <label>End Time *</label>
          <select id="endTimeSelect" class="form-select" disabled required>
            <option value="">Click grid or select</option>
          </select>
        </div>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label>Room *</label>
          <select id="roomSelect" name="room_id" class="form-select" disabled required>
            <option value="">Select Room</option>
          </select>
        </div>
        <div class="form-group">
          <label>Instructor *</label>
          <select id="instructorSelect" name="instructor_id" class="form-select" disabled required>
            <option value="">Select Instructor</option>
          </select>
        </div>
        <div class="form-group">
          <label>Subject *</label>
          <select id="subjectSelect" name="subject_id" class="form-select" disabled required>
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

const programSelect = document.getElementById('programSelect');
const yearLevelSelect = document.getElementById('yearLevelSelect');
const sectionSelect = document.getElementById('sectionSelect');
const semesterSelect = document.getElementById('semesterSelect');
const curriculumSelect = document.getElementById('curriculumSelect');
const daySelect = document.getElementById('daySelect');
const startTimeSelect = document.getElementById('startTimeSelect');
const endTimeSelect = document.getElementById('endTimeSelect');
const subjectSelect = document.getElementById('subjectSelect');
const specializationSelect = document.getElementById('specializationSelect');
const instructorSelect = document.getElementById('instructorSelect');
const roomSelect = document.getElementById('roomSelect');

// --- UTILITY FUNCTIONS ---
function lock(id) {
    const el = document.getElementById(id);
    if (el) el.disabled = true;
}

function unlock(id) {
    const el = document.getElementById(id);
    if (el) el.disabled = false;
    console.log('Unlocked:', id);
}

function clearSelect(id) {
    const el = document.getElementById(id);
    if (el && el.tagName === 'SELECT') {
        el.selectedIndex = 0;
    } else if (el) {
        el.value = '';
    }
}

function getYearLevelLabel(yearLevel) {
    switch (yearLevel.toString()) {
        case '1': return '1st Year';
        case '2': return '2nd Year';
        case '3': return '3rd Year';
        case '4': return '4th Year';
        default: return `Year ${yearLevel}`;
    }
}

function formatTime(time24hr) {
    if (!time24hr) return '';
    const [h, m] = time24hr.split(':').map(Number);
    const period = h >= 12 && h !== 24 ? 'PM' : 'AM';
    const hour = h % 12 || 12;
    const minutes = m.toString().padStart(2, '0');
    return `${hour}:${minutes} ${period}`;
}

// Enhanced Global Variables
let scheduleData = [];
let scheduleHistory = [];
let historyIndex = -1;
let selectedTimeStart = null;
let selectedTimeEnd = null;
let clickStartTime = null;
let mouseDownTime = 0;
let mouseDownCell = null;
let isDragging = false;
let dragStartCell = null;
const scheduleColors = ['#FF6B6B', '#4ECDC4', '#45B7D1', '#FFA07A', '#98D8C8', '#F7DC6F', '#BB8FCE', '#85C1E2', '#F8B739', '#52B788', '#FF85A1', '#5DADE2', '#FAA460', '#AED6F1', '#F1948A'];
let colorIndex = 0;
let timeSlots = [];
let editingScheduleIndex = null;

// Generate time slots
function generateTimeSlots() {
    timeSlots = [];
    for (let h = 7; h <= 21; h++) {
        for (let m = 0; m < 60; m += 30) {
            if (h === 21 && m > 0) break;
            timeSlots.push(`${h.toString().padStart(2, '0')}:${m.toString().padStart(2, '0')}`);
        }
    }
    
    // Populate time dropdowns
    if (startTimeSelect && endTimeSelect) {
        timeSlots.forEach(time => {
            const option = new Option(formatTime(time), time);
            startTimeSelect.add(option.cloneNode(true));
            endTimeSelect.add(option.cloneNode(true));
        });
    }
}

// Page management
function showFormPage() {
    document.getElementById('overviewPage').classList.add('hidden');
    document.getElementById('formPage').classList.add('active');
}
console.log('overviewPage:', document.getElementById('overviewPage'));
console.log('editorPage:', document.getElementById('editorPage'));

function showOverviewPage() {
  const overviewPage = document.getElementById('overviewPage');
  const editorPage   = document.getElementById('editorPage');

  if (!overviewPage || !editorPage) {
    console.warn('Overview or Editor page not found in DOM');
    return;
  }

  overviewPage.classList.remove('hidden');
  editorPage.classList.add('hidden');
}


function resetFormPage() {
    scheduleData = [];
    scheduleHistory = [];
    historyIndex = -1;
    selectedTimeStart = null;
    selectedTimeEnd = null;
    clickStartTime = null;
    clearHighlights();
    updateScheduleList();
    clearScheduleForm();
    saveToHistory();
}

// Global handler to stop dragging on mouse up anywhere
function handleGlobalMouseUp() { 
    isDragging = false; 
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    generateTimeSlots();
    attachGridHandlers();
    attachKeyboardShortcuts();
    saveToHistory();
    [
        'yearLevelSelect',
        'sectionSelect',
        'semesterSelect',
        'curriculumSelect',
        'daySelect',
        'startTimeSelect',
        'endTimeSelect',
        'subjectSelect',
        'specializationSelect',
        'instructorSelect',
        'roomSelect'
    ].forEach(lock);
});

// Cascading Dropdown Logic
programSelect.addEventListener('change', () => {
    [
        'yearLevelSelect','sectionSelect','semesterSelect','curriculumSelect',
        'daySelect','startTimeSelect','endTimeSelect',
        'subjectSelect','specializationSelect','instructorSelect', 'roomSelect'
    ].forEach(clearSelect);

  [
        'yearLevelSelect','sectionSelect','semesterSelect','curriculumSelect','daySelect',
        'startTimeSelect','endTimeSelect',
        'subjectSelect','specializationSelect','instructorSelect', 'roomSelect'
    ].forEach(lock);

  if (programSelect.value) {
        loadYearLevels(programSelect.value);
        unlock('yearLevelSelect'); // This line should already unlock it
    }
});

yearLevelSelect.addEventListener('change', () => {
    [
        'sectionSelect','semesterSelect','curriculumSelect',
        'daySelect','startTimeSelect','endTimeSelect',
        'subjectSelect','specializationSelect','instructorSelect', 'roomSelect'
    ].forEach(clearSelect);

    [
        'semesterSelect','curriculumSelect','daySelect',
        'startTimeSelect','endTimeSelect',
        'subjectSelect','specializationSelect','instructorSelect', 'roomSelect'
    ].forEach(lock);

    if (yearLevelSelect.value) {
        loadSections(programSelect.value, yearLevelSelect.value);
        unlock('sectionSelect');
    }
});

sectionSelect.addEventListener('change', () => {
    [
        'semesterSelect','curriculumSelect',
        'daySelect','startTimeSelect','endTimeSelect',
        'subjectSelect','specializationSelect','instructorSelect', 'roomSelect'
    ].forEach(clearSelect);

    [
        'daySelect',
        'startTimeSelect','endTimeSelect',
        'subjectSelect','specializationSelect','instructorSelect', 'roomSelect'
    ].forEach(lock);

    // Clear the schedule grid and data when section changes
    scheduleData = [];
    scheduleHistory = [];
    historyIndex = -1;
    colorIndex = 0;
    editingScheduleIndex = null;
    clearHighlights();
    redrawScheduleGrid();
    updateScheduleList();
    updateColorLegend();
    saveToHistory();
    
    const saveBtn = document.getElementById('saveAllBtn');
    if (saveBtn) saveBtn.disabled = true;

    if (sectionSelect.value) {
        loadSemesters();
        unlock('semesterSelect');
        // 🔥 Load curricula immediately (don't wait)
        if (programSelect.value && yearLevelSelect.value) {
            loadCurricula(programSelect.value, yearLevelSelect.value);
            unlock('curriculumSelect');
        }
        // Check if section has existing schedules and load them
        checkSectionCurriculum(sectionSelect.value);
    }
});

semesterSelect.addEventListener('change', () => {
    [
        'curriculumSelect','daySelect',
        'startTimeSelect','endTimeSelect',
        'subjectSelect','specializationSelect','instructorSelect', 'roomSelect'
    ].forEach(clearSelect);

    [
        'daySelect','startTimeSelect','endTimeSelect',
        'subjectSelect','specializationSelect','instructorSelect', 'roomSelect'
    ].forEach(lock);

    if (semesterSelect.value) {
        // 🔥 Always load curricula when semester changes
        if (programSelect.value && yearLevelSelect.value) {
            loadCurricula(programSelect.value, yearLevelSelect.value);
            unlock('curriculumSelect');
        }
    }
});

curriculumSelect.addEventListener('change', () => {
    [
        'daySelect','startTimeSelect','endTimeSelect',
        'subjectSelect','specializationSelect','instructorSelect', 'roomSelect'
    ].forEach(clearSelect);

    [
        'startTimeSelect','endTimeSelect',
        'subjectSelect','specializationSelect','instructorSelect', 'roomSelect'
    ].forEach(lock);

    if (curriculumSelect.value) {
        unlock('daySelect');
        loadSpecializations();
        unlock('specializationSelect');
    }
});

specializationSelect.addEventListener('change', () => {
    // Don't lock anything, just reload subjects and instructors if time is selected
    if (curriculumSelect.value && semesterSelect.value) {
        loadSubjects();
    }
    
    // If time is already selected, reload instructors with new specialization filter
    if (daySelect.value && startTimeSelect.value && endTimeSelect.value) {
        loadInstructors();
    }
});

subjectSelect.addEventListener('change', () => {
    validateAddButton();
});

daySelect.addEventListener('change', () => {
    [
        'startTimeSelect','endTimeSelect',
        'subjectSelect','instructorSelect', 'roomSelect'
    ].forEach(clearSelect);

    [
        'subjectSelect','instructorSelect', 'roomSelect'
    ].forEach(lock);
    
    // Reset time variables on day change
    selectedTimeStart = null;
    selectedTimeEnd = null;
    clickStartTime = null;
    
    clearHighlights();

    if (daySelect.value) {
        unlock('startTimeSelect');
        unlock('endTimeSelect');
        highlightDayColumn(daySelect.value);
    }
});

// FIXED: Time change handlers with proper highlighting
function onTimeChange() {
    [
        'subjectSelect','instructorSelect', 'roomSelect'
    ].forEach(clearSelect);

    [
        'subjectSelect','instructorSelect', 'roomSelect'
    ].forEach(lock);

    const startTime = startTimeSelect.value;
    const endTime = endTimeSelect.value;

    if (startTime && endTime) {
        // Validate time order
        const startIdx = timeSlots.indexOf(startTime);
        const endIdx = timeSlots.indexOf(endTime);
        
        if (endIdx <= startIdx) {
            alert('End time must be after start time');
            endTimeSelect.value = '';
            return;
        }

        selectedTimeStart = startTime;
        selectedTimeEnd = endTime;
        
        // Highlight the time range on grid
        highlightTimeRange();
        
        loadSubjects();
        unlock('subjectSelect');
        loadRoomsAndInstructors();
        unlock('roomSelect');
        unlock('instructorSelect');
    }
}

startTimeSelect.addEventListener('change', function() {
    selectedTimeStart = this.value;
    if (this.value && endTimeSelect.value) {
        onTimeChange();
    } else if (this.value) {
        // Just start time selected, highlight it
        highlightTimeRange();
    }
});

endTimeSelect.addEventListener('change', function() {
    selectedTimeEnd = this.value;
    if (startTimeSelect.value && this.value) {
        onTimeChange();
    }
});

['roomSelect', 'instructorSelect', 'subjectSelect'].forEach(id => {
    document.getElementById(id).addEventListener('change', validateAddButton);
});

// Load Functions
function loadYearLevels(programId) {
    fetch(`get_year_levels.php?program_id=${programId}`)
        .then(response => response.json())
        .then(data => {
            const select = document.getElementById('yearLevelSelect');
            select.innerHTML = '<option value="">Select Year Level</option>';
            
            if (Array.isArray(data) && data.length > 0) {
                data.forEach(yearLevel => {
                    const option = document.createElement('option');
                    option.value = yearLevel;
                    option.textContent = getYearLevelLabel(yearLevel);
                    select.appendChild(option);
                });
                select.disabled = false;
            }
        })
        .catch(error => console.error('Error:', error));
}

function loadSections(programId, yearLevel) {
    fetch(`get_sections.php?program_id=${programId}&year_level=${yearLevel}`)
        .then(response => response.json())
        .then(data => {
            const select = document.getElementById('sectionSelect');
            select.innerHTML = '<option value="">Select Section</option>';
            
            if (Array.isArray(data) && data.length > 0) {
                data.forEach(section => {
                    select.add(new Option(section.section_code, section.section_id));
                });
                select.disabled = false;
            }
        })
        .catch(error => console.error('Error:', error));
}

function loadSemesters() {
    const semesterSelect = document.getElementById('semesterSelect');
    semesterSelect.innerHTML = '<option value="">Select Semester</option>';
    semesterSelect.add(new Option('1st Semester', '1'));
    semesterSelect.add(new Option('2nd Semester', '2'));
    semesterSelect.disabled = false;
}

function loadCurricula(programId, yearLevel) {
    fetch(`get_curricula.php?program_id=${programId}&year_level=${yearLevel}`)
        .then(response => response.json())
        .then(data => {
            const select = document.getElementById('curriculumSelect');
            select.innerHTML = '<option value="">Select Curriculum</option>';
            
            if (Array.isArray(data) && data.length > 0) {
                data.forEach(curr => {
                    select.add(new Option(`${curr.description} (${curr.year_effective})`, curr.curriculum_id));
                });
                select.disabled = false;  // Always enable curriculum select
            }
        })
        .catch(error => console.error('Error:', error));
}

function loadSpecializations() {
    return fetch(`get_specializations.php`)
        .then(response => response.json())
        .then(data => {
            const select = document.getElementById('specializationSelect');
            select.innerHTML = '<option value="">All Specializations</option>';
            
            if (Array.isArray(data) && data.length > 0) {
                data.forEach(spec => {
                    select.add(new Option(spec.specialization_name, spec.specialization_id));
                });
                select.disabled = false;
            }
        })
        .catch(error => console.error('Error:', error));
}

function checkSectionCurriculum(sectionId) {
    fetch(`check_section_curriculum.php?section_id=${sectionId}`)
        .then(response => response.json())
        .then(data => {
            const curriculumSelect = document.getElementById('curriculumSelect');
            const semesterSelect = document.getElementById('semesterSelect');
            const alertDiv = document.getElementById('curriculumAlert');
            
            if (data.has_schedules) {
                // 🔥 JUST PRE-SELECT, NEVER LOCK
                curriculumSelect.value = data.curriculum_id;
                semesterSelect.value = data.semester;
                
                if (alertDiv) {
                    alertDiv.style.display = 'block';
                    alertDiv.className = 'alert alert-info';
                    alertDiv.innerHTML = '<strong><i class="bi bi-info-circle"></i> Existing Schedules Loaded!</strong> You can view/edit them below. Curriculum and semester are pre-selected but can be changed.';
                }
                
                // Auto-load related data
                loadSpecializations();
                unlock('specializationSelect');
                loadSubjects();
                unlock('subjectSelect');
                unlock('daySelect');
                
                // 🔥 Load existing schedules from database
                loadExistingSchedules(sectionId);
            } else {
                if (alertDiv) {
                    alertDiv.style.display = 'block';
                    alertDiv.className = 'alert alert-success';
                    alertDiv.innerHTML = '<strong><i class="bi bi-plus-circle"></i> New Section Schedule</strong> No existing schedules. Select curriculum and semester to begin.';
                }
            }
        })
        .catch(error => console.error('Error:', error));
}
// NEW FUNCTION: Load existing schedules for the selected section
// NEW FUNCTION: Load existing schedules for the selected section
// Load existing schedules for the selected section
function loadExistingSchedules(sectionId) {
    if (!sectionId) return;
    
    fetch(`get_section_schedule.php?section_id=${sectionId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success && data.schedules && data.schedules.length > 0) {
                // Clear existing schedule data
                scheduleData = [];
                colorIndex = 0;
                
                // Convert database schedules to our format
                data.schedules.forEach((dbSchedule, index) => {
                    // 🔥 FIX: Normalize time format (remove seconds if present)
                    const timeStart = dbSchedule.time_start.substring(0, 5); // "08:00:00" → "08:00"
                    const timeEnd = dbSchedule.time_end.substring(0, 5);     // "09:00:00" → "09:00"
                    
                    console.log('Loading schedule:', dbSchedule.subject_code, timeStart, '-', timeEnd, 'on', dbSchedule.day_of_week); // DEBUG
                    
                    const schedule = {
                        id: Date.now() + index,
                        schedule_id: dbSchedule.schedule_id, // Keep DB ID for updates/deletes
                        program_id: programSelect.value,
                        section_id: sectionId,
                        semester: semesterSelect.value,
                        curriculum_id: curriculumSelect.value,
                        specialization_id: dbSchedule.specialization_id || null,
                        day_of_week: dbSchedule.day_of_week,
                        time_start: timeStart,  // 🔥 Use normalized time
                        time_end: timeEnd,      // 🔥 Use normalized time
                        room_id: dbSchedule.room_id || 0,
                        room_text: dbSchedule.room_code || 'TBA',
                        instructor_id: dbSchedule.instructor_id || 0,
                        instructor_text: dbSchedule.instructor_name || 'TBA',
                        subject_id: parseInt(dbSchedule.subject_id),
                        subject_text: `${dbSchedule.subject_code} - ${dbSchedule.subject_title}`,
                        subject_code: dbSchedule.subject_code,
                        color: scheduleColors[colorIndex++ % scheduleColors.length]
                    };
                    scheduleData.push(schedule);
                });
                
                console.log('Total schedules loaded:', scheduleData.length); // DEBUG
                console.log('Schedule data:', scheduleData); // DEBUG
                
                // 🔥 Update UI with all components
                saveToHistory();
                
                // Clear grid first
                document.querySelectorAll('#scheduleGridBody td[data-day]').forEach(td => {
                    td.innerHTML = '';
                    td.style.display = '';
                    td.style.padding = '4px';
                    td.rowSpan = 1;
                });
                
                // Redraw with new schedules
                redrawScheduleGrid();
                updateScheduleList();
                updateColorLegend();
                updateHistoryButtons();
                
                const saveBtn = document.getElementById('saveAllBtn');
                if (saveBtn) saveBtn.disabled = false;
                
                console.log('UI updated, blocks should be visible now'); // DEBUG
            } else {
                console.log('No schedules found or empty response'); // DEBUG
            }
        })
        .catch(error => {
            console.error('Error loading existing schedules:', error);
        });
}
function loadSubjects() {
    const curriculumId = curriculumSelect.value;
    const semester = semesterSelect.value;
    const specializationId = specializationSelect.value || '';
    
    if (!curriculumId || !semester) return Promise.resolve();
    
    let url = `get_subjects_by_curriculum.php?curriculum_id=${curriculumId}&semester=${semester}`;
    if (specializationId) url += `&specialization_id=${specializationId}`;
    
    return fetch(url)
        .then(response => response.json())
        .then(data => {
            const select = subjectSelect;
            select.innerHTML = '<option value="">Select Subject</option>';
            
            if (Array.isArray(data) && data.length > 0) {
                data.forEach(subj => {
                    select.add(new Option(`${subj.subject_code} - ${subj.subject_title}`, subj.subject_id));
                });
                select.disabled = false;
            }
        })
        .catch(error => console.error('Error:', error));
}

function loadRoomsAndInstructors() {
    loadRooms(editingScheduleIndex);
    loadInstructors(editingScheduleIndex);
}
function loadRooms(editingIndex = null) {
    const day = daySelect.value;
    const startTime = selectedTimeStart || startTimeSelect.value;
    const endTime = selectedTimeEnd || endTimeSelect.value;
    const sectionId = sectionSelect.value;
    
    if (!day || !startTime || !endTime) return Promise.resolve();
    
    // Build URL with optional editing schedule ID
    let url = `get_available_rooms.php?day=${day}&start_time=${startTime}&end_time=${endTime}&section_id=${sectionId}`;
    
    // If editing, pass the schedule_id to exclude from conflict check
    if (editingIndex !== null && scheduleData[editingIndex] && scheduleData[editingIndex].schedule_id) {
        url += `&exclude_schedule_id=${scheduleData[editingIndex].schedule_id}`;
    }
    
    return fetch(url)
        .then(response => response.json())
        .then(data => {
            const select = roomSelect;
            select.innerHTML = '<option value="">Select Room</option>';
            
            if (Array.isArray(data)) {
                data.forEach(room => {
                    const option = new Option(
                        `${room.room_code}${room.is_occupied ? ' (Occupied)' : ''}`,
                        room.room_id
                    );
                    if (room.is_occupied) {
                        option.classList.add('occupied');
                        option.disabled = true;
                        option.style.color = '#dc3545';
                        option.style.fontStyle = 'italic';
                    }
                    select.add(option);
                });
                select.disabled = false;
            }
        })
        .catch(error => console.error('Error:', error));
}
function loadInstructors(editingIndex = null) {
    const day = daySelect.value;
    const startTime = selectedTimeStart || startTimeSelect.value;
    const endTime = selectedTimeEnd || endTimeSelect.value;
    const specializationId = specializationSelect.value || '';
    const programId = programSelect.value;
    const sectionId = sectionSelect.value;
    
    if (!day || !startTime || !endTime || !programId) return Promise.resolve();
    
    let url = `get_instructors_by_specialization.php?day=${day}&start_time=${startTime}&end_time=${endTime}&program_id=${programId}&section_id=${sectionId}`;
    if (specializationId) url += `&specialization_id=${specializationId}`;
    
    // If editing, pass the schedule_id to exclude from conflict check
    if (editingIndex !== null && scheduleData[editingIndex] && scheduleData[editingIndex].schedule_id) {
        url += `&exclude_schedule_id=${scheduleData[editingIndex].schedule_id}`;
    }
    
    return fetch(url)
        .then(response => response.json())
        .then(data => {
            const select = instructorSelect;
            select.innerHTML = '<option value="">Select Instructor</option>';
            
            if (Array.isArray(data)) {
                data.forEach(inst => {
                    const option = new Option(
                        `${inst.name}${inst.is_occupied ? ' (Occupied)' : ''}`,
                        inst.instructor_id
                    );
                    if (inst.is_occupied) {
                        option.classList.add('occupied');
                        option.disabled = true;
                        option.style.color = '#dc3545';
                        option.style.fontStyle = 'italic';
                    }
                    select.add(option);
                });
                select.disabled = false;
            }
        })
        .catch(error => console.error('Error:', error));
}
// FIXED: Grid Interaction with proper two-click logic
function attachGridHandlers() {
    const cells = document.querySelectorAll('#scheduleGridBody td[data-day]');

    cells.forEach(cell => {
        cell.removeEventListener('mousedown', handleCellMouseDown); 
        cell.removeEventListener('mouseenter', handleCellMouseEnter);
        cell.removeEventListener('mouseup', handleCellMouseUp);
        cell.removeEventListener('click', handleCellClick);
        
        cell.addEventListener('mousedown', handleCellMouseDown);
        cell.addEventListener('mouseenter', handleCellMouseEnter);
        cell.addEventListener('mouseup', handleCellMouseUp);
        cell.addEventListener('click', handleCellClick);
    });
    
    document.removeEventListener('mouseup', handleGlobalMouseUp);
    document.addEventListener('mouseup', handleGlobalMouseUp);
}

function handleCellMouseDown(e) {
    // If clicking on a schedule block, load it for editing
    if (e.target.closest('.schedule-block')) {
        const block = e.target.closest('.schedule-block');
        const scheduleIndex = parseInt(block.getAttribute('data-schedule-index'));
        loadScheduleForEdit(scheduleIndex);
        return;
    }
    
    const day = daySelect.value;
    if (!day) {
        alert('Please select a day first');
        return;
    }
    
    const cellDay = e.currentTarget.getAttribute('data-day');
    if (cellDay !== day) {
        alert('Please click on the selected day column (' + day + ')');
        return;
    }
    
    // Record when and where mouse was pressed
    mouseDownTime = Date.now();
    mouseDownCell = e.currentTarget;
    const time = e.currentTarget.getAttribute('data-time');
    
    // Start potential drag mode
    isDragging = true;
    dragStartCell = e.currentTarget;
    selectedTimeStart = time;
    selectedTimeEnd = null;
    startTimeSelect.value = time;
    endTimeSelect.value = '';
    
    clearTimeHighlights();
    e.currentTarget.classList.add('selected-cell');
}
function handleCellMouseEnter(e) {
    if (!isDragging) return; // Only works if mouse is held down
    
    const day = daySelect.value;
    const cellDay = e.currentTarget.getAttribute('data-day');
    
    if (cellDay !== day) return;
    
    const time = e.currentTarget.getAttribute('data-time');
    const startIdx = timeSlots.indexOf(selectedTimeStart);
    const currentIdx = timeSlots.indexOf(time);
    
    // Update end time as you drag
    if (currentIdx >= startIdx) {
        selectedTimeEnd = timeSlots[currentIdx + 1];
        if (selectedTimeEnd) {
            endTimeSelect.value = selectedTimeEnd;
            highlightTimeRange();
        }
    }
}
function handleCellMouseUp(e) {
    if (!isDragging) return;
    
    const mouseUpTime = Date.now();
    const timeDiff = mouseUpTime - mouseDownTime;
    
    isDragging = false;
    
    // DECISION LOGIC: Click vs Drag
    if (timeDiff < 200 && mouseDownCell === e.currentTarget) {
        // Quick tap on same cell = CLICK
        handleCellClick(e);
    } else {
        // Held longer or moved = DRAG
        if (selectedTimeEnd && selectedTimeStart) {
            loadRoomsAndInstructors();
            validateAddButton();
            onTimeChange();
        }
    }
}
function handleCellClick(e) {
    const cell = e.currentTarget;
    const day = daySelect.value;
    const cellDay = cell.getAttribute('data-day');
    const time = cell.getAttribute('data-time');

    if (!day) {
        alert('Please select a day first');
        return;
    }

    if (cellDay !== day) {
        alert('Please click on the selected day column (' + day + ')');
        return;
    }

    // TWO-CLICK LOGIC
    if (!clickStartTime) {
        // FIRST CLICK: Set Start Time
        clickStartTime = time;
        selectedTimeStart = time;
        selectedTimeEnd = null;
        startTimeSelect.value = time;
        endTimeSelect.value = '';
        
        clearTimeHighlights();
        cell.classList.add('selected-cell');
   } else {
    // SECOND CLICK: Set End Time
    const startIdx = timeSlots.indexOf(clickStartTime);
    const currentIdx = timeSlots.indexOf(time);
    
    if (currentIdx <= startIdx) {
        alert('End time must be after start time. Please click a later time slot.');
        return;
    }

    // FIX: The end time is the slot AFTER the clicked cell
    // So if you click 9:30, end time becomes 10:00
    selectedTimeEnd = timeSlots[currentIdx + 1];
    
    if (!selectedTimeEnd) {
        alert('Cannot select beyond the last time slot');
        clickStartTime = null;
        clearTimeHighlights();
        return;
    }
    
    // FIX: Update both dropdown AND global variables
    selectedTimeStart = clickStartTime; // Make sure start is set
    endTimeSelect.value = selectedTimeEnd;
    startTimeSelect.value = clickStartTime; // Ensure dropdown shows correct start
    
    highlightTimeRange();
    
    clickStartTime = null; // Reset for next selection
    
    // Load available rooms and instructors
    loadRoomsAndInstructors();
    validateAddButton();
    onTimeChange();
}
}

function highlightTimeRange() {
    clearTimeHighlights();
    
    const day = daySelect.value;
    
    // Use the correct time variables
    const start = selectedTimeStart || startTimeSelect.value;
    const end = selectedTimeEnd || endTimeSelect.value;

    if (!day || !start) return;
    
    const startIdx = timeSlots.indexOf(start);
    
    if (!end) {
        // Just highlight start time
        const cell = document.querySelector(`#scheduleTable td[data-day="${day}"][data-time="${start}"]`);
        if (cell && !cell.querySelector('.schedule-block')) {
            cell.classList.add('selected-cell');
        }
        return;
    }
    
    const endIdx = timeSlots.indexOf(end);
    
    // FIX: Highlight from start to end (exclusive of end)
    for (let i = startIdx; i < endIdx; i++) {
        const time = timeSlots[i];
        const cell = document.querySelector(`#scheduleTable td[data-day="${day}"][data-time="${time}"]`);
        if (cell && !cell.querySelector('.schedule-block')) {
            cell.classList.remove('highlight-day');
            cell.classList.add('selected-cell');
        }
    }
}

function highlightDayColumn(day) {
    document.querySelectorAll('#scheduleTable th').forEach(th => {
        th.classList.remove('highlight-day');
    });
    document.querySelectorAll('#scheduleTable td[data-day]').forEach(td => {
        td.classList.remove('highlight-day');
    });
    
    if (day) {
        const header = document.querySelector(`#scheduleTable th[data-day="${day}"]`);
        if (header) header.classList.add('highlight-day');
        
        document.querySelectorAll(`#scheduleTable td[data-day="${day}"]`).forEach(td => {
            if (!td.querySelector('.schedule-block')) {
                td.classList.add('highlight-day');
            }
        });
    }
}

function clearTimeHighlights() {
    document.querySelectorAll('#scheduleTable td[data-day]').forEach(td => {
        td.classList.remove('highlight-time', 'selected-cell');
    });
}

function clearHighlights() {
    document.querySelectorAll('#scheduleTable th').forEach(th => {
        th.classList.remove('highlight-day');
    });
    document.querySelectorAll('#scheduleTable td[data-day]').forEach(td => {
        td.classList.remove('highlight-day', 'highlight-time', 'selected-cell');
    });
}

// Add Schedule
function addScheduleToList() {
    const schedule = {
        id: Date.now(),
        program_id: programSelect.value,
        section_id: sectionSelect.value,
        semester: semesterSelect.value,
        curriculum_id: curriculumSelect.value,
        specialization_id: specializationSelect.value || null,
        day_of_week: daySelect.value,
        time_start: selectedTimeStart || startTimeSelect.value,
        time_end: selectedTimeEnd || endTimeSelect.value,
        room_id: roomSelect.value,
        room_text: roomSelect.selectedOptions[0].text.replace(' (Already scheduled)', ''),
        instructor_id: instructorSelect.value,
        instructor_text: instructorSelect.selectedOptions[0].text.replace(' (Already scheduled)', ''),
        subject_id: subjectSelect.value,
        subject_text: subjectSelect.selectedOptions[0].text,
        subject_code: subjectSelect.selectedOptions[0].text.split(' - ')[0],
        color: scheduleColors[colorIndex++ % scheduleColors.length]
    };
    
    if (!validateScheduleDuration(schedule)) return;
    if (!validateWeeklyHours(schedule)) return;
    if (checkClientConflicts(schedule)) return;
    
    saveToHistory();
    scheduleData.push(schedule);
    updateUI();
    clearScheduleForm();
    
    alert('Schedule added! Add more or click "Save All Schedules".');
}

function validateScheduleDuration(schedule) {
    const startIdx = timeSlots.indexOf(schedule.time_start);
    const endIdx = timeSlots.indexOf(schedule.time_end);
    
    if (endIdx <= startIdx) {
        alert('End time must be after start time');
        return false;
    }
    
    if (endIdx - startIdx < 1) {
        alert('Minimum duration is 30 minutes');
        return false;
    }
    
    return true;
}

function validateWeeklyHours(schedule) {
    const startIdx = timeSlots.indexOf(schedule.time_start);
    const endIdx = timeSlots.indexOf(schedule.time_end);
    const duration = (endIdx - startIdx) * 0.5;
    
    const weeklyHours = scheduleData
        .filter(s => 
            s.subject_id === schedule.subject_id && 
            s.section_id === schedule.section_id &&
            s.id !== schedule.id // Exclude current schedule when editing
        )
        .reduce((sum, s) => {
            const sIdx = timeSlots.indexOf(s.time_start);
            const eIdx = timeSlots.indexOf(s.time_end);
            return sum + (eIdx - sIdx) * 0.5;
        }, 0) + duration;
    
    if (weeklyHours > 4) { 
        alert('Subject cannot exceed 4 hours per week for this section');
        return false;
    }
    
    return true;
}
function checkClientConflicts(schedule, excludeIndex = null) {
    for (let i = 0; i < scheduleData.length; i++) {
        const item = scheduleData[i];
        
        // Skip if this is the schedule being edited
        if (excludeIndex !== null && i === excludeIndex) continue;
        if (item.id === schedule.id) continue;
        if (item.day_of_week !== schedule.day_of_week) continue;
        
        const existStart = timeSlots.indexOf(item.time_start);
        const existEnd = timeSlots.indexOf(item.time_end);
        const newStart = timeSlots.indexOf(schedule.time_start);
        const newEnd = timeSlots.indexOf(schedule.time_end);
        
        const overlap = newStart < existEnd && newEnd > existStart;
        
        if (overlap) {
            if (item.section_id === schedule.section_id) {
                alert(`Conflict: Section is already scheduled for ${item.subject_code} from ${formatTime(item.time_start)} to ${formatTime(item.time_end)} on ${schedule.day_of_week}.`);
                return true;
            }
            if (item.room_id === schedule.room_id) {
                alert(`Conflict: Room ${schedule.room_text} is already occupied from ${formatTime(item.time_start)} to ${formatTime(item.time_end)} on ${schedule.day_of_week}.`);
                return true;
            }
            if (item.instructor_id === schedule.instructor_id) {
                alert(`Conflict: Instructor ${schedule.instructor_text} is already teaching from ${formatTime(item.time_start)} to ${formatTime(item.time_end)} on ${schedule.day_of_week}.`);
                return true;
            }
        }
    }
    return false;
}

// History Management
function saveToHistory() {
    scheduleHistory = scheduleHistory.slice(0, historyIndex + 1);
    scheduleHistory.push(JSON.parse(JSON.stringify(scheduleData)));
    historyIndex++;
    updateHistoryButtons();
}

function undoSchedule() {
    if (historyIndex > 0) {
        historyIndex--;
        scheduleData = JSON.parse(JSON.stringify(scheduleHistory[historyIndex]));
        updateUI();
    }
}

function redoSchedule() {
    if (historyIndex < scheduleHistory.length - 1) {
        historyIndex++;
        scheduleData = JSON.parse(JSON.stringify(scheduleHistory[historyIndex]));
        updateUI();
    }
}

function updateHistoryButtons() {
    const undoBtn = document.getElementById('undoBtn');
    const redoBtn = document.getElementById('redoBtn');
    if (undoBtn) undoBtn.disabled = historyIndex <= 0;
    if (redoBtn) redoBtn.disabled = historyIndex >= scheduleHistory.length - 1;
}

function attachKeyboardShortcuts() {
    document.addEventListener('keydown', function(e) {
        if (e.ctrlKey && e.key === 'z') {
            e.preventDefault();
            undoSchedule();
        } else if (e.ctrlKey && e.key === 'y') {
            e.preventDefault();
            redoSchedule();
        }
    });
}

// Edit & Delete
 // Add this global variable at top with other globals

function loadScheduleForEdit(index) {
    const schedule = scheduleData[index];
    if (!schedule) return;
    
    editingScheduleIndex = index; // Track which schedule we're editing
    
    console.log('Loading schedule for edit:', schedule);
    
    // 1. Set day and highlight column
    daySelect.value = schedule.day_of_week;
    unlock('daySelect');
    highlightDayColumn(schedule.day_of_week);
    
    // 2. Set times
    selectedTimeStart = schedule.time_start;
    selectedTimeEnd = schedule.time_end;
    clickStartTime = null;
    startTimeSelect.value = schedule.time_start;
    endTimeSelect.value = schedule.time_end;
    unlock('startTimeSelect');
    unlock('endTimeSelect');
    
    highlightTimeRange();
    
    // 3. Load specializations first, then set value
    loadSpecializations().then(() => {
        if (schedule.specialization_id) {
            specializationSelect.value = schedule.specialization_id;
        }
        unlock('specializationSelect');
        
        // 4. After specialization is set, load subjects
        if (curriculumSelect.value && semesterSelect.value) {
            loadSubjects().then(() => {
                subjectSelect.value = schedule.subject_id;
                unlock('subjectSelect');
                validateAddButton();
            });
        }
        
        // 5. Load instructors (depends on specialization) - pass editing index
        loadInstructors(index).then(() => {
            const instructorOptions = Array.from(instructorSelect.options);
            const instructorOption = instructorOptions.find(opt => opt.value == schedule.instructor_id);
            if (instructorOption) {
                instructorOption.disabled = false;
                instructorSelect.value = schedule.instructor_id;
            }
            unlock('instructorSelect');
            validateAddButton();
        });
    });
    
    // 6. Load rooms with current time/day - pass editing index
    loadRooms(index).then(() => {
        const roomOptions = Array.from(roomSelect.options);
        const roomOption = roomOptions.find(opt => opt.value == schedule.room_id);
        if (roomOption) {
            roomOption.disabled = false;
            roomSelect.value = schedule.room_id;
        }
        unlock('roomSelect');
        validateAddButton();
    });
    
    // 7. Show both buttons - add "Update" and "Save as New"
    const addBtn = document.getElementById('btnAddSchedule');
    const btnContainer = addBtn.parentElement;
    
    // Check if update button already exists
    let updateBtn = document.getElementById('btnUpdateSchedule');
    if (!updateBtn) {
        updateBtn = document.createElement('button');
        updateBtn.id = 'btnUpdateSchedule';
        updateBtn.className = 'btn-add';
        updateBtn.style.backgroundColor = '#0275d8';
        btnContainer.insertBefore(updateBtn, addBtn);
    }
    
    updateBtn.textContent = 'Update This Schedule';
    updateBtn.disabled = false;
    updateBtn.onclick = function() { updateScheduleInList(index); };
    updateBtn.style.display = 'inline-block';
    
    addBtn.textContent = 'Save as New';
    addBtn.disabled = false;
    
    alert('Schedule loaded. Click "Update This Schedule" to modify it, or "Save as New" to create another schedule.');
}
function updateScheduleInList(index) {
    const original = scheduleData[index];
    const schedule = {
        ...original,
        day_of_week: daySelect.value,
        time_start: selectedTimeStart || startTimeSelect.value,
        time_end: selectedTimeEnd || endTimeSelect.value,
        room_id: roomSelect.value,
        room_text: roomSelect.selectedOptions[0].text.replace(' (Occupied)', ''),
        instructor_id: instructorSelect.value,
        instructor_text: instructorSelect.selectedOptions[0].text.replace(' (Occupied)', ''),
        subject_id: subjectSelect.value,
        subject_text: subjectSelect.selectedOptions[0].text,
        subject_code: subjectSelect.selectedOptions[0].text.split(' - ')[0]
    };
    
    if (!validateScheduleDuration(schedule)) return;
    if (!validateWeeklyHours(schedule)) return;
    if (checkClientConflicts(schedule, index)) return;
    
    // If schedule has a database ID, update it in the database immediately
    if (schedule.schedule_id) {
        if (!confirm('Update this schedule in the database?')) return;
        
        const updateBtn = document.getElementById('btnUpdateSchedule');
        if (updateBtn) {
            updateBtn.disabled = true;
            updateBtn.textContent = 'Updating...';
        }
        
        const payload = {
            schedule_id: schedule.schedule_id,
            day_of_week: schedule.day_of_week,
            time_start: schedule.time_start,
            time_end: schedule.time_end,
            room_id: parseInt(schedule.room_id),
            instructor_id: parseInt(schedule.instructor_id),
            subject_id: parseInt(schedule.subject_id),
            specialization_id: schedule.specialization_id ? parseInt(schedule.specialization_id) : null
        };
        
        fetch('update_schedule.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                saveToHistory();
                scheduleData[index] = schedule;
                updateUI();
                clearScheduleForm();
                alert('Schedule updated in database successfully!');
            } else {
                alert('Error updating schedule: ' + (data.message || 'Unknown error'));
                if (updateBtn) {
                    updateBtn.disabled = false;
                    updateBtn.textContent = 'Update This Schedule';
                }
            }
        })
        .catch(error => {
            console.error('Update error:', error);
            alert('Network error: ' + error.message);
            if (updateBtn) {
                updateBtn.disabled = false;
                updateBtn.textContent = 'Update This Schedule';
            }
        });
    } else {
        // Not saved to database yet, just update in memory
        saveToHistory();
        scheduleData[index] = schedule;
        updateUI();
        clearScheduleForm();
        alert('Schedule updated successfully!');
    }
}

function removeScheduleFromList(index) {
    if (confirm('Remove this schedule from the list?')) {
        saveToHistory();
        scheduleData.splice(index, 1);
        updateUI();
    }
}
// NEW FUNCTION: Delete individual schedule from database
function deleteScheduleFromDatabase(scheduleId, index) {
    if (!scheduleId) {
        // If no schedule_id, it's not saved yet, just remove from list
        removeScheduleFromList(index);
        return;
    }
    
    if (!confirm('Delete this schedule from the database? This cannot be undone.')) {
        return;
    }
    
    fetch('delete_schedule.php', {
        method: 'POST',
        headers: { 
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({ schedule_id: scheduleId })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Schedule deleted successfully!');
            removeScheduleFromList(index);
        } else {
            alert('Error deleting schedule: ' + (data.message || 'Unknown error'));
        }
    })
    .catch(error => {
        console.error('Delete error:', error);
        alert('Network error: ' + error.message);
    });
}


// UI Update
function updateUI() {
    const countEl = document.getElementById('scheduleCount');
    if (countEl) countEl.textContent = scheduleData.length;
    
    const saveBtn = document.getElementById('saveAllBtn');
    if (saveBtn) saveBtn.disabled = scheduleData.length === 0;
    
    redrawScheduleGrid();
    updateScheduleList();
    updateColorLegend();
    updateHistoryButtons();
}

function redrawScheduleGrid() {
    document.querySelectorAll('#scheduleGridBody td[data-day]').forEach(td => {
        td.innerHTML = '';
        td.style.display = '';
        td.rowSpan = 1;
    });
    
    scheduleData.forEach((schedule, index) => {
        addScheduleBlockToGrid(schedule, index);
    });
}
function addScheduleBlockToGrid(schedule, index) {
    const startIdx = timeSlots.indexOf(schedule.time_start);
    const endIdx = timeSlots.indexOf(schedule.time_end);
    const rowSpan = endIdx - startIdx;
    
    console.log('Adding block:', schedule.subject_code, 'startIdx:', startIdx, 'endIdx:', endIdx, 'rowSpan:', rowSpan); // DEBUG
    
    if (rowSpan <= 0) {
        console.warn('Invalid rowSpan for schedule:', schedule); // DEBUG
        return;
    }
    
    const firstCell = document.querySelector(
        `#scheduleGridBody td[data-day="${schedule.day_of_week}"][data-time="${schedule.time_start}"]`
    );
    
    if (!firstCell) {
        console.warn('Cell not found for:', schedule.day_of_week, schedule.time_start); // DEBUG
        return;
    }
    
    console.log('Cell found, creating block'); // DEBUG
    
    // Set rowspan on the first cell
    firstCell.rowSpan = rowSpan;
    
    const block = document.createElement('div');
    block.className = 'schedule-block';
    block.style.backgroundColor = schedule.color;
    block.style.color = 'white';
    block.style.padding = '8px 4px';
    block.style.borderRadius = '4px';
    block.style.fontSize = '0.7em';
    block.style.fontWeight = 'bold';
    block.style.textAlign = 'center';
    block.style.cursor = 'pointer';
    block.style.height = '100%';
    block.style.width = '100%';
    block.style.display = 'flex';
    block.style.flexDirection = 'column';
    block.style.justifyContent = 'center';
    block.style.lineHeight = '1.3';
    block.style.boxSizing = 'border-box';
    block.setAttribute('data-schedule-index', index);
    
    block.innerHTML = `
        <strong style="font-size: 0.9em;">${schedule.subject_code}</strong><br>
        <small>${schedule.instructor_text}</small><br>
        <small>${schedule.room_text}</small><br>
        <small>${formatTime(schedule.time_start)}-${formatTime(schedule.time_end)}</small>
    `;
    
    block.addEventListener('click', function(e) {
        e.stopPropagation();
        loadScheduleForEdit(index);
    });
    
    firstCell.innerHTML = '';
    firstCell.appendChild(block);
    firstCell.style.padding = '0';
    firstCell.style.verticalAlign = 'middle';
    
    console.log('Block added successfully'); // DEBUG
    
    // Hide the cells that are merged
    for (let i = 1; i < rowSpan; i++) {
        const nextTime = timeSlots[startIdx + i];
        const nextCell = document.querySelector(
            `#scheduleGridBody td[data-day="${schedule.day_of_week}"][data-time="${nextTime}"]`
        );
        if (nextCell) {
            nextCell.style.display = 'none';
        }
    }
}
function updateScheduleList() {
    const container = document.getElementById('scheduleList');
    if (!container) return;
    
    container.innerHTML = `<h5>Added Schedules (<span id="scheduleCount">${scheduleData.length}</span>)</h5>`;
    
    if (scheduleData.length === 0) {
        container.innerHTML += '<p class="text-muted">No schedules added yet</p>';
        return;
    }
    
    scheduleData.forEach((schedule, index) => {
        const item = document.createElement('div');
        item.className = 'schedule-item';
        item.style.borderLeft = `4px solid ${schedule.color}`;
        item.innerHTML = `
            <div class="schedule-item-details">
                <strong>${schedule.day_of_week}</strong> ${formatTime(schedule.time_start)} - ${formatTime(schedule.time_end)}<br>
                <small>
                    Subject: ${schedule.subject_text}<br>
                    Instructor: ${schedule.instructor_text}<br>
                    Room: ${schedule.room_text}
                </small>
            </div>
            <button class="schedule-item-delete" onclick="deleteScheduleFromDatabase(${schedule.schedule_id || null}, ${index})">Delete</button>
        `;
        container.appendChild(item);
    });
}

function updateColorLegend() {
    const legend = document.getElementById('colorLegend');
    if (!legend) return;
    
    const uniqueSubjects = {};

    scheduleData.forEach(s => {
        if (!uniqueSubjects[s.subject_id]) {
            uniqueSubjects[s.subject_id] = {
                code: s.subject_code,
                color: s.color
            };
        }
    });

    legend.innerHTML = '';

    if (Object.keys(uniqueSubjects).length === 0) {
        legend.innerHTML = '<span class="text-muted">No schedules</span>';
        return;
    }

    Object.values(uniqueSubjects).forEach(subj => {
        const item = document.createElement('div');
        item.className = 'legend-item';
        item.innerHTML = `
            <div class="legend-color" style="background-color: ${subj.color}"></div>
            <span>${subj.code}</span>
        `;
        legend.appendChild(item);
    });
}

// Form Management
function clearScheduleForm() {
    editingScheduleIndex = null; // Reset editing mode
    
    daySelect.value = '';
    selectedTimeStart = null;
    selectedTimeEnd = null;
    clickStartTime = null;
    startTimeSelect.value = '';
    endTimeSelect.value = '';
    roomSelect.innerHTML = '<option value="">Select Room</option>';
    roomSelect.disabled = true;
    instructorSelect.innerHTML = '<option value="">Select Instructor</option>';
    instructorSelect.disabled = true;
    subjectSelect.value = '';
    clearTimeHighlights();
    clearHighlights();
    
    // Hide update button, show only "Add to List"
    const updateBtn = document.getElementById('btnUpdateSchedule');
    if (updateBtn) updateBtn.style.display = 'none';
    
    const addBtn = document.getElementById('btnAddSchedule');
    if (addBtn) addBtn.textContent = 'Add to List';
    
    validateAddButton();
}

function validateAddButton() {
    const allFilled = programSelect.value &&
        sectionSelect.value &&
        semesterSelect.value &&
        curriculumSelect.value &&
        daySelect.value &&
        (selectedTimeStart || startTimeSelect.value) &&
        (selectedTimeEnd || endTimeSelect.value) &&
        roomSelect.value &&
        instructorSelect.value &&
        subjectSelect.value;
    
    const addBtn = document.getElementById('btnAddSchedule');
    if (addBtn) addBtn.disabled = !allFilled;
}

// FIXED: Save All Schedules
function saveAllSchedules(e) {
    if (e) e.preventDefault();

  
    if (scheduleData.length === 0) {
        alert('Please add at least one schedule before saving');
        return;
    }

    if (!confirm(`Save ${scheduleData.length} schedule(s) to database?`)) return;

    const saveBtn = document.getElementById('saveAllBtn');
    if (saveBtn) {
        saveBtn.disabled = true;
        saveBtn.textContent = 'Saving...';
    }

    const payload = {
        section_id: parseInt(sectionSelect.value),
        semester: parseInt(semesterSelect.value),
        curriculum_id: parseInt(curriculumSelect.value),
        program_id: parseInt(programSelect.value),
        schedules: scheduleData.map(s => ({
    schedule_id: s.schedule_id || null, // Include existing schedule ID if editing
    day_of_week: s.day_of_week,
    time_start: s.time_start,
    time_end: s.time_end,
    room_id: parseInt(s.room_id),
    instructor_id: parseInt(s.instructor_id),
    subject_id: parseInt(s.subject_id),
    specialization_id: s.specialization_id ? parseInt(s.specialization_id) : null
}))
    };

    console.log('Sending payload:', payload); // DEBUG 1

    fetch('save_schedule.php', {
        method: 'POST',
        headers: { 
            'Content-Type': 'application/json',
            'Accept': 'application/json'
        },
        body: JSON.stringify(payload)
    })
    .then(response => {
        console.log('Response status:', response.status); // DEBUG 2
        return response.text();
    })
    .then(text => {
        console.log('Raw response:', text); // DEBUG 3 ← THIS IS THE IMPORTANT ONE
        try {
            const data = JSON.parse(text);
            if (data.success) {
    alert('All schedules saved successfully!');

    if (typeof showOverviewPage === 'function') {
        try {
            showOverviewPage();
        } catch (uiError) {
            console.error('UI transition failed:', uiError);
        }
    }
} else {
                alert('Error saving schedules: ' + (data.message || 'Unknown error'));
                if (saveBtn) {
                    saveBtn.disabled = false;
                    saveBtn.textContent = 'Save All Schedules';
                }
            }
        } catch (e) {
            console.error('JSON Parse Error:', e); // DEBUG 4
            console.error('Text that failed to parse:', text); // DEBUG 5
            alert('Server returned invalid response. Check console for details.');
            if (saveBtn) {
                saveBtn.disabled = false;
                saveBtn.textContent = 'Save All Schedules';
            }
        }
    })
    .catch(error => {
        console.error('Fetch error:', error); // DEBUG 6
        alert('Network error: ' + error.message);
        if (saveBtn) {
            saveBtn.disabled = false;
            saveBtn.textContent = 'Save All Schedules';
        }
    });
}
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('form').forEach(form => {
        form.addEventListener('submit', e => e.preventDefault());
    });
});

</script>

</body>
</html>