<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php"); 
    exit(); 
}
include '../db_connect.php';

// Flash helper
function set_flash($msg, $type = 'success') {
    $_SESSION['message'] = $msg;
    $_SESSION['status_msg'] = $type;
}

// --- Handle POST Actions ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

// ---------------- ADD CURRICULUM ---------------- 
if (isset($_POST['action']) && $_POST['action'] === 'add') {
    $program_id = intval($_POST['program_id']);
    $year_level = intval($_POST['year_level']);
    $description = trim($_POST['description']);

    // Validate required fields first
    if ($program_id === 0 || empty($year_level) || empty($description)) {
        set_flash("Program, Year Level, and Description are required.", "danger");
        header("Location: curriculum.php");
        exit();
    }

    // CHECK FOR DUPLICATE - Remove spaces and compare
    $clean_input = strtolower(preg_replace('/\s+/', '', $description));
    $check_stmt = $conn->prepare("SELECT curriculum_id, description FROM curriculum");
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    
    $duplicate_found = false;
    while ($row = $check_result->fetch_assoc()) {
        $clean_existing = strtolower(preg_replace('/\s+/', '', $row['description']));
        if ($clean_input === $clean_existing) {
            $duplicate_found = true;
            break;
        }
    }
    $check_stmt->close();

    // If duplicate found, stop here
    if ($duplicate_found) {
        set_flash("❌ Duplicate curriculum name! A curriculum named '<strong>{$description}</strong>' already exists (spaces are ignored). Please use a different name.", "danger");
        header("Location: curriculum.php");
        exit();
    }

    // Get program duration
    $stmt_duration = $conn->prepare("SELECT duration FROM program WHERE program_id = ?");
    $stmt_duration->bind_param("i", $program_id);
    $stmt_duration->execute();
    $res = $stmt_duration->get_result();
    $row_duration = $res->fetch_assoc();
    $duration = $row_duration['duration'] ?? 4;
    $stmt_duration->close();

    // No duplicate, proceed with insert
    $stmt = $conn->prepare("INSERT INTO curriculum (program_id, year_level, description, archived) VALUES (?, ?, ?, 0)");
    $stmt->bind_param("iis", $program_id, $year_level, $description);
    if ($stmt->execute()) {
        $new_curriculum_id = $conn->insert_id;
        set_flash("Curriculum **{$description}** added successfully! Now add subjects.", "success");
        $_SESSION['new_curriculum_id'] = $new_curriculum_id;
        $_SESSION['show_add_subjects'] = true;
    } else {
        set_flash("Error adding curriculum: " . $stmt->error, "danger");
    }
    $stmt->close();
    
    header("Location: curriculum.php");
    exit();
}

    // ---------------- ADD SUBJECTS FOR CURRICULUM ---------------- 
    if (isset($_POST['action']) && $_POST['action'] === 'add_subjects') {
        $curriculum_id = intval($_POST['curriculum_id']);
        $subject_codes = $_POST['subject_code'] ?? [];
        $subject_titles = $_POST['subject_title'] ?? [];
        $units_array = $_POST['units'] ?? [];
        $semesters = $_POST['semester'] ?? [];

        $added_count = 0;
        $errors = [];
        $duplicates = [];

        // Check for duplicates in submission
        $codes_submitted = array_filter($subject_codes);
        if (count($codes_submitted) !== count(array_unique($codes_submitted))) {
            set_flash("⚠️ Warning: Duplicate subject codes detected in your submission. Each subject code must be unique.", "warning");
        }

        for ($i = 0; $i < count($subject_codes); $i++) {
            $code = trim($subject_codes[$i]);
            $title = trim($subject_titles[$i]);
            $units = floatval($units_array[$i]);
            $semester = intval($semesters[$i]);

            // Skip empty rows
            if (empty($code) && empty($title)) continue;

            // Validate required fields
            if (empty($code) || empty($title) || $units <= 0 || $semester <= 0) {
                $errors[] = "Row " . ($i + 1) . ": Missing required fields";
                continue;
            }

            // Check for existing subject code in this curriculum
            $check_stmt = $conn->prepare("SELECT subject_id FROM subjects WHERE subject_code = ? AND curriculum_id = ?");
            $check_stmt->bind_param("si", $code, $curriculum_id);
            $check_stmt->execute();
            $check_result = $check_stmt->get_result();
            
            if ($check_result->num_rows > 0) {
                $duplicates[] = $code;
                $check_stmt->close();
                continue;
            }
            $check_stmt->close();

            // Insert subject
            $stmt = $conn->prepare("INSERT INTO subjects (subject_code, subject_title, units, semester, curriculum_id, archived) VALUES (?, ?, ?, ?, ?, 0)");
            $stmt->bind_param("ssdii", $code, $title, $units, $semester, $curriculum_id);
            
            if ($stmt->execute()) {
                $added_count++;
            } else {
                $errors[] = "Row " . ($i + 1) . ": " . $stmt->error;
            }
            $stmt->close();
        }

        // Build flash message
        $message = "";
        if ($added_count > 0) {
            $message .= "✅ Successfully added {$added_count} subject(s)!";
        }
        if (!empty($duplicates)) {
            $message .= "\n⚠️ Skipped duplicate subject codes: " . implode(", ", $duplicates);
        }
        if (!empty($errors)) {
            $message .= "\n❌ Errors:\n" . implode("\n", $errors);
        }

        if ($added_count > 0) {
            set_flash($message, empty($errors) && empty($duplicates) ? "success" : "warning");
        } else {
            set_flash($message ?: "No subjects were added.", "danger");
        }

        unset($_SESSION['new_curriculum_id']);
        unset($_SESSION['show_add_subjects']);
        
        header("Location: curriculum.php");
        exit();
    }

    // ---------------- EDIT CURRICULUM ---------------- 
    if (isset($_POST['action']) && $_POST['action'] === 'edit') {
       $curriculum_id = intval($_POST['curriculum_id']);
    $program_id = intval($_POST['program_id']);
    $year_level = intval($_POST['year_level']);
    $description = trim($_POST['description']);

    // Check for duplicate curriculum name (excluding current curriculum)
    $check_duplicate = $conn->prepare("SELECT curriculum_id, description FROM curriculum WHERE curriculum_id != ?");
    $check_duplicate->bind_param("i", $curriculum_id);
    $check_duplicate->execute();
    $result_check = $check_duplicate->get_result();
    
    $is_duplicate = false;
    $clean_input = strtolower(preg_replace('/\s+/', '', $description));
    
    while ($row_check = $result_check->fetch_assoc()) {
        $clean_existing = strtolower(preg_replace('/\s+/', '', $row_check['description']));
        if ($clean_input === $clean_existing) {
            $is_duplicate = true;
            break;
        }
    }
    $check_duplicate->close();
    
    if ($is_duplicate) {
        set_flash("⚠️ Duplicate curriculum name! A curriculum named '<strong>{$description}</strong>' already exists (spaces are ignored). Please use a different name.", "danger");
        header("Location: curriculum.php");
        exit();
    }

        $stmt_duration = $conn->prepare("SELECT duration FROM program WHERE program_id = ?");
        $stmt_duration->bind_param("i", $program_id);
        $stmt_duration->execute();
        $res = $stmt_duration->get_result();
        $row_duration = $res->fetch_assoc();
        $duration = $row_duration['duration'] ?? 4;
        $stmt_duration->close();

        if ($curriculum_id === 0 || $program_id === 0 || empty($year_level) || empty($description)) {
            set_flash("Invalid data for updating curriculum.", "danger");
        } else {
            $stmt = $conn->prepare("UPDATE curriculum SET program_id=?, year_level=?, description=? WHERE curriculum_id=?");
            $stmt->bind_param("iisi", $program_id, $year_level, $description, $curriculum_id);
            if ($stmt->execute()) {
                set_flash("Curriculum **{$description}** updated successfully!", "success");
            } else {
                set_flash("Error updating curriculum: " . $stmt->error, "danger");
            }
            $stmt->close();
        }
        header("Location: curriculum.php");
        exit();
    }
}

