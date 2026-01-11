<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}
include '../db_connect.php';

// ===================== HANDLE ACTIONS =====================

// RESTORE ACTIONS
if (isset($_GET['restore'])) {
    $type = $_GET['restore'];
    $id = intval($_GET['id']);
    
    switch($type) {
       case 'program':
    // Start transaction for atomicity
    $conn->begin_transaction();
    try {
        // Restore the program
        $conn->query("UPDATE program SET archived = 0 WHERE program_id = $id");
        
        // Restore all sections under this program
        $conn->query("UPDATE section SET status = 'Active' WHERE program_id = $id AND status = 'Inactive'");
        
        $conn->commit();
        $_SESSION['message'] = "Program and all its sections restored successfully!";
    } catch (Exception $e) {
        $conn->rollback();
        $_SESSION['message'] = "Error restoring program: " . $e->getMessage();
    }
    break;
        case 'section':
            $conn->query("UPDATE section SET status = 'Active' WHERE section_id = $id");
            $_SESSION['message'] = "Section restored successfully!";
            break;
        case 'room':
            $conn->query("UPDATE rooms SET status = 'available' WHERE room_id = $id");
            $_SESSION['message'] = "Room restored successfully!";
            break;
        case 'roomtype':
            $conn->query("UPDATE roomtype SET visibility = 'Active' WHERE room_type_id = $id");
            $_SESSION['message'] = "Room Type restored successfully!";
            break;
        case 'user':
            $conn->query("UPDATE users SET archived = 0 WHERE user_id = $id");
            $_SESSION['message'] = "User restored successfully!";
            break;
        case 'subject':
            $conn->query("UPDATE subjects SET archived = 0 WHERE subject_id = $id");
            $_SESSION['message'] = "Subject restored successfully!";
            break;
        case 'specialization':
            $conn->query("UPDATE specialization SET archived = 0 WHERE specialization_id = $id");
            $_SESSION['message'] = "Specialization restored successfully!";
            break;
        case 'curriculum':
            $conn->query("UPDATE curriculum SET archived = 0 WHERE curriculum_id = $id");
            $_SESSION['message'] = "Curriculum restored successfully!";
            break;
    }
    header("Location: archived.php");
    exit();
}

// DELETE PERMANENTLY ACTIONS
if (isset($_GET['delete'])) {
    $type = $_GET['delete'];
    $id = intval($_GET['id']);
    
    switch($type) {
        case 'program':
            $conn->query("DELETE FROM program WHERE program_id = $id");
            $_SESSION['message'] = "Program deleted permanently!";
            break;
        case 'section':
            $conn->query("DELETE FROM section WHERE section_id = $id");
            $_SESSION['message'] = "Section deleted permanently!";
            break;
        case 'room':
            $conn->query("DELETE FROM rooms WHERE room_id = $id");
            $_SESSION['message'] = "Room deleted permanently!";
            break;
        case 'roomtype':
            $conn->query("DELETE FROM roomtype WHERE room_type_id = $id");
            $_SESSION['message'] = "Room Type deleted permanently!";
            break;
        case 'user':
            $conn->query("DELETE FROM users WHERE user_id = $id");
            $_SESSION['message'] = "User deleted permanently!";
            break;
        case 'subject':
            $conn->query("DELETE FROM subjects WHERE subject_id = $id");
            $_SESSION['message'] = "Subject deleted permanently!";
            break;
        case 'specialization':
            $conn->query("DELETE FROM specialization WHERE specialization_id = $id");
            $_SESSION['message'] = "Specialization deleted permanently!";
            break;
        case 'curriculum':
            $conn->query("DELETE FROM curriculum WHERE curriculum_id = $id");
            $_SESSION['message'] = "Curriculum deleted permanently!";
            break;
    }
    header("Location: archived.php");
    exit();
}

