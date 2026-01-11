// State Management
const state = {
    schedules: [],
    history: [],
    historyIndex: -1,
    selectedCells: [],
    isDragging: false,
    dragStart: null,
    colors: [
        '#FF6B6B', '#4ECDC4', '#45B7D1', '#FFA07A', '#98D8C8',
        '#F7DC6F', '#BB8FCE', '#85C1E2', '#F8B739', '#52B788',
        '#FF85A1', '#5DADE2', '#FAA460', '#AED6F1', '#F1948A'
    ],
    usedColors: {},
    currentColor: null,
    timeSlots: [],
    days: ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'],
    isLocked: false
};

// Generate time slots (7:00 AM to 9:00 PM, 30-min intervals)
function generateTimeSlots() {
    const slots = [];
    for (let h = 7; h <= 21; h++) {
        for (let m = 0; m < 60; m += 30) {
            if (h === 21 && m > 0) break;
            const time = `${h.toString().padStart(2, '0')}:${m.toString().padStart(2, '0')}`;
            slots.push(time);
        }
    }
    return slots;
}

state.timeSlots = generateTimeSlots();

// Initialize dropdowns
function initTimeDropdowns() {
    const startSelect = document.getElementById('startTime');
    const endSelect = document.getElementById('endTime');
    
    state.timeSlots.forEach(time => {
        const option = new Option(formatTime12Hour(time), time);
        startSelect.add(option.cloneNode(true));
        endSelect.add(option.cloneNode(true));
    });
}

function formatTime12Hour(time24) {
    const [h, m] = time24.split(':').map(Number);
    const period = h >= 12 ? 'PM' : 'AM';
    const h12 = h === 0 ? 12 : h > 12 ? h - 12 : h;
    return `${h12}:${m.toString().padStart(2, '0')} ${period}`;
}

// Load Programs
async function loadPrograms() {
    try {
        const response = await fetch('get_programs.php');
        const programs = await response.json();
        const select = document.getElementById('program');
        select.innerHTML = '<option value="">Select Program</option>';
        programs.forEach(prog => {
            select.add(new Option(prog.program_name, prog.program_id));
        });
    } catch (error) {
        console.error('Error loading programs:', error);
    }
}

// Cascading dropdown handlers
document.getElementById('program').addEventListener('change', async function() {
    const programId = this.value;
    resetFromStep(2);
    
    if (!programId) return;
    
    try {
        const response = await fetch(`get_year_levels.php?program_id=${programId}`);
        const years = await response.json();
        const select = document.getElementById('yearLevel');
        select.innerHTML = '<option value="">Select Year</option>';
        years.forEach(year => {
            select.add(new Option(`Year ${year.year_level}`, year.year_level));
        });
        select.disabled = false;
    } catch (error) {
        console.error('Error loading year levels:', error);
    }
});

document.getElementById('yearLevel').addEventListener('change', async function() {
    const programId = document.getElementById('program').value;
    const yearLevel = this.value;
    resetFromStep(3);
    
    if (!yearLevel) return;
    
    try {
        const response = await fetch(`get_sections.php?program_id=${programId}&year_level=${yearLevel}`);
        const sections = await response.json();
        const select = document.getElementById('section');
        select.innerHTML = '<option value="">Select Section</option>';
        sections.forEach(sec => {
            select.add(new Option(sec.section_code, sec.section_id));
        });
        select.disabled = false;
    } catch (error) {
        console.error('Error loading sections:', error);
    }
});

document.getElementById('section').addEventListener('change', async function() {
    const sectionId = this.value;
    resetFromStep(4);
    
    if (!sectionId) return;
    
    try {
        const response = await fetch(`check_section_curriculum.php?section_id=${sectionId}`);
        const data = await response.json();
        
        const semesterSelect = document.getElementById('semester');
        const curriculumSelect = document.getElementById('curriculum');
        
        if (data.has_schedules) {
            state.isLocked = true;
            semesterSelect.value = data.semester;
            semesterSelect.disabled = true;
            curriculumSelect.value = data.curriculum_id;
            curriculumSelect.disabled = true;
            
            await loadSpecializations();
            document.getElementById('day').disabled = false;
        } else {
            state.isLocked = false;
            semesterSelect.disabled = false;
            await loadCurricula();
        }
    } catch (error) {
        console.error('Error checking section:', error);
    }
});