// ---------------- TOGGLE ARCHIVED ----------------
if (isset($_GET['toggle'])) {
    $id = intval($_GET['toggle']);
    
    $stmt_fetch = $conn->prepare("SELECT description, archived FROM curriculum WHERE curriculum_id=?");
    $stmt_fetch->bind_param("i", $id);
    $stmt_fetch->execute();
    $res = $stmt_fetch->get_result();
    $row = $res->fetch_assoc();
    $stmt_fetch->close();

    if ($row) {
        $newStatus = $row['archived'] == 1 ? 0 : 1;
        $stmt = $conn->prepare("UPDATE curriculum SET archived=? WHERE curriculum_id=?");
        $stmt->bind_param("ii", $newStatus, $id);
        $stmt->execute();
        set_flash("Curriculum **{$row['description']}** has been " . ($newStatus ? "archived" : "activated") . ".", "warning");
        $stmt->close();
    } else {
        set_flash("Curriculum not found.", "danger");
    }

    header("Location: curriculum.php");
    exit();
}

// --- Clear Flash Message ---
if (isset($_GET['clear_flash']) && $_GET['clear_flash'] == '1') {
    unset($_SESSION['message']);
    unset($_SESSION['status_msg']);
    exit();
}

// Fetch flash messages
$status_msg = $_SESSION['status_msg'] ?? null;
$message = $_SESSION['message'] ?? null;

// Check if we need to show add subjects modal
$show_add_subjects = $_SESSION['show_add_subjects'] ?? false;
$new_curriculum_id = $_SESSION['new_curriculum_id'] ?? null;