// RESTORE ALL ACTIONS
if (isset($_GET['restore_all'])) {
    $type = $_GET['restore_all'];
    
    switch($type) {
        
        case 'section':
            $conn->query("UPDATE section SET status = 'Active' WHERE status = 'Inactive'");
            $_SESSION['message'] = "All sections restored successfully!";
            break;
        case 'room':
            $conn->query("UPDATE rooms SET status = 'available' WHERE status = 'maintenance'");
            $_SESSION['message'] = "All rooms restored successfully!";
            break;
        case 'roomtype':
            $conn->query("UPDATE roomtype SET visibility = 'Active' WHERE visibility = 'Inactive'");
            $_SESSION['message'] = "All room types restored successfully!";
            break;
        case 'user':
            $conn->query("UPDATE users SET archived = 0 WHERE archived = 1");
            $_SESSION['message'] = "All users restored successfully!";
            break;
        case 'subject':
            $conn->query("UPDATE subjects SET archived = 0 WHERE archived = 1");
            $_SESSION['message'] = "All subjects restored successfully!";
            break;
        case 'specialization':
            $conn->query("UPDATE specialization SET archived = 0 WHERE archived = 1");
            $_SESSION['message'] = "All specializations restored successfully!";
            break;
        case 'curriculum':
            $conn->query("UPDATE curriculum SET archived = 0 WHERE archived = 1");
            $_SESSION['message'] = "All curriculums restored successfully!";
            break;
    }
    header("Location: archived.php");
    exit();
}

// DELETE ALL PERMANENTLY ACTIONS
if (isset($_GET['delete_all'])) {
    $type = $_GET['delete_all'];
    
    switch($type) {
        case 'program':
            $conn->query("DELETE FROM program WHERE archived = 1");
            $_SESSION['message'] = "All programs deleted permanently!";
            break;
        case 'section':
            $conn->query("DELETE FROM section WHERE status = 'Inactive'");
            $_SESSION['message'] = "All sections deleted permanently!";
            break;
        case 'room':
            $conn->query("DELETE FROM rooms WHERE status = 'maintenance'");
            $_SESSION['message'] = "All rooms deleted permanently!";
            break;
        case 'roomtype':
            $conn->query("DELETE FROM roomtype WHERE visibility = 'Inactive'");
            $_SESSION['message'] = "All room types deleted permanently!";
            break;
        case 'user':
            $conn->query("DELETE FROM users WHERE archived = 1");
            $_SESSION['message'] = "All users deleted permanently!";
            break;
        case 'subject':
            $conn->query("DELETE FROM subjects WHERE archived = 1");
            $_SESSION['message'] = "All subjects deleted permanently!";
            break;
        case 'specialization':
            $conn->query("DELETE FROM specialization WHERE archived = 1");
            $_SESSION['message'] = "All specializations deleted permanently!";
            break;
        case 'curriculum':
            $conn->query("DELETE FROM curriculum WHERE archived = 1");
            $_SESSION['message'] = "All curriculums deleted permanently!";
            break;
    }
    header("Location: archived.php");
    exit();
}

// ===================== FETCH ARCHIVED DATA =====================

// Archived Programs
$archivedPrograms = [];
$result = $conn->query("SELECT * FROM program WHERE archived = 1 ORDER BY program_name");
while($row = $result->fetch_assoc()) { $archivedPrograms[] = $row; }

