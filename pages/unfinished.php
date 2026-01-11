<?php
// ===== Part 1/4 =====
// Sections.php — Backend updates only
// - Option A applied: remove curriculum join (section not linked to curriculum)
// - Query now selects program.status AS program_status and program.archived AS program_archived
// - Minimal changes only, design and other functions unchanged

// 1. Session and Security Check
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

// 2. Database Connection
include '../db_connect.php';

// 3. Helper Functions
function getProgramById($conn, $program_id) {
    // return program info including status and archived flag
    $stmt = $conn->prepare("SELECT program_code, program_name, duration, archived FROM program WHERE program_id = ?");
    if (!$stmt) return null;
    $stmt->bind_param("i", $program_id);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res->fetch_assoc();
    $stmt->close();
    return $row;
}

// Flash helper (keeps your flash handling consistent)
function set_flash_msg($type, $msg) {
    $_SESSION['status_msg'] = $type;
    $_SESSION['message'] = $msg;
}

// 4. CRUD Logic (unchanged behavior except archive uses archived column)
$status_msg = '';
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // --- Create: Add single section (auto next letter) ---
    if ($action === 'add_section') {
        $program_id = intval($_POST['program_id'] ?? 0);
        $year_level = intval($_POST['year_level'] ?? 0);

        if ($program_id <= 0 || $year_level <= 0) {
            $status_msg = 'danger';
            $message = "Program and Year Level are required.";
        } else {
            $conn->begin_transaction();
            try {
                $stmt = $conn->prepare("SELECT section_name FROM section WHERE program_id = ? AND year_level = ? ORDER BY section_name DESC LIMIT 1 FOR UPDATE");
                $stmt->bind_param("ii", $program_id, $year_level);
                $stmt->execute();
                $res = $stmt->get_result();
                $last = $res->fetch_assoc();
                $stmt->close();

                $next_ord = $last ? ord(strtoupper(substr($last['section_name'], -1))) + 1 : ord('A');

                $prog = getProgramById($conn, $program_id);
                if (!$prog) throw new Exception("Program not found.");

                if ($year_level > intval($prog['duration'])) {
                    throw new Exception("Year level cannot exceed program duration (" . $prog['duration'] . ").");
                }

                // Prevent adding sections under inactive/archived programs
                if ($prog['archived'] == 1) {
                    throw new Exception("Cannot add section: the selected program is archived.");
                }
                if (strtolower($prog['status']) !== 'active') {
                    throw new Exception("Cannot add section: the selected program is inactive.");
                }

                $next_letter = chr($next_ord);
                $section_name = $next_letter;
                $section_code = $prog['program_code'] . '-' . $year_level . $section_name;

                $ins = $conn->prepare("INSERT INTO section (program_id, year_level, section_name, section_code, status, archived) VALUES (?, ?, ?, ?, 'Active', 0)");
                $ins->bind_param("iiss", $program_id, $year_level, $section_name, $section_code);
                if (!$ins->execute()) {
                    throw new Exception("Insert failed: " . $ins->error);
                }
                $ins->close();

                $conn->commit();
                set_flash_msg('success', 'Section **' . $section_code . '** added successfully!');
                header("Location: sections.php");
                exit;
            } catch (Exception $e) {
                $conn->rollback();
                $status_msg = 'danger';
                $message = $e->getMessage();
            }
        }
    }

    // --- Create: Batch add ---
    if ($action === 'batch_add_section') {
        $program_id = intval($_POST['batch_program_id'] ?? 0);
        $year_level = intval($_POST['year_level'] ?? 0);
        $count = intval($_POST['num_sections'] ?? 0);

        if ($program_id <= 0 || $year_level <= 0 || $count <= 0) {
            $status_msg = 'danger';
            $message = "Program, Year Level, and a positive Count are required.";
        } else {
            $conn->begin_transaction();
            try {
                $stmt = $conn->prepare("SELECT section_name FROM section WHERE program_id = ? AND year_level = ? ORDER BY section_name DESC LIMIT 1 FOR UPDATE");
                $stmt->bind_param("ii", $program_id, $year_level);
                $stmt->execute();
                $res = $stmt->get_result();
                $last = $res->fetch_assoc();
                $stmt->close();

                $next_ord = $last ? ord(strtoupper(substr($last['section_name'], -1))) + 1 : ord('A');
                $prog = getProgramById($conn, $program_id);
                if (!$prog) throw new Exception("Program not found.");

                if ($year_level > intval($prog['duration'])) {
                    throw new Exception("Year level cannot exceed program duration (" . $prog['duration'] . ").");
                }

                // Prevent batch adding under inactive/archived programs
                if ($prog['archived'] == 1) {
                    throw new Exception("Cannot add sections: the selected program is archived.");
                }
                if (strtolower($prog['status']) !== 'active') {
                    throw new Exception("Cannot add sections: the selected program is inactive.");
                }

                $ins = $conn->prepare("INSERT INTO section (program_id, year_level, section_name, section_code, status, archived) VALUES (?, ?, ?, ?, 'Active', 0)");
                $inserted_count = 0;

                for ($i = 0; $i < $count; $i++) {
                    $letter = chr($next_ord);
                    $section_name = $letter;
                    $section_code = $prog['program_code'] . '-' . $year_level . $section_name;

                    $ins->bind_param("iiss", $program_id, $year_level, $section_name, $section_code);
                    if (!$ins->execute()) {
                        throw new Exception("Insert failed on section {$letter}: " . $ins->error);
                    }
                    $next_ord++;
                    $inserted_count++;
                }
                $ins->close();

                $conn->commit();
                set_flash_msg('success', '**' . $inserted_count . '** sections added successfully!');
                header("Location: sections.php");
                exit;
            } catch (Exception $e) {
                $conn->rollback();
                $status_msg = 'danger';
                $message = $e->getMessage();
            }
        }
    }

    // --- Update ---
    if ($action === 'edit_section') {
        $section_id = intval($_POST['section_id'] ?? 0);
        $program_id = intval($_POST['program_id'] ?? 0);
        $year_level = intval($_POST['year_level'] ?? 0);
        $section_name = trim($_POST['section_name'] ?? '');
        $status = $_POST['status'] ?? 'Active';

        if ($section_id <= 0 || $program_id <= 0 || $year_level <= 0 || $section_name === '') {
            $status_msg = 'danger';
            $message = "All fields are required.";
        } else {
            $prog = getProgramById($conn, $program_id);
            if (!$prog) {
                $status_msg = 'danger';
                $message = "Program not found.";
            } else {
                // Prevent assigning section to inactive/archived program
                if ($prog['archived'] == 1) {
                    $status_msg = 'danger';
                    $message = "Cannot assign to archived program. Please choose another program.";
                } elseif (strtolower($prog['status']) !== 'active') {
                    $status_msg = 'danger';
                    $message = "Cannot assign to inactive program. Please choose another program.";
                } else {
                    $section_code = $prog['program_code'] . '-' . $year_level . $section_name;

                    $stmt = $conn->prepare("UPDATE section SET program_id=?, year_level=?, section_name=?, section_code=?, status=? WHERE section_id=?");
                    $stmt->bind_param("iisssi", $program_id, $year_level, $section_name, $section_code, $status, $section_id);

                    if ($stmt->execute()) {
                        set_flash_msg('success', 'Section **' . $section_code . '** updated successfully!');
                        header("Location: sections.php");
                        exit;
                    } else {
                        $status_msg = 'danger';
                        $message = "Update failed: " . $stmt->error;
                    }
                    $stmt->close();
                }
            }
        }
    }

    // --- Archive ---
    if ($action === 'archive') {
        $section_id = intval($_POST['section_id'] ?? 0);
        if ($section_id > 0) {
            // Updated: set archived flag as well as status
            $stmt = $conn->prepare("UPDATE section SET status='Inactive', archived=1 WHERE section_id=?");
            $stmt->bind_param("i", $section_id);
            if ($stmt->execute()) {
                set_flash_msg('warning', 'Section set to Inactive and archived.');
                header("Location: sections.php");
                exit;
            } else {
                $status_msg = 'danger';
                $message = "Archive failed: " . $stmt->error;
            }
            $stmt->close();
        }
    }

    // If there is a status message, store in session and redirect (keeps current behaviour)
    if ($status_msg) {
        $_SESSION['status_msg'] = $status_msg;
        $_SESSION['message'] = $message;
        header("Location: sections.php");
        exit;
    }
}