// Fetch new curriculum details if needed
$new_curriculum_data = null;
if ($show_add_subjects && $new_curriculum_id) {
    $stmt = $conn->prepare("SELECT c.*, p.program_name FROM curriculum c JOIN program p ON c.program_id = p.program_id WHERE c.curriculum_id = ?");
    $stmt->bind_param("i", $new_curriculum_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $new_curriculum_data = $result->fetch_assoc();
    $stmt->close();
}

// Fetch programs for dropdown
$programs_result = $conn->query("SELECT program_id, program_name, duration FROM program ORDER BY program_name ASC");

// Fetch all curricula
$sql_curricula = "SELECT c.curriculum_id, c.description, c.year_level, c.archived, c.program_id, p.program_name, p.duration 
                  FROM curriculum c 
                  LEFT JOIN program p ON c.program_id = p.program_id
                  ORDER BY p.program_name, c.year_level DESC";
$result_curricula = $conn->query($sql_curricula);
$curricula = [];
if ($result_curricula->num_rows > 0) {
    while($row = $result_curricula->fetch_assoc()) {
        $curricula[] = $row;
    }
}

// Calculate statistics
$totalCurricula = count($curricula);
$activeCurricula = count(array_filter($curricula, fn($c) => $c['archived'] == 0));
$archivedCurricula = count(array_filter($curricula, fn($c) => $c['archived'] == 1));

// Create JSON and check for errors
$curricula_json = json_encode($curricula);

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Curriculum Management</title>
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
        margin-left:10px;
    }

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
        margin-left:10px;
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

    .stats-container {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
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
    }

    .stat-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 6px rgba(16, 185, 129, 0.2);
    }

    .stat-card.total { border-left-color: var(--primary-green); }
    .stat-card.active { border-left-color: var(--success-green); }
    .stat-card.archived { border-left-color: #6b7280; }

    .stat-card .stat-icon {
        width: 48px;
        height: 48px;
        border-radius: 0.5rem;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.5rem;
        margin-bottom: 0.75rem;
    }

    .stat-card.total .stat-icon {
        background: rgba(16, 185, 129, 0.1);
        color: var(--primary-green);
    }

    .stat-card.active .stat-icon {
        background: rgba(34, 197, 94, 0.1);
        color: var(--success-green);
    }

    .stat-card.archived .stat-icon {
        background: rgba(107, 114, 128, 0.1);
        color: #6b7280;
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

    .search-bar {
        padding: 1.5rem;
        background: white;
        border-bottom: 1px solid var(--border-color);
    }

    .search-box {
        position: relative;
    }

    .search-box input {
        padding-left: 2.5rem;
        border-radius: 0.5rem;
        border: 1px solid var(--border-color);
        transition: all 0.2s;
    }

    .search-box input:focus {
        border-color: var(--primary-green);
        box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.1);
    }

    .search-box i {
        position: absolute;
        left: 0.875rem;
        top: 50%;
        transform: translateY(-50%);
        color: #9ca3af;
    }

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
    }

    .table-custom tbody tr {
        border-bottom: 1px solid var(--border-color);
        transition: background-color 0.2s;
        cursor: pointer;
    }

    .table-custom tbody tr:hover {
        background-color: #f0fdf4;
    }

    .table-custom tbody td {
        padding: 1rem;
        vertical-align: middle;
    }

    .curriculum-name {
        font-weight: 600;
        color: var(--dark-color);
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .curriculum-name i {
        color: var(--primary-green);
    }

    .status-badge {
        display: inline-flex;
        align-items: center;
        gap: 0.375rem;
        padding: 0.375rem 0.75rem;
        border-radius: 9999px;
        font-size: 0.75rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.025em;
        cursor: pointer;
    }

    .status-badge i {
        font-size: 0.625rem;
    }

    .status-active {
        background: rgba(34, 197, 94, 0.1);
        color: #15803d;
    }

    .status-archived {
        background: rgba(107, 114, 128, 0.1);
        color: #374151;
    }

    .action-buttons {
        display: flex;
        gap: 0.5rem;
    }

    .btn-action {
        padding: 0.5rem 0.75rem;
        border-radius: 0.5rem;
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

    .btn-action:hover {
        transform: translateY(-1px);
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    }

    .btn-edit {
        background: rgba(16, 185, 129, 0.1);
        color: var(--dark-green);
    }

    .btn-edit:hover {
        background: rgba(16, 185, 129, 0.2);
        color: var(--dark-green);
    }

    .btn-primary {
        background: var(--primary-green) !important;
        border: none;
    }

    .btn-primary:hover {
        background: var(--dark-green) !important;
        transform: translateY(-1px);
    }

    .btn-success {
        background: var(--success-green) !important;
        border: none;
    }

    .btn-success:hover {
        background: var(--dark-green) !important;
    }

    .modal-header.bg-success {
        background: linear-gradient(135deg, var(--success-green) 0%, var(--primary-green) 100%) !important;
    }

    .modal-header.bg-warning {
        background: linear-gradient(135deg, var(--primary-green) 0%, var(--success-green) 100%) !important;
        color: white !important;
    }

    .modal-header.bg-warning .btn-close {
        filter: brightness(0) invert(1);
    }

    .modal-header.bg-primary {
        background: linear-gradient(135deg, var(--primary-green) 0%, var(--dark-green) 100%) !important;
        color: white !important;
    }

    .modal-header.bg-primary .btn-close {
        filter: brightness(0) invert(1);
    }

    .alert {
        border-radius: 0.75rem;
        border: none;
        padding: 1rem 1.25rem;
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
        color: var(--dark-color);
        margin-bottom: 0.5rem;
    }

    .empty-state p {
        color: #6b7280;
    }

    .form-control:focus, .form-select:focus {
        border-color: var(--primary-green);
        box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.1);
    }

    /* Upload area styling */
    .upload-area {
        border: 2px dashed var(--border-color);
        border-radius: 0.75rem;
        padding: 2rem;
        text-align: center;
        transition: all 0.3s;
        background: #f9fafb;
    }

    .upload-area.drag-over {
        border-color: var(--primary-green);
        background: var(--light-green);
    }

    .upload-area:hover {
        border-color: var(--primary-green);
    }

    .upload-placeholder {
        cursor: pointer;
    }

    /* Subject rows styling */
    .subject-row {
        background: #f9fafb;
        padding: 1rem;
        border-radius: 0.5rem;
        margin-bottom: 0.75rem;
        border: 1px solid var(--border-color);
    }

    /* Make subjects modal scrollable */
    #addSubjectsModal .modal-body {
        max-height: calc(100vh - 200px);
        overflow-y: auto;
    }

    #subjectsContainer {
        max-height: 500px;
        overflow-y: auto;
        padding-right: 0.5rem;
    }

    /* Custom scrollbar */
    #subjectsContainer::-webkit-scrollbar {
        width: 8px;
    }

    #subjectsContainer::-webkit-scrollbar-track {
        background: #f1f1f1;
        border-radius: 10px;
    }

    #subjectsContainer::-webkit-scrollbar-thumb {
        background: var(--primary-green);
        border-radius: 10px;
    }

    #subjectsContainer::-webkit-scrollbar-thumb:hover {
        background: var(--dark-green);
    }

    .subject-row-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 0.75rem;
    }

    .subject-row-number {
        font-weight: 600;
        color: var(--primary-green);
    }

    .btn-remove-row {
        background: rgba(239, 68, 68, 0.1);
        color: #dc2626;
        border: none;
        padding: 0.25rem 0.5rem;
        border-radius: 0.25rem;
        font-size: 0.75rem;
        cursor: pointer;
        transition: all 0.2s;
    }

    .btn-remove-row:hover {
        background: rgba(239, 68, 68, 0.2);
    }

    .curriculum-info-box {
        background: var(--light-green);
        border-left: 4px solid var(--primary-green);
        padding: 1rem;
        border-radius: 0.5rem;
        margin-bottom: 1.5rem;
    }

    .curriculum-info-box h6 {
        color: var(--dark-green);
        margin-bottom: 0.5rem;
        font-weight: 600;
    }

    .curriculum-info-box p {
        margin: 0;
        color: var(--dark-color);
    }
    .invalid-feedback {
        color: #dc3545;
        font-size: 0.875rem;
        margin-top: 0.25rem;
    }
    
    .form-control.is-invalid,
    .form-select.is-invalid {
        border-color: #dc3545;
        background-image: none;
    }
    
    .form-control.is-invalid:focus,
    .form-select.is-invalid:focus {
        border-color: #dc3545;
        box-shadow: 0 0 0 0.25rem rgba(220, 53, 69, 0.25);
    }
</style>
</head>
<body>

<?php include '../menu-header-sidebar/header.php'; ?> 

<div class="d-flex">
<?php include '../menu-header-sidebar/adminsidebar1.php'; ?> 