// Archived Sections
$archivedSections = [];
$result = $conn->query("SELECT s.*, p.program_name, p.program_code 
                        FROM section s 
                        LEFT JOIN program p ON s.program_id = p.program_id 
                        WHERE s.status = 'Inactive' 
                        ORDER BY s.section_code");
while($row = $result->fetch_assoc()) { $archivedSections[] = $row; }

// Archived Rooms (maintenance status)
$archivedRooms = [];
$result = $conn->query("SELECT r.*, rt.room_type_name 
                        FROM rooms r 
                        LEFT JOIN roomtype rt ON r.room_type_id = rt.room_type_id 
                        WHERE r.status = 'maintenance' 
                        ORDER BY r.room_code");
while($row = $result->fetch_assoc()) { $archivedRooms[] = $row; }

// Archived Room Types
$archivedRoomTypes = [];
$result = $conn->query("SELECT * FROM roomtype WHERE visibility = 'Inactive' ORDER BY room_type_name");
while($row = $result->fetch_assoc()) { $archivedRoomTypes[] = $row; }

// Archived Users (all roles)
$archivedUsers = [];
$result = $conn->query("SELECT u.*, r.role_name 
                        FROM users u 
                        LEFT JOIN roles r ON u.role_id = r.role_id 
                        WHERE u.archived = 1 
                        ORDER BY u.name");
while($row = $result->fetch_assoc()) { $archivedUsers[] = $row; }

// Archived Subjects
$archivedSubjects = [];
$result = $conn->query("SELECT s.*, c.curriculum_name 
                        FROM subjects s 
                        LEFT JOIN curriculum c ON s.curriculum_id = c.curriculum_id 
                        WHERE s.archived = 1 
                        ORDER BY s.subject_code");
while($row = $result->fetch_assoc()) { $archivedSubjects[] = $row; }

// Archived Specializations
$archivedSpecializations = [];
$result = $conn->query("SELECT sp.*, p.program_name 
                        FROM specialization sp 
                        LEFT JOIN program p ON sp.program_id = p.program_id 
                        WHERE sp.archived = 1 
                        ORDER BY sp.specialization_name");
while($row = $result->fetch_assoc()) { $archivedSpecializations[] = $row; }

// Archived Curriculum
$archivedCurriculum = [];
$result = $conn->query("SELECT c.*, p.program_name 
                        FROM curriculum c 
                        LEFT JOIN program p ON c.program_id = p.program_id 
                        WHERE c.archived = 1 
                        ORDER BY c.curriculum_name");
while($row = $result->fetch_assoc()) { $archivedCurriculum[] = $row; }

// Calculate counts
$counts = [
    'programs' => count($archivedPrograms),
    'sections' => count($archivedSections),
    'rooms' => count($archivedRooms),
    'roomtypes' => count($archivedRoomTypes),
    'users' => count($archivedUsers),
    'subjects' => count($archivedSubjects),
    'specializations' => count($archivedSpecializations),
    'curriculum' => count($archivedCurriculum)
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Archived Items Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root {
            --primary-green: #09573dff;
            --dark-green: #059669;
            --light-bg: #f9fafb;
            --danger-color: #ef4444;
            --warning-color: #f59e0b;
        }

        body {
            background-color: var(--light-bg);
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
        }

        /* Header Design */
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

        /* Tabs Styling */
        .nav-tabs {
            border-bottom: 2px solid var(--primary-green);
            margin-bottom: 2rem;
        }

        .nav-tabs .nav-link {
            color: #6b7280;
            border: none;
            padding: 0.75rem 1.5rem;
            font-weight: 500;
            position: relative;
        }

        .nav-tabs .nav-link:hover {
            color: var(--primary-green);
            border: none;
        }

        .nav-tabs .nav-link.active {
            color: var(--primary-green);
            background: transparent;
            border: none;
            font-weight: 600;
        }

        .nav-tabs .nav-link.active::after {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 0;
            right: 0;
            height: 3px;
            background: var(--primary-green);
        }

        .badge-count {
            background: var(--danger-color);
            color: white;
            border-radius: 9999px;
            padding: 0.125rem 0.5rem;
            font-size: 0.75rem;
            margin-left: 0.5rem;
        }

        /* Action Buttons */
        .action-buttons-top {
            display: flex;
            gap: 1rem;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
        }

        .btn-restore-all {
            background: var(--primary-green);
            color: white;
            border: none;
            padding: 0.625rem 1.25rem;
            border-radius: 0.5rem;
            font-weight: 500;
            transition: all 0.3s;
        }

        .btn-restore-all:hover {
            background: var(--dark-green);
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
        }

        .btn-delete-all {
            background: var(--danger-color);
            color: white;
            border: none;
            padding: 0.625rem 1.25rem;
            border-radius: 0.5rem;
            font-weight: 500;
            transition: all 0.3s;
        }

        .btn-delete-all:hover {
            background: #dc2626;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
        }

        /* Table Styling */
        .table-custom {
            background: white;
            border-radius: 0.75rem;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        }

        .table-custom thead {
            background: linear-gradient(135deg, #f9fafb 0%, #f3f4f6 100%);
        }

        .table-custom thead th {
            font-weight: 600;
            color: var(--dark-green);
            text-transform: uppercase;
            font-size: 0.75rem;
            letter-spacing: 0.05em;
            padding: 1rem;
            border: none;
        }

        .table-custom tbody tr {
            border-bottom: 1px solid #e5e7eb;
            transition: background-color 0.2s;
        }

        .table-custom tbody tr:hover {
            background-color: #fef2f2;
        }

        .table-custom tbody td {
            padding: 1rem;
            vertical-align: middle;
        }

        .btn-action {
            padding: 0.375rem 0.75rem;
            border-radius: 0.375rem;
            border: none;
            cursor: pointer;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 0.375rem;
            font-size: 0.875rem;
            font-weight: 500;
            text-decoration: none;
        }

        .btn-restore {
            background: rgba(16, 185, 129, 0.1);
            color: var(--dark-green);
        }

        .btn-restore:hover {
            background: rgba(16, 185, 129, 0.2);
            color: var(--dark-green);
            transform: translateY(-1px);
        }

        .btn-delete-perm {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger-color);
        }

        .btn-delete-perm:hover {
            background: rgba(239, 68, 68, 0.2);
            color: var(--danger-color);
            transform: translateY(-1px);
        }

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
            color: #1f2937;
            margin-bottom: 0.5rem;
        }

        .empty-state p {
            color: #6b7280;
        }

        .alert-custom {
            border-radius: 0.75rem;
            border: none;
            padding: 1rem 1.25rem;
            margin-bottom: 1.5rem;
        }
    </style>
</head>
<body>

    <?php include '../menu-header-sidebar/header.php'; ?>

    <div class="d-flex">
        <?php include '../menu-header-sidebar/adminsidebar1.php'; ?>

        <div class="flex-grow-1 p-4">
            
            <!-- Header -->
            <div class="p-1 border bg-white rounded mb-4">
                <div class="date-container d-flex justify-content-between align-items-center p-3 shadow-sm rounded">
                    <div class="date-left">
                        <h2 class="h5 d-flex align-items-center mb-1">
                            <i class="bi bi-archive me-2"></i>Archived Items Management
                        </h2>
                        <p class="mb-0 text-muted">Restore or permanently delete archived items</p>
                    </div>
                    <div class="date-right text-end">
                        <span class="badge bg-danger px-3 py-2">
                            <i class="bi bi-exclamation-triangle me-1"></i> 
                            <?= array_sum($counts) ?> Archived Items
                        </span>
                    </div>
                </div>
            </div>

            <div class="container-fluid px-4">
                
                <!-- Alert Message -->
                <?php if (isset($_SESSION['message'])): ?>
                    <div class="alert alert-success alert-custom alert-dismissible fade show" role="alert">
                        <i class="bi bi-check-circle me-2"></i>
                        <?= $_SESSION['message'] ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php unset($_SESSION['message']); ?>
                <?php endif; ?>

                <!-- Tabs -->
                <ul class="nav nav-tabs" role="tablist">
                    <li class="nav-item">
                        <a class="nav-link active" data-bs-toggle="tab" href="#programs">
                            <i class="bi bi-mortarboard me-2"></i>Programs
                            <?php if($counts['programs'] > 0): ?>
                                <span class="badge-count"><?= $counts['programs'] ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" data-bs-toggle="tab" href="#sections">
                            <i class="bi bi-people me-2"></i>Sections
                            <?php if($counts['sections'] > 0): ?>
                                <span class="badge-count"><?= $counts['sections'] ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" data-bs-toggle="tab" href="#rooms">
                            <i class="bi bi-door-closed me-2"></i>Rooms
                            <?php if($counts['rooms'] > 0): ?>
                                <span class="badge-count"><?= $counts['rooms'] ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" data-bs-toggle="tab" href="#roomtypes">
                            <i class="bi bi-building me-2"></i>Room Types
                            <?php if($counts['roomtypes'] > 0): ?>
                                <span class="badge-count"><?= $counts['roomtypes'] ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" data-bs-toggle="tab" href="#users">
                            <i class="bi bi-person me-2"></i>Users
                            <?php if($counts['users'] > 0): ?>
                                <span class="badge-count"><?= $counts['users'] ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" data-bs-toggle="tab" href="#subjects">
                            <i class="bi bi-book me-2"></i>Subjects
                            <?php if($counts['subjects'] > 0): ?>
                                <span class="badge-count"><?= $counts['subjects'] ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" data-bs-toggle="tab" href="#specializations">
                            <i class="bi bi-star me-2"></i>Specializations
                            <?php if($counts['specializations'] > 0): ?>
                                <span class="badge-count"><?= $counts['specializations'] ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" data-bs-toggle="tab" href="#curriculum">
                            <i class="bi bi-journal-bookmark me-2"></i>Curriculum
                            <?php if($counts['curriculum'] > 0): ?>
                                <span class="badge-count"><?= $counts['curriculum'] ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                </ul>

                <!-- Tab Content -->
                <div class="tab-content">
                    
                    <!-- PROGRAMS TAB -->
                    <div class="tab-pane fade show active" id="programs">
                        <?php if(count($archivedPrograms) > 0): ?>
                            <div class="action-buttons-top">
                                <a href="?delete_all=program" class="btn-delete-all" onclick="return confirm('⚠️ WARNING: Permanently delete all archived programs? This cannot be undone!')">
                                    <i class="bi bi-trash me-2"></i>Delete All Permanently
                                </a>
                            </div>
                            <div class="table-custom">
                                <table class="table table-hover mb-0">
                                    <thead>
                                        <tr>
                                            <th>Program Code</th>
                                            <th>Program Name</th>
                                            <th>Program Head</th>
                                            <th>Duration</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach($archivedPrograms as $program): ?>
                                        <tr>
                                            <td><strong><?= htmlspecialchars($program['program_code']) ?></strong></td>
                                            <td><?= htmlspecialchars($program['program_name']) ?></td>
                                            <td><?= htmlspecialchars($program['program_head'] ?? 'N/A') ?></td>
                                            <td><?= $program['duration'] ?> years</td>
                                            <td>
                                                <a href="?restore=program&id=<?= $program['program_id'] ?>" 
                                                   class="btn-action btn-restore"
                                                   onclick="return confirm('Restore this program?')">
                                                    <i class="bi bi-arrow-counterclockwise"></i> Restore
                                                </a>
                                                <a href="?delete=program&id=<?= $program['program_id'] ?>" 
                                                   class="btn-action btn-delete-perm"
                                                   onclick="return confirm('⚠️ Permanently delete this program? This cannot be undone!')">
                                                    <i class="bi bi-trash"></i> Delete
                                                </a>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="empty-state">
                                <i class="bi bi-inbox"></i>
                                <h5>No Archived Programs</h5>
                                <p>All programs are active</p>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- SECTIONS TAB -->
                    <div class="tab-pane fade" id="sections">
                        <?php if(count($archivedSections) > 0): ?>
                            <div class="action-buttons-top">
                                <a href="?restore_all=section" class="btn-restore-all" onclick="return confirm('Restore all archived sections?')">
                                    <i class="bi bi-arrow-counterclockwise me-2"></i>Restore All
                                </a>
                                <a href="?delete_all=section" class="btn-delete-all" onclick="return confirm('⚠️ WARNING: Permanently delete all archived sections? This cannot be undone!')">
                                    <i class="bi bi-trash me-2"></i>Delete All Permanently
                                </a>
                            </div>
                            <div class="table-custom">
                                <table class="table table-hover mb-0">
                                    <thead>
                                        <tr>
                                            <th>Section Code</th>
                                            <th>Program</th>
                                            <th>Year Level</th>
                                            <th>Section Name</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach($archivedSections as $section): ?>
                                        <tr>
                                            <td><strong><?= htmlspecialchars($section['section_code']) ?></strong></td>
                                            <td><?= htmlspecialchars($section['program_code'] ?? 'N/A') ?></td>
                                            <td><?= $section['year_level'] ?></td>
                                            <td><?= htmlspecialchars($section['section_name']) ?></td>
                                            <td>
                                                <a href="?restore=section&id=<?= $section['section_id'] ?>" 
                                                   class="btn-action btn-restore"
                                                   onclick="return confirm('Restore this section?')">
                                                    <i class="bi bi-arrow-counterclockwise"></i> Restore
                                                </a>
                                                <a href="?delete=section&id=<?= $section['section_id'] ?>" 
                                                   class="btn-action btn-delete-perm"
                                                   onclick="return confirm('⚠️ Permanently delete this section? This cannot be undone!')">
                                                    <i class="bi bi-trash"></i> Delete
                                                </a>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="empty-state">
                                <i class="bi bi-inbox"></i>
                                <h5>No Archived Sections</h5>
                                <p>All sections are active</p>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- ROOMS TAB -->
                    <div class="tab-pane fade" id="rooms">
                        <?php if(count($archivedRooms) > 0): ?>
                            <div class="action-buttons-top">
                                <a href="?restore_all=room" class="btn-restore-all" onclick="return confirm('Restore all archived rooms?')">
                                    <i class="bi bi-arrow-counterclockwise me-2"></i>Restore All
                                </a>
                                <a href="?delete_all=room" class="btn-delete-all" onclick="return confirm('⚠️ WARNING: Permanently delete all archived rooms? This cannot be undone!')">
                                    <i class="bi bi-trash me-2"></i>Delete All Permanently
                                </a>
                            </div>
                            <div class="table-custom">
                                <table class="table table-hover mb-0">
                                    <thead>
                                        <tr>
                                            <th>Room Code</th>
                                            <th>Room Type</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach($archivedRooms as $room): ?>
                                        <tr>
                                            <td><strong><?= htmlspecialchars($room['room_code']) ?></strong></td>
                                            <td><?= htmlspecialchars($room['room_type_name'] ?? 'N/A') ?></td>
                                            <td><span class="badge bg-warning">Maintenance</span></td>
                                            <td>
                                                <a href="?restore=room&id=<?= $room['room_id'] ?>" 
                                                   class="btn-action btn-restore"
                                                   onclick="return confirm('Restore this room?')">
                                                    <i class="bi bi-arrow-counterclockwise"></i> Restore
                                                </a>
                                                <a href="?delete=room&id=<?= $room['room_id'] ?>" 
                                                   class="btn-action btn-delete-perm"
                                                   onclick="return confirm('⚠️ Permanently delete this room? This cannot be undone!')">
                                                    <i class="bi bi-trash"></i> Delete
                                                </a>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="empty-state">
                                <i class="bi bi-inbox"></i>
                                <h5>No Archived Rooms</h5>
                                <p>All rooms are active or occupied</p>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- ROOM TYPES TAB -->
                    <div class="tab-pane fade" id="roomtypes">
                        <?php if(count($archivedRoomTypes) > 0): ?>
                            <div class="action-buttons-top">
                                <a href="?restore_all=roomtype" class="btn-restore-all" onclick="return confirm('Restore all archived room types?')">
                                    <i class="bi bi-arrow-counterclockwise me-2"></i>Restore All
                                </a>
                                <a href="?delete_all=roomtype" class="btn-delete-all" onclick="return confirm('⚠️ WARNING: Permanently delete all archived room types? This cannot be undone!')">
                                    <i class="bi bi-trash me-2"></i>Delete All Permanently
                                </a>
                            </div>
                            <div class="table-custom">
                                <table class="table table-hover mb-0">
                                    <thead>
                                        <tr>
                                            <th>Room Type Name</th>
                                            <th>Description</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach($archivedRoomTypes as $roomtype): ?>
                                        <tr>
                                            <td><strong><?= htmlspecialchars($roomtype['room_type_name']) ?></strong></td>
                                            <td><?= htmlspecialchars($roomtype['description'] ?? 'N/A') ?></td>
                                            <td><span class="badge bg-secondary">Inactive</span></td>
                                            <td>
                                                <a href="?restore=roomtype&id=<?= $roomtype['room_type_id'] ?>" 
                                                   class="btn-action btn-restore"
                                                   onclick="return confirm('Restore this room type?')">
                                                    <i class="bi bi-arrow-counterclockwise"></i> Restore
                                                </a>
                                                <a href="?delete=roomtype&id=<?= $roomtype['room_type_id'] ?>" 
                                                   class="btn-action btn-delete-perm"
                                                   onclick="return confirm('⚠️ Permanently delete this room type? This cannot be undone!')">
                                                    <i class="bi bi-trash"></i> Delete
                                                </a>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="empty-state">
                                <i class="bi bi-inbox"></i>
                                <h5>No Archived Room Types</h5>
                                <p>All room types are active</p>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- USERS TAB -->
                    <div class="tab-pane fade" id="users">
                        <?php if(count($archivedUsers) > 0): ?>
                            <div class="action-buttons-top">
                                <a href="?restore_all=user" class="btn-restore-all" onclick="return confirm('Restore all archived users?')">
                                    <i class="bi bi-arrow-counterclockwise me-2"></i>Restore All
                                </a>
                                <a href="?delete_all=user" class="btn-delete-all" onclick="return confirm('⚠️ WARNING: Permanently delete all archived users? This cannot be undone!')">
                                    <i class="bi bi-trash me-2"></i>Delete All Permanently
                                </a>
                            </div>
                            <div class="table-custom">
                                <table class="table table-hover mb-0">
                                    <thead>
                                        <tr>
                                            <th>ID Number</th>
                                            <th>Name</th>
                                            <th>Email</th>
                                            <th>Role</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach($archivedUsers as $user): ?>
                                        <tr>
                                            <td><strong><?= htmlspecialchars($user['id_number']) ?></strong></td>
                                            <td><?= htmlspecialchars($user['name']) ?></td>
                                            <td><?= htmlspecialchars($user['email']) ?></td>
                                            <td>
                                                <?php
                                                $badgeClass = 'bg-secondary';
                                                if($user['role_name'] == 'Admin') $badgeClass = 'bg-danger';
                                                if($user['role_name'] == 'Instructor') $badgeClass = 'bg-primary';
                                                if($user['role_name'] == 'Student') $badgeClass = 'bg-success';
                                                ?>
                                                <span class="badge <?= $badgeClass ?>"><?= $user['role_name'] ?></span>
                                            </td>
                                            <td>
                                                <a href="?restore=user&id=<?= $user['user_id'] ?>" 
                                                   class="btn-action btn-restore"
                                                   onclick="return confirm('Restore this user?')">
                                                    <i class="bi bi-arrow-counterclockwise"></i> Restore
                                                </a>
                                                <a href="?delete=user&id=<?= $user['user_id'] ?>" 
                                                   class="btn-action btn-delete-perm"
                                                   onclick="return confirm('⚠️ Permanently delete this user? This cannot be undone!')">
                                                    <i class="bi bi-trash"></i> Delete
                                                </a>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="empty-state">
                                <i class="bi bi-inbox"></i>
                                <h5>No Archived Users</h5>
                                <p>All users are active</p>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- SUBJECTS TAB -->
                    <div class="tab-pane fade" id="subjects">
                        <?php if(count($archivedSubjects) > 0): ?>
                            <div class="action-buttons-top">
                                <a href="?restore_all=subject" class="btn-restore-all" onclick="return confirm('Restore all archived subjects?')">
                                    <i class="bi bi-arrow-counterclockwise me-2"></i>Restore All
                                </a>
                                <a href="?delete_all=subject" class="btn-delete-all" onclick="return confirm('⚠️ WARNING: Permanently delete all archived subjects? This cannot be undone!')">
                                    <i class="bi bi-trash me-2"></i>Delete All Permanently
                                </a>
                            </div>
                            <div class="table-custom">
                                <table class="table table-hover mb-0">
                                    <thead>
                                        <tr>
                                            <th>Subject Code</th>
                                            <th>Subject Title</th>
                                            <th>Units</th>
                                            <th>Semester</th>
                                            <th>Curriculum</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach($archivedSubjects as $subject): ?>
                                        <tr>
                                            <td><strong><?= htmlspecialchars($subject['subject_code']) ?></strong></td>
                                            <td><?= htmlspecialchars($subject['subject_title']) ?></td>
                                            <td><?= $subject['units'] ?></td>
                                            <td><?= $subject['semester'] ?></td>
                                            <td><?= htmlspecialchars($subject['curriculum_name'] ?? 'N/A') ?></td>
                                            <td>
                                                <a href="?restore=subject&id=<?= $subject['subject_id'] ?>" 
                                                   class="btn-action btn-restore"
                                                   onclick="return confirm('Restore this subject?')">
                                                    <i class="bi bi-arrow-counterclockwise"></i> Restore
                                                </a>
                                                <a href="?delete=subject&id=<?= $subject['subject_id'] ?>" 
                                                   class="btn-action btn-delete-perm"
                                                   onclick="return confirm('⚠️ Permanently delete this subject? This cannot be undone!')">
                                                    <i class="bi bi-trash"></i> Delete
                                                </a>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="empty-state">
                                <i class="bi bi-inbox"></i>
                                <h5>No Archived Subjects</h5>
                                <p>All subjects are active</p>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- SPECIALIZATIONS TAB -->
                    <div class="tab-pane fade" id="specializations">
                        <?php if(count($archivedSpecializations) > 0): ?>
                            <div class="action-buttons-top">
                                <a href="?restore_all=specialization" class="btn-restore-all" onclick="return confirm('Restore all archived specializations?')">
                                    <i class="bi bi-arrow-counterclockwise me-2"></i>Restore All
                                </a>
                                <a href="?delete_all=specialization" class="btn-delete-all" onclick="return confirm('⚠️ WARNING: Permanently delete all archived specializations? This cannot be undone!')">
                                    <i class="bi bi-trash me-2"></i>Delete All Permanently
                                </a>
                            </div>
                            <div class="table-custom">
                                <table class="table table-hover mb-0">
                                    <thead>
                                        <tr>
                                            <th>Specialization Name</th>
                                            <th>Program</th>
                                            <th>Description</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach($archivedSpecializations as $spec): ?>
                                        <tr>
                                            <td><strong><?= htmlspecialchars($spec['specialization_name']) ?></strong></td>
                                            <td><?= htmlspecialchars($spec['program_name'] ?? 'N/A') ?></td>
                                            <td><?= htmlspecialchars($spec['description'] ?? 'N/A') ?></td>
                                            <td>
                                                <a href="?restore=specialization&id=<?= $spec['specialization_id'] ?>" 
                                                   class="btn-action btn-restore"
                                                   onclick="return confirm('Restore this specialization?')">
                                                    <i class="bi bi-arrow-counterclockwise"></i> Restore
                                                </a>
                                                <a href="?delete=specialization&id=<?= $spec['specialization_id'] ?>" 
                                                   class="btn-action btn-delete-perm"
                                                   onclick="return confirm('⚠️ Permanently delete this specialization? This cannot be undone!')">
                                                    <i class="bi bi-trash"></i> Delete
                                                </a>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="empty-state">
                                <i class="bi bi-inbox"></i>
                                <h5>No Archived Specializations</h5>
                                <p>All specializations are active</p>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- CURRICULUM TAB -->
                    <div class="tab-pane fade" id="curriculum">
                        <?php if(count($archivedCurriculum) > 0): ?>
                            <div class="action-buttons-top">
                                <a href="?restore_all=curriculum" class="btn-restore-all" onclick="return confirm('Restore all archived curriculum?')">
                                    <i class="bi bi-arrow-counterclockwise me-2"></i>Restore All
                                </a>
                                <a href="?delete_all=curriculum" class="btn-delete-all" onclick="return confirm('⚠️ WARNING: Permanently delete all archived curriculum? This cannot be undone!')">
                                    <i class="bi bi-trash me-2"></i>Delete All Permanently
                                </a>
                            </div>
                            <div class="table-custom">
                                <table class="table table-hover mb-0">
                                    <thead>
                                        <tr>
                                            <th>Curriculum Name</th>
                                            <th>Program</th>
                                            <th>Year Effective</th>
                                            <th>Year Level</th>
                                            <th>Description</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach($archivedCurriculum as $curr): ?>
                                        <tr>
                                            <td><strong><?= htmlspecialchars($curr['curriculum_name']) ?></strong></td>
                                            <td><?= htmlspecialchars($curr['program_name'] ?? 'N/A') ?></td>
                                            <td><?= $curr['year_effective'] ?></td>
                                            <td><?= $curr['year_level'] ?></td>
                                            <td><?= htmlspecialchars($curr['description'] ?? 'N/A') ?></td>
                                            <td>
                                                <a href="?restore=curriculum&id=<?= $curr['curriculum_id'] ?>" 
                                                   class="btn-action btn-restore"
                                                   onclick="return confirm('Restore this curriculum?')">
                                                    <i class="bi bi-arrow-counterclockwise"></i> Restore
                                                </a>
                                                <a href="?delete=curriculum&id=<?= $curr['curriculum_id'] ?>" 
                                                   class="btn-action btn-delete-perm"
                                                   onclick="return confirm('⚠️ Permanently delete this curriculum? This cannot be undone!')">
                                                    <i class="bi bi-trash"></i> Delete
                                                </a>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="empty-state">
                                <i class="bi bi-inbox"></i>
                                <h5>No Archived Curriculum</h5>
                                <p>All curriculum are active</p>
                            </div>
                        <?php endif; ?>
                    </div>

                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>