document.getElementById('semester').addEventListener('change', async function() {
    if (!state.isLocked) {
        await loadCurricula();
    }
});

async function loadCurricula() {
    const programId = document.getElementById('program').value;
    const yearLevel = document.getElementById('yearLevel').value;
    
    if (!programId || !yearLevel) return;
    
    try {
        const response = await fetch(`get_curricula.php?program_id=${programId}&year_level=${yearLevel}`);
        const curricula = await response.json();
        const select = document.getElementById('curriculum');
        select.innerHTML = '<option value="">Select Curriculum</option>';
        curricula.forEach(curr => {
            select.add(new Option(curr.description, curr.curriculum_id));
        });
        select.disabled = false;
    } catch (error) {
        console.error('Error loading curricula:', error);
    }
}

document.getElementById('curriculum').addEventListener('change', async function() {
    await loadSpecializations();
    await loadSubjects();
    document.getElementById('day').disabled = false;
});

async function loadSpecializations() {
    const programId = document.getElementById('program').value;
    
    if (!programId) return;
    
    try {
        const response = await fetch(`get_specializations.php?program_id=${programId}`);
        const specs = await response.json();
        const select = document.getElementById('specialization');
        select.innerHTML = '<option value="">All Specializations</option>';
        specs.forEach(spec => {
            select.add(new Option(spec.specialization_name, spec.specialization_id));
        });
        select.disabled = false;
    } catch (error) {
        console.error('Error loading specializations:', error);
    }
}

document.getElementById('specialization').addEventListener('change', async function() {
    await loadSubjects();
    if (document.getElementById('startTime').value && document.getElementById('endTime').value) {
        await loadInstructors();
    }
});

async function loadSubjects() {
    const curriculumId = document.getElementById('curriculum').value;
    const semester = document.getElementById('semester').value;
    const specializationId = document.getElementById('specialization').value;
    
    if (!curriculumId || !semester) return;
    
    try {
        let url = `get_subjects_by_curriculum.php?curriculum_id=${curriculumId}&semester=${semester}`;
        if (specializationId) url += `&specialization_id=${specializationId}`;
        
        const response = await fetch(url);
        const subjects = await response.json();
        const select = document.getElementById('subject');
        select.innerHTML = '<option value="">Select Subject</option>';
        subjects.forEach(subj => {
            select.add(new Option(`${subj.subject_code} - ${subj.subject_title}`, subj.subject_id));
        });
        select.disabled = false;
    } catch (error) {
        console.error('Error loading subjects:', error);
    }
}

// Time selection handlers
document.getElementById('day').addEventListener('change', function() {
    document.getElementById('startTime').disabled = !this.value;
    document.getElementById('endTime').disabled = !this.value;
    renderGrid();
});

document.getElementById('startTime').addEventListener('change', async function() {
    const endSelect = document.getElementById('endTime');
    if (this.value) {
        endSelect.disabled = false;
        const startIdx = state.timeSlots.indexOf(this.value);
        endSelect.querySelectorAll('option').forEach((opt, idx) => {
            opt.disabled = idx <= startIdx + 1;
        });
    }
    if (endSelect.value) {
        await loadRoomsAndInstructors();
    }
    renderGrid();
});

document.getElementById('endTime').addEventListener('change', async function() {
    if (this.value && document.getElementById('startTime').value) {
        await loadRoomsAndInstructors();
    }
    renderGrid();
});

async function loadRoomsAndInstructors() {
    const day = document.getElementById('day').value;
    const startTime = document.getElementById('startTime').value;
    const endTime = document.getElementById('endTime').value;
    const sectionId = document.getElementById('section').value;
    
    if (!day || !startTime || !endTime || !sectionId) return;
    
    await Promise.all([loadRooms(), loadInstructors()]);
}