<div class="flex-grow-1">
    
    <div id="formContainer" class="p-1 border bg-white rounded mb-4">
        <div class="date-container d-flex justify-content-between align-items-center p-3 shadow-sm rounded">
            <div class="date-left">
                <h2 class="h5 d-flex align-items-center mb-1">
                    <i class="bi bi-book-half me-2"></i>Curriculum Management
                </h2>
                <p id="todayDate" class="mb-2 text-muted">View and manage all curricula</p>
            </div>
            <div>
                <div class="date-right text-end">
                    <button class="btn btn-light me-2" data-bs-toggle="modal" data-bs-target="#importCurriculumModal">
                        <i class="bi bi-file-earmark-arrow-up me-2"></i>Import Curriculum
                    </button>
                    <button class="btn btn-light" data-bs-toggle="modal" data-bs-target="#addCurriculumModal">
                        <i class="bi bi-plus-circle me-2"></i>Add Curriculum
                    </button>
                </div>
            </div>           
        </div>
    </div>

    <div class="container-fluid px-4">
        <?php if ($status_msg): ?>
            <div class="alert alert-<?php echo htmlspecialchars($status_msg); ?> alert-dismissible fade show" role="alert">
                <?php echo nl2br($message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close" id="close-flash"></button>
            </div>
        <?php endif; ?>

        <div class="stats-container">
            <div class="stat-card total">
                <div class="stat-icon">
                    <i class="bi bi-book-half"></i>
                </div>
                <div class="stat-value"><?= $totalCurricula ?></div>
                <div class="stat-label">Total Curricula</div>
            </div>
            <div class="stat-card active">
                <div class="stat-icon">
                    <i class="bi bi-check-circle-fill"></i>
                </div>
                <div class="stat-value"><?= $activeCurricula ?></div>
                <div class="stat-label">Active</div>
            </div>
            <div class="stat-card archived">
                <div class="stat-icon">
                    <i class="bi bi-archive-fill"></i>
                </div>
                <div class="stat-value"><?= $archivedCurricula ?></div>
                <div class="stat-label">Archived</div>
            </div>
        </div>

        <div class="main-card">
            <div class="card-header-custom">
                <h4><i class="bi bi-list-ul me-2"></i>All Curricula</h4>
            </div>

            <div class="search-bar">
                <div class="search-box">
                    <i class="bi bi-search"></i>
                    <input type="text" id="searchBox" class="form-control" placeholder="Search by program or description...">
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-custom">
                    <thead>
                        <tr>
                            <th>Program</th>
                            <th>Description</th>
                            <th>Year Level</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="curriculumTableBody">
                    <?php if (count($curricula) > 0):
                    foreach($curricula as $row):
                        $archived = $row['archived'] ? true : false;
                        $status_class = $archived ? "status-archived" : "status-active";
                        $status_icon = $archived ? "bi-archive-fill" : "bi-check-circle-fill";
                        $status_text = $archived ? "Archived" : "Active";
                    ?>
                    <tr class="curriculum-row" data-id="<?= $row['curriculum_id'] ?>">
                        <td>
                            <div class="curriculum-name">
                                <i class="bi bi-book-half"></i>
                                <?= htmlspecialchars($row['program_name']) ?>
                            </div>
                        </td>
                        <td><?= htmlspecialchars($row['description']) ?></td>
                        <td><?= htmlspecialchars($row['year_level']) ?></td>
                        <td>
                            <span class="status-badge <?= $status_class ?>" 
                                    onclick="toggleArchived(event, <?= $row['curriculum_id'] ?>)" 
                                    title="Click to toggle status">
                                <i class="bi <?= $status_icon ?>"></i>
                                <?= $status_text ?>
                            </span>
                        </td>
                        <td>
                            <div class="action-buttons">
                                <button class="btn-action btn-edit editBtn" 
                                    data-id="<?= $row['curriculum_id'] ?>"
                                    data-program-id="<?= $row['program_id'] ?>"
                                    data-program="<?= htmlspecialchars($row['program_name']) ?>"
                                    data-year-level="<?= $row['year_level'] ?>"
                                    data-duration="<?= $row['duration'] ?>"
                                    data-desc="<?= htmlspecialchars($row['description'], ENT_QUOTES) ?>"
                                    data-bs-toggle="modal" 
                                    data-bs-target="#editCurriculumModal"
                                    onclick="event.stopPropagation()"
                                    title="Edit Curriculum">
                                     <i class="bi bi-pencil-square"></i> Edit
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; else: ?>
                    <tr>
                        <td colspan="5">
                            <div class="empty-state">
                                <i class="bi bi-inbox"></i>
                                <h5>No Curricula Found</h5>
                                <p>Start by adding your first curriculum</p>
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

<!-- Add Curriculum Modal -->
<div class="modal fade" id="addCurriculumModal" tabindex="-1">
<div class="modal-dialog modal-dialog-centered">
<div class="modal-content">
<div class="modal-header bg-success text-white">
<h5 class="modal-title"><i class="bi bi-plus-circle me-2"></i>Add Curriculum</h5>
<button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
</div>
<form method="POST" action="curriculum.php" id="addCurriculumForm">
<input type="hidden" name="action" value="add">
<div class="modal-body">
    <div class="mb-3">
        <label class="form-label">Program</label>
        <select name="program_id" class="form-select" id="addProgramSelect" required>
            <option value="">-- Select Program --</option>
            <?php
            $programs_result->data_seek(0);
            while($p = $programs_result->fetch_assoc()): ?>
            <option value="<?= $p['program_id'] ?>" data-duration="<?= $p['duration'] ?>"><?= htmlspecialchars($p['program_name']) ?></option>
            <?php endwhile; ?>
        </select>
    </div>
    <div class="mb-3">
        <label class="form-label">Year Level</label>
        <select name="year_level" class="form-select" id="addYearSelect" required>
            <option value="">-- Select Year Level --</option>
        </select>
    </div>
    <div class="mb-3">
        <label class="form-label">Description</label>
        <input type="text" name="description" class="form-control" placeholder="Curriculum Name" required>
    </div>
</div>
<div class="modal-footer">
<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
<button type="submit" class="btn btn-success">Add Curriculum</button>
</div>
</form>
</div>
</div>
</div>

<!-- Add Subjects Modal -->
<div class="modal fade" id="addSubjectsModal" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
<div class="modal-dialog modal-xl modal-dialog-scrollable">
<div class="modal-content">
<div class="modal-header bg-primary text-white">
<h5 class="modal-title"><i class="bi bi-journal-bookmark-fill me-2"></i>Add Subjects to Curriculum</h5>
<button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
</div>
<form method="POST" action="curriculum.php" id="addSubjectsForm">
<input type="hidden" name="action" value="add_subjects">
<input type="hidden" name="curriculum_id" id="subjectsCurriculumId" value="<?= $new_curriculum_id ?>">
<div class="modal-body">
    <?php if ($new_curriculum_data): ?>
    <div class="curriculum-info-box">
        <h6><i class="bi bi-info-circle me-2"></i>Curriculum Details</h6>
        <p><strong>Program:</strong> <?= htmlspecialchars($new_curriculum_data['program_name']) ?></p>
        <p><strong>Year Level:</strong> <?= htmlspecialchars($new_curriculum_data['year_level']) ?></p>
        <p><strong>Description:</strong> <?= htmlspecialchars($new_curriculum_data['description']) ?></p>
    </div>
    <?php endif; ?>

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h6 class="mb-0">Subject Information</h6>
        <button type="button" class="btn btn-sm btn-outline-primary" id="addMoreRowsBtn">
            <i class="bi bi-plus-circle me-1"></i>Add 3 More Rows
        </button>
    </div>

    <div id="subjectsContainer">
        <!-- Subject rows will be generated by JavaScript -->
    </div>

    <div class="alert alert-info mt-3">
        <i class="bi bi-info-circle me-2"></i>
        <strong>Tip:</strong> Empty rows will be automatically ignored. You can add multiple subjects at once.
    </div>
</div>
<div class="modal-footer">
<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Skip for Now</button>
<button type="submit" class="btn btn-success">
    <i class="bi bi-check-circle me-1"></i>Save Subjects
</button>
</div>
</form>
</div>
</div>
</div>

<!-- Edit Curriculum Modal -->
<div class="modal fade" id="editCurriculumModal" tabindex="-1">
<div class="modal-dialog modal-dialog-centered">
<div class="modal-content">
<div class="modal-header bg-warning text-white">
<h5 class="modal-title"><i class="bi bi-pencil-square me-2"></i>Edit Curriculum</h5>
<button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
</div>
<form method="POST" action="curriculum.php" id="editCurriculumForm">
<input type="hidden" name="action" value="edit">
<input type="hidden" name="curriculum_id" id="editCurriculumId">
<div class="modal-body">
    <div class="mb-3">
        <label class="form-label">Program</label>
        <select name="program_id" class="form-select" id="editProgramSelect" required>
            <option value="">-- Select Program --</option>
            <?php
            $programs_result->data_seek(0);
            while($p = $programs_result->fetch_assoc()): ?>
            <option value="<?= $p['program_id'] ?>" data-duration="<?= $p['duration'] ?>"><?= htmlspecialchars($p['program_name']) ?></option>
            <?php endwhile; ?>
        </select>
    </div>
    <div class="mb-3">
        <label class="form-label">Year Level</label>
        <select name="year_level" class="form-select" id="editYearSelect" required>
            <option value="">-- Select Year Level --</option>
        </select>
    </div>
    <div class="mb-3">
        <label class="form-label">Description</label>
        <input type="text" name="description" id="editDescription" class="form-control" required>
    </div>

    <!-- Add Subjects Button in Edit Modal -->
    <div class="alert alert-info d-flex justify-content-between align-items-center">
        <div>
            <i class="bi bi-info-circle me-2"></i>
            <strong>Want to add subjects to this curriculum?</strong>
        </div>
        <button type="button" class="btn btn-sm btn-primary" id="addSubjectsFromEditBtn">
            <i class="bi bi-plus-circle me-1"></i>Add Subjects
        </button>
    </div>
</div>
<div class="modal-footer">
<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
<button type="submit" class="btn btn-success">Save Changes</button>
</div>
</form>
</div>
</div>
</div>

<!-- Subjects View Modal -->
<div class="modal fade" id="subjectsModal" tabindex="-1">
<div class="modal-dialog modal-lg">
<div class="modal-content">
<div class="modal-header bg-primary text-white">
<h5 class="modal-title"><i class="bi bi-list-check me-2"></i>Subjects under Curriculum</h5>
<button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
</div>
<div class="modal-body" id="subjectsModalBody">
<div class="text-center text-muted">Loading...</div>
</div>
<div class="modal-footer">
<button type="button" class="btn btn-primary" id="addSubjectsToExistingBtn">
    <i class="bi bi-plus-circle me-1"></i>Add Subjects
</button>
<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
</div>
</div>
</div>
</div>

<!-- Import Curriculum Modal -->
<div class="modal fade" id="importCurriculumModal" tabindex="-1">
<div class="modal-dialog modal-lg modal-dialog-centered">
<div class="modal-content">
<div class="modal-header bg-primary text-white">
<h5 class="modal-title"><i class="bi bi-file-earmark-arrow-up me-2"></i>Import Curriculum from Excel</h5>
<button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
</div>
<div class="modal-body">
    <!-- Instructions Section -->
    <div class="alert alert-info">
        <h6 class="alert-heading"><i class="bi bi-info-circle me-2"></i>How to Import</h6>
        <ol class="mb-0 ps-3">
            <li>Download the Excel template below</li>
            <li>Fill in your curriculum and subjects data</li>
            <li>Upload the completed file</li>
            <li>Review and confirm the import</li>
        </ol>
    </div>

    <!-- Download Template Button -->
    <div class="text-center mb-4 p-4" style="background: #f9fafb; border-radius: 0.5rem; border: 2px dashed var(--border-color);">
        <i class="bi bi-file-earmark-excel" style="font-size: 3rem; color: var(--success-green);"></i>
        <h6 class="mt-3 mb-2">Download Import Template</h6>
        <p class="text-muted small mb-3">Get the pre-formatted Excel template with sample data and instructions</p>
        <a href="import_curriculum.php?download_template=1" class="btn btn-success">
            <i class="bi bi-download me-2"></i>Download Template
        </a>
    </div>

    <!-- File Upload Form -->
    <form method="POST" action="import_curriculum.php" enctype="multipart/form-data" id="importForm">
        <div class="mb-3">
            <label class="form-label fw-bold">Upload Completed Template</label>
            <div class="upload-area" id="uploadArea">
                <input type="file" name="import_file" id="importFile" class="d-none" accept=".xlsx,.xls" required>
                <div class="upload-placeholder" id="uploadPlaceholder">
                    <i class="bi bi-cloud-upload" style="font-size: 3rem; color: var(--primary-green);"></i>
                    <p class="mt-3 mb-2 fw-bold">Drag and drop your file here</p>
                    <p class="text-muted small">or</p>
                    <button type="button" class="btn btn-outline-primary" onclick="document.getElementById('importFile').click()">
                        <i class="bi bi-folder2-open me-2"></i>Browse Files
                    </button>
                    <p class="text-muted small mt-3 mb-0">Accepted formats: .xlsx, .xls</p>
                </div>
                <div class="upload-preview d-none" id="uploadPreview">
                    <div class="d-flex align-items-center justify-content-between p-3" style="background: var(--light-green); border-radius: 0.5rem;">
                        <div class="d-flex align-items-center">
                            <i class="bi bi-file-earmark-excel text-success" style="font-size: 2rem;"></i>
                            <div class="ms-3">
                                <div class="fw-bold" id="fileName"></div>
                                <div class="text-muted small" id="fileSize"></div>
                            </div>
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-danger" onclick="clearFile()">
                            <i class="bi bi-x-lg"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div class="alert alert-warning">
            <i class="bi bi-exclamation-triangle me-2"></i>
            <strong>Important:</strong> Make sure your program names exactly match existing programs in the system.
        </div>
    </form>
</div>
<div class="modal-footer">
    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
    <button type="button" class="btn btn-success" id="importButton" onclick="submitImport()" disabled>
        <i class="bi bi-upload me-2"></i>Import Curriculum
    </button>
</div>
</div>
</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
const curriculaData = <?php echo $curricula_json; ?>;

// ===================================
// SIMPLE CURRICULUM NAME VALIDATION
// ===================================
function isDuplicateCurriculum(name, excludeId = null) {
    const cleanName = name.trim().replace(/\s+/g, '').toLowerCase();
    
    for (let i = 0; i < curriculaData.length; i++) {
        const existingName = curriculaData[i].description.trim().replace(/\s+/g, '').toLowerCase();
        const existingId = curriculaData[i].curriculum_id;
        
        // Skip if this is the curriculum we're editing
        if (excludeId && existingId == excludeId) {
            continue;
        }
        
        // Check if names match
        if (cleanName === existingName) {
            return true; // Duplicate found
        }
    }
    
    return false; // No duplicate
}

function showValidationError(inputElement, message) {
    // Remove existing error
    const existingError = inputElement.parentElement.querySelector('.invalid-feedback');
    if (existingError) existingError.remove();
    
    // Add error styling
    inputElement.classList.add('is-invalid');
    
    // Create error message
    const errorDiv = document.createElement('div');
    errorDiv.className = 'invalid-feedback d-block';
    errorDiv.innerHTML = `<i class="bi bi-exclamation-circle me-1"></i>${message}`;
    inputElement.parentElement.appendChild(errorDiv);
}

function clearValidationError(inputElement) {
    inputElement.classList.remove('is-invalid');
    const existingError = inputElement.parentElement.querySelector('.invalid-feedback');
    if (existingError) existingError.remove();
}

// ===================================
// SEARCH FILTER
// ===================================
document.getElementById("searchBox").addEventListener("keyup", function() {
    let filter = this.value.toLowerCase();
    document.querySelectorAll("#curriculumTableBody tr").forEach(row => {
        row.style.display = row.innerText.toLowerCase().includes(filter) ? "" : "none";
    });
});

// ===================================
// POPULATE YEAR LEVELS
// ===================================
function populateYearLevels(selectProgram, targetYearSelect, selectedYear = null) {
    let duration = parseInt(selectProgram.options[selectProgram.selectedIndex].dataset.duration) || 4;
    targetYearSelect.innerHTML = '<option value="">-- Select Year Level --</option>';
    for(let i=1; i<=duration; i++){
        let opt = document.createElement('option');
        opt.value = i;
        opt.text = i;
        if(selectedYear && selectedYear == i) opt.selected = true;
        targetYearSelect.add(opt);
    }
}

// ===================================
// ADD MODAL YEAR SELECT
// ===================================
let addProgramSelect = document.querySelector('#addProgramSelect');
let addYearSelect = document.querySelector('#addYearSelect');
addProgramSelect.addEventListener('change', function() {
    populateYearLevels(addProgramSelect, addYearSelect);
});

// ===================================
// EDIT MODAL YEAR SELECT
// ===================================
let editProgramSelect = document.querySelector('#editProgramSelect');
let editYearSelect = document.querySelector('#editYearSelect');
editProgramSelect.addEventListener('change', function() {
    populateYearLevels(editProgramSelect, editYearSelect);
});

// ===================================
// PREFILL EDIT MODAL
// ===================================
document.querySelectorAll('.editBtn').forEach(btn => {
    btn.addEventListener('click', function(e) {
        e.stopPropagation();
        
        document.getElementById('editCurriculumId').value = this.getAttribute('data-id');
        document.getElementById('editDescription').value = this.getAttribute('data-desc');
        
        let programId = this.getAttribute('data-program-id');
        let yearLevel = this.getAttribute('data-year-level');
        
        document.getElementById('editProgramSelect').value = programId;
        populateYearLevels(document.getElementById('editProgramSelect'), document.getElementById('editYearSelect'), yearLevel);
    });
});

// ===================================
// ADD SUBJECTS FROM EDIT MODAL
// ===================================
document.getElementById('addSubjectsFromEditBtn')?.addEventListener('click', function() {
    const curriculumId = document.getElementById('editCurriculumId').value;
    const programName = document.getElementById('editProgramSelect').selectedOptions[0].text;
    const yearLevel = document.getElementById('editYearSelect').value;
    const description = document.getElementById('editDescription').value;

    if (!curriculumId || !yearLevel) {
        alert('⚠️ Please make sure curriculum details are filled before adding subjects.');
        return;
    }

    // Close edit modal
    bootstrap.Modal.getInstance(document.getElementById('editCurriculumModal')).hide();

    // Populate curriculum info in Add Subjects modal
    const curriculumInfoBox = document.querySelector('.curriculum-info-box');
    if (curriculumInfoBox) {
        curriculumInfoBox.innerHTML = `
            <h6><i class="bi bi-info-circle me-2"></i>Curriculum Details</h6>
            <p><strong>Program:</strong> ${programName}</p>
            <p><strong>Year Level:</strong> ${yearLevel}</p>
            <p><strong>Description:</strong> ${description}</p>
        `;
    }

    // Set curriculum ID for subjects
    document.getElementById('subjectsCurriculumId').value = curriculumId;

    // Initialize subject rows
    initializeSubjectRows(5);

    // Show Add Subjects modal
    const addSubjectsModal = new bootstrap.Modal(document.getElementById('addSubjectsModal'));
    addSubjectsModal.show();
});

// ===================================
// TOGGLE ARCHIVED
// ===================================
function toggleArchived(e, id) {
    e.stopPropagation();
    if(confirm("⚠️ WARNING: Are you sure you want to toggle the archived status of this curriculum?")) {
        window.location.href = "curriculum.php?toggle=" + id;
    }
}

// ===================================
// SUBJECTS MODAL (ROW CLICK)
// ===================================
document.querySelectorAll('.curriculum-row').forEach(row => {
    row.addEventListener('click', function() {
        let curriculumId = this.dataset.id;
        let subjectsBody = document.getElementById('subjectsModalBody');
        
        // Store curriculum data in modal for later use
        const curriculum = curriculaData.find(c => c.curriculum_id == curriculumId);
        if (curriculum) {
            subjectsBody.dataset.curriculumId = curriculumId;
            subjectsBody.dataset.programName = curriculum.program_name;
            subjectsBody.dataset.yearLevel = curriculum.year_level;
            subjectsBody.dataset.description = curriculum.description;
        }
        
        subjectsBody.innerHTML = '<div class="text-center text-muted"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div><p class="mt-2">Loading subjects...</p></div>';
        
        fetch('get_subjects.php?curriculum_id=' + curriculumId)
        .then(res => res.text())
        .then(html => { 
            subjectsBody.innerHTML = html; 
        })
        .catch(err => { 
            subjectsBody.innerHTML = '<div class="alert alert-danger"><i class="bi bi-exclamation-triangle-fill me-2"></i>Error loading subjects.</div>'; 
            console.error(err); 
        });
        
        let modal = new bootstrap.Modal(document.getElementById('subjectsModal'));
        modal.show();
    });
});
// ===================================
// ADD SUBJECTS TO EXISTING CURRICULUM
// ===================================
document.getElementById('addSubjectsToExistingBtn')?.addEventListener('click', function() {
    // Get curriculum details from the currently open subjects modal
    const curriculumId = document.getElementById('subjectsModalBody').dataset.curriculumId;
    const programName = document.getElementById('subjectsModalBody').dataset.programName;
    const yearLevel = document.getElementById('subjectsModalBody').dataset.yearLevel;
    const description = document.getElementById('subjectsModalBody').dataset.description;

    if (!curriculumId) {
        alert('⚠️ Unable to identify curriculum. Please try again.');
        return;
    }

    // Close subjects view modal
    bootstrap.Modal.getInstance(document.getElementById('subjectsModal')).hide();

    // Populate curriculum info in Add Subjects modal
    const curriculumInfoBox = document.querySelector('#addSubjectsModal .curriculum-info-box');
    if (curriculumInfoBox) {
        curriculumInfoBox.innerHTML = `
            <h6><i class="bi bi-info-circle me-2"></i>Curriculum Details</h6>
            <p><strong>Program:</strong> ${programName}</p>
            <p><strong>Year Level:</strong> ${yearLevel}</p>
            <p><strong>Description:</strong> ${description}</p>
        `;
    }

    // Set curriculum ID for subjects
    document.getElementById('subjectsCurriculumId').value = curriculumId;

    // Initialize subject rows
    initializeSubjectRows(5);

    // Show Add Subjects modal
    const addSubjectsModal = new bootstrap.Modal(document.getElementById('addSubjectsModal'));
    addSubjectsModal.show();
});

// ===================================
// ADD SUBJECTS MODAL - DYNAMIC ROWS
// ===================================
let subjectRowCounter = 0;

function createSubjectRow() {
    subjectRowCounter++;
    const row = document.createElement('div');
    row.className = 'subject-row';
    row.id = 'subjectRow' + subjectRowCounter;
    row.innerHTML = `
        <div class="subject-row-header">
            <span class="subject-row-number">Subject #${subjectRowCounter}</span>
            <button type="button" class="btn-remove-row" onclick="removeSubjectRow(${subjectRowCounter})">
                <i class="bi bi-trash"></i> Remove
            </button>
        </div>
        <div class="row g-2">
            <div class="col-md-3">
                <label class="form-label">Subject Code</label>
                <input type="text" name="subject_code[]" class="form-control" placeholder="e.g., CS101">
            </div>
            <div class="col-md-5">
                <label class="form-label">Subject Title</label>
                <input type="text" name="subject_title[]" class="form-control" placeholder="e.g., Programming 101">
            </div>
            <div class="col-md-2">
                <label class="form-label">Units</label>
                <input type="number" step="0.5" name="units[]" class="form-control" placeholder="3">
            </div>
            <div class="col-md-2">
                <label class="form-label">Semester</label>
                <select name="semester[]" class="form-select">
                    <option value="">--</option>
                    <option value="1">1st</option>
                    <option value="2">2nd</option>
                </select>
            </div>
        </div>
    `;
    return row;
}

function removeSubjectRow(id) {
    const row = document.getElementById('subjectRow' + id);
    if (row) {
        row.remove();
        renumberSubjectRows();
    }
}

function renumberSubjectRows() {
    const rows = document.querySelectorAll('.subject-row');
    rows.forEach((row, index) => {
        const numberSpan = row.querySelector('.subject-row-number');
        if (numberSpan) {
            numberSpan.textContent = 'Subject #' + (index + 1);
        }
    });
}

function initializeSubjectRows(count = 5) {
    const container = document.getElementById('subjectsContainer');
    container.innerHTML = '';
    subjectRowCounter = 0;
    for (let i = 0; i < count; i++) {
        container.appendChild(createSubjectRow());
    }
}

document.getElementById('addMoreRowsBtn')?.addEventListener('click', function() {
    const container = document.getElementById('subjectsContainer');
    for (let i = 0; i < 3; i++) {
        container.appendChild(createSubjectRow());
    }
});

// ===================================
// SHOW ADD SUBJECTS MODAL ON PAGE LOAD
// ===================================
<?php if ($show_add_subjects && $new_curriculum_data): ?>
document.addEventListener('DOMContentLoaded', function() {
    initializeSubjectRows(5);
    const addSubjectsModal = new bootstrap.Modal(document.getElementById('addSubjectsModal'));
    addSubjectsModal.show();
});
<?php endif; ?>

// ===================================
// FORM CONFIRMATIONS WITH VALIDATION
// ===================================
document.getElementById('addCurriculumForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const descInput = this.querySelector('input[name="description"]');
    const descValue = descInput.value.trim();
    
    // Check if empty
    if (!descValue) {
        alert('❌ Please enter a curriculum name!');
        descInput.focus();
        return;
    }
    
    // Check for duplicate
    if (isDuplicateCurriculum(descValue)) {
        alert('❌ DUPLICATE NAME!\n\nA curriculum named "' + descValue + '" already exists.\n\nPlease use a different name.\n\n(Note: Spaces are ignored when checking)');
        descInput.focus();
        descInput.select();
        return;
    }
    
    // Ask confirmation
    if (confirm("✅ Add this curriculum?")) {
        this.submit();
    }
});