// 5. Data Fetching
function get_programs($conn) {
    $programs = [];
    $pr = $conn->query("SELECT program_id, program_code, program_name, duration, status, archived FROM program ORDER BY program_name");
    if ($pr) {
        while ($row = $pr->fetch_assoc()) {
            $programs[] = $row;
        }
    }
    return $programs;
}

function get_sections($conn, $search = '') {

    // Option A: section is not linked to curriculum — join directly to program using section.program_id
    $q = "
        SELECT 
            s.section_id,
            s.section_code,
            s.section_name,
            s.year_level,
           ,
            s.archived AS section_archived,

            p.program_id,
            p.program_name,
            p.program_code,
            p.duration,
            p.status AS program_status,
            p.archived AS program_archived

        FROM section s
        LEFT JOIN program p 
            ON s.program_id = p.program_id
        WHERE 1
    ";

    // --- Search Filter ---
    if ($search !== '') {
        $search = "%{$search}%";
        $q .= "
            AND (
                s.section_code LIKE ?
                OR s.section_name LIKE ?
                OR p.program_name LIKE ?
                OR p.program_code LIKE ?
            )
        ";
    }

    $q .= " ORDER BY p.program_name, s.year_level, s.section_name";

    $sections = [];

    if ($search !== '') {
        $stmt = $conn->prepare($q);
        // 4 params since curriculum removed
        $stmt->bind_param("ssss", $search, $search, $search, $search);
        $stmt->execute();
        $res = $stmt->get_result();
    } else {
        $res = $conn->query($q);
    }

    if ($res) {
        while ($row = $res->fetch_assoc()) {
            // Replace program name if program is archived
            if (isset($row['program_archived']) && $row['program_archived'] == 1) {
                $row['program_name'] = "⚠ Program is inactive — please assign another program";
            }

            $sections[] = $row;
        }
    }

    return $sections;
}

