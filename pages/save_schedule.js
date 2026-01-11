// ==================== GLOBAL VARIABLES ====================
let scheduleData = [];
let undoStack = [];
let redoStack = [];
let selectedTimeStart = null;
let selectedTimeEnd = null;
let curriculumLocked = false;
let editingIndex = null;
let isDragging = false;
let dragStartCell = null;

const scheduleColors = [
  '#ffcccb', '#cce5ff', '#d4edda', '#fff3cd', '#e7d4f5', '#d4f1f4',
  '#ffd4d4', '#d4f0ff', '#ffe4cc', '#f5d4ff', '#ccf5f5', '#ffffcc'
];
let colorIndex = 0;

// ==================== KEYBOARD SHORTCUTS ====================
document.addEventListener('keydown', function(e) {
  if (e.ctrlKey && e.key === 'z') {
    e.preventDefault();
    undo();
  }
  if (e.ctrlKey && e.key === 'y') {
    e.preventDefault();
    redo();
  }
});

// ==================== FORM CASCADING LISTENERS ====================
document.getElementById('programSelect').addEventListener('change', function() {
  const programId = this.value;
  loadFormYearLevels(programId);
  loadSpecializations(programId);
  document.getElementById('curriculumSelect').innerHTML = '<option value="">Select Curriculum</option>';
  document.getElementById('sectionSelect').innerHTML = '<option value="">Select Section</option>';
});

document.getElementById('yearLevelSelect').addEventListener('change', function() {
  const programId = document.getElementById('programSelect').value;
  const yearLevel = this.value;
  if (programId && yearLevel) {
    loadFormSections(programId, yearLevel);
    loadCurricula(programId, yearLevel);
  }
});

document.getElementById('sectionSelect').addEventListener('change', function() {
  const sectionId = this.value;
  if (sectionId) checkSectionCurriculum(sectionId);
});

document.getElementById('semesterSelect').addEventListener('change', loadSubjects);
document.getElementById('curriculumSelect').addEventListener('change', loadSubjects);
document.getElementById('specializationSelect').addEventListener('change', function() {
  loadSubjects();
});

document.getElementById('daySelect').addEventListener('change', function() {
  highlightDayColumn(this.value);
  loadRoomsAndInstructors();
});

document.getElementById('timeStartSelect').addEventListener('change', function() {
  selectedTimeStart = this.value;
  if (selectedTimeStart && selectedTimeEnd) {
    if (!validateTimeRange(selectedTimeStart, selectedTimeEnd)) {
      alert('End time must be after start time with at least 30 minutes duration!');
      return;
    }
    highlightTimeRange();
    loadRoomsAndInstructors();
  }
  validateAddButton();
});

document.getElementById('timeEndSelect').addEventListener('change', function() {
  selectedTimeEnd = this.value;
  if (selectedTimeStart && selectedTimeEnd) {
    if (!validateTimeRange(selectedTimeStart, selectedTimeEnd)) {
      alert('End time must be after start time with at least 30 minutes duration!');
      this.value = '';
      selectedTimeEnd = null;
      return;
    }
    highlightTimeRange();
    loadRoomsAndInstructors();
  }
  validateAddButton();
});

['roomSelect', 'instructorSelect', 'subjectSelect'].forEach(id => {
  document.getElementById(id).addEventListener('change', validateAddButton);
});

// ==================== LOAD DATA FUNCTIONS ====================
function loadFormYearLevels(programId) {
  if (!programId) return;
  fetch(`get_year_levels.php?program_id=${programId}`)
    .then(response => response.json())
    .then(data => {
      const select = document.getElementById('yearLevelSelect');
      select.innerHTML = '<option value="">Select Year Level</option>';
      data.forEach(yearLevel => {
        const option = document.createElement('option');
        option.value = yearLevel;
        option.textContent = getYearLevelLabel(yearLevel);
        select.appendChild(option);
      });
    })
    .catch(error => console.error('Error:', error));
}

function loadFormSections(programId, yearLevel) {
  if (!programId || !yearLevel) return;
  fetch(`get_sections.php?program_id=${programId}&year_level=${yearLevel}`)
    .then(response => response.json())
    .then(data => {
      const select = document.getElementById('sectionSelect');
      select.innerHTML = '<option value="">Select Section</option>';
      data.forEach(section => {
        const option = document.createElement('option');
        option.value = section.section_id;
        option.textContent = section.section_code;
        select.appendChild(option);
      });
    })
    .catch(error => console.error('Error:', error));
}