async function loadRooms() {
    const day = document.getElementById('day').value;
    const startTime = document.getElementById('startTime').value;
    const endTime = document.getElementById('endTime').value;
    
    if (!day || !startTime || !endTime) return;
    
    try {
        const response = await fetch(`get_available_rooms.php?day=${day}&start_time=${startTime}&end_time=${endTime}`);
        const rooms = await response.json();
        const select = document.getElementById('room');
        select.innerHTML = '<option value="">Select Room</option>';
        rooms.forEach(room => {
            const option = new Option(
                `${room.room_code}${room.is_occupied ? ' (Already scheduled)' : ''}`,
                room.room_id
            );
            if (room.is_occupied) {
                option.classList.add('occupied');
                option.disabled = true;
            }
            select.add(option);
        });
        select.disabled = false;
    } catch (error) {
        console.error('Error loading rooms:', error);
    }
}

async function loadInstructors() {
    const day = document.getElementById('day').value;
    const startTime = document.getElementById('startTime').value;
    const endTime = document.getElementById('endTime').value;
    const specializationId = document.getElementById('specialization').value;
    const programId = document.getElementById('program').value;
    
    if (!day || !startTime || !endTime) return;
    
    try {
        let url = `get_instructors_by_specialization.php?day=${day}&start_time=${startTime}&end_time=${endTime}&program_id=${programId}`;
        if (specializationId) url += `&specialization_id=${specializationId}`;
        
        const response = await fetch(url);
        const instructors = await response.json();
        const select = document.getElementById('instructor');
        select.innerHTML = '<option value="">Select Instructor</option>';
        instructors.forEach(inst => {
            const option = new Option(
                `${inst.name}${inst.is_occupied ? ' (Already scheduled)' : ''}`,
                inst.instructor_id
            );
            if (inst.is_occupied) {
                option.classList.add('occupied');
                option.disabled = true;
            }
            select.add(option);
        });
        select.disabled = false;
    } catch (error) {
        console.error('Error loading instructors:', error);
    }
}

// Form validation
function validateForm() {
    const required = ['program', 'yearLevel', 'section', 'semester', 'curriculum',
                      'day', 'startTime', 'endTime', 'room', 'instructor', 'subject'];
    
    const allFilled = required.every(id => document.getElementById(id).value);
    document.getElementById('addToList').disabled = !allFilled;
}

document.querySelectorAll('select').forEach(sel => {
    sel.addEventListener('change', validateForm);
});

// Add to list
document.getElementById('addToList').addEventListener('click', function() {
    const schedule = {
        id: Date.now(),
        program_id: document.getElementById('program').value,
        program_name: document.getElementById('program').selectedOptions[0].text,
        year_level: document.getElementById('yearLevel').value,
        section_id: document.getElementById('section').value,
        section_code: document.getElementById('section').selectedOptions[0].text,
        semester: document.getElementById('semester').value,
        curriculum_id: document.getElementById('curriculum').value,
        specialization_id: document.getElementById('specialization').value || null,
        day: document.getElementById('day').value,
        startTime: document.getElementById('startTime').value,
        endTime: document.getElementById('endTime').value,
        room_id: document.getElementById('room').value,
        room_code: document.getElementById('room').selectedOptions[0].text.replace(' (Already scheduled)', ''),
        instructor_id: document.getElementById('instructor').value,
        instructor_name: document.getElementById('instructor').selectedOptions[0].text.replace(' (Already scheduled)', ''),
        subject_id: document.getElementById('subject').value,
        subject_info: document.getElementById('subject').selectedOptions[0].text,
        color: getRandomColor()
    };
    
    // Validate duration and weekly hours
    if (!validateSchedule(schedule)) return;
    
    addToHistory();
    state.schedules.push(schedule);
    updateUI();
});

