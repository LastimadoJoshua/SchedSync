<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php"); 
    exit(); 
}
include '../db_connect.php';
include '../auth.php';
restrict_access(['admin','instructor']);

// Fetch Programs
$programs_query = "SELECT program_id, program_code, program_name FROM program WHERE archived = 0 ORDER BY program_name";
$programs_result = mysqli_query($conn, $programs_query);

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
  <title>Admin Dashboard - Schedule Overview</title>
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

    .btn-export:disabled {
      background-color: #ccc;
      cursor: not-allowed;
    }

    .schedule-table {
      background: white;
      border-radius: 10px;
      overflow: hidden;
      box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }

    .schedule-table table {
      margin: 0;
      font-size: 0.85em;
    }

    .schedule-table th {
      background-color: #f8f9fa;
      border: 1px solid #dee2e6;
      padding: 10px 8px;
      text-align: center;
      font-weight: bold;
      white-space: nowrap;
    }

    .schedule-table td {
      border: 1px solid #dee2e6;
      padding: 4px;
      text-align: center;
      vertical-align: middle;
      height: 35px;
      position: relative;
    }

    .schedule-table td:first-child {
      font-weight: bold;
      background-color: #f8f9fa;
      font-size: 0.75em;
      width: 80px;
    }

    .schedule-block {
      padding: 6px 4px;
      border-radius: 4px;
      font-size: 0.7em;
      font-weight: bold;
      height: 100%;
      width: 100%;
      display: flex;
      flex-direction: column;
      justify-content: center;
      align-items: center;
      text-align: center;
      line-height: 1.2;
      color: white;
      box-sizing: border-box;
    }

    .schedule-block strong {
      font-size: 0.9em;
      display: block;
      margin-bottom: 2px;
    }

    .schedule-block small {
      font-size: 0.85em;
      display: block;
    }

    /* Color variations */
    .color-1 { background-color: #FF6B6B; }
    .color-2 { background-color: #4ECDC4; }
    .color-3 { background-color: #45B7D1; }
    .color-4 { background-color: #FFA07A; }
    .color-5 { background-color: #98D8C8; }
    .color-6 { background-color: #F7DC6F; color: #333; }
    .color-7 { background-color: #BB8FCE; }
    .color-8 { background-color: #85C1E2; }
    .color-9 { background-color: #F8B739; color: #333; }
    .color-10 { background-color: #52B788; }
    .color-11 { background-color: #FF85A1; }
    .color-12 { background-color: #5DADE2; }
    .color-13 { background-color: #FAA460; }
    .color-14 { background-color: #AED6F1; color: #333; }
    .color-15 { background-color: #F1948A; }

    .no-schedule {
      color: #999;
      font-style: italic;
      font-size: 0.9em;
    }

    .schedule-info {
      background: #e7f3ff;
      padding: 15px;
      border-radius: 8px;
      margin-bottom: 20px;
      border-left: 4px solid #0275d8;
    }

    .schedule-info h5 {
      margin: 0 0 5px 0;
      color: #0275d8;
    }

    .schedule-info p {
      margin: 0;
      font-size: 0.9em;
    }

    .color-legend {
      background: white;
      padding: 15px;
      border-radius: 8px;
      margin-top: 20px;
      box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }

    .color-legend h6 {
      margin-bottom: 10px;
      font-weight: bold;
    }

    .legend-items {
      display: flex;
      flex-wrap: wrap;
      gap: 10px;
    }

    .legend-item {
      display: flex;
      align-items: center;
      gap: 8px;
      padding: 5px 10px;
      background: #f8f9fa;
      border-radius: 5px;
      font-size: 0.85em;
    }

    .legend-color {
      width: 20px;
      height: 20px;
      border-radius: 3px;
      border: 1px solid rgba(0,0,0,0.1);
    }
  </style>
</head>
<body>

  <?php include '../menu-header-sidebar/header.php'; ?> 

  <div class="d-flex">
    <?php if ($_SESSION['role'] === 'admin'): ?>
      <?php include '../menu-header-sidebar/adminsidebar1.php'; ?> 
<?php endif; ?>
<?php if ($_SESSION['role'] === 'instructor'): ?>
 <?php include '../teacher_components/sidebar.php' ?> 
 <?php endif; ?>
      <div class="flex-grow-1 p-4">
        
        <!-- Schedule Overview Page -->
        <div id="overviewPage">
          <div class="p-1 border bg-white rounded mb-4">
            <div class="date-container d-flex justify-content-between align-items-center p-3 shadow-sm rounded">
              <div class="date-left">
                <h2 class="h5 d-flex align-items-center mb-1">
                  <i class="bi bi-calendar-week me-2"></i>Schedule Overview
                </h2>
                <p class="mb-0 text-muted">View class schedules by program and section</p>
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
              
              <button class="btn btn-primary" onclick="loadOverviewSchedule()">
                <i class="bi bi-eye"></i> View Schedule
              </button>
              
              <button class="btn-export" id="exportBtn" onclick="exportScheduleToPDF()" disabled>
                <i class="bi bi-download"></i> Export to PDF
              </button>
            </div>
          <?php if ($_SESSION['role'] === 'admin'): ?>
  <a href="schedulemanager.php" class="btn-manage">
    <i class="bi bi-plus-circle"></i> Manage Schedule
  </a>
<?php endif; ?>

          </div>

          <!-- Schedule Info Display -->
          <div id="scheduleInfo" class="schedule-info" style="display: none;">
            <h5><i class="bi bi-info-circle"></i> Schedule Details</h5>
            <p id="scheduleDetails"></p>
          </div>

          <div class="schedule-table">
            <table class="table table-bordered mb-0" id="overviewScheduleTable">
              <thead>
                <tr>
                  <th style="width: 80px;">Time</th>
                  <th>Monday</th>
                  <th>Tuesday</th>
                  <th>Wednesday</th>
                  <th>Thursday</th>
                  <th>Friday</th>
                  <th>Saturday</th>
                </tr>
              </thead>
              <tbody id="overviewScheduleBody">
                <?php 
                // Generate 30-minute intervals from 7:00 AM to 9:00 PM
                for ($hour = 7; $hour <= 21; $hour++): 
                  for ($min = 0; $min < 60; $min += 30):
                    if ($hour == 21 && $min > 0) break;
                    $time_24 = sprintf("%02d:%02d", $hour, $min);
                    $time_12 = date("g:i A", strtotime($time_24));
                ?>
                <tr data-time="<?php echo $time_24; ?>">
                  <td><?php echo $time_12; ?></td>
                  <td data-day="Monday" data-time="<?php echo $time_24; ?>"></td>
                  <td data-day="Tuesday" data-time="<?php echo $time_24; ?>"></td>
                  <td data-day="Wednesday" data-time="<?php echo $time_24; ?>"></td>
                  <td data-day="Thursday" data-time="<?php echo $time_24; ?>"></td>
                  <td data-day="Friday" data-time="<?php echo $time_24; ?>"></td>
                  <td data-day="Saturday" data-time="<?php echo $time_24; ?>"></td>
                </tr>
                <?php 
                  endfor;
                endfor; 
                ?>
              </tbody>
            </table>
          </div>

          <!-- Color Legend -->
          <div id="colorLegend" class="color-legend" style="display: none;">
            <h6><i class="bi bi-palette"></i> Subject Legend</h6>
            <div class="legend-items" id="legendItems"></div>
          </div>
        </div>

      </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.31/jspdf.plugin.autotable.min.js"></script>
  <script>
    // Overview page functionality
    const overviewProgram = document.getElementById('overviewProgram');
    const overviewYearLevel = document.getElementById('overviewYearLevel');
    const overviewSection = document.getElementById('overviewSection');
    const exportBtn = document.getElementById('exportBtn');
    const scheduleInfo = document.getElementById('scheduleInfo');
    const scheduleDetails = document.getElementById('scheduleDetails');
    const colorLegend = document.getElementById('colorLegend');

    let currentScheduleData = [];
    let currentSectionInfo = {};

    // Generate time slots array
    const timeSlots = [];
    for (let h = 7; h <= 21; h++) {
      for (let m = 0; m < 60; m += 30) {
        if (h === 21 && m > 0) break;
        timeSlots.push(`${h.toString().padStart(2, '0')}:${m.toString().padStart(2, '0')}`);
      }
    }

    // Load sections when program and year level are selected
    overviewProgram.addEventListener('change', loadOverviewSections);
    overviewYearLevel.addEventListener('change', loadOverviewSections);

    function loadOverviewSections() {
      const programId = overviewProgram.value;
      const yearLevel = overviewYearLevel.value;
      
      overviewSection.innerHTML = '<option value="">Choose Section ▼</option>';
      exportBtn.disabled = true;
      clearScheduleDisplay();
      
      if (!programId || !yearLevel) return;
      
      fetch(`get_sections.php?program_id=${programId}&year_level=${yearLevel}`)
        .then(response => response.json())
        .then(data => {
          if (Array.isArray(data) && data.length > 0) {
            data.forEach(section => {
              overviewSection.add(new Option(section.section_code, section.section_id));
            });
          }
        })
        .catch(error => console.error('Error:', error));
    }

    function loadOverviewSchedule() {
      const sectionId = overviewSection.value;
      const programId = overviewProgram.value;
      const yearLevel = overviewYearLevel.value;
      
      if (!sectionId || !programId || !yearLevel) {
        alert('Please select program, year level, and section');
        return;
      }
      
      // Store section info
      currentSectionInfo = {
        program: overviewProgram.options[overviewProgram.selectedIndex].text,
        yearLevel: overviewYearLevel.options[overviewYearLevel.selectedIndex].text,
        section: overviewSection.options[overviewSection.selectedIndex].text
      };
      
      clearScheduleDisplay();
      
      console.log('Fetching schedules for section_id:', sectionId); // DEBUG
      
      fetch(`get_section_schedule.php?section_id=${sectionId}`)
        .then(response => {
          console.log('Response status:', response.status); // DEBUG
          return response.text(); // Get text first to see raw response
        })
        .then(text => {
          console.log('Raw response:', text); // DEBUG - THIS IS IMPORTANT
          try {
            const data = JSON.parse(text);
            console.log('Parsed data:', data); // DEBUG
            
            if (data.success && Array.isArray(data.schedules) && data.schedules.length > 0) {
              currentScheduleData = data.schedules;
              displayScheduleBlocks(data.schedules);
              displayScheduleInfo(data.schedules);
              exportBtn.disabled = false;
            } else {
              alert(data.message || 'No schedules found for this section');
              showNoScheduleMessage();
              exportBtn.disabled = true;
            }
          } catch (e) {
            console.error('JSON Parse Error:', e);
            console.error('Text that failed to parse:', text);
            alert('Server returned invalid response. Check console for details.');
          }
        })
        .catch(error => {
          console.error('Fetch error:', error);
          alert('Network error: ' + error.message);
        });
    }

    function clearScheduleDisplay() {
      document.querySelectorAll('#overviewScheduleBody td[data-day]').forEach(cell => {
        cell.innerHTML = '';
        cell.style.padding = '4px';
        cell.rowSpan = 1;
      });
      scheduleInfo.style.display = 'none';
      colorLegend.style.display = 'none';
    }

    function showNoScheduleMessage() {
      const centerCell = document.querySelector('#overviewScheduleBody tr:nth-child(8) td[data-day="Wednesday"]');
      if (centerCell) {
        centerCell.innerHTML = '<div class="no-schedule">No schedules found for this section</div>';
      }
    }

   function displayScheduleBlocks(schedules) {
  const colorClasses = ['color-1', 'color-2', 'color-3', 'color-4', 'color-5', 
                       'color-6', 'color-7', 'color-8', 'color-9', 'color-10',
                       'color-11', 'color-12', 'color-13', 'color-14', 'color-15'];
  let colorIndex = 0;
  const subjectColors = {};
  const subjectInfo = {};

  schedules.forEach(schedule => {

    // 🔥 FIX: normalize DB time (HH:MM:SS → HH:MM)
    schedule.time_start = schedule.time_start.substring(0, 5);
    schedule.time_end   = schedule.time_end.substring(0, 5);

    // Assign color to subject if not already assigned
    if (!subjectColors[schedule.subject_id]) {
      subjectColors[schedule.subject_id] = colorClasses[colorIndex++ % colorClasses.length];
      subjectInfo[schedule.subject_id] = {
        code: schedule.subject_code,
        title: schedule.subject_title,
        color: colorClasses[(colorIndex - 1) % colorClasses.length]
      };
    }

    const startIdx = timeSlots.indexOf(schedule.time_start);
    const endIdx = timeSlots.indexOf(schedule.time_end);
    const rowSpan = endIdx - startIdx;

    if (rowSpan <= 0) return;

    const firstCell = document.querySelector(
      `#overviewScheduleBody td[data-day="${schedule.day_of_week}"][data-time="${schedule.time_start}"]`
    );

    if (!firstCell) return;

    // Set rowspan
    firstCell.rowSpan = rowSpan;
    firstCell.style.padding = '0';

    const block = document.createElement('div');
    block.className = `schedule-block ${subjectColors[schedule.subject_id]}`;
    block.innerHTML = `
      <strong>${schedule.subject_code}</strong>
      <small>${schedule.instructor_name || 'TBA'}</small>
      <small>${schedule.room_code || 'TBA'}</small>
      <small>${formatTime(schedule.time_start)}-${formatTime(schedule.time_end)}</small>
    `;

    firstCell.appendChild(block);

    // Hide merged cells
    for (let i = 1; i < rowSpan; i++) {
      const nextTime = timeSlots[startIdx + i];
      const nextCell = document.querySelector(
        `#overviewScheduleBody td[data-day="${schedule.day_of_week}"][data-time="${nextTime}"]`
      );
      if (nextCell) {
        nextCell.style.display = 'none';
      }
    }
  });

  // Display legend
  displayLegend(subjectInfo);
}


    function displayScheduleInfo(schedules) {
      const totalSubjects = new Set(schedules.map(s => s.subject_id)).size;
      
      scheduleDetails.innerHTML = `
        <strong>${currentSectionInfo.program}</strong> - 
        ${currentSectionInfo.yearLevel} - 
        Section ${currentSectionInfo.section} | 
        ${totalSubjects} Subject${totalSubjects > 1 ? 's' : ''}
      `;
      scheduleInfo.style.display = 'block';
    }

    function displayLegend(subjectInfo) {
      const legendItems = document.getElementById('legendItems');
      legendItems.innerHTML = '';

      Object.values(subjectInfo).forEach(subject => {
        const item = document.createElement('div');
        item.className = 'legend-item';
        item.innerHTML = `
          <div class="legend-color ${subject.color}"></div>
          <span><strong>${subject.code}</strong> - ${subject.title}</span>
        `;
        legendItems.appendChild(item);
      });

      colorLegend.style.display = 'block';
    }

    function formatTime(time24hr) {
      if (!time24hr) return '';
      const [h, m] = time24hr.split(':').map(Number);
      const period = h >= 12 && h !== 24 ? 'PM' : 'AM';
      const hour = h % 12 || 12;
      const minutes = m.toString().padStart(2, '0');
      return `${hour}:${minutes} ${period}`;
    }

   function exportScheduleToPDF() {
  if (!currentScheduleData.length) {
    alert('Please load a schedule first');
    return;
  }

  const { jsPDF } = window.jspdf;
  const doc = new jsPDF('p', 'mm', 'a4');

  const days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

  /* ================= COLOR MAP ================= */

  const subjectColors = {};
  function getColor(subjectId) {
    if (!subjectColors[subjectId]) {
      const r = Math.floor(Math.random() * 120) + 120;
      const g = Math.floor(Math.random() * 120) + 120;
      const b = Math.floor(Math.random() * 120) + 120;
      subjectColors[subjectId] = [r, g, b];
    }
    return subjectColors[subjectId];
  }

  /* ================= HEADER ================= */

  doc.setFont('helvetica', 'bold');
  doc.setFontSize(12);
  doc.text('BULACAN POLYTECHNIC COLLEGE', 105, 10, { align: 'center' });

  doc.setFontSize(9);
  doc.text('POWERED BY SCHEDSYNC', 105, 16, { align: 'center' });

  /* ================= SECTION ROW ================= */

  doc.autoTable({
    startY: 18,
    theme: 'grid',
    styles: {
      fontSize: 8,
      halign: 'center',
      valign: 'middle',
      cellPadding: 1.5
    },
    body: [[
      { content: 'SECTION', styles: { fontStyle: 'bold' } },
      { content: currentSectionInfo.section, styles: { fontStyle: 'bold' } }
    ]],
    columnStyles: {
      0: { cellWidth: 35 },
      1: { cellWidth: 160 }
    }
  });

  /* ================= BUILD GRID ================= */

  const grid = {};
  currentScheduleData.forEach(s => {
    const start = s.time_start.substring(0, 5);
    const end = s.time_end.substring(0, 5);
    grid[`${s.day_of_week}-${start}`] = { ...s, start, end };
  });

  const body = [];
  const rowSpans = {};

  timeSlots.forEach(time => {
    const row = [{ content: formatTime(time), styles: { fontStyle: 'bold' } }];

    days.forEach(day => {
      const key = `${day}-${time}`;

      if (rowSpans[key]) {
        row.push({ content: '' });
        return;
      }

      if (grid[key]) {
        const s = grid[key];
        const startIdx = timeSlots.indexOf(s.start);
        const endIdx = timeSlots.indexOf(s.end);
        const span = endIdx - startIdx;

        for (let i = 1; i < span; i++) {
          rowSpans[`${day}-${timeSlots[startIdx + i]}`] = true;
        }

        const [r, g, b] = getColor(s.subject_id);

        row.push({
          content: `${s.subject_code}\n${s.room_code || ''}`,
          rowSpan: span,
          styles: {
            halign: 'center',
            valign: 'middle',
            fontSize: 7,
            fillColor: [r, g, b]
          }
        });
      } else {
        row.push('');
      }
    });

    body.push(row);
  });

  /* ================= MAIN TABLE ================= */

  doc.autoTable({
    startY: doc.lastAutoTable.finalY + 2,
    head: [[
      'TIME',
      'Mon',
      'Tue',
      'Wed',
      'Thu',
      'Fri',
      'Sat'
    ]],
    body,
    theme: 'grid',
    styles: {
      fontSize: 7,
      cellPadding: 1,
      overflow: 'linebreak'
    },
    headStyles: {
      fillColor: [210, 210, 210],
      textColor: 0,
      halign: 'center',
      fontStyle: 'bold'
    },
    columnStyles: {
      0: { cellWidth: 18 },
      1: { cellWidth: 29 },
      2: { cellWidth: 29 },
      3: { cellWidth: 29 },
      4: { cellWidth: 29 },
      5: { cellWidth: 29 },
      6: { cellWidth: 29 }
    },
    margin: { left: 7, right: 7 },
    pageBreak: 'avoid'
  });

  /* ================= FOOTER ================= */

  doc.setFontSize(6);
  doc.text(
    'Generated by SchedSync',
    105,
    292,
    { align: 'center' }
  );

  doc.save(`Schedule_${currentSectionInfo.section}.pdf`);
}

  </script>

</body>
</html>