function loadCurricula(programId, yearLevel) {
  if (!programId || !yearLevel) return;
  fetch(`get_curricula.php?program_id=${programId}&year_level=${yearLevel}`)
    .then(response => response.json())
    .then(data => {
      const select = document.getElementById('curriculumSelect');
      select.innerHTML = '<option value="">Select Curriculum</option>';
      data.forEach(curriculum => {
        const option = document.createElement('option');
        option.value = curriculum.curriculum_id;
        option.textContent = `${curriculum.description || curriculum.curriculum_name} (${curriculum.year_effective})`;
        select.appendChild(option);
      });
    })
    .catch(error => console.error('Error:', error));
}

function loadSpecializations(programId) {
  if (!programId) return;
  fetch(`get_specializations.php?program_id=${programId}`)
    .then(response => response.json())
    .then(data => {
      const select = document.getElementById('specializationSelect');
      select.innerHTML = '<option value="">Select Specialization (Optional)</option>';
      data.forEach(spec => {
        const option = document.createElement('option');
        option.value = spec.specialization_id;
        option.textContent = spec.specialization_name;
        select.appendChild(option);
      });
    })
    .catch(error => console.error('Error:', error));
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
        curriculumLocked = true;
        curriculumSelect.value = data.curriculum_id;
        curriculumSelect.disabled = true;
        semesterSelect.value = data.semester;
        semesterSelect.disabled = true;
        alertDiv.style.display = 'block';
        alertDiv.className = 'alert alert-warning';
        alertDiv.innerHTML = '<strong>Notice:</strong> Curriculum and semester are locked for this section.';
        loadSubjects();
      } else {
        curriculumLocked = false;
        curriculumSelect.disabled = false;
        semesterSelect.disabled = false;
        alertDiv.style.display = 'block';
        alertDiv.className = 'alert alert-info';
        alertDiv.innerHTML = '<strong>Info:</strong> First schedule for this section. Select curriculum and semester.';
      }
    })
    .catch(error => console.error('Error:', error));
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
      const select = document.getElementById('subjectSelect');
      select.innerHTML = '<option value="">Select Subject</option>';
      data.forEach(subject => {
        const option = document.createElement('option');
        option.value = subject.subject_id;
        option.textContent = `${subject.subject_code} - ${subject.subject_title} (${subject.units} units)`;
        select.appendChild(option);
      });
    })
    .catch(error => console.error('Error:', error));
}

function loadRoomsAndInstructors() {
  const day = document.getElementById('daySelect').value;
  const timeStart = selectedTimeStart;
  const timeEnd = selectedTimeEnd;
  
  if (!day || !timeStart || !timeEnd) return;
  
  // Load rooms with global availability check
  fetch(`get_available_rooms.php?day=${day}&time_start=${timeStart}&time_end=${timeEnd}`)
    .then(response => response.json())
    .then(data => {
      const select = document.getElementById('roomSelect');
      select.innerHTML = '<option value="">Select Room</option>';
      data.forEach(room => {
        const option = document.createElement('option');
        option.value = room.room_id;
        option.textContent = room.room_code + (room.room_type_name ? ` (${room.room_type_name})` : '');
        if (room.is_occupied) {
          option.disabled = true;
          option.textContent += ' - Already scheduled';
        }
        select.appendChild(option);
      });
    })
    .catch(error => console.error('Error:', error));
  
  // Load instructors with global availability check
  const specializationId = document.getElementById('specializationSelect').value;
  const programId = document.getElementById('programSelect').value;
  
  if (!specializationId || !programId) return;
  
  fetch(`get_instructors_by_specialization.php?specialization_id=${specializationId}&program_id=${programId}&day=${day}&time_start=${timeStart}&time_end=${timeEnd}`)
    .then(response => response.json())
    .then(data => {
      const select = document.getElementById('instructorSelect');
      select.innerHTML = '<option value="">Select Teacher</option>';
      data.forEach(instructor => {
        const option = document.createElement('option');
        option.value = instructor.instructor_id;
        option.textContent = instructor.name;
        if (instructor.is_occupied) {
          option.disabled = true;
          option.textContent += ' - Already scheduled';
        }
        select.appendChild(option);
      });
    })
    .catch(error => console.error('Error:', error));
}