function validateSchedule(schedule) {
    const startIdx = state.timeSlots.indexOf(schedule.startTime);
    const endIdx = state.timeSlots.indexOf(schedule.endTime);
    
    if (endIdx <= startIdx) {
        alert('End time must be after start time');
        return false;
    }
    
    const duration = (endIdx - startIdx) * 0.5;
    
    // Check weekly hours for this subject
    const weeklyHours = state.schedules
        .filter(s => s.subject_id === schedule.subject_id && s.section_id === schedule.section_id)
        .reduce((sum, s) => {
            const sIdx = state.timeSlots.indexOf(s.startTime);
            const eIdx = state.timeSlots.indexOf(s.endTime);
            return sum + (eIdx - sIdx) * 0.5;
        }, 0) + duration;
    
    if (weeklyHours > 3) {
        alert('Subject cannot exceed 3 hours per week for the same section');
        return false;
    }
    
    return true;
}

function getRandomColor() {
    if (!state.currentColor) {
        const availableColors = state.colors.filter(c => !state.usedColors[c]);
        if (availableColors.length === 0) {
            Object.keys(state.usedColors).forEach(c => delete state.usedColors[c]);
        }
        state.currentColor = availableColors[Math.floor(Math.random() * availableColors.length)];
        state.usedColors[state.currentColor] = true;
    }
    const color = state.currentColor;
    state.currentColor = null;
    return color;
}

// History management
function addToHistory() {
    state.history = state.history.slice(0, state.historyIndex + 1);
    state.history.push(JSON.parse(JSON.stringify(state.schedules)));
    state.historyIndex++;
    updateHistoryButtons();
}

document.getElementById('undoBtn').addEventListener('click', undo);
document.getElementById('redoBtn').addEventListener('click', redo);

function undo() {
    if (state.historyIndex > 0) {
        state.historyIndex--;
        state.schedules = JSON.parse(JSON.stringify(state.history[state.historyIndex]));
        updateUI();
    }
}

function redo() {
    if (state.historyIndex < state.history.length - 1) {
        state.historyIndex++;
        state.schedules = JSON.parse(JSON.stringify(state.history[state.historyIndex]));
        updateUI();
    }
}

function updateHistoryButtons() {
    document.getElementById('undoBtn').disabled = state.historyIndex <= 0;
    document.getElementById('redoBtn').disabled = state.historyIndex >= state.history.length - 1;
}

// Keyboard shortcuts
document.addEventListener('keydown', function(e) {
    if (e.ctrlKey && e.key === 'z') {
        e.preventDefault();
        undo();
    } else if (e.ctrlKey && e.key === 'y') {
        e.preventDefault();
        redo();
    }
});

// Grid rendering
function renderGrid() {
    const grid = document.getElementById('scheduleGrid');
    const selectedDay = document.getElementById('day').value;
    const startTime = document.getElementById('startTime').value;
    const endTime = document.getElementById('endTime').value;
    
    let html = '<table class="schedule-table"><thead><tr><th>Time</th>';
    state.days.forEach(day => {
        html += `<th>${day}</th>`;
    });
    html += '</tr></thead><tbody>';
    
    state.timeSlots.forEach((time, idx) => {
        html += `<tr><td class="time-cell">${formatTime12Hour(time)}</td>`;
        state.days.forEach(day => {
            const isHighlightDay = day === selectedDay;
            const isHighlightTime = startTime && endTime && 
                                   idx >= state.timeSlots.indexOf(startTime) && 
                                   idx < state.timeSlots.indexOf(endTime);
            const classes = ['schedule-cell'];
            if (isHighlightDay) classes.push('highlight-day');
            if (isHighlightTime) classes.push('highlight-time');
            
            html += `<td class="${classes.join(' ')}" data-day="${day}" data-time="${time}"></td>`;
        });
        html += '</tr>';
    });
    
    html += '</tbody></table>';
    grid.innerHTML = html;
    
    renderScheduleBlocks();
    attachGridHandlers();
}

