<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}
include '../db_connect.php';

// ===================== QUERY COUNTS =====================

// Total Rooms
$queryRooms = "SELECT COUNT(*) AS totalRooms FROM rooms";
$resultRooms = $conn->query($queryRooms);
$totalRooms = $resultRooms->fetch_assoc()['totalRooms'];

// Total Room Types
$queryTypes = "SELECT COUNT(*) AS totalTypes FROM roomtype";
$resultTypes = $conn->query($queryTypes);
$totalRoomTypes = $resultTypes->fetch_assoc()['totalTypes'];

// Available Rooms
$queryAvailable = "SELECT COUNT(*) AS available FROM rooms WHERE status = 1";
$resultAvailable = $conn->query($queryAvailable);
$availableRooms = $resultAvailable->fetch_assoc()['available'];

// Occupied Rooms
$queryOccupied = "SELECT COUNT(*) AS occupied FROM rooms WHERE status = 2";
$resultOccupied = $conn->query($queryOccupied);
$occupiedRooms = $resultOccupied->fetch_assoc()['occupied'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Room Management Dashboard</title>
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
            flex-wrap: wrap;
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

        .stat-card.rooms .stat-icon {
            background: rgba(16, 185, 129, 0.1);
            color: var(--primary-green);
        }

        .stat-card.rooms {
            border-left-color: var(--primary-green);
        }

        .stat-card.types .stat-icon {
            background: rgba(59, 130, 246, 0.1);
            color: #3b82f6;
        }

        .stat-card.types {
            border-left-color: #3b82f6;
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

        /* ======================== QUICK ACCESS CARDS ======================== */
        .quick-access-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .access-card {
            background: white;
            border-radius: 1rem;
            padding: 2rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            border-top: 4px solid var(--primary-green);
            transition: all 0.3s;
            text-decoration: none;
            color: inherit;
            display: block;
        }

        .access-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 20px rgba(16, 185, 129, 0.2);
        }

        .access-card-header {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1rem;
        }

        .access-icon {
            width: 60px;
            height: 60px;
            border-radius: 1rem;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            background: linear-gradient(135deg, var(--primary-green), var(--dark-green));
            color: white;
        }

        .access-card h3 {
            font-size: 1.25rem;
            font-weight: 600;
            margin: 0;
            color: var(--dark-color);
        }

        .access-card p {
            color: #6b7280;
            font-size: 0.875rem;
            margin: 0;
            line-height: 1.5;
        }

        .access-arrow {
            margin-top: 1rem;
            color: var(--primary-green);
            font-size: 1.5rem;
            display: flex;
            align-items: center;
            justify-content: flex-end;
        }

        /* ======================== INFO SECTION ======================== */
        .info-section {
            background: white;
            border-radius: 1rem;
            padding: 2rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            margin-bottom: 2rem;
        }

        .info-section h4 {
            color: var(--dark-color);
            font-weight: 600;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .info-section h4 i {
            color: var(--primary-green);
        }

        .info-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .info-list li {
            padding: 0.75rem 0;
            border-bottom: 1px solid var(--border-color);
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .info-list li:last-child {
            border-bottom: none;
        }

        .info-list li i {
            color: var(--primary-green);
            font-size: 1.25rem;
        }
    </style>
</head>
<body>

<?php include '../menu-header-sidebar/header.php'; ?> 

<div class="d-flex">
    <?php include '../menu-header-sidebar/adminsidebar1.php'; ?> 

    <div class="flex-grow-1">
        
        <!-- HEADER CONTAINER -->
        <div id="formContainer" class="p-1 border bg-white rounded mb-4">
            <div class="date-container d-flex justify-content-between align-items-center p-3 shadow-sm rounded">
                <!-- Left Side -->
                <div class="date-left">
                    <h2 class="h5 d-flex align-items-center mb-1">
                        <i class="bi bi-building me-2"></i>Room Management Dashboard
                    </h2>
                    <p id="todayDate" class="mb-2 text-muted">Centralized hub for managing rooms, types, and availability</p>
                </div>
                <!-- Right Side -->
                <div class="date-right text-end">
                    <span class="badge bg-success px-3 py-2">
                        <i class="bi bi-check-circle me-1"></i> System Active
                    </span>
                </div>             
            </div>
        </div>

        <div class="container-fluid px-4">
            
            <!-- Stats Cards -->
            <div class="stats-container">
                <a href="rooms.php" class="stat-card rooms">
                    <div class="stat-card-content">
                        <div class="stat-icon">
                            <i class="bi bi-door-open-fill"></i>
                        </div>
                        <div class="stat-details">
                            <div class="stat-value"><?= $totalRooms ?></div>
                            <div class="stat-label">Total Rooms</div>
                            <div class="stat-sublabel">All registered rooms</div>
                        </div>
                    </div>
                </a>

                <a href="roomtypes.php" class="stat-card types">
                    <div class="stat-card-content">
                        <div class="stat-icon">
                            <i class="bi bi-grid-fill"></i>
                        </div>
                        <div class="stat-details">
                            <div class="stat-value"><?= $totalRoomTypes ?></div>
                            <div class="stat-label">Room Types</div>
                            <div class="stat-sublabel">Different categories</div>
                        </div>
                    </div>
                </a>

                <a href="rooms.php?filter=available" class="stat-card available">
                    <div class="stat-card-content">
                        <div class="stat-icon">
                            <i class="bi bi-check-circle-fill"></i>
                        </div>
                        <div class="stat-details">
                            <div class="stat-value"><?= $availableRooms ?></div>
                            <div class="stat-label">Available</div>
                            <div class="stat-sublabel">Ready for use</div>
                        </div>
                    </div>
                </a>

                <a href="rooms.php?filter=occupied" class="stat-card occupied">
                    <div class="stat-card-content">
                        <div class="stat-icon">
                            <i class="bi bi-x-circle-fill"></i>
                        </div>
                        <div class="stat-details">
                            <div class="stat-value"><?= $occupiedRooms ?></div>
                            <div class="stat-label">Occupied</div>
                            <div class="stat-sublabel">Currently in use</div>
                        </div>
                    </div>
                </a>
            </div>

            <!-- Quick Access Cards -->
            <div class="quick-access-container">
                <a href="rooms.php" class="access-card">
                    <div class="access-card-header">
                        <div class="access-icon">
                            <i class="bi bi-door-open"></i>
                        </div>
                        <div>
                            <h3>Manage Rooms</h3>
                        </div>
                    </div>
                    <p>Add, edit, or archive rooms. View room details, capacity, and current status. Manage room availability and assignments.</p>
                    <div class="access-arrow">
                        <i class="bi bi-arrow-right-circle-fill"></i>
                    </div>
                </a>

                <a href="roomtypes.php" class="access-card">
                    <div class="access-card-header">
                        <div class="access-icon">
                            <i class="bi bi-grid-3x3-gap"></i>
                        </div>
                        <div>
                            <h3>Room Types</h3>
                        </div>
                    </div>
                    <p>Configure room type categories such as Lecture Hall, Laboratory, Conference Room, and more. Define characteristics for each type.</p>
                    <div class="access-arrow">
                        <i class="bi bi-arrow-right-circle-fill"></i>
                    </div>
                </a>
            </div>

            <!-- Information Section -->
            <div class="info-section">
                <h4><i class="bi bi-info-circle-fill"></i> Room Management Features</h4>
                <ul class="info-list">
                    <li>
                        <i class="bi bi-check-circle"></i>
                        <span><strong>Real-time Status Tracking:</strong> Monitor room availability and occupancy in real-time</span>
                    </li>
                    <li>
                        <i class="bi bi-check-circle"></i>
                        <span><strong>Flexible Room Types:</strong> Categorize rooms by purpose (Lecture, Lab, Office, etc.)</span>
                    </li>
                    <li>
                        <i class="bi bi-check-circle"></i>
                        <span><strong>Easy Navigation:</strong> Quick access to all room management functions</span>
                    </li>
                </ul>
            </div>

        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Update date display
    function updateDate() {
        const now = new Date();
        const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
        const dateElement = document.getElementById("todayDate");
        if (dateElement) {
            const baseText = dateElement.textContent.split(' - ')[0];
            document.getElementById("todayDate").textContent = baseText;
        }
    }
    updateDate();
</script>

</body>
</html>