// Real-time validation for add form
document.querySelector('#addCurriculumModal input[name="description"]')?.addEventListener('blur', function() {
    const value = this.value.trim();
    if (value && isDuplicateCurriculum(value)) {
        showValidationError(this, 'This curriculum name already exists (spaces are ignored).');
    } else {
        clearValidationError(this);
    }
});

document.querySelector('#addCurriculumModal input[name="description"]')?.addEventListener('input', function() {
    if (this.classList.contains('is-invalid')) {
        clearValidationError(this);
    }
});

document.getElementById('editCurriculumForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const descInput = document.getElementById('editDescription');
    const descValue = descInput.value.trim();
    const curriculumId = document.getElementById('editCurriculumId').value;
    
    // Check if empty
    if (!descValue) {
        alert('❌ Please enter a curriculum name!');
        descInput.focus();
        return;
    }
    
    // Check for duplicate (excluding current curriculum)
    if (isDuplicateCurriculum(descValue, curriculumId)) {
        alert('❌ DUPLICATE NAME!\n\nA curriculum named "' + descValue + '" already exists.\n\nPlease use a different name.\n\n(Note: Spaces are ignored when checking)');
        descInput.focus();
        descInput.select();
        return;
    }
    
    // Ask confirmation
    if (confirm("✅ Save changes?")) {
        this.submit();
    }
});