function renderScheduleBlocks() {
    state.schedules.forEach(schedule => {
        const startIdx = state.timeSlots.indexOf(schedule.startTime);
        const endIdx = state.timeSlots.indexOf(schedule.endTime);
        const dayIdx = state.days.indexOf(schedule.day);
        
        if (startIdx === -1 || endIdx === -1 || dayIdx === -1) return;
        
        const rows = document.querySelectorAll('.schedule-table tbody tr');
        const cell = rows[startIdx].querySelectorAll('.schedule-cell')[dayIdx];
        const rowHeight = 20;
        const height = (endIdx - startIdx) * rowHeight;
        
        const block = document.createElement('div');
        block.className = 'schedule-block';
        block.style.backgroundColor = schedule.color;
        block.style.height = `${height}px`;
        block.dataset.scheduleId = schedule.id;
        
        block.innerHTML = `
            <div class="schedule-block-content">
                <strong>${schedule.subject_info.split(' - ')[0]}</strong><br>
                <small>${schedule.room_code}</small><br>
                <small>${formatTime12Hour(schedule.startTime)}-${formatTime12Hour(schedule.endTime)}</small>
            </div>
        `;
        
        block.addEventListener('click', (e) => {
            e.stopPropagation();
            editSchedule(schedule.id);
        });
        
        cell.appendChild(block);
    });
}

function attachGridHandlers() {
    const cells = document.querySelectorAll('.schedule-cell');
    
    cells.forEach(cell => {
        cell.addEventListener('mousedown', handleCellMouseDown);
        cell.addEventListener('mouseenter', handleCellMouseEnter);
        cell.addEventListener('mouseup', handleCellMouseUp);
    });
}

function handleCellMouseDown(e) {
    if (e.target.classList.contains('schedule-block')) return;
    
    const day = e.currentTarget.dataset.day;
    const time = e.currentTarget.dataset.time;
    
    state.isDragging = true;
    state.dragStart = { day, time };
    state.selectedCells = [{ day, time }];
    
    document.getElementById('day').value = day;
    document.getElementById('startTime').value = time;
    document.getElementById('endTime').value = '';
}

function handleCellMouseEnter(e) {
    if (!state.isDragging) return;
    
    const day = e.currentTarget.dataset.day;
    const time = e.currentTarget.dataset.time;
    
    if (day === state.dragStart.day) {
        const startIdx = state.timeSlots.indexOf(state.dragStart.time);
        const currentIdx = state.timeSlots.indexOf(time);
        
        if (currentIdx > startIdx) {
            document.getElementById('endTime').value = state.timeSlots[currentIdx + 1];
        }
    }
}

function handleCellMouseUp() {
    if (state.isDragging) {
        state.isDragging = false;
        const endTime = document.getElementById('endTime').value;
        if (endTime) {
            loadRoomsAndInstructors();
        }
    }
}

function editSchedule(id) {
    const schedule = state.schedules.find(s => s.id === id);
    if (!schedule) return;
    
    addToHistory();
    state.schedules = state.schedules.filter(s => s.id !== id);
    
    document.getElementById('day').value = schedule.day;
    document.getElementById('startTime').value = schedule.startTime;
    document.getElementById('endTime').value = schedule.endTime;
    document.getElementById('room').value = schedule.room_id;
    document.getElementById('instructor').value = schedule.instructor_id;
    document.getElementById('subject').value = schedule.subject_id;
    
    updateUI();
}

function deleteSchedule(id) {
    if (confirm('Delete this schedule?')) {
        addToHistory();
        state.schedules = state.schedules.filter(s => s.id !== id);
        updateUI();
    }
}

// Update UI
function updateUI() {
    document.getElementById('scheduleCount').textContent = state.schedules.length;
    document.getElementById('saveAll').disabled = state.schedules.length === 0;
    renderGrid();
    renderScheduleList();
    renderColorLegend();
    updateHistoryButtons();
}