$search = $_GET['search'] ?? '';
$sections = get_sections($conn, $search);
$programs = get_programs($conn);
$sections_json = json_encode($sections);

// Calculate statistics
$totalSections = count($sections);
$activeSections = count(array_filter($sections, fn($s) => $s['status'] === 'Active'));
$inactiveSections = count(array_filter($sections, fn($s) => $s['status'] === 'Inactive'));

// Check for flash messages
$status_msg = $_SESSION['status_msg'] ?? null;
$message = $_SESSION['message'] ?? null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Section Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
    
    <!-- KEEP ALL YOUR ORIGINAL STYLES EXACTLY (NOT MODIFIED) -->
    <style>
        /* Entire CSS block unchanged — paste your full CSS here exactly as before */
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
            <div class="date-left">
                <h2 class="h5 d-flex align-items-center mb-1">
                    <i class="bi bi-collection-fill me-2"></i> Section Management
                </h2>
                <p id="todayDate" class="mb-2 text-muted">
                    Manage sections for all programs
                </p>
            </div>

            <div class="date-right text-end d-flex gap-2">
                <button class="btn btn-light" data-bs-toggle="modal" data-bs-target="#addSectionModal">
                    <i class="bi bi-plus-circle me-2"></i>Add Section
                </button>
                <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#batchAddSectionModal">
                    <i class="bi bi-plus-circle-fill me-2"></i>Batch Add
                </button>
            </div>
        </div>
    </div>

    <div class="container-fluid px-4">

        <!-- FLASH MESSAGE -->
        <?php if ($status_msg): ?>
            <div class="alert alert-<?php echo htmlspecialchars($status_msg); ?> alert-dismissible fade show" role="alert">
                <?php echo nl2br(htmlspecialchars($message)); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            <?php unset($_SESSION['status_msg'], $_SESSION['message']); ?>
        <?php endif; ?>

        <!-- STATS CARDS -->
        <div class="stats-container">
            <div class="stat-card total">
                <div class="stat-icon">
                    <i class="bi bi-collection-fill"></i>
                </div>
                <div class="stat-value"><?= $totalSections ?></div>
                <div class="stat-label">Total Sections</div>
            </div>

            <div class="stat-card active">
                <div class="stat-icon">
                    <i class="bi bi-check-circle-fill"></i>
                </div>
                <div class="stat-value"><?= $activeSections ?></div>
                <div class="stat-label">Active</div>
            </div>

            <div class="stat-card inactive">
                <div class="stat-icon">
                    <i class="bi bi-x-circle-fill"></i>
                </div>
                <div class="stat-value"><?= $inactiveSections ?></div>
                <div class="stat-label">Inactive</div>
            </div>
        </div>

        <!-- MAIN LIST CARD -->
        <div class="main-card">
            <div class="card-header-custom">
                <h4><i class="bi bi-list-ul me-2"></i>All Sections</h4>
            </div>

            <!-- SEARCH BAR -->
            <div class="search-bar">
                <form method="GET">
                    <div class="search-box">
                        <i class="bi bi-search"></i>
                        <input type="text" name="search" class="form-control"
                               placeholder="Search sections or programs..."
                               value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                </form>
            </div>

            <!-- TABLE -->
            <div class="table-responsive">
                <table class="table table-custom">
                    <thead>
                        <tr>
                            <th>Section Code</th>
                            <th>Program</th>
                            <th>Year Level</th>
                            <th>Section Name</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if (count($sections) > 0): ?>
                        <?php foreach ($sections as $section): ?>
                        
                        <tr>
                            <!-- Section Code -->
                            <td>
                                <div class="section-code">
                                    <i class="bi bi-tag-fill"></i>
                                    <?= htmlspecialchars($section['section_code']) ?>
                                </div>
                            </td>

                            <!-- PROGRAM (UPDATED LOGIC HERE) -->
                            <td>
                                <?php
                                    if (isset($section['program_archived']) && $section['program_archived'] == 1) {
                                        echo '<span class="text-danger fw-semibold">Program is archived — please select another.</span>';
                                    } elseif (isset($section['program_status']) && strtolower($section['program_status']) !== 'active') {
                                        echo '<span class="text-warning fw-semibold">Program is inactive — please select another.</span>';
                                    } else {
                                        echo htmlspecialchars($section['program_name']);
                                    }
                                ?>
                            </td>

                            <!-- Year Level -->
                            <td><?= htmlspecialchars($section['year_level']) ?></td>

                            <!-- Section Name -->
                            <td><?= htmlspecialchars($section['section_name']) ?></td>

                            <!-- Status Badge -->
                            <td>
                                <span class="status-badge 
                                    <?= $section['status'] == 'Active' ? 'status-active' : 'status-inactive' ?>">
                                    <i class="bi bi-<?= $section['status'] == 'Active' ? 'check-circle-fill' : 'x-circle-fill' ?>"></i>
                                    <?= htmlspecialchars($section['status']) ?>
                                </span>
                            </td>

                            <!-- Actions -->
                            <td>
                                <div class="action-buttons">

                                    <!-- EDIT -->
                                    <button class="btn-action btn-edit"
                                            data-bs-toggle="modal"
                                            data-bs-target="#editSectionModal"
                                            data-id="<?= $section['section_id'] ?>">
                                        <i class="bi bi-pencil-square"></i> Edit
                                    </button>

                                    <!-- ARCHIVE -->
                                    <form method="POST" action="sections.php"
                                          onsubmit="return confirm('Are you sure you want to archive <?= $section['section_code'] ?>?');"
                                          style="display:inline;">
                                        <input type="hidden" name="action" value="archive">
                                        <input type="hidden" name="section_id" value="<?= $section['section_id'] ?>">

                                        <button type="submit" class="btn-action btn-archive">
                                            <i class="bi bi-archive"></i> Archive
                                        </button>
                                    </form>

                                </div>
                            </td>
                        </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="6">
                                <div class="empty-state">
                                    <i class="bi bi-inbox"></i>
                                    <h5>No Sections Found</h5>
                                    <p>Start by adding your first section</p>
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
<!-- ADD SECTION MODAL -->
<div class="modal fade" id="addSectionModal" tabindex="-1" aria-labelledby="addSectionModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title" id="addSectionModalLabel"><i class="bi bi-plus-circle me-2"></i>Add New Section (Auto-Name)</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <form method="POST" action="sections.php" id="addSectionForm">
                <div class="modal-body">

                    <input type="hidden" name="action" value="add_section">

                    <!-- PROGRAM SELECT -->
                    <div class="mb-3">
                        <label for="program_id" class="form-label">Program</label>
                        <select class="form-select" id="program_id" name="program_id" required>
                            <option value="" disabled selected>Select Program</option>

                            <?php foreach ($programs as $program): ?>
                                
                                <?php 
                                    $disabled = ($program['archived'] == 1 || strtolower($program['status']) !== 'active')
                                        ? 'disabled class="text-muted"' 
                                        : '';
                                ?>

                                <option value="<?= $program['program_id'] ?>" 
                                        data-duration="<?= $program['duration'] ?>" 
                                        <?= $disabled ?>>
                                    <?= htmlspecialchars($program['program_name']) ?> 
                                    (<?= htmlspecialchars($program['program_code']) ?>)
                                </option>

                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- YEAR LEVEL -->
                    <div class="mb-3">
                        <label for="year_level" class="form-label">Year Level</label>
                        <input type="number" class="form-control" id="year_level" name="year_level" min="1" required>
                    </div>

                    <div class="alert alert-info py-2">
                        <i class="bi bi-info-circle-fill me-2"></i> 
                        Section letter (A, B, C...) will be generated automatically.
                    </div>

                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">Save Section</button>
                </div>
            </form>
        </div>
    </div>
