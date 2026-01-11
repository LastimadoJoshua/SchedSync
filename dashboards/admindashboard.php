<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php"); 
    exit(); 
}

include '../db_connect.php';
include '../auth.php';
restrict_access(['admin']); // Only admin can access

// --- Counts ---
$programs = $conn->query("SELECT COUNT(*) AS total FROM program WHERE archived = 0")->fetch_assoc()['total'];
$subjects = $conn->query("SELECT COUNT(*) AS total FROM subjects WHERE archived = 0")->fetch_assoc()['total'];
$available_rooms = $conn->query("SELECT COUNT(*) AS total FROM rooms WHERE status = 'available'")->fetch_assoc()['total'];
$occupied_rooms = $conn->query("SELECT COUNT(*) AS total FROM rooms WHERE status = 'occupied'")->fetch_assoc()['total'];

// --- Current day and time for schedule ---
$current_day = date("l"); // Monday, Tuesday, etc.
$current_time = date("H:i:s"); // Current time in 24-hour format

// Updated query to work with new database structure
$sql = "
SELECT 
    r.room_code, 
    rt.room_type_name, 
    s.section_code, 
    sch.time_start, 
    sch.time_end,
    sch.day_of_week,
    u.name AS instructor,
    r.status,
    CASE 
        WHEN sch.schedule_id IS NOT NULL 
        AND sch.day_of_week = '$current_day' 
        AND '$current_time' BETWEEN sch.time_start AND sch.time_end 
        THEN 'occupied'
        ELSE r.status
    END AS computed_status