function renderScheduleList() {
    const list = document.getElementById('scheduleList');
    if (state.schedules.length === 0) {
        list.innerHTML = '<p class="text-muted text-center">No schedules added</p>';
        return;
    }
    
    let html = '';
    state.schedules.forEach(schedule => {
        html += `
            <div class="schedule-item">
                <div class="schedule-item-header">
                    <div class="schedule-item-color" style="background-color: ${schedule.color}"></div>
                    <strong>${schedule.subject_info.split(' - ')[0]}</strong>
                </div>
                <div class="schedule-item-info">
                    ${schedule.day} ${formatTime12Hour(schedule.startTime)}-${formatTime12Hour(schedule.endTime)}<br>
                    ${schedule.room_code} | ${schedule.instructor_name.substring(0, 20)}
                </div>
                <div class="schedule-item-actions">
                    <button class="btn btn-sm btn-outline-primary" onclick="editSchedule(${schedule.id})">
                        <i class="bi bi-pencil"></i> Edit
                    </button>
                    <button class="btn btn-sm btn-outline-danger" onclick="deleteSchedule(${schedule.id})">
                        <i class="bi bi-trash"></i> Delete
                    </button>
                </div>
            </div>
        `;
    });
    list.innerHTML = html;
}

function renderColorLegend() {
    const legend = document.getElementById('colorLegend');
    const uniqueSubjects = {};
    
    state.schedules.forEach(s => {
        if (!uniqueSubjects[s.subject_id]) {
            uniqueSubjects[s.subject_id] = {
                code: s.subject_info.split(' - ')[0],
                color: s.color
            };
        }
    });
    
    if (Object.keys(uniqueSubjects).length === 0) {
        legend.innerHTML = '<p class="text-muted text-center">No schedules</p>';
        return;
    }
    
    let html = '';
    Object.values(uniqueSubjects).forEach(subj => {
        html += `
            <div class="legend-item">
                <div class="legend-color" style="background-color: ${subj.color}"></div>
                <span>${subj.code}</span>
            </div>
        `;
    });
    legend.innerHTML = html;
}

// Save all schedules
document.getElementById('saveAll').addEventListener('click', async function() {
    if (state.schedules.length === 0) return;
    
    if (!confirm(`Save ${state.schedules.length} schedule(s)?`)) return;
    
    this.disabled = true;
    
    try {
        const response = await fetch('save_schedule.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                section_id: document.getElementById('section').value,
                semester: document.getElementById('semester').value,
                curriculum_id: document.getElementById('curriculum').value,
                schedules: state.schedules
            })
        });
        
        const result = await response.json();
        
        if (result.success) {
            alert('All schedules saved successfully!');
            state.schedules = [];
            state.history = [];
            state.historyIndex = -1;
            resetFromStep(1);
            updateUI();
        } else {
            alert('Error: ' + result.message);
            this.disabled = false;
        }
    } catch (error) {
        console.error('Save error:', error);
        alert('Failed to save schedules');
        this.disabled = false;
    }
});

// Reset form from a step
function resetFromStep(step) {
    const steps = [
        { sel: 'yearLevel', clear: true },
        { sel: 'section', clear: true },
        { sel: 'semester', clear: true },
        { sel: 'curriculum', clear: true },
        { sel: 'specialization', clear: true },
        { sel: 'day', clear: true },
        { sel: 'startTime', clear: true },
        { sel: 'endTime', clear: true },
        { sel: 'room', clear: true },
        { sel: 'instructor', clear: true },
        { sel: 'subject', clear: true }
    ];
    
    for (let i = step - 1; i < steps.length; i++) {
        const elem = document.getElementById(steps[i].sel);
        if (steps[i].clear) {
            elem.innerHTML = '<option value="">Select...</option>';
        }
        elem.value = '';
        elem.disabled = true;
    }
    
    validateForm();
}

// Initialize
window.addEventListener('DOMContentLoaded', function() {
    initTimeDropdowns();
    loadPrograms();
    renderGrid();
    addToHistory();
});

// Make functions global for onclick handlers
window.editSchedule = editSchedule;
window.deleteSchedule = deleteSchedule;