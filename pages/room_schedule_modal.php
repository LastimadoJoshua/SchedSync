<!-- 
    ROOM SCHEDULE MODAL COMPONENT
    
    HOW TO USE:
    1. Include this file where you want the modal: <?php include 'path/to/room_schedule_modal.php'; ?>
    2. Add the trigger button anywhere: <button class="btn btn-primary" onclick="openRoomScheduleModal(ROOM_ID, 'ROOM_CODE')">View Schedule</button>
    
    Example:
    <button class="btn btn-primary" onclick="openRoomScheduleModal(1, 'NTTLAB')">
        <i class="bi bi-calendar-week"></i> View Schedule
    </button>
-->

<!-- Room Schedule Modal -->
<div class="modal fade" id="roomScheduleModal" tabindex="-1" aria-labelledby="roomScheduleModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <!-- Modal Header -->
            <div class="modal-header" style="background: linear-gradient(135deg, #1a571c, #60592cff); color: white;">
                <div>
                    <h5 class="modal-title" id="roomScheduleModalLabel">
                        <i class="bi bi-door-open me-2"></i>Room Schedule
                    </h5>
                    <small id="roomScheduleSubtitle" class="d-block mt-1" style="opacity: 0.9;"></small>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <!-- Modal Body -->
            <div class="modal-body p-0">
                <!-- Loading State -->
                <div id="scheduleLoading" class="text-center py-5">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <p class="mt-3 text-muted">Loading schedule...</p>
                </div>

                <!-- Error State -->
                <div id="scheduleError" class="alert alert-danger m-4 d-none">
                    <i class="bi bi-exclamation-triangle me-2"></i>
                    <span id="scheduleErrorMessage"></span>
                </div>

                <!-- Desktop Timetable View -->
                <div id="desktopScheduleView" class="p-3 d-none d-md-block" style="display: none;">
                    <div id="timetableContainer"></div>
                </div>

                <!-- Mobile Card View -->
                <div id="mobileScheduleView" class="d-md-none p-3" style="display: none;">
                    <!-- Day Tabs -->
                    <div class="day-scroll mb-3" id="mobileDayTabs"></div>
                    <!-- Schedule Cards -->
                    <div id="mobileScheduleCards"></div>
                </div>
            </div>

            <!-- Modal Footer -->
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" onclick="printRoomSchedule()">
                    <i class="bi bi-printer me-1"></i> Print Schedule
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Styles for Room Schedule Modal -->
<style>
/* Timetable Grid */
.room-timetable {
    display: grid;
    grid-template-columns: 80px repeat(6, 1fr);
    border: 1px solid #bccdbeff;
    background: #fff;
    font-size: 0.85rem;
}

.room-timetable div {
    border: 1px solid #bccdbeff;
    padding: 5px;
    box-sizing: border-box;
    text-align: center;
}

.room-time-slot {
    background-color: #f7fff7ff;
    font-weight: bold;
    display: flex;
    justify-content: center;
    align-items: center;
}

.room-time-header {
    padding: 0;
    font-weight: bold;
    background-color: #60592cff;
    color: white;
    display: flex;
    justify-content: center;
    align-items: center;
    grid-column: 1 / 2;
    grid-row: 1;
}

.room-day-header {
    background-color: #60592cff;
    color: white;
    font-weight: bold;
    display: flex;
    justify-content: center;
    align-items: center;
    padding: 10px 5px;
}

.room-class-box {
    background-color: #deead2ff;
    margin: 2px;
    padding: 8px 5px;
    border-radius: 5px;
    font-size: 0.8em;
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    text-align: center;
    cursor: pointer;
    transition: all 0.2s;
    line-height: 1.3;
}

.room-class-box:hover {
    background-color: #c8ddb8ff;
    transform: scale(1.02);
    box-shadow: 0 2px 8px rgba(0,0,0,0.15);
}

.room-class-box[data-duration="2"] { grid-row: span 2; }
.room-class-box[data-duration="3"] { grid-row: span 3; }
.room-class-box[data-duration="4"] { grid-row: span 4; }

