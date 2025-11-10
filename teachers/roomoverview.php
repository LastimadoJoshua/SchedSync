<style>
    /* ================== ROOM OVERVIEW SECTION ================ */
     /* Header */
     .date-container {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 1rem;
        background: #fff;
        border-radius: 0.5rem;
        flex-wrap: nowrap;
        overflow-x: auto;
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
    
     /* Search Bar */
     .search-bar {
        max-width: 300px;
        width: 100%;
     }

     .search-bar input {
        border: 1px solid #d6e9c6;
        border-radius: 20px;
        padding: 0.5rem 1rem;
        font-size: 0.9rem;
        transition: all 0.3s ease;
     }

     .search-bar input:focus {
        outline: none;
        border-color: #60592cff;
        box-shadow: 0 0 0 0.2rem rgba(96, 89, 44, 0.15);
     }

     /* Room Table */
     .room-table-container {
        background: #fff;
        border-radius: 10px;
        overflow: hidden;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.08);
        border: 1px solid #bccdbeff;
     }

     .room-table {
        width: 100%;
        margin: 0;
        border-collapse: collapse;
     }

     .room-table thead {
        background-color: #60592cff;
        color: white;
     }

     .room-table thead th {
        padding: 1rem;
        font-weight: 600;
        text-align: left;
        border: none;
        white-space: nowrap;
     }

     .room-table tbody tr {
        border-bottom: 1px solid #e9ecef;
        transition: background-color 0.2s ease;
     }

     .room-table tbody tr:hover {
        background-color: #f7fff7ff;
     }

     .room-table tbody tr:last-child {
        border-bottom: none;
     }

     .room-table tbody td {
        padding: 1rem;
        color: #333;
        vertical-align: middle;
     }

     .room-table tbody td:first-child {
        font-weight: 600;
        color: #1a571c;
     }

     /* Status Badges */
     .status-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 110px;
        height: 32px;
        padding: 0;
        border-radius: 20px;
        font-size: 0.85rem;
        font-weight: 600;
        text-align: center;
        white-space: nowrap;
     }

     /* Status Colors */
     .status-occupied {
        background-color: #f97c7c;
        color: #fff;
     }

     .status-available {
        background-color: #1a571c;
        color: #fff;
     }

     .status-maintenance {
        background-color: #ffc107;
        color: #333;
     }

    /*================== Mobile Responsiveness=========================*/
     @media (max-width: 992px) {
        .room-table thead th,
        .room-table tbody td {
            padding: 0.75rem;
            font-size: 0.9rem;
        }

        .room-overview-header h4 {
            font-size: 1.1rem;
        }

        .room-overview-header .current-time {
            font-size: 0.85rem;
        }
     }

     @media (max-width: 768px) {
        .room-table-container {
            display: none;
        }

        .room-cards-container {
            display: block !important;
        }

        .room-overview-header {
            padding: 0.75rem;
        }

        .room-overview-header h4 {
            font-size: 1rem;
        }

        .room-overview-header .current-time {
            font-size: 0.75rem;
        }
        
        .date-container {
            flex-direction: column;
            align-items: flex-start !important;
            gap: 1rem;
        }
        
        .search-bar {
            max-width: 100%;
        }
     }

    /* Mobile Card View */
     .room-cards-container {
        display: none;
     }

     .room-card {
        background: #fff;
        border: 1px solid #d6e9c6;
        border-radius: 10px;
        padding: 1rem;
        margin-bottom: 1rem;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.05);
        transition: transform 0.2s ease, box-shadow 0.2s ease;
     }

     .room-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
     }

     .room-card-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 1rem;
        padding-bottom: 0.75rem;
        border-bottom: 2px solid #d6e9c6;
        gap: 0.5rem;
     }

     .room-card-left {
        display: flex;
        flex-direction: column;
        gap: 0.25rem;
     }

     .room-card-title {
        margin: 0;
        font-size: 1.1rem;
        font-weight: 600;
        color: #333;
     }

     .room-card-type {
        font-size: 0.85rem;
        color: #6c757d;
        background: #f7fff7ff;
        padding: 0.25rem 0.5rem;
        border-radius: 5px;
        display: inline-block;
        width: fit-content;
     }

     .room-card-body {
        display: flex;
        flex-direction: column;
        gap: 0.5rem;
     }

     .room-card-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        font-size: 0.9rem;
     }

     .room-card-label {
        color: #6c757d;
        font-weight: 500;
     }

     .room-card-value {
        color: #333;
        text-align: right;
     }

     @media (max-width: 576px) {
        .room-card {
            padding: 0.75rem;
        }

        .room-card-title {
            font-size: 1rem;
        }

        .room-card-row {
            font-size: 0.85rem;
        }
     }