// Real-time validation for edit form
document.getElementById('editDescription')?.addEventListener('blur', function() {
    const value = this.value.trim();
    const curriculumId = document.getElementById('editCurriculumId').value;
    if (value && isDuplicateCurriculum(value, curriculumId)) {
        showValidationError(this, 'This curriculum name already exists (spaces are ignored).');
    } else {
        clearValidationError(this);
    }
});

document.getElementById('editDescription')?.addEventListener('input', function() {
    if (this.classList.contains('is-invalid')) {
        clearValidationError(this);
    }
});

document.getElementById('addSubjectsForm')?.addEventListener('submit', function(e) {
    // Check if at least one row has data
    const codes = document.querySelectorAll('input[name="subject_code[]"]');
    let hasData = false;
    codes.forEach(input => {
        if (input.value.trim() !== '') hasData = true;
    });
    
    if (!hasData) {
        if (!confirm("No subjects entered. Are you sure you want to skip adding subjects?")) {
            e.preventDefault();
        }
    } else {
        if (!confirm("Are you sure you want to save these subjects?")) {
            e.preventDefault();
        }
    }
});

// ===================================
// FLASH CLEAR HANDLER
// ===================================
document.addEventListener('DOMContentLoaded', function(){
    const closeFlashBtn = document.getElementById('close-flash');
    if (closeFlashBtn) {
        closeFlashBtn.addEventListener('click', function(){
            fetch(window.location.pathname + '?clear_flash=1', {method: 'GET', credentials: 'same-origin'}).catch(()=>{});
        });
    }
});