// ==================== UI FUNCTIONS ====================
function highlightDayColumn(day) {
  document.querySelectorAll('#scheduleTable th').forEach(th => th.classList.remove('highlight-day'));
  document.querySelectorAll('#scheduleTable td[data-day]').forEach(td => td.classList.remove('highlight-day'));
  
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

function clearHighlights() {
  document.querySelectorAll('#scheduleTable th').forEach(th => th.classList.remove('highlight-day'));
  document.querySelectorAll('#scheduleTable td[data-day]').forEach(td => {
    td.classList.remove('highlight-day', 'selected-cell', 'dragging');
  });
}

function highlightTimeRange() {
  document.querySelectorAll('#scheduleTable td[data-day]').forEach(td => {
    td.classList.remove('selected-cell');
  });
  
  const day = document.getElementById('daySelect').value;
  if (!day || !selectedTimeStart || !selectedTimeEnd) return;
  
  const cells = document.querySelectorAll(`#scheduleTable td[data-day="${day}"]`);
  let inRange = false;
  
  cells.forEach(cell => {
    const cellTime = cell.getAttribute('data-time');
    if (cellTime === selectedTimeStart) inRange = true;
    if (inRange && !cell.querySelector('.schedule-block')) {
      cell.classList.remove('highlight-day');
      cell.classList.add('selected-cell');
    }
    if (cellTime === selectedTimeEnd) inRange = false;
  });
}

// ==================== DRAG & DROP ====================
document.getElementById('scheduleGridBody').addEventListener('mousedown', function(e) {
  const cell = e.target.closest('td[data-time]');
  if (!cell || cell.querySelector('.schedule-block')) return;
  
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
  
  isDragging = true;
  dragStartCell = cell;
  const time = cell.getAttribute('data-time');
  
  selectedTimeStart = time;
  document.getElementById('timeStartSelect').value = time;
  cell.classList.add('dragging');
});

document.getElementById('scheduleGridBody').addEventListener('mouseover', function(e) {
  if (!isDragging) return;
  
  const cell = e.target.closest('td[data-time]');
  if (!cell || !dragStartCell) return;
  
  const day = document.getElementById('daySelect').value;
  const cellDay = cell.getAttribute('data-day');
  
  if (cellDay !== day) return;
  
  // Clear previous dragging highlights
  document.querySelectorAll('.dragging').forEach(c => c.classList.remove('dragging'));
  
  const startTime = dragStartCell.getAttribute('data-time');
  const currentTime = cell.getAttribute('data-time');
  
  // Highlight range
  const cells = document.querySelectorAll(`#scheduleTable td[data-day="${day}"]`);
  let inRange = false;
  
  cells.forEach(c => {
    const cTime = c.getAttribute('data-time');
    if (cTime === startTime) inRange = true;
    if (inRange && !c.querySelector('.schedule-block')) {
      c.classList.add('dragging');
    }
    if (cTime === currentTime) inRange = false;
  });
});

document.addEventListener('mouseup', function(e) {
  if (!isDragging) return;
  
  const cell = e.target.closest('td[data-time]');
  if (cell && dragStartCell) {
    const day = document.getElementById('daySelect').value;
    const cellDay = cell.getAttribute('data-day');
    
    if (cellDay === day) {
      const endTime = cell.getAttribute('data-time');
      
      if (validateTimeRange(selectedTimeStart, endTime)) {
        selectedTimeEnd = endTime;
        document.getElementById('timeEndSelect').value = endTime;
        highlightTimeRange();
        loadRoomsAndInstructors();
        validateAddButton();
      } else {
        alert('Invalid time range. End time must be after start time with minimum 30 minutes.');
      }
    }
  }
  
  // Clear dragging state
  document.querySelectorAll('.dragging').forEach(c => c.classList.remove('dragging'));
  isDragging = false;
  dragStartCell = null;
});

// ==================== CLICK SCHEDULE BLOCK TO EDIT ====================
document.addEventListener('click', function(e) {
  const block = e.target.closest('.schedule-block');
  if (block) {
    const index = parseInt(block.getAttribute('data-schedule-index'));
    loadScheduleForEdit(index);
  }
});

// ==================== TIME VALIDATION ====================
function validateTimeRange(startTime, endTime) {
  if (!startTime || !endTime) return false;
  
  const start = timeToMinutes(startTime);
  const end = timeToMinutes(endTime);
  
  return end > start && (end - start) >= 30;
}

function timeToMinutes(time) {
  const [hours, minutes] = time.split(':').map(Number);
  return hours * 60 + minutes;
}

function calculateDuration(startTime, endTime) {
  const start = timeToMinutes(startTime);
  const end = timeToMinutes(endTime);
  return (end - start) / 30; // Returns number of 30-min slots
}

function formatTime(time24) {
  const [hour, min] = time24.split(':');
  const h = parseInt(hour);
  const ampm = h >= 12 ? 'PM' : 'AM';
  const h12 = h % 12 || 12;
  return `${h12}:${min} ${ampm}`;
}

function validateAddButton() {
  const allFilled = document.getElementById('programSelect').value && 
                   document.getElementById('sectionSelect').value && 
                   document.getElementById('semesterSelect').value && 
                   document.getElementById('curriculumSelect').value && 
                   document.getElementById('daySelect').value && 
                   selectedTimeStart && 
                   selectedTimeEnd && 
                   document.getElementById('roomSelect').value && 
                   document.getElementById('instructorSelect').value && 
                   document.getElementById('subjectSelect').value;
  
  document.getElementById('btnAddSchedule').disabled = !allFilled;
}

// ==================== ADD/UPDATE SCHEDULE ====================
function handleAddOrUpdate() {
  const day = document.getElementById('daySelect').value;
  const timeStart = selectedTimeStart;
  const timeEnd = selectedTimeEnd;
  const room = document.getElementById('roomSelect').value;
  const instructor = document.getElementById('instructorSelect').value;
  const subject = document.getElementById('subjectSelect').value;
  
  const roomText = document.getElementById('roomSelect').options[document.getElementById('roomSelect').selectedIndex].text;
  const instructorText = document.getElementById('instructorSelect').options[document.getElementById('instructorSelect').selectedIndex].text;
  const subjectText = document.getElementById('subjectSelect').options[document.getElementById('subjectSelect').selectedIndex].text;
  const subjectCode = subjectText.split(' - ')[0];
  
  // Validate subject hours (max 3 hours per week)
  if (!validateSubjectHours(subject, timeStart, timeEnd, editingIndex)) {
    return;
  }
  
  // Check conflicts
  const hasConflict = scheduleData.some((item, idx) => {
    if (editingIndex !== null && idx === editingIndex) return false;
    if (item.day_of_week !== day) return false;
    
    const existingStart = timeToMinutes(item.time_start);
    const existingEnd = timeToMinutes(item.time_end);
    const newStart = timeToMinutes(timeStart);
    const newEnd = timeToMinutes(timeEnd);
    
    const timeOverlap = (newStart < existingEnd && newEnd > existingStart);
    
    if (timeOverlap) {
      if (item.room_id == room) {
        alert(`Conflict: Room ${roomText} is already used on ${day} at this time`);
        return true;
      }
      if (item.instructor_id == instructor) {
        alert(`Conflict: Instructor ${instructorText} is already scheduled on ${day} at this time`);
        return true;
      }
    }
    return false;
  });
  
  if (hasConflict) return;
  
  // Assign random color
  const color = scheduleColors[colorIndex % scheduleColors.length];
  colorIndex++;
  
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
    subject_code: subjectCode,
    color: color
  };
  
  if (editingIndex !== null) {
    // Update existing schedule
    scheduleData[editingIndex] = scheduleItem;
    editingIndex = null;
    document.getElementById('formTitle').textContent = 'Add Schedule Entry';
    document.getElementById('btnText').textContent = 'Add to List';
    alert('Schedule updated!');
  } else {
    // Add new schedule (save state for undo)
    undoStack.push(JSON.parse(JSON.stringify(scheduleData)));
    redoStack = [];
    scheduleData.push(scheduleItem);
    alert('Schedule added to list!');
  }
  
  redrawAllScheduleBlocks();
  updateScheduleList();
  updateColorLegend();
  clearScheduleForm();
  updateUndoRedoButtons();
}