</style>

<!-- ========================= ROOM OVERVIEW SECTION ========================= -->

<div class="container-fluid mt-4">
    <!-- Header -->
    <div id="formContainer" class="p-1 border bg-white rounded mb-4">
        <div class="date-container d-flex justify-content-between align-items-center p-3 shadow-sm rounded">
            <!-- Left Side -->
            <div class="date-left">
                <h2 class="h5 d-flex align-items-center mb-1">
                    <i class="bi bi-door-open"></i>Room Overview
                </h2>                  
            </div>     
            <!-- Searchbar --> 
            <div class="search-bar">
                <input type="text" id="roomSearch" class="form-control" placeholder="Search rooms...">
            </div>
        </div>
    </div>

    <!-- Desktop Table View -->
    <div class="room-table-container">
        <table class="room-table">
            <thead>
                <tr>
                    <th>Room Name</th>
                    <th>Room Type</th>
                    <th>Status</th>
                    <th>Occupied By</th>
                    <th>Instructor</th>
                    <th>Schedule Time</th>
                    <th>Next Availability</th>
                </tr>
            </thead>
            <tbody id="roomTable">
                <?php
                $rooms = [
                    ["name" => "Room 101", "type" => "Lecture", "status" => "Occupied", "occupied_by" => "BSIT 2A – Prog 101", "instructor" => "Mr. Santos", "schedule" => "9:00 AM - 11:00 AM", "next" => "11:00 AM"],
                    ["name" => "Room 202", "type" => "Computer Lab", "status" => "Available", "occupied_by" => "-", "instructor" => "-", "schedule" => "-", "next" => "10:00 AM"],
                    ["name" => "AV Room 1", "type" => "AV Room", "status" => "Maintenance", "occupied_by" => "-", "instructor" => "-", "schedule" => "-", "next" => "-"],
                    ["name" => "Room 103", "type" => "Lecture", "status" => "Available", "occupied_by" => "-", "instructor" => "-", "schedule" => "-", "next" => "2:00 PM"],
                    ["name" => "Lab 305", "type" => "Computer Lab", "status" => "Occupied", "occupied_by" => "BSCS 3B – Data Structures", "instructor" => "Prof. Dela Cruz", "schedule" => "1:00 PM - 3:00 PM", "next" => "3:00 PM"]
                ];

                foreach ($rooms as $room) {
                    $badgeClass = match($room["status"]) {
                        "Occupied" => "status-occupied",
                        "Available" => "status-available",
                        "Maintenance" => "status-maintenance",
                        default => "status-badge"
                    };
                    echo "
                    <tr data-room-name='{$room['name']}' data-status='{$room['status']}' data-room-type='{$room['type']}'>
                        <td>{$room['name']}</td>
                        <td>{$room['type']}</td>
                        <td><span class='status-badge {$badgeClass}'>{$room['status']}</span></td>
                        <td>{$room['occupied_by']}</td>
                        <td>{$room['instructor']}</td>
                        <td>{$room['schedule']}</td>
                        <td>{$room['next']}</td>
                    </tr>";
                }
                ?>
            </tbody>
        </table>
    </div>

    <!-- Mobile Card View -->
    <div class="room-cards-container">
        <?php
        foreach ($rooms as $room) {
            $badgeClass = match($room["status"]) {
                "Occupied" => "status-occupied",
                "Available" => "status-available",
                "Maintenance" => "status-maintenance",
                default => "status-badge"
            };
            echo "
            <div class='room-card' data-room-name='{$room['name']}' data-status='{$room['status']}' data-room-type='{$room['type']}'>
                <div class='room-card-header'>
                    <div class='room-card-left'>
                        <h5 class='room-card-title'>{$room['name']}</h5>
                        <span class='room-card-type'>{$room['type']}</span>
                    </div>
                    <span class='status-badge {$badgeClass}'>{$room['status']}</span>
                </div>
                <div class='room-card-body'>
                    <div class='room-card-row'>
                        <span class='room-card-label'>Occupied By:</span>
                        <span class='room-card-value'>{$room['occupied_by']}</span>
                    </div>
                    <div class='room-card-row'>
                        <span class='room-card-label'>Instructor:</span>
                        <span class='room-card-value'>{$room['instructor']}</span>
                    </div>
                    <div class='room-card-row'>
                        <span class='room-card-label'>Schedule:</span>
                        <span class='room-card-value'>{$room['schedule']}</span>
                    </div>
                    <div class='room-card-row'>
                        <span class='room-card-label'>Next Available:</span>
                        <span class='room-card-value'>{$room['next']}</span>
                    </div>
                </div>
            </div>";
        }
        ?>
    </div>