// ===================================
// IMPORT FUNCTIONALITY
// ===================================
const uploadArea = document.getElementById('uploadArea');
const importFileInput = document.getElementById('importFile');
const uploadPlaceholder = document.getElementById('uploadPlaceholder');
const uploadPreview = document.getElementById('uploadPreview');
const importButton = document.getElementById('importButton');

// Drag and drop handlers
if (uploadArea) {
    uploadArea.addEventListener('dragover', (e) => {
        e.preventDefault();
        uploadArea.classList.add('drag-over');
    });

    uploadArea.addEventListener('dragleave', () => {
        uploadArea.classList.remove('drag-over');
    });

    uploadArea.addEventListener('drop', (e) => {
        e.preventDefault();
        uploadArea.classList.remove('drag-over');
        
        const files = e.dataTransfer.files;
        if (files.length > 0) {
            importFileInput.files = files;
            handleFileSelect(files[0]);
        }
    });
}

// File input change handler
if (importFileInput) {
    importFileInput.addEventListener('change', function() {
        if (this.files.length > 0) {
            handleFileSelect(this.files[0]);
        }
    });
}

function handleFileSelect(file) {
    // Validate file type
    const allowedTypes = ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/vnd.ms-excel'];
    if (!allowedTypes.includes(file.type) && !file.name.endsWith('.xlsx') && !file.name.endsWith('.xls')) {
        alert('❌ Please upload a valid Excel file (.xlsx or .xls)');
        clearFile();
        return;
    }

    // Validate file size (max 5MB)
    if (file.size > 5 * 1024 * 1024) {
        alert('❌ File size must be less than 5MB');
        clearFile();
        return;
    }

    // Show preview
    document.getElementById('fileName').textContent = file.name;
    document.getElementById('fileSize').textContent = formatFileSize(file.size);
    uploadPlaceholder.classList.add('d-none');
    uploadPreview.classList.remove('d-none');
    importButton.disabled = false;
}

function clearFile() {
    importFileInput.value = '';
    uploadPlaceholder.classList.remove('d-none');
    uploadPreview.classList.add('d-none');
    importButton.disabled = true;
}

function formatFileSize(bytes) {
    if (bytes === 0) return '0 Bytes';
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return Math.round(bytes / Math.pow(k, i) * 100) / 100 + ' ' + sizes[i];
}

function submitImport() {
    if (!importFileInput.files.length) {
        alert('Please select a file to import');
        return;
    }

    if (confirm('⚠️ Are you sure you want to import this curriculum data?\n\nThis will add new curricula and subjects to your system.')) {
        importButton.disabled = true;
        importButton.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Importing...';
        document.getElementById('importForm').submit();
    }
}
</script>

</body>
</html>