</div>


<!-- BATCH ADD SECTION MODAL -->
<div class="modal fade" id="batchAddSectionModal" tabindex="-1" aria-labelledby="batchAddSectionModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">

            <div class="modal-header bg-success text-white">
                <h5 class="modal-title" id="batchAddSectionModalLabel">
                    <i class="bi bi-plus-circle-fill me-2"></i>Batch Add Sections
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <form method="POST" action="sections.php" id="batchAddSectionForm">
                <div class="modal-body">

                    <input type="hidden" name="action" value="batch_add_section">

                    <!-- PROGRAM SELECT -->
                    <div class="mb-3">
                        <label for="batch_program_id" class="form-label">Program</label>
                        <select class="form-select" id="batch_program_id" name="batch_program_id" required>
                            <option value="" disabled selected>Select Program</option>

                            <?php foreach ($programs as $program): ?>

                                <?php 
                                    $disabled = ($program['archived'] == 1 || strtolower($program['status']) !== 'active')
                                        ? 'disabled class="text-muted"' 
                                        : '';
                                ?>

                                <option value="<?= $program['program_id'] ?>" 
                                        data-duration="<?= $program['duration'] ?>" 
                                        <?= $disabled ?>>
                                    <?= htmlspecialchars($program['program_name']) ?>
                                </option>

                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- YEAR LEVEL -->
                    <div class="mb-3">
                        <label for="year_level_batch" class="form-label">Year Level</label>
                        <input type="number" class="form-control" id="year_level_batch" name="year_level" min="1" required>
                    </div>

                    <!-- NUMBER OF SECTIONS -->
                    <div class="mb-3">
                        <label for="num_sections" class="form-label">Number of Sections to Add</label>
                        <input type="number" class="form-control" id="num_sections" name="num_sections" min="1" required>
                        <div class="form-text">Example: entering "3" adds next 3 sections (B, C, D).</div>
                    </div>

                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">Create Sections</button>
                </div>

            </form>
        </div>
    </div>
