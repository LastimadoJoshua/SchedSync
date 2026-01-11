// script.js
document.addEventListener('DOMContentLoaded', () => {
    // --- Global State Variables ---
    const TIME_SLOTS = [
        '07:00', '07:30', '08:00', '08:30', '09:00', '09:30', '10:00', '10:30', 
        '11:00', '11:30', '12:00', '12:30', '13:00', '13:30', '14:00', '14:30', 
        '15:00', '15:30', '16:00', '16:30', '17:00', '17:30', '18:00', '18:30', 
        '19:00', '19:30', '20:00', '20:30', '21:00'
    ];
    const SLOT_HEIGHT_PX = 20;

    let schedules = [];
    let history = []; // For Undo/Redo
    let historyIndex = -1;
    let colorMap = new Map(); // subject_id -> color
    let scheduleIdCounter = 1;

    // Grid interaction state
    let isSelecting = false;
    let startCell = null;
    let selectedCells = [];
    let selectionMode = 'click'; // 'click' or 'drag'

    // Form DOM Elements
    const programSelect = document.getElementById('program_id');
    const yearSelect = document.getElementById('year_level');
    const sectionSelect = document.getElementById('section_id');
    const semesterSelect = document.getElementById('semester');
    const curriculumSelect = document.getElementById('curriculum_id');
    const specializationSelect = document.getElementById('specialization_id');
    const daySelect = document.getElementById('day');
    const timeStartSelect = document.getElementById('time_start');
    const timeEndSelect = document.getElementById('time_end');
    const subjectSelect = document.getElementById('subject_id');
    const roomSelect = document.getElementById('room_id');
    const instructorSelect = document.getElementById('instructor_id');
    
    const addToBtn = document.getElementById('add-to-list-btn');
    const saveAllBtn = document.getElementById('save-all-btn');
    const scheduleGrid = document.getElementById('schedule-grid');
    const scheduleListContainer = document.getElementById('schedule-list-container');
    const alertContainer = document.getElementById('alert-container');
    const scheduleCountDisplay = document.getElementById('schedule-count');
    const scheduleTitleDisplay = document.getElementById('schedule-title-display');
    const undoBtn = document.getElementById('undo-btn');
    const redoBtn = document.getElementById('redo-btn');

    // --- Utility Functions ---

    /** Fetches data from a simulated API endpoint. */
    async function fetchData(action, params = {}) {
        const urlParams = new URLSearchParams({ action, ...params });
        const response = await fetch(`schedules.php?${urlParams.toString()}`);
        return response.json();
    }

    /** Clears and resets a dropdown. */
    function resetDropdown(dropdown, initialText = '...') {
        dropdown.innerHTML = `<option value="">${initialText}</option>`;
        dropdown.disabled = true;
        dropdown.value = "";
    }

    /** Sets an alert message. */
    function showAlert(message, type = 'danger') {
        const alertHtml = `
            <div class="alert alert-${type} alert-dismissible fade show small" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        `;
        alertContainer.innerHTML = alertHtml;
    }

    /** Converts time string 'HH:MM' to slot index. */
    function timeToSlotIndex(time) {
        return TIME_SLOTS.indexOf(time);
    }

    /** Generates a random dark, distinct color. */
    function getRandomColor() {
        const letters = '0123456789ABCDEF';
        let color = '#';
        for (let i = 0; i < 6; i++) {
            color += letters[Math.floor(Math.random() * 16)];
        }
        return color;
    }

    /** Creates a deep copy of the schedules array for history. */
    function saveHistory() {
        // Clear redo history if a new action is taken
        if (historyIndex < history.length - 1) {
            history = history.slice(0, historyIndex + 1);
        }
        // Save the current state
        history.push(JSON.parse(JSON.stringify(schedules)));
        historyIndex++;

        updateUndoRedoButtons();
    }

    /** Loads a specific state from history. */
    function loadHistory(index) {
        if (index >= 0 && index < history.length) {
            historyIndex = index;
            schedules = JSON.parse(JSON.stringify(history[historyIndex]));
            renderGrid();
            renderScheduleList();
            updateUndoRedoButtons();
        }
    }

    function updateUndoRedoButtons() {
        undoBtn.disabled = historyIndex <= 0;
        redoBtn.disabled = historyIndex >= history.length - 1;
    }

    // --- Cascading Dropdown Logic (Step 1-6) ---

    // 1. Program Change
    programSelect.addEventListener('change', async () => {
        const programId = programSelect.value;
        resetDropdown(yearSelect, 'Loading...');
        resetDropdown(sectionSelect);
        resetDropdown(semesterSelect);
        resetDropdown(curriculumSelect);
        resetDropdown(specializationSelect);
        resetFormInputs(true);
        scheduleTitleDisplay.textContent = '...';

        if (!programId) return;

        const data = await fetchData('get_year_levels', { program_id: programId });
        if (data.success && data.data.length) {
            data.data.forEach(item => {
                yearSelect.innerHTML += `<option value="${item.year_level}">${item.year_level}</option>`;
            });
            yearSelect.disabled = false;
        } else {
            showAlert('No year levels found for this program.', 'warning');
        }
    });

    // 2. Year Level Change
    yearSelect.addEventListener('change', async () => {
        const programId = programSelect.value;
        const yearLevel = yearSelect.value;
        resetDropdown(sectionSelect, 'Loading...');
        resetDropdown(semesterSelect);
        resetDropdown(curriculumSelect);
        resetDropdown(specializationSelect);
        resetFormInputs(true);

        if (!programId || !yearLevel) return;

        const data = await fetchData('get_sections', { program_id: programId, year_level: yearLevel });
        if (data.success && data.data.length) {
            data.data.forEach(item => {
                sectionSelect.innerHTML += `<option value="${item.section_id}" data-section-code="${item.section_code}">${item.section_code}</option>`;
            });
            sectionSelect.disabled = false;
        } else {
            showAlert('No sections found for this program and year.', 'warning');
        }
    });

    // 3. Section Change + 4. Semester Change + 5. Curriculum Change
    sectionSelect.addEventListener('change', async () => {
        const sectionId = sectionSelect.value;
        const programId = programSelect.value;
        const yearLevel = yearSelect.value;
        const sectionCode = sectionSelect.options[sectionSelect.selectedIndex]?.dataset.sectionCode || '...';
        
        scheduleTitleDisplay.textContent = `${sectionCode} (Y${yearLevel})`;
        
        resetDropdown(semesterSelect, 'Loading...');
        resetDropdown(curriculumSelect);
        resetDropdown(specializationSelect);
        resetFormInputs(true);

        if (!sectionId) return;

        // 4. Check if curriculum/semester are LOCKED
        const lockCheck = await fetchData('check_section_curriculum', { section_id: sectionId });

        if (lockCheck.success && lockCheck.is_locked) {
            // LOCKED: Auto-fill and disable semester/curriculum
            semesterSelect.value = lockCheck.semester;
            semesterSelect.disabled = true;
            
            // Load curriculum list and auto-select locked one
            await loadCurricula(programId, yearLevel, lockCheck.curriculum_id);
            curriculumSelect.disabled = true;

            // Proceed to load subjects
            await loadSpecializations(programId);
            await loadSubjects();
        } else {
            // NOT LOCKED: Enable semester selection
            semesterSelect.disabled = false;
        }
    });

    semesterSelect.addEventListener('change', async () => {
        const programId = programSelect.value;
        const yearLevel = yearSelect.value;
        const semester = semesterSelect.value;
        
        resetDropdown(curriculumSelect, 'Loading...');
        resetDropdown(specializationSelect);
        resetFormInputs(true);

        if (!semester) return;

        await loadCurricula(programId, yearLevel);
        await loadSpecializations(programId);
        await loadSubjects(); // Initial subject load (will be empty without curriculum)
    });

    curriculumSelect.addEventListener('change', async () => {
        resetFormInputs(true);
        await loadSubjects(); // Load subjects based on selected curriculum/semester
    });
    
    // 6. Specialization Change (Optional)
    specializationSelect.addEventListener('change', async () => {
        resetFormInputs(true);
        await loadSubjects(); // Filter subjects
        await loadRoomInstructorAvailability(); // Filter instructors
    });

    async function loadCurricula(programId, yearLevel, preselectId = null) {
        const data = await fetchData('get_curricula', { program_id: programId, year_level: yearLevel });
        resetDropdown(curriculumSelect, 'Select Curriculum');
        if (data.success && data.data.length) {
            data.data.forEach(item => {
                curriculumSelect.innerHTML += `<option value="${item.curriculum_id}">${item.description}</option>`;
            });
            curriculumSelect.disabled = false;
            if (preselectId) {
                curriculumSelect.value = preselectId;
            }
        } else {
            showAlert('No curricula found for this program and year.', 'warning');
        }
    }

    async function loadSpecializations(programId) {
        const data = await fetchData('get_specializations', { program_id: programId });
        resetDropdown(specializationSelect, 'None');
        if (data.success && data.data.length) {
            data.data.forEach(item => {
                specializationSelect.innerHTML += `<option value="${item.specialization_id}">${item.specialization_name}</option>`;
            });
            specializationSelect.disabled = false;
        }
    }

    async function loadSubjects() {
        const curriculumId = curriculumSelect.value;
        const semester = semesterSelect.value;
        const specializationId = specializationSelect.value;

        resetDropdown(subjectSelect, 'Loading Subjects...');

        if (!curriculumId || !semester) return;

        const data = await fetchData('get_subjects', { 
            curriculum_id: curriculumId, 
            semester: semester,
            specialization_id: specializationId
        });
        
        if (data.success && data.data.length) {
            data.data.forEach(item => {
                // Store units in a data attribute for client-side validation
                subjectSelect.innerHTML += `<option value="${item.subject_id}" data-units="${item.units}">${item.subject_code} - ${item.subject_title} (${item.units} units)</option>`;
            });
            subjectSelect.disabled = false;
        } else {
            showAlert('No subjects found for the selected curriculum, semester, and specialization.', 'warning');
        }
    }

    // --- Time Slot and Conflict Logic (Step 4) ---

    daySelect.addEventListener('change', loadRoomInstructorAvailability);
    timeStartSelect.addEventListener('change', loadRoomInstructorAvailability);
    timeEndSelect.addEventListener('change', () => {
        // Validation Rule 2: End time must be after start time
        if (timeStartSelect.value && timeEndSelect.value) {
            const startIdx = timeToSlotIndex(timeStartSelect.value);
            const endIdx = timeToSlotIndex(timeEndSelect.value);
            if (endIdx <= startIdx) {
                showAlert('End time must be at least 30 minutes after start time.', 'danger');
                timeEndSelect.value = "";
                return;
            }
        }
        loadRoomInstructorAvailability();
    });

    /** Loads available rooms and instructors based on selected time/day. */
    async function loadRoomInstructorAvailability() {
        const day = daySelect.value;
        const start = timeStartSelect.value;
        const end = timeEndSelect.value;
        const specializationId = specializationSelect.value || '0'; // Use '0' if null

        resetDropdown(roomSelect, 'Loading Rooms...');
        resetDropdown(instructorSelect, 'Loading Instructors...');
        addToBtn.disabled = true;
        
        if (!day || !start || !end || !curriculumSelect.value || !subjectSelect.value) return;

        // --- Load Rooms (Global Conflict Check) ---
        const roomsData = await fetchData('get_available_rooms', { day, start, end });
        if (roomsData.success) {
            let hasAvailableRoom = false;
            resetDropdown(roomSelect, 'Select Room');
            roomsData.data.forEach(room => {
                let text = room.room_code;
                let className = '';
                if (room.is_occupied) {
                    text += ' (Already scheduled)';
                    className = 'conflict-room';
                } else {
                    hasAvailableRoom = true;
                }
                roomSelect.innerHTML += `<option value="${room.room_id}" ${room.is_occupied ? 'disabled' : ''} class="${className}">${text}</option>`;
            });
            roomSelect.disabled = false;
        }

        // --- Load Instructors (Global Conflict Check + Availability) ---
        const instructorsData = await fetchData('get_instructors', { day, start, end, specialization_id: specializationId });
        if (instructorsData.success) {
            let hasAvailableInstructor = false;
            resetDropdown(instructorSelect, 'Select Instructor');
            instructorsData.data.forEach(inst => {
                let name = `${inst.first_name} ${inst.last_name}`;
                let className = '';
                let isDisabled = false;

                if (inst.is_occupied) {
                    name += ' (Already scheduled)';
                    className = 'conflict-instructor';
                    isDisabled = true;
                } else if (inst.is_unavailable_day) {
                    name += ' (Unavailable)';
                    className = 'conflict-instructor';
                    isDisabled = true;
                } else {
                    hasAvailableInstructor = true;
                }
                instructorSelect.innerHTML += `<option value="${inst.instructor_id}" ${isDisabled ? 'disabled' : ''} class="${className}">${name}</option>`;
            });
            instructorSelect.disabled = false;
        }

        // Final check to enable Add button
        checkFormValidity();
    }

    /** Checks all form requirements to enable the "Add to List" button. */
    function checkFormValidity() {
        const requiredFilled = daySelect.value && timeStartSelect.value && timeEndSelect.value && 
                               subjectSelect.value && roomSelect.value && instructorSelect.value &&
                               curriculumSelect.value && semesterSelect.value && 
                               programSelect.value && yearSelect.value && sectionSelect.value;

        let hasTimeConflict = false;
        if (timeStartSelect.value && timeEndSelect.value) {
             if (timeToSlotIndex(timeEndSelect.value) <= timeToSlotIndex(timeStartSelect.value)) {
                hasTimeConflict = true;
             }
        }
        
        let hasSelectionConflict = (roomSelect.value && roomSelect.options[roomSelect.selectedIndex].disabled) || 
                                   (instructorSelect.value && instructorSelect.options[instructorSelect.selectedIndex].disabled);

        if (requiredFilled && !hasTimeConflict && !hasSelectionConflict) {
            addToBtn.disabled = false;
        } else {
            addToBtn.disabled = true;
        }
        
        // Validation Rule 3: All required fields must be filled before "Add to List" button enables
    }

    // Attach checkFormValidity to all relevant select changes
    [daySelect, timeStartSelect, timeEndSelect, subjectSelect, roomSelect, instructorSelect].forEach(select => {
        select.addEventListener('change', checkFormValidity);
    });

    /** Resets the lower form inputs. */
    function resetFormInputs(fullReset = false) {
        if (fullReset) {
            daySelect.value = "";
            timeStartSelect.value = "";
            timeEndSelect.value = "";
            resetDropdown(subjectSelect, 'Subjects...'); // Keep disabled state from loadSubjects
            // Keep roomSelect/instructorSelect disabled
        }
        
        // Clear all selection highlights on the grid
        document.querySelectorAll('.grid-cell.selected, .grid-cell.highlight-day, .day-header.highlight-day, .grid-cell.highlight-time').forEach(el => {
            el.classList.remove('selected', 'highlight-day', 'highlight-time');
        });
        document.querySelectorAll('.grid-cell.start-cell, .grid-cell.end-cell').forEach(el => {
            el.classList.remove('start-cell', 'end-cell');
        });
        
        isSelecting = false;
        startCell = null;
        selectedCells = [];
        
        resetDropdown(roomSelect, 'Rooms...');
        resetDropdown(instructorSelect, 'Instructors...');
        addToBtn.disabled = true;
    }

    // --- Schedule Building Workflow (Steps 6 & 7) ---

    // Step 6: Add to List
    addToBtn.addEventListener('click', () => {
        if (!validateAndShowAlerts()) return;

        const day = daySelect.value;
        const start = timeStartSelect.value;
        const end = timeEndSelect.value;
        const subjectId = subjectSelect.value;
        const subjectTitle = subjectSelect.options[subjectSelect.selectedIndex].text.split(' - ')[0]; // Code
        const units = parseInt(subjectSelect.options[subjectSelect.selectedIndex].dataset.units);
        const roomId = roomSelect.value;
        const roomCode = roomSelect.options[roomSelect.selectedIndex].text.split(' ')[0];
        const instructorId = instructorSelect.value;
        const instructorName = instructorSelect.options[instructorSelect.selectedIndex].text.split(' (')[0];

        // Client-side conflict check (CRITICAL)
        if (checkClientSideConflict(day, start, end, roomId, instructorId)) return;
        
        // Validation Rule 1: Subject cannot exceed 3 hours per week for the same section (6 slots)
        if (checkSubjectUnitLimit(subjectId, units, day, start, end)) return;

        const newSchedule = {
            id: 'temp-' + scheduleIdCounter++,
            program_id: programSelect.value,
            section_id: sectionSelect.value,
            curriculum_id: curriculumSelect.value,
            semester: semesterSelect.value,
            specialization_id: specializationSelect.value || null,
            day_of_week: day,
            time_start: start,
            time_end: end,
            subject_id: subjectId,
            room_id: roomId,
            instructor_id: instructorId,
            
            // Display properties
            subject_code: subjectTitle,
            room_code: roomCode,
            instructor_name: instructorName,
            units: units,
            color: getColorForSubject(subjectId)
        };

        schedules.push(newSchedule);
        saveHistory(); // Save state after adding
        renderGrid();
        renderScheduleList();
        
        // Reset form for next entry
        resetFormInputs(true);
        loadSubjects();
        resetDropdown(roomSelect, 'Rooms...');
        resetDropdown(instructorSelect, 'Instructors...');
        scheduleCountDisplay.textContent = schedules.length;
    });

    /** Client-side validation for conflicts and limits. */
    function validateAndShowAlerts() {
        const startIdx = timeToSlotIndex(timeStartSelect.value);
        const endIdx = timeToSlotIndex(timeEndSelect.value);

        // Validation Rule 2: End time must be after start time with minimum 30-minute duration
        if (endIdx <= startIdx) {
            showAlert('End time must be at least 30 minutes after start time.', 'danger');
            return false;
        }

        return true;
    }
    
    /** Checks for conflicts with unsaved schedules (CRITICAL). */
    function checkClientSideConflict(day, start, end, roomId, instructorId) {
        const newStart = timeToSlotIndex(start);
        const newEnd = timeToSlotIndex(end);

        for (const s of schedules) {
            if (s.day_of_week === day) {
                const existingStart = timeToSlotIndex(s.time_start);
                const existingEnd = timeToSlotIndex(s.time_end);
                
                // Overlap logic: (Start A < End B) AND (End A > Start B)
                const isOverlapping = newStart < existingEnd && newEnd > existingStart;

                if (isOverlapping) {
                    if (s.room_id == roomId) {
                        showAlert(`Client Conflict: Room ${s.room_code} is already booked at that time by Subject ${s.subject_code}.`, 'danger');
                        return true;
                    }
                    if (s.instructor_id == instructorId) {
                        showAlert(`Client Conflict: Instructor ${s.instructor_name} is already scheduled at that time to teach Subject ${s.subject_code}.`, 'danger');
                        return true;
                    }
                }
            }
        }
        return false;
    }

    /** Checks for subject unit/time limit (Validation Rule 1). */
    function checkSubjectUnitLimit(subjectId, units, day, start, end) {
        const newDurationSlots = timeToSlotIndex(end) - timeToSlotIndex(start);
        
        // Sum up existing duration for the subject in this section
        const existingDurationSlots = schedules
            .filter(s => s.subject_id == subjectId)
            .reduce((total, s) => {
                return total + (timeToSlotIndex(s.time_end) - timeToSlotIndex(s.time_start));
            }, 0);
            
        const totalDurationSlots = existingDurationSlots + newDurationSlots;
        // 3 hours = 6 slots (30-minute intervals)
        const maxSlots = 6; 

        if (totalDurationSlots > maxSlots) {
            showAlert(`Validation Error: Subject total duration (3 hours/week limit) exceeded. Current: ${existingDurationSlots * 0.5} hrs. New: ${newDurationSlots * 0.5} hrs. Total: ${totalDurationSlots * 0.5} hrs.`, 'danger');
            return true;
        }
        return false;
    }

    /** Gets a color for a subject, assigning a random one if new. */
    function getColorForSubject(subjectId) {
        if (!colorMap.has(subjectId)) {
            colorMap.set(subjectId, getRandomColor());
            updateColorLegend();
        }
        return colorMap.get(subjectId);
    }
    
    /** Updates the color legend based on subjects added. */
    function updateColorLegend() {
        const legendDiv = document.getElementById('color-legend');
        legendDiv.innerHTML = '<h6 class="small fw-bold">Color Legend</h6>';
        
        colorMap.forEach((color, subjectId) => {
            const subjectCode = subjectSelect.querySelector(`option[value="${subjectId}"]`)?.text.split(' - ')[0] || 'Unknown';
            const legendItem = document.createElement('div');
            legendItem.className = 'd-flex align-items-center small mb-1';
            legendItem.innerHTML = `
                <span style="display:inline-block; width:10px; height:10px; background-color:${color}; margin-right:5px; border-radius: 2px;"></span>
                <span>${subjectCode}</span>
            `;
            legendDiv.appendChild(legendItem);
        });
    }

    /** Renders all schedules on the grid. */
    function renderGrid() {
        // 1. Clear existing blocks
        document.querySelectorAll('.schedule-block').forEach(block => block.remove());

        // 2. Render blocks
        schedules.forEach(schedule => {
            const startIdx = timeToSlotIndex(schedule.time_start);
            const endIdx = timeToSlotIndex(schedule.time_end);
            if (startIdx === -1 || endIdx === -1) return; // Should not happen

            const durationSlots = endIdx - startIdx;
            if (durationSlots <= 0) return; // Invalid duration

            // Find the starting cell
            const startCell = scheduleGrid.querySelector(`.grid-cell[data-day="${schedule.day_of_week}"][data-slot-index="${startIdx}"]`);
            if (!startCell) return;

            const block = document.createElement('div');
            block.className = 'schedule-block';
            block.style.backgroundColor = schedule.color;
            block.style.borderColor = schedule.color;
            
            // Calculate height based on duration * slot height
            block.style.height = `${durationSlots * SLOT_HEIGHT_PX}px`;
            
            // Content (Room/Instructor/Subject)
            block.innerHTML = `
                <p class="mb-0 fw-bold">${schedule.subject_code} (${schedule.room_code})</p>
                <small class="d-block">${schedule.instructor_name.split(' ')[0]}</small>
            `;
            
            block.dataset.scheduleId = schedule.id;

            // Position block absolutely within the starting cell's column
            block.style.position = 'absolute';
            block.style.top = '0';
            block.style.left = '0';
            block.style.width = '100%';
            
            // Attach event listener for editing
            block.addEventListener('click', () => editSchedule(schedule.id));

            // Append to the starting cell
            startCell.style.position = 'relative'; // Ensure cell is relative for absolute positioning
            startCell.appendChild(block);
        });
    }

    /** Renders the list of added schedules. */
    function renderScheduleList() {
        if (schedules.length === 0) {
            scheduleListContainer.innerHTML = '<p class="text-muted small text-center mt-3">No schedules added yet.</p>';
            saveAllBtn.disabled = true;
            scheduleCountDisplay.textContent = '0';
            return;
        }

        scheduleListContainer.innerHTML = '';
        schedules.forEach(s => {
            const item = document.createElement('div');
            item.className = 'schedule-list-item shadow-sm';
            item.style.borderColor = s.color;
            item.innerHTML = `
                <div class="schedule-list-item-content">
                    <div class="details">
                        <p class="mb-0 fw-bold">${s.subject_code}</p>
                        <small>${s.day_of_week}, ${s.time_start} - ${s.time_end} | R: ${s.room_code}</small>
                        <small>Inst: ${s.instructor_name}</small>
                    </div>
                    <div class="actions">
                        <button class="btn btn-sm btn-outline-primary me-1 edit-btn" data-id="${s.id}" title="Edit"><i class="bi bi-pencil"></i></button>
                        <button class="btn btn-sm btn-outline-danger delete-btn" data-id="${s.id}" title="Delete"><i class="bi bi-trash"></i></button>
                    </div>
                </div>
            `;
            scheduleListContainer.appendChild(item);
        });

        document.querySelectorAll('.edit-btn').forEach(btn => btn.addEventListener('click', (e) => editSchedule(e.currentTarget.dataset.id)));
        document.querySelectorAll('.delete-btn').forEach(btn => btn.addEventListener('click', (e) => deleteSchedule(e.currentTarget.dataset.id)));
        
        saveAllBtn.disabled = false;
        scheduleCountDisplay.textContent = schedules.length;
    }

    /** Loads schedule details back into the form for editing. */
    function editSchedule(id) {
        const scheduleToEdit = schedules.find(s => s.id === id);
        if (!scheduleToEdit) return;

        // 1. Fill top dropdowns (they must already be selected for this point)
        // 2. Remove the schedule from the array so the conflict check works correctly
        schedules = schedules.filter(s => s.id !== id);

        // 3. Fill form details
        daySelect.value = scheduleToEdit.day_of_week;
        timeStartSelect.value = scheduleToEdit.time_start;
        timeEndSelect.value = scheduleToEdit.time_end;
        
        // 4. Reload dependencies (rooms, instructors)
        loadRoomInstructorAvailability().then(() => {
            // 5. Select the original values
            subjectSelect.value = scheduleToEdit.subject_id;
            roomSelect.value = scheduleToEdit.room_id;
            instructorSelect.value = scheduleToEdit.instructor_id;
            
            // Re-check validity for the final button state
            checkFormValidity();
            
            // Change button to "Update" and add listener
            addToBtn.textContent = 'Update Schedule';
            addToBtn.classList.remove('btn-primary');
            addToBtn.classList.add('btn-warning');
            addToBtn.removeEventListener('click', handleAdd);
            addToBtn.addEventListener('click', () => handleUpdate(id));

            // Highlight the edited area on the grid
            highlightTimeRange(scheduleToEdit.day_of_week, scheduleToEdit.time_start, scheduleToEdit.time_end);
            
            renderGrid(); // Re-render grid without the block being edited
            renderScheduleList();
        });
    }

    /** Updates the schedule being edited and reverts the button. */
    function handleUpdate(id) {
        if (!validateAndShowAlerts()) {
            // Re-add the schedule if update failed
            const scheduleToReAdd = schedules.find(s => s.id === id);
            if (scheduleToReAdd) schedules.push(scheduleToReAdd);
            return;
        }

        const updatedSchedule = {
            id: id,
            program_id: programSelect.value,
            section_id: sectionSelect.value,
            curriculum_id: curriculumSelect.value,
            semester: semesterSelect.value,
            specialization_id: specializationSelect.value || null,
            day_of_week: daySelect.value,
            time_start: timeStartSelect.value,
            time_end: timeEndSelect.value,
            subject_id: subjectSelect.value,
            room_id: roomSelect.value,
            instructor_id: instructorSelect.value,
            
            // Display properties (fetch new ones)
            subject_code: subjectSelect.options[subjectSelect.selectedIndex].text.split(' - ')[0],
            room_code: roomSelect.options[roomSelect.selectedIndex].text.split(' ')[0],
            instructor_name: instructorSelect.options[instructorSelect.selectedIndex].text.split(' (')[0],
            units: parseInt(subjectSelect.options[subjectSelect.selectedIndex].dataset.units),
            color: getColorForSubject(subjectSelect.value)
        };
        
        // Re-check client-side conflict before pushing back
        if (checkClientSideConflict(updatedSchedule.day_of_week, updatedSchedule.time_start, updatedSchedule.time_end, updatedSchedule.room_id, updatedSchedule.instructor_id)) {
            // If conflict, do not save or push, let user fix it
            return;
        }

        schedules.push(updatedSchedule); // Add the updated version back
        saveHistory();

        // Revert button and state
        addToBtn.textContent = 'Add to List';
        addToBtn.classList.remove('btn-warning');
        addToBtn.classList.add('btn-primary');
        addToBtn.removeEventListener('click', () => handleUpdate(id));
        addToBtn.addEventListener('click', handleAdd);
        
        // Final render and reset
        renderGrid();
        renderScheduleList();
        resetFormInputs(true);
        loadSubjects();
    }
    
    /** Placeholder function for original Add listener */
    function handleAdd() {
         // This listener is replaced by the one on line 786
         // The actual logic is in the 'addToBtn.addEventListener('click', ...)' block
    }

    /** Deletes a schedule from the list and grid. */
    function deleteSchedule(id) {
        if (!confirm('Are you sure you want to delete this schedule?')) return;
        
        schedules = schedules.filter(s => s.id !== id);
        saveHistory();
        renderGrid();
        renderScheduleList();
        scheduleCountDisplay.textContent = schedules.length;
    }

    // --- Grid Interaction (Time Slots) ---

    scheduleGrid.addEventListener('mousedown', (e) => {
        if (e.target.classList.contains('grid-cell')) {
            isSelecting = true;
            startCell = e.target;
            selectionMode = 'drag';
            
            // Clear previous selection
            document.querySelectorAll('.grid-cell.selected, .grid-cell.start-cell, .grid-cell.end-cell').forEach(cell => cell.classList.remove('selected', 'start-cell', 'end-cell'));
        }
    });

    scheduleGrid.addEventListener('mouseup', (e) => {
        if (isSelecting) {
            isSelecting = false;
            if (selectedCells.length > 0) {
                // Determine Day, Start Time, and End Time from selection
                const day = selectedCells[0].dataset.day;
                const startTime = selectedCells[0].dataset.start;
                const endTime = selectedCells[selectedCells.length - 1].dataset.end;
                
                selectFormTimes(day, startTime, endTime);
            }
        }
    });

    scheduleGrid.addEventListener('mouseover', (e) => {
        if (isSelecting && e.target.classList.contains('grid-cell') && selectionMode === 'drag') {
            updateDragSelection(e.target);
        }
    });
    
    // Single Click Selection (Fallback if not dragging)
    scheduleGrid.addEventListener('click', (e) => {
        if (e.target.classList.contains('grid-cell')) {
            const cell = e.target;
            const cellDay = cell.dataset.day;
            const cellStart = cell.dataset.start;
            const cellEnd = cell.dataset.end;
            
            if (selectionMode === 'click') {
                 // Check if it's the first click or a subsequent click on the same day
                if (!startCell || startCell.dataset.day !== cellDay) {
                    // First click or new day: start new selection
                    document.querySelectorAll('.grid-cell.selected, .grid-cell.start-cell, .grid-cell.end-cell').forEach(c => c.classList.remove('selected', 'start-cell', 'end-cell'));
                    startCell = cell;
                    startCell.classList.add('selected', 'start-cell');
                    selectFormTimes(cellDay, cellStart, cellEnd);
                    showAlert('Select a second cell to define the end time, or change the end time dropdown.', 'info');
                } else {
                    // Second click on the same day: finalize selection
                    const startIdx = parseInt(startCell.dataset.slotIndex);
                    const endIdx = parseInt(cell.dataset.slotIndex);
                    
                    if (startIdx === endIdx) {
                        // User clicked the same cell twice or adjacent cells. 
                        // Keep 30 min duration as default.
                        selectFormTimes(cellDay, cellStart, cellEnd);
                    } else if (startIdx < endIdx) {
                        // Forward selection
                        selectTimeRange(cellDay, startCell.dataset.start, cell.dataset.end, startIdx, endIdx);
                    } else {
                        // Reverse selection
                        selectTimeRange(cellDay, cellStart, startCell.dataset.end, endIdx, startIdx);
                    }
                    startCell = null; // Reset for next selection
                    showAlert('', 'info'); // Clear info message
                }
            }
            selectionMode = 'click'; // Default back to click mode
        }
    });

    /** Handles cell selection for click-and-drag. */
    function updateDragSelection(endCell) {
        if (!startCell || startCell.dataset.day !== endCell.dataset.day) return;
        
        const startIdx = parseInt(startCell.dataset.slotIndex);
        const endIdx = parseInt(endCell.dataset.slotIndex);
        const day = startCell.dataset.day;
        
        // Determine the actual start/end slot indices
        const minSlot = Math.min(startIdx, endIdx);
        const maxSlot = Math.max(startIdx, endIdx);
        
        selectedCells = [];
        
        document.querySelectorAll('.grid-cell').forEach(cell => {
            cell.classList.remove('selected', 'start-cell', 'end-cell');
            
            const cellDay = cell.dataset.day;
            const cellSlot = parseInt(cell.dataset.slotIndex);
            
            if (cellDay === day && cellSlot >= minSlot && cellSlot <= maxSlot) {
                cell.classList.add('selected');
                selectedCells.push(cell);
            }
        });
        
        // Apply start/end markers
        if (selectedCells.length > 0) {
            selectedCells.sort((a, b) => parseInt(a.dataset.slotIndex) - parseInt(b.dataset.slotIndex));
            selectedCells[0].classList.add('start-cell');
            selectedCells[selectedCells.length - 1].classList.add('end-cell');
        }
    }

    /** Highlights the grid based on form dropdowns and updates time selection. */
    function selectFormTimes(day, start, end) {
        // Update form dropdowns
        daySelect.value = day;
        timeStartSelect.value = start;
        timeEndSelect.value = end;
        
        // Trigger availability load
        loadRoomInstructorAvailability();
        
        // Update grid highlights
        highlightTimeRange(day, start, end);
    }
    
    /** Highlights the cells in the grid based on a time range. */
    function highlightTimeRange(day, start, end) {
        const startIdx = timeToSlotIndex(start);
        const endIdx = timeToSlotIndex(end);
        
        document.querySelectorAll('.grid-cell.selected, .grid-cell.start-cell, .grid-cell.end-cell').forEach(c => c.classList.remove('selected', 'start-cell', 'end-cell'));
        
        if (startIdx === -1 || endIdx === -1 || startIdx >= endIdx) return;
        
        // Select cells within the range
        for (let i = startIdx; i < endIdx; i++) {
            const cell = scheduleGrid.querySelector(`.grid-cell[data-day="${day}"][data-slot-index="${i}"]`);
            if (cell) {
                cell.classList.add('selected');
                if (i === startIdx) cell.classList.add('start-cell');
                if (i === endIdx - 1) cell.classList.add('end-cell');
            }
        }
    }

    // --- Visual Highlighting: Hover Effects (UI/UX Requirement) ---

    scheduleGrid.addEventListener('mouseover', (e) => {
        if (e.target.classList.contains('grid-cell')) {
            const day = e.target.dataset.day;
            const slotIndex = e.target.dataset.slotIndex;

            // Highlight Day Column
            document.querySelectorAll('.day-header').forEach(el => el.classList.remove('highlight-day'));
            document.querySelector(`.day-header[data-day="${day}"]`).classList.add('highlight-day');
            document.querySelectorAll(`.grid-cell[data-day="${day}"]`).forEach(el => el.classList.add('highlight-day'));
            
            // Highlight Time Row
            document.querySelectorAll(`.grid-cell[data-slot-index="${slotIndex}"]`).forEach(el => el.classList.add('highlight-time'));
        }
    });

    scheduleGrid.addEventListener('mouseout', (e) => {
        if (e.target.classList.contains('grid-cell') && !isSelecting) {
            const day = e.target.dataset.day;
            const slotIndex = e.target.dataset.slotIndex;

            // Remove Day Column Highlight
            document.querySelector(`.day-header[data-day="${day}"]`).classList.remove('highlight-day');
            document.querySelectorAll(`.grid-cell[data-day="${day}"]`).forEach(el => el.classList.remove('highlight-day'));
            
            // Remove Time Row Highlight
            document.querySelectorAll(`.grid-cell[data-slot-index="${slotIndex}"]`).forEach(el => el.classList.remove('highlight-time'));
        }
    });


    // --- Undo/Redo (Feature Requirement) ---
    
    undoBtn.addEventListener('click', () => loadHistory(historyIndex - 1));
    redoBtn.addEventListener('click', () => loadHistory(historyIndex + 1));

    document.addEventListener('keydown', (e) => {
        if (e.ctrlKey || e.metaKey) {
            if (e.key === 'z') {
                e.preventDefault();
                if (historyIndex > 0) loadHistory(historyIndex - 1);
            } else if (e.key === 'y') {
                e.preventDefault();
                if (historyIndex < history.length - 1) loadHistory(historyIndex + 1);
            }
        }
    });

    // --- Step 8: Save All Schedules ---
    saveAllBtn.addEventListener('click', async () => {
        if (schedules.length === 0) {
            showAlert('Cannot save: No schedules have been added.', 'danger');
            return;
        }

        if (!confirm(`Are you sure you want to save ${schedules.length} schedules to the database? This action is FINAL.`)) {
            return;
        }

        const response = await fetch('schedules.php?action=save_schedule', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(schedules)
        });
        
        const result = await response.json();

        if (result.success) {
            showAlert(result.message, 'success');
            // Clear all client-side state after successful save
            schedules = [];
            history = [];
            historyIndex = -1;
            colorMap = new Map();
            renderGrid();
            renderScheduleList();
            resetFormInputs(true);
            
            // Re-lock top dropdowns for a new session
            programSelect.value = "";
            programSelect.dispatchEvent(new Event('change'));
            scheduleCountDisplay.textContent = '0';

        } else {
            showAlert(`Save Failed: ${result.message}`, 'danger');
        }
    });

    // --- Initialization ---
    saveHistory(); // Save initial empty state
    // Attach original 'Add to List' handler
    addToBtn.addEventListener('click', handleAdd); 

});