function validateSubjectHours(subjectId, newStart, newEnd, excludeIndex = null) {
  const newDuration = (timeToMinutes(newEnd) - timeToMinutes(newStart)) / 60;
  
  let totalHours = newDuration;
  
  scheduleData.forEach((item, idx) => {
    if (excludeIndex !== null && idx === excludeIndex) return;
    if (item.subject_id == subjectId) {
      const duration = (timeToMinutes(item.time_end) - timeToMinutes(item.time_start)) / 60;
      totalHours += duration;
    }
  });
  
  if (totalHours > 3) {
    const alertDiv = document.getElementById('validationAlert');
    alertDiv.style.display = 'block';
    alertDiv.innerHTML = `<strong>⚠️ Validation Error:</strong> Subject cannot exceed 3 hours per week. Current total would be ${totalHours} hours.`;
    setTimeout(() => { alertDiv.style.display = 'none'; }, 5000);
    return false;
  }
  
  return true;
}

// ==================== SCHEDULE VISUALIZATION ====================
function addScheduleBlockToTable(item, index) {
  const duration = calculateDuration(item.time_start, item.time_end);
  
  const firstCell = document.querySelector(`#scheduleTable td[data-day="${item.day_of_week}"][data-time="${item.time_start}"]`);
  if (!firstCell) return;
  
  const block = document.createElement('div');
  block.className = 'schedule-block';
  block.setAttribute('data-schedule-index', index);
  block.style.backgroundColor = item.color;
  block.innerHTML = `
    <strong>${item.subject_code}</strong><br>
    <small>${item.instructor_text.split(' ').map(n => n[0]).join('')}</small><br>
    <small>${item.room_text}</small>
  `;
  
  firstCell.innerHTML = '';
  firstCell.appendChild(block);
  firstCell.style.position = 'relative';
  
  // Hide cells below if multi-slot
  if (duration > 1) {
    const cells = document.querySelectorAll(`#scheduleTable td[data-day="${item.day_of_week}"]`);
    let found = false;
    let count = 0;
    
    cells.forEach(cell => {
      if (cell.getAttribute('data-time') === item.time_start) found = true;
      if (found && count > 0 && count < duration) {
        cell.style.display = 'none';
      }
      if (found) count++;
    });
  }
}