</div>

<script>
    function updateDateTime() {
        const now = new Date();

        const dateOptions = { 
            weekday: 'long', 
            year: 'numeric', 
            month: 'short', 
            day: 'numeric'
        };
        const formattedDate = now.toLocaleDateString('en-US', dateOptions);

        const timeOptions = { 
            hour: '2-digit', 
            minute: '2-digit', 
            hour12: true 
        };
        const formattedTime = now.toLocaleTimeString('en-US', timeOptions);

        const dateElement = document.getElementById('todayDate');
        const timeElement = document.getElementById('currentTime');
        
        if (dateElement) dateElement.innerText = formattedDate;
        if (timeElement) timeElement.innerText = formattedTime;
    }

    updateDateTime();
    setInterval(updateDateTime, 60000);

    /*Search Bar Doesn't work in  */
    window.addEventListener('load', function() {
        const searchInput = document.getElementById('roomSearch');
        
        if (searchInput) {
            searchInput.addEventListener('input', function(e) {
                const searchValue = e.target.value.toLowerCase().trim();
                
                // Search in table (desktop view)
                const tableRows = document.querySelectorAll('#roomTable tr');
                tableRows.forEach(row => {
                    const roomName = (row.dataset.roomName || '').toLowerCase();
                    const status = (row.dataset.status || '').toLowerCase();
                    const roomType = (row.dataset.roomType || '').toLowerCase();
                    const text = row.textContent.toLowerCase();
                    
                    const shouldShow = searchValue === '' || 
                                     roomName.includes(searchValue) ||
                                     status.includes(searchValue) ||
                                     roomType.includes(searchValue) ||
                                     text.includes(searchValue);
                    
                    row.style.display = shouldShow ? '' : 'none';
                });
                
                // Search in cards (mobile view)
                const cards = document.querySelectorAll('.room-card');
                cards.forEach(card => {
                    const roomName = (card.dataset.roomName || '').toLowerCase();
                    const status = (card.dataset.status || '').toLowerCase();
                    const roomType = (card.dataset.roomType || '').toLowerCase();
                    const text = card.textContent.toLowerCase();
                    
                    const shouldShow = searchValue === '' || 
                                     roomName.includes(searchValue) ||
                                     status.includes(searchValue) ||
                                     roomType.includes(searchValue) ||
                                     text.includes(searchValue);
                    
                    card.style.display = shouldShow ? 'block' : 'none';
                });
            });
        }
    });
</script>