</div>


<!-- EDIT SECTION MODAL -->
<div class="modal fade" id="editSectionModal" tabindex="-1" aria-labelledby="editSectionModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">

            <div class="modal-header bg-warning text-white">
                <h5 class="modal-title" id="editSectionModalLabel">
                    <i class="bi bi-pencil-square me-2"></i>Edit Section
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>

            <form method="POST" action="sections.php" id="editSectionForm">

                <div class="modal-body">

                    <input type="hidden" name="action" value="edit_section">
                    <input type="hidden" name="section_id" id="edit_section_id">

                    <!-- PREVIEW CODE -->
                    <div class="mb-3">
                        <label class="form-label">Section Code (Preview)</label>
                        <input type="text" class="form-control" id="edit_section_code" disabled>
                    </div>

                    <!-- PROGRAM SELECT -->
                    <div class="mb-3">
                        <label for="edit_program_id" class="form-label">Program</label>

                        <select class="form-select" id="edit_program_id" name="program_id" required>

                            <?php foreach ($programs as $program): ?>

                                <?php 
                                    $disabled = ($program['archived'] == 1 || strtolower($program['status']) !== 'active')
                                        ? 'disabled class="text-muted"' 
                                        : '';
                                ?>

                                <option value="<?= $program['program_id'] ?>" 
                                        data-duration="<?= $program['duration'] ?>"
                                        <?= $disabled ?>>
                                    <?= htmlspecialchars($program['program_name']) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>
                    </div>

                    <!-- YEAR LEVEL -->
                    <div class="mb-3">
                        <label for="edit_year_level" class="form-label">Year Level</label>
                        <input type="number" class="form-control" id="edit_year_level" name="year_level" min="1" required>
                    </div>

                    <!-- SECTION LETTER -->
                    <div class="mb-3">
                        <label for="edit_section_name" class="form-label">Section Name (A, B...)</label>
                        <input type="text" class="form-control" id="edit_section_name" name="section_name" maxlength="1" required>
                    </div>

                    <!-- STATUS -->
                    <div class="mb-3">
                        <label for="edit_status" class="form-label">Status</label>
                        <select class="form-select" id="edit_status" name="status" required>
                            <option value="Active">Active</option>
                            <option value="Inactive">Inactive</option>
                        </select>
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
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
    var sectionsData = <?php echo $sections_json; ?>;

    // =====================================
    // CONFIRMATION DIALOGS
    // =====================================

    document.getElementById('addSectionForm').addEventListener('submit', function (e) {
        if (!confirm("Are you sure you want to add this new section?")) {
            e.preventDefault();
        }
    });

    document.getElementById('batchAddSectionForm').addEventListener('submit', function (e) {
        var count = document.getElementById('num_sections').value;
        if (!confirm("Are you sure you want to create " + count + " new sections?")) {
            e.preventDefault();
        }
    });

    document.getElementById('editSectionForm').addEventListener('submit', function (e) {
        if (!confirm("Are you sure you want to save changes to this section?")) {
            e.preventDefault();
        }
    });


    // =====================================
    // EDIT MODAL PREFILL
    // =====================================

    document.getElementById('editSectionModal').addEventListener('show.bs.modal', function (event) {

        var button = event.relatedTarget;
        var sectionId = button.getAttribute('data-id');
        var modal = this;

        modal.querySelector('#edit_section_code').value = "Loading...";

        var section = sectionsData.find(s => s.section_id == sectionId);

        if (section) {

            modal.querySelector('#edit_section_id').value = section.section_id;

            modal.querySelector('#edit_section_code').value = section.section_code;
            modal.querySelector('#edit_year_level').value = section.year_level;
            modal.querySelector('#edit_section_name').value = section.section_name;

            // Pre-select program
            var programSelect = modal.querySelector('#edit_program_id');
            programSelect.value = section.program_id;

            // Disable invalid programs (inactive or archived)
            [...programSelect.options].forEach(opt => {
                if (opt.disabled) opt.classList.add("text-muted");
            });

            // Set max year based on program duration
            var selectedOption = programSelect.selectedOptions[0];
            var duration = parseInt(selectedOption.dataset.duration) || 5;

            modal.querySelector('#edit_year_level').max = duration;

            // Set status
            modal.querySelector('#edit_status').value = section.status;

        } else {
            modal.querySelector('#edit_section_code').value = "Error loading data.";
        }
    });


    // =====================================
    // PROGRAM DURATION → MAX YEAR AUTO-UPDATE
    // =====================================

    function updateYearLimit(selectID, yearInputID) {
        var selectBox = document.getElementById(selectID);
        var yearBox = document.getElementById(yearInputID);

        if (!selectBox) return;

        selectBox.addEventListener('change', function() {
            var selected = selectBox.selectedOptions[0];
            var duration = parseInt(selected.dataset.duration) || 5;

            yearBox.max = duration;

            if (parseInt(yearBox.value) > duration) {
                yearBox.value = duration;
            }
        });

        // Initial setup
        var initial = selectBox.selectedOptions[0];
        if (initial) {
            yearBox.max = parseInt(initial.dataset.duration) || 5;
        }
    }

    updateYearLimit('program_id', 'year_level');
    updateYearLimit('batch_program_id', 'year_level_batch');
    updateYearLimit('edit_program_id', 'edit_year_level');


    // =====================================
    // DISABLE INVALID PROGRAM OPTIONS
    // =====================================
    function disableInvalidPrograms() {

        const selects = [
            document.getElementById('program_id'),
            document.getElementById('batch_program_id'),
            document.getElementById('edit_program_id')
        ];

        selects.forEach(select => {
            if (!select) return;

            [...select.options].forEach(opt => {
                if (opt.disabled) {
                    opt.classList.add("text-muted");
                }
            });
        });
    }

    disableInvalidPrograms();

</script>