/* Mobile Day Scroll */
.day-scroll {
    display: flex;
    overflow-x: auto;
    gap: 12px;
    padding: 16px 8px;
    scroll-behavior: smooth;
    -webkit-overflow-scrolling: touch;
    background: linear-gradient(135deg, #f7fff7ff, white);
    border-radius: 12px;
    border: 1px solid #bccdbeff;
}

.day-scroll button {
    flex: 0 0 auto;
    padding: 10px 20px;
    border: 2px solid #bccdbeff;
    border-radius: 25px;
    background: white;
    color: #60592cff;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.3s ease;
    white-space: nowrap;
}

.day-scroll button:hover {
    transform: translateY(-2px);
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

.day-scroll button.active {
    background: linear-gradient(135deg, #60592cff, #1a571c);
    color: white;
    border-color: #1a571c;
}

/* Mobile Schedule Cards */
.mobile-class-card {
    display: none;
    background: linear-gradient(135deg, white, #f7fff7ff);
    border: 2px solid #bccdbeff;
    border-radius: 12px;
    padding: 1.25rem;
    margin-bottom: 1rem;
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
}

.mobile-class-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 5px;
    height: 100%;
    background: linear-gradient(180deg, #1a571c, #60592cff);
}

.mobile-class-card.active {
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

.mobile-class-card:hover {
    transform: translateX(5px);
    box-shadow: 0 4px 16px rgba(0,0,0,0.12);
    border-color: #1a571c;
}

.mobile-class-card.no-class {
    text-align: center;
    background: linear-gradient(135deg, #fafafa, #e7e5d1ff);
    color: #888;
    border: 2px dashed #bccdbeff;
}

.mobile-class-card h5 {
    margin: 0 0 1rem 0;
    font-size: 1.1rem;
    color: #1a571c;
    font-weight: 700;
    display: inline-block;
    padding: 6px 14px;
    background: #deead2ff;
    border-radius: 20px;
}

.mobile-class-card h6 {
    font-size: 1rem;
    color: #60592cff;
    font-weight: 700;
    margin-bottom: 0.5rem;
}

.mobile-class-card p {
    margin: 0.4rem 0;
    font-size: 0.9rem;
    color: #555;
}

.mobile-class-card p strong {
    color: #60592cff;
    font-weight: 700;
}

/* Print Styles */
/* Print Styles */
@media print {
    /* Hide everything on the page */
    body * {
        visibility: hidden;
    }
    
    /* Only show the modal content */
    #roomScheduleModal,
    #roomScheduleModal * {
        visibility: visible;
    }
    
    /* Position modal for print */
    #roomScheduleModal {
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
    }
    
    /* Hide modal backdrop and unnecessary elements */
    .modal-backdrop,
    .modal-header .btn-close,
    .modal-footer,
    #scheduleLoading,
    #scheduleError,
    #mobileScheduleView {
        display: none !important;
    }
    
    /* Show only desktop view */
    #desktopScheduleView {
        display: block !important;
    }
    
    /* Clean up modal styling for print */
    .modal-dialog {
        max-width: 100% !important;
        margin: 0 !important;
    }
    
    .modal-content {
        border: none !important;
        box-shadow: none !important;
    }
    
    .modal-header {
        background: #1a571c !important;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
        padding: 1rem !important;
    }
    
    .modal-body {
        padding: 1rem !important;
    }
    
    /* Improve timetable print quality */
    .room-timetable {
        font-size: 9px;
        page-break-inside: avoid;
    }
    
    .room-timetable div {
        border: 1px solid #000 !important;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }
    
    .room-day-header,
    .room-time-header {
        background-color: #60592cff !important;
        color: white !important;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
        font-weight: bold;
    }
    
    .room-time-slot {
        background-color: #f7fff7ff !important;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }
    
    .room-class-box {
        background-color: #deead2ff !important;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
        page-break-inside: avoid;
    }
    
    /* Ensure colors print */
    * {
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }
}
</style>

<!-- JavaScript for Room Schedule Modal -->
<script>
// Global variable to store current room info
let currentRoomData = null;

/**
 * Open room schedule modal and load schedule data
 * @param {number} roomId - The room ID from database
 * @param {string} roomCode - The room code (e.g., 'NTTLAB')
 */
function openRoomScheduleModal(roomId, roomCode) {
    // Reset modal state
    document.getElementById('scheduleLoading').style.display = 'block';
    document.getElementById('scheduleError').classList.add('d-none');
    document.getElementById('desktopScheduleView').style.display = 'none';
    document.getElementById('mobileScheduleView').style.display = 'none';
    
    // Set modal title
    document.getElementById('roomScheduleModalLabel').innerHTML = 
        `<i class="bi bi-door-open me-2"></i>Room Schedule - ${roomCode}`;
    document.getElementById('roomScheduleSubtitle').textContent = 
        `Weekly schedule for room ${roomCode}`;
    
    // Show modal
    const modal = new bootstrap.Modal(document.getElementById('roomScheduleModal'));
    modal.show();
    
    // Fetch schedule data
    fetchRoomSchedule(roomId, roomCode);
}

/**
 * Fetch room schedule from server
 */
function fetchRoomSchedule(roomId, roomCode) {
fetch('./get_room_schedule.php?room_id=' + roomId)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                currentRoomData = { roomId, roomCode, schedules: data.schedules };
                renderRoomSchedule(data.schedules);
            } else {
                showScheduleError(data.message || 'Failed to load schedule');
            }
        })
        .catch(error => {
            console.error('Error fetching schedule:', error);
            showScheduleError('An error occurred while loading the schedule');
        });
}

/**
 * Show error message
 */
function showScheduleError(message) {
    document.getElementById('scheduleLoading').style.display = 'none';
    document.getElementById('scheduleError').classList.remove('d-none');
    document.getElementById('scheduleErrorMessage').textContent = message;
}

/**
 * Render the schedule in both desktop and mobile views
 */
function renderRoomSchedule(schedules) {
    document.getElementById('scheduleLoading').style.display = 'none';
    
    // Render desktop view
    renderDesktopTimetable(schedules);
    document.getElementById('desktopScheduleView').style.display = 'block';
    
    // Render mobile view
    renderMobileSchedule(schedules);
    document.getElementById('mobileScheduleView').style.display = 'block';
}

/**
 * Render desktop timetable grid
 */
function renderDesktopTimetable(schedules) {
    const days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
    const timeSlots = [];
    for (let hour = 7; hour <= 21; hour++) {
        timeSlots.push(String(hour).padStart(2, '0') + ':00');
    }
    
    // Create class map for quick lookup
    const classMap = {};
    const occupied = {};
    
    schedules.forEach(schedule => {
        const day = schedule.day_of_week;
        const startTime = schedule.start_time_formatted;
        
        if (!classMap[day]) classMap[day] = {};
        classMap[day][startTime] = schedule;
    });
    
    // Build HTML
    let html = '<div class="room-timetable">';
    
    // Header row
    html += '<div class="room-time-header"><p class="m-0">Time</p></div>';
    days.forEach(day => {
        html += `<div class="room-day-header">${day}</div>`;
    });
    
    // Time slots
    timeSlots.forEach(time => {
        html += `<div class="room-time-slot">${time}</div>`;
        
        days.forEach(day => {
            if (occupied[day] && occupied[day][time]) {
                return; // Skip occupied slots
            }
            
            if (classMap[day] && classMap[day][time]) {
                const cls = classMap[day][time];
                const duration = parseInt(cls.duration_hours);
                const slotHour = parseInt(time.split(':')[0]);
                
                // Mark subsequent hours as occupied
                for (let i = 1; i < duration; i++) {
                    const nextTime = String(slotHour + i).padStart(2, '0') + ':00';
                    if (!occupied[day]) occupied[day] = {};
                    occupied[day][nextTime] = true;
                }
                
                html += `
                    <div class="room-class-box" data-duration="${duration}" 
                         title="${cls.subject_title} - ${cls.instructor_name}">
                        <strong>${cls.subject_code}</strong><br>
                        <small>${cls.section}</small><br>
                        <small style="font-size: 0.75em;">${cls.instructor_name}</small>
                    </div>
                `;
            } else {
                html += '<div></div>';
            }
        });
    });
    
    html += '</div>';
    document.getElementById('timetableContainer').innerHTML = html;
}

/**
 * Render mobile schedule cards
 */
function renderMobileSchedule(schedules) {
    const days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
    
    // Create day tabs
    let tabsHtml = '';
    days.forEach((day, index) => {
        const activeClass = index === 0 ? 'active' : '';
        tabsHtml += `<button class="day-btn ${activeClass}" data-day="${day}">${day.substring(0, 3)}</button>`;
    });
    document.getElementById('mobileDayTabs').innerHTML = tabsHtml;
    
    // Group schedules by day
    const schedulesByDay = {};
    days.forEach(day => schedulesByDay[day] = []);
    schedules.forEach(schedule => {
        schedulesByDay[schedule.day_of_week].push(schedule);
    });
    
    // Create cards
    let cardsHtml = '';
    days.forEach(day => {
        const daySchedules = schedulesByDay[day];
        
        if (daySchedules.length > 0) {
            daySchedules.forEach(schedule => {
                const startHour = parseInt(schedule.start_time_formatted.split(':')[0]);
                const endTime = String(startHour + parseInt(schedule.duration_hours)).padStart(2, '0') + ':00';
                
                cardsHtml += `
                    <div class="mobile-class-card" data-day="${day}">
                        <h5>${schedule.start_time_formatted} - ${endTime}</h5>
                        <h6>${schedule.subject_code}</h6>
                        <p class="text-muted mb-2">${schedule.subject_title}</p>
                        <p><strong>Section:</strong> ${schedule.section}</p>
                        <p><strong>Instructor:</strong> ${schedule.instructor_name}</p>
                    </div>
                `;
            });
        } else {
            cardsHtml += `
                <div class="mobile-class-card no-class" data-day="${day}">
                    <h6>${day}</h6>
                    <p class="mb-0">Room is available - No scheduled classes</p>
                </div>
            `;
        }
    });
    
    document.getElementById('mobileScheduleCards').innerHTML = cardsHtml;
    
    // Add event listeners to day buttons
    document.querySelectorAll('.day-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            // Update active button
            document.querySelectorAll('.day-btn').forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            
            // Show corresponding cards
            const selectedDay = this.dataset.day;
            document.querySelectorAll('.mobile-class-card').forEach(card => {
                card.classList.toggle('active', card.dataset.day === selectedDay);
            });
        });
    });
    
    // Show first day by default
    if (days.length > 0) {
        document.querySelectorAll(`.mobile-class-card[data-day="${days[0]}"]`).forEach(card => {
            card.classList.add('active');
        });
    }
}

/**
 * Print room schedule
 */
function printRoomSchedule() {
    // Store original title
    const originalTitle = document.title;
    
    // Set title for print
    if (currentRoomData) {
        document.title = `Room Schedule - ${currentRoomData.roomCode}`;
    }
    
    // Trigger print
    window.print();
    
    // Restore original title after print dialog closes
    setTimeout(() => {
        document.title = originalTitle;
    }, 1000);
}
</script>