FROM rooms r
LEFT JOIN roomtype rt ON r.room_type_id = rt.room_type_id
LEFT JOIN schedules sch ON sch.room_id = r.room_id AND sch.day_of_week = '$current_day'
LEFT JOIN section s ON sch.section_id = s.section_id
LEFT JOIN instructors i ON sch.instructor_id = i.instructor_id
LEFT JOIN users u ON i.user_id = u.user_id
WHERE r.status IN ('available', 'occupied', 'maintenance')
ORDER BY r.room_code
";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
    <style>  
        :root {
            --primary-green: #09573dff;
            --dark-green: #059669;
            --light-green: #d1fae5;
            --success-green: #22c55e;
            --dark-color: #1f2937;
            --light-bg: #f9fafb;
            --border-color: #e5e7eb;
            --warning-color: #f59e0b;
            --danger-color: #ef4444;
        }

        body {
            background-color: var(--light-bg);
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            margin-top: 20px;
            margin-left: 10px;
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
            overflow-x: auto;
            white-space: nowrap;
            position: relative;
            margin-top: 20px;
            margin-left: 10px;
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
        }

        .current-time {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--primary-green);
            font-family: 'Courier New', monospace;
        }

        /* ======================== STATS CARDS ======================== */
        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            border-radius: 0.75rem;
            padding: 1.5rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            border-left: 4px solid var(--primary-green);
            transition: transform 0.2s, box-shadow 0.2s;
            text-decoration: none;
            color: inherit;
            display: block;
        }

        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 6px rgba(16, 185, 129, 0.2);
        }

        .stat-card-content {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .stat-card .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 0.5rem;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.75rem;
            background: rgba(16, 185, 129, 0.1);
            color: var(--primary-green);
            flex-shrink: 0;
        }

        .stat-card.programs .stat-icon {
            background: rgba(59, 130, 246, 0.1);
            color: #3b82f6;
        }

        .stat-card.programs {
            border-left-color: #3b82f6;
        }

        .stat-card.subjects .stat-icon {
            background: rgba(168, 85, 247, 0.1);
            color: #a855f7;
        }

        .stat-card.subjects {
            border-left-color: #a855f7;
        }

        .stat-card.available .stat-icon {
            background: rgba(34, 197, 94, 0.1);
            color: #22c55e;
        }

        .stat-card.available {
            border-left-color: #22c55e;
        }

        .stat-card.occupied .stat-icon {
            background: rgba(239, 68, 68, 0.1);
            color: #ef4444;
        }

        .stat-card.occupied {
            border-left-color: #ef4444;
        }

        .stat-card .stat-details {
            flex: 1;
        }

        .stat-card .stat-value {
            font-size: 2rem;
            font-weight: 700;
            color: var(--dark-color);
            line-height: 1;
            margin-bottom: 0.25rem;
        }

        .stat-card .stat-label {
            color: #6b7280;
            font-size: 0.875rem;
            font-weight: 500;
        }

        .stat-card .stat-sublabel {
            color: #9ca3af;
            font-size: 0.75rem;
            margin-top: 0.25rem;
        }

        /* ======================== MAIN CARD ======================== */
        .main-card {
            background: white;
            border-radius: 1rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }

        .card-header-custom {
            background: linear-gradient(135deg, #f9fafb 0%, #f3f4f6 100%);
            padding: 1.5rem;
            border-bottom: 1px solid var(--border-color);
        }

        .card-header-custom h4 {
            margin: 0;
            font-weight: 600;
            color: var(--dark-color);
        }

        /* ======================== TABLE ======================== */
        .table-custom {
            margin: 0;
        }

        .table-custom thead {
            background: var(--light-green);
            border-bottom: 2px solid var(--primary-green);
        }

        .table-custom thead th {
            font-weight: 600;
            color: var(--dark-green);
            text-transform: uppercase;
            font-size: 0.75rem;
            letter-spacing: 0.05em;
            padding: 1rem;
            border: none;
            cursor: pointer;
            user-select: none;
        }

        .table-custom thead th:hover {
            background: rgba(16, 185, 129, 0.15);
        }

        .table-custom tbody tr {
            border-bottom: 1px solid var(--border-color);
            transition: background-color 0.2s;
        }

        .table-custom tbody tr:hover {
            background-color: #f0fdf4;
        }

        .table-custom tbody td {
            padding: 1rem;
            vertical-align: middle;
        }

        .room-code {
            font-weight: 600;
            color: var(--dark-color);
            font-size: 0.95rem;
        }

        .status-badge {
            padding: 0.375rem 0.75rem;
            border-radius: 0.375rem;
            font-weight: 600;
            font-size: 0.75rem;
            display: inline-flex;
            align-items: center;
            gap: 0.375rem;
        }

        .status-available {
            background: rgba(34, 197, 94, 0.1);
            color: #22c55e;
        }

        .status-occupied {
            background: rgba(239, 68, 68, 0.1);
            color: #ef4444;
        }

        .status-maintenance {
            background: rgba(245, 158, 11, 0.1);
            color: #f59e0b;
        }

        .status-badge i {
            font-size: 0.625rem;
        }

        /* ======================== EMPTY STATE ======================== */
        .empty-state {
            text-align: center;
            padding: 3rem 1rem;
        }

        .empty-state i {
            font-size: 4rem;
            color: #d1d5db;
            margin-bottom: 1rem;
        }

        .empty-state h5 {
            color: var(--dark-color);
            margin-bottom: 0.5rem;
        }

        .empty-state p {
            color: #6b7280;
        }

        /* ======================== SORTABLE HEADERS ======================== */
        .sortable-header {
            cursor: pointer;
            user-select: none;
            transition: color 0.2s;
        }

        .sortable-header:hover {
            color: var(--primary-green);
        }

        .sort-icon {
            opacity: 0.5;
            transition: opacity 0.2s;
            font-size: 0.75rem;
            margin-left: 0.25rem;
        }

        .sortable-header:hover .sort-icon {
            opacity: 1;
        }
    </style>
</head>
<body>

<?php include '../menu-header-sidebar/header.php'; ?> 

<div class="d-flex">
    <?php include '../menu-header-sidebar/adminsidebar1.php'; ?> 

    <div class="flex-grow-1">
        
        <div class="container-fluid px-4 mt-4">
            
            <!-- Stats Cards -->
            <div class="stats-container">
                <a href="../pages/programs.php" class="stat-card programs">
                    <div class="stat-card-content">
                        <div class="stat-icon">
                            <i class="bi bi-clipboard"></i>
                        </div>
                        <div class="stat-details">
                            <div class="stat-value"><?= $programs ?></div>
                            <div class="stat-label">Programs</div>
                            <div class="stat-sublabel">Available programs</div>
                        </div>
                    </div>
                </a>

                <a href="../pages/subjects.php" class="stat-card subjects">
                    <div class="stat-card-content">
                        <div class="stat-icon">
                            <i class="bi bi-book"></i>
                        </div>
                        <div class="stat-details">
                            <div class="stat-value"><?= $subjects ?></div>
                            <div class="stat-label">Subjects</div>
                            <div class="stat-sublabel">Offered courses</div>
                        </div>
                    </div>
                </a>

                <a href="../pages/rooms.php" class="stat-card available">
                    <div class="stat-card-content">
                        <div class="stat-icon">
                            <i class="bi bi-door-open"></i>
                        </div>
                        <div class="stat-details">
                            <div class="stat-value"><?= $available_rooms ?></div>
                            <div class="stat-label">Available Rooms</div>
                            <div class="stat-sublabel">Ready for use</div>
                        </div>
                    </div>
                </a>

                <div class="stat-card occupied">
                    <div class="stat-card-content">
                        <div class="stat-icon">
                            <i class="bi bi-people"></i>
                        </div>
                        <div class="stat-details">
                            <div class="stat-value"><?= $occupied_rooms ?></div>
                            <div class="stat-label">Occupied Rooms</div>
                            <div class="stat-sublabel">Currently in use</div>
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
                            <i class="bi bi-calendar3 me-2"></i>Realtime Rooms Overview
                        </h2>
                        <p id="todayDate" class="mb-2 text-muted"></p>
                    </div>
                    <!-- Right Side -->
                    <div class="date-right text-end">
                        <div class="current-time mb-2" id="currentTime">--:--</div>
                    </div>
                </div>
            </div>

            <!-- Main Card -->
            <div class="main-card">
                <div class="card-header-custom">
                    <h4><i class="bi bi-building me-2"></i>Room Schedule & Status (<?= $current_day ?>)</h4>
                </div>

                <!-- Table -->
                <div class="table-responsive">
                    <table class="table table-custom">
                        <thead>
                            <tr>
                                <th class="sortable-header" onclick="sortTable(0)">
                                    <i class="bi bi-door-closed me-2"></i>Room
                                    <i class="bi bi-arrow-down-up sort-icon"></i>
                                </th>
                                <th class="sortable-header" onclick="sortTable(1)">
                                    <i class="bi bi-grid me-2"></i>Room Type
                                    <i class="bi bi-arrow-down-up sort-icon"></i>
                                </th>
                                <th>
                                    <i class="bi bi-people-fill me-2"></i>Section
                                </th>
                                <th>
                                    <i class="bi bi-clock me-2"></i>Duration
                                </th>
                                <th>
                                    <i class="bi bi-person-video3 me-2"></i>Instructor
                                </th>
                                <th class="sortable-header" onclick="sortTable(5)">
                                    <i class="bi bi-toggle-on me-2"></i>Status
                                    <i class="bi bi-arrow-down-up sort-icon"></i>
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($result && $result->num_rows > 0): ?>
                                <?php while($row = $result->fetch_assoc()): ?>
                                <tr>
                                    <td>
                                        <span class="room-code"><?= htmlspecialchars($row['room_code']); ?></span>
                                    </td>
                                    <td><?= htmlspecialchars($row['room_type_name'] ?? 'N/A'); ?></td>
                                    <td>
                                        <span class="text-muted"><?= htmlspecialchars($row['section_code'] ?? 'N/A'); ?></span>
                                    </td>
                                    <td>
                                        <?php 
                                        if ($row['time_start'] && $row['time_end']) {
                                            echo date("h:i A", strtotime($row['time_start'])) . " - " . date("h:i A", strtotime($row['time_end']));
                                        } else {
                                            echo "<span class='text-muted'>N/A</span>";
                                        }
                                        ?>
                                    </td>
                                    <td>
                                        <span class="text-muted"><?= htmlspecialchars($row['instructor'] ?? 'N/A'); ?></span>
                                    </td>
                                    <td>
                                        <?php
                                        $status = $row['computed_status'];
                                        if ($status == 'available') {
                                            echo "<span class='status-badge status-available'><i class='bi bi-circle-fill'></i> Available</span>";
                                        } elseif ($status == 'occupied') {
                                            echo "<span class='status-badge status-occupied'><i class='bi bi-circle-fill'></i> Occupied</span>";
                                        } else {
                                            echo "<span class='status-badge status-maintenance'><i class='bi bi-circle-fill'></i> Maintenance</span>";
                                        }
                                        ?>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6">
                                        <div class="empty-state">
                                            <i class="bi bi-inbox"></i>
                                            <h5>No Room Schedules Found</h5>
                                            <p>There are no schedules available for today (<?= $current_day ?>)</p>
                                        </div>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Simple table sorting
    function sortTable(n) {
        var table, rows, switching, i, x, y, shouldSwitch, dir, switchcount = 0;
        table = document.querySelector("table");
        switching = true;
        dir = "asc"; 
        while (switching) {
            switching = false;
            rows = table.rows;
            for (i = 1; i < (rows.length - 1); i++) {
                shouldSwitch = false;
                x = rows[i].getElementsByTagName("TD")[n];
                y = rows[i + 1].getElementsByTagName("TD")[n];
                if (dir == "asc") {
                    if (x.innerText.toLowerCase() > y.innerText.toLowerCase()) {
                        shouldSwitch = true;
                        break;
                    }
                } else if (dir == "desc") {
                    if (x.innerText.toLowerCase() < y.innerText.toLowerCase()) {
                        shouldSwitch = true;
                        break;
                    }
                }
            }
            if (shouldSwitch) {
                rows[i].parentNode.insertBefore(rows[i + 1], rows[i]);
                switching = true;
                switchcount ++;
            } else {
                if (switchcount == 0 && dir == "asc") {
                    dir = "desc";
                    switching = true;
                }
            }
        }
    }

    // Dynamic Date & Time
    function updateDateTime() {
        const now = new Date();
        const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
        document.getElementById("todayDate").innerText = now.toLocaleDateString("en-US", options);
        document.getElementById("currentTime").innerText = now.toLocaleTimeString("en-US", {
            hour: '2-digit', minute: '2-digit', second: '2-digit'
        });
    }
    updateDateTime();
    setInterval(updateDateTime, 1000);
</script>

</body>
</html>