function loadScheduleForEdit(index) {
  const schedule = scheduleData[index];
  if (!schedule) return;
  
  // Remove editing class from all blocks
  document.querySelectorAll('.schedule-block').forEach(b => b.classList.remove('editing'));
  
  // Add editing class to current block
  const block = document.querySelector(`.schedule-block[data-schedule-index="${index}"]`);
  if (block) block.classList.add('editing');
  
  editingIndex = index;
  
  // Populate form
  document.getElementById('daySelect').value = schedule.day_of_week;
  highlightDayColumn(schedule.day_of_week);
  
  selectedTimeStart = schedule.time_start;
  selectedTimeEnd = schedule.time_end;
  document.getElementById('timeStartSelect').value = schedule.time_start;
  document.getElementById('timeEndSelect').value = schedule.time_end;
  
  highlightTimeRange();
  
  // Load dropdowns then select values
  loadRoomsAndInstructors();
  
  setTimeout(() => {
    document.getElementById('roomSelect').value = schedule.room_id;
    document.getElementById('instructorSelect').value = schedule.instructor_id;
    document.getElementById('subjectSelect').value = schedule.subject_id;
    validateAddButton();
  }, 500);
  
  // Change button text
  document.getElementById('formTitle').textContent = 'Edit Schedule Entry';
  document.getElementById('btnText').textContent = 'Update';
}

function updateScheduleList() {
  const listContainer = document.getElementById('scheduleList');
  document.getElementById('scheduleListCount').textContent = scheduleData.length;
  document.getElementById('scheduleCount').innerHTML = `<i class="bi bi-list-check"></i> ${scheduleData.length} schedules`;
  
  listContainer.innerHTML = `<h6>Added Schedules (<span id="scheduleListCount">${scheduleData.length}</span>)</h6>`;
  
  scheduleData.forEach((item, index) => {
    const scheduleItem = document.createElement('div');
    scheduleItem.className = 'schedule-item';
    scheduleItem.style.borderLeftColor = item.color;
    scheduleItem.innerHTML = `
      <div class="schedule-item-details">
        <strong>${item.day_of_week}</strong> ${formatTime(item.time_start)} - ${formatTime(item.time_end)}<br>
        <small>
          ${item.subject_text}<br>
          Teacher: ${item.instructor_text} | Room: ${item.room_text}
        </small>
      </div>
      <div class="schedule-item-actions">
        <button class="schedule-item-edit" onclick="loadScheduleForEdit(${index})">
          <i class="bi bi-pencil"></i>
        </button>
        <button class="schedule-item-delete" onclick="removeScheduleFromList(${index})">
          <i class="bi bi-trash"></i>
        </button>
      </div>
    `;
    listContainer.appendChild(scheduleItem);
  });
}

