<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}
include '../db_connect.php';

// ===================== QUERY COUNTS =====================

// Total Curriculum
$queryCurriculum = "SELECT COUNT(*) AS totalCurriculum FROM curriculum";
$resultCurriculum = $conn->query($queryCurriculum);
$totalCurriculum = $resultCurriculum->fetch_assoc()['totalCurriculum'];

// Total Subjects
$querySubjects = "SELECT COUNT(*) AS totalSubjects FROM subjects";
$resultSubjects = $conn->query($querySubjects);
$totalSubjects = $resultSubjects->fetch_assoc()['totalSubjects'];

// Active Curriculum
$queryActive = "SELECT COUNT(*) AS active FROM curriculum WHERE archived = 0";
$resultActive = $conn->query($queryActive);
$activeCurriculum = $resultActive->fetch_assoc()['active'];

// Total Programs
$queryPrograms = "SELECT COUNT(*) AS totalPrograms FROM program WHERE archived = 0";
$resultPrograms = $conn->query($queryPrograms);
$totalPrograms = $resultPrograms->fetch_assoc()['totalPrograms'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Curriculum Management Dashboard</title>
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

        .stat-card.curriculum .stat-icon {
            background: rgba(16, 185, 129, 0.1);
            color: var(--primary-green);
        }

        .stat-card.curriculum {
            border-left-color: var(--primary-green);
        }

        .stat-card.subjects .stat-icon {
            background: rgba(168, 85, 247, 0.1);
            color: #a855f7;
        }

        .stat-card.subjects {
            border-left-color: #a855f7;
        }

        .stat-card.active .stat-icon {
            background: rgba(34, 197, 94, 0.1);
            color: #22c55e;
        }

        .stat-card.active {
            border-left-color: #22c55e;
        }

        .stat-card.programs .stat-icon {
            background: rgba(59, 130, 246, 0.1);
            color: #3b82f6;
        }

        .stat-card.programs {
            border-left-color: #3b82f6;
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
                        <i class="bi bi-journal-bookmark me-2"></i>Curriculum Management Dashboard
                    </h2>
                    <p id="todayDate" class="mb-2 text-muted">Centralized hub for managing curriculum and subjects</p>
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
                <a href="curriculum.php" class="stat-card curriculum">
                    <div class="stat-card-content">
                        <div class="stat-icon">
                            <i class="bi bi-journal-bookmark-fill"></i>
                        </div>
                        <div class="stat-details">
                            <div class="stat-value"><?= $totalCurriculum ?></div>
                            <div class="stat-label">Total Curriculum</div>
                            <div class="stat-sublabel">All curriculum records</div>
                        </div>
                    </div>
                </a>

                <a href="subjects.php" class="stat-card subjects">
                    <div class="stat-card-content">
                        <div class="stat-icon">
                            <i class="bi bi-book-fill"></i>
                        </div>
                        <div class="stat-details">
                            <div class="stat-value"><?= $totalSubjects ?></div>
                            <div class="stat-label">Total Subjects</div>
                            <div class="stat-sublabel">Available courses</div>
                        </div>
                    </div>
                </a>

                <a href="curriculum.php?filter=active" class="stat-card active">
                    <div class="stat-card-content">
                        <div class="stat-icon">
                            <i class="bi bi-check-circle-fill"></i>
                        </div>
                        <div class="stat-details">
                            <div class="stat-value"><?= $activeCurriculum ?></div>
                            <div class="stat-label">Active Curriculum</div>
                            <div class="stat-sublabel">Currently in use</div>
                        </div>
                    </div>
                </a>

               <!-- <a href="programs.php" class="stat-card programs">
                    <div class="stat-card-content">
                        <div class="stat-icon">
                            <i class="bi bi-mortarboard-fill"></i>
                        </div>
                        <div class="stat-details">
                            <div class="stat-value"><?= $totalPrograms ?></div>
                            <div class="stat-label">Programs</div>
                            <div class="stat-sublabel">Academic programs</div>
                        </div>
                    </div>
                </a> -->
            </div> 

            <!-- Quick Access Cards -->
            <div class="quick-access-container">
                <a href="curriculum.php" class="access-card">
                    <div class="access-card-header">
                        <div class="access-icon">
                            <i class="bi bi-journal-bookmark"></i>
                        </div>
                        <div>
                            <h3>Manage Curriculum</h3>
                        </div>
                  </div>
                      <p>Create, edit, and organize curriculum structures. </p>
                    <div class="access-arrow">
                        <i class="bi bi-arrow-right-circle-fill"></i>
                    </div> 
                </a>

                <a href="subjects.php" class="access-card">
                    <div class="access-card-header">
                        <div class="access-icon">
                            <i class="bi bi-book"></i>
                        </div>
                        <div>
                            <h3>Manage Subjects</h3>
                        </div>
                    </div>
                    <p>Add and configure subjects.</p>
                    <div class="access-arrow">
                        <i class="bi bi-arrow-right-circle-fill"></i>
                    </div>
                </a>
<!--
                <a href="programs.php" class="access-card">
                    <div class="access-card-header">
                        <div class="access-icon">
                            <i class="bi bi-mortarboard"></i>
                        </div>
                        <div>
                            <h3>Academic Programs</h3>
                        </div>
                    </div>
                    <p>View and manage degree programs, specializations, and academic tracks. Configure program requirements and course sequences.</p>
                    <div class="access-arrow">
                        <i class="bi bi-arrow-right-circle-fill"></i>
                    </div>
                </a> -->
            </div>

            <!-- Information Section -->
            <div class="info-section">
                <h4><i class="bi bi-info-circle-fill"></i> Curriculum Management Features</h4>
                <ul class="info-list">
                    <li>
                        <i class="bi bi-check-circle"></i>
                        <span><strong>Comprehensive Curriculum Planning:</strong> Design complete academic pathways with prerequisites and course flows</span>
                    </li>
                    <li>
                        <i class="bi bi-check-circle"></i>
                        <span><strong>Subject Organization:</strong> Categorize and manage subjects by department, year level, and semester</span>
                    </li>
                
                    <li>
                        <i class="bi bi-check-circle"></i>
                        <span><strong>Easy Navigation:</strong> Quick access to all curriculum and subject management functions</span>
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