function removeScheduleFromList(index) {
  if (confirm('Remove this schedule from the list?')) {
    undoStack.push(JSON.parse(JSON.stringify(scheduleData)));
    redoStack = [];
    scheduleData.splice(index, 1);
    redrawAllScheduleBlocks();
    updateScheduleList();
    updateColorLegend();
    updateUndoRedoButtons();
  }
}

function removeScheduleBlocksFromTable() {
  document.querySelectorAll('#scheduleTable td[data-day]').forEach(td => {
    td.style.display = '';
    td.innerHTML = '';
  });
}

function redrawAllScheduleBlocks() {
  removeScheduleBlocksFromTable();
  scheduleData.forEach((item, index) => {
    addScheduleBlockToTable(item, index);
  });
}

function clearScheduleForm() {
  document.getElementById('daySelect').value = '';
  selectedTimeStart = null;
  selectedTimeEnd = null;
  document.getElementById('timeStartSelect').value = '';
  document.getElementById('timeEndSelect').value = '';
  document.getElementById('roomSelect').innerHTML = '<option value="">Select Room</option>';
  document.getElementById('instructorSelect').innerHTML = '<option value="">Select Teacher</option>';
  document.getElementById('subjectSelect').value = '';
  
  // Remove editing state
  document.querySelectorAll('.schedule-block').forEach(b => b.classList.remove('editing'));
  editingIndex = null;
  document.getElementById('formTitle').textContent = 'Add Schedule Entry';
  document.getElementById('btnText').textContent = 'Add to List';
  
  clearHighlights();
  validateAddButton();
}

// ==================== COLOR LEGEND ====================
function updateColorLegend() {
  const legendDiv = document.getElementById('colorLegend');
  const legendItems = document.getElementById('legendItems');
  
  if (scheduleData.length === 0) {
    legendDiv.style.display = 'none';
    return;
  }
  
  legendDiv.style.display = 'block';
  legendItems.innerHTML = '';
  
  // Get unique subjects with their colors
  const uniqueSubjects = {};
  scheduleData.forEach(item => {
    if (!uniqueSubjects[item.subject_id]) {
      uniqueSubjects[item.subject_id] = {
        code: item.subject_code,
        color: item.color
      };
    }
  });
  
  Object.values(uniqueSubjects).forEach(subject => {
    const item = document.createElement('span');
    item.className = 'legend-item';
    item.style.backgroundColor = subject.color;
    item.textContent = subject.code;
    legendItems.appendChild(item);
  });
}

// ==================== UNDO/REDO ====================
function undo() {
  if (undoStack.length === 0) return;
  
  redoStack.push(JSON.parse(JSON.stringify(scheduleData)));
  scheduleData = undoStack.pop();
  
  redrawAllScheduleBlocks();
  updateScheduleList();
  updateColorLegend();
  updateUndoRedoButtons();
}

function redo() {
  if (redoStack.length === 0) return;
  
  undoStack.push(JSON.parse(JSON.stringify(scheduleData)));
  scheduleData = redoStack.pop();
  
  redrawAllScheduleBlocks();
  updateScheduleList();
  updateColorLegend();
  updateUndoRedoButtons();
}

function updateUndoRedoButtons() {
  document.getElementById('btnUndo').disabled = undoStack.length === 0;
  document.getElementById('btnRedo').disabled = redoStack.length === 0;
}

// ==================== SAVE ALL ====================
function saveAllSchedules() {
  if (scheduleData.length === 0) {
    alert('Please add at least one schedule entry');
    return;
  }
  
  const payload = {
    program_id: document.getElementById('programSelect').value,
    section_id: document.getElementById('sectionSelect').value,
    semester: document.getElementById('semesterSelect').value,
    curriculum_id: document.getElementById('curriculumSelect').value,
    specialization_id: document.getElementById('specializationSelect').value || null,
    schedules: scheduleData
  };

  fetch('save_schedule.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(payload)
  })
  .then(response => response.json())
  .then(data => {
    if (data.success) {
      alert('Schedules saved successfully!');
      window.location.href = 'schedule_overview.php';
    } else {
      alert('Error saving schedules: ' + (data.message || 'Unknown error'));
    }
  })
  .catch(error => {
    console.error('Error:', error);
    alert('An error occurred while saving schedules');
  });
}

// ==================== UTILITY FUNCTIONS ====================
function getYearLevelLabel(yearLevel) {
  const labels = { '1': '1st Year', '2': '2nd Year', '3': '3rd Year', '4': '4th Year', '5': '5th Year' };
  return labels[yearLevel] || `${yearLevel} Year`;
}
