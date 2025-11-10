<?php
// 1. Session and Security Check
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php"); 
    exit(); 
}

// 2. Database Connection
include '../db_connect.php'; 

// 3. Helper Functions
// Helper function to fetch program code and name by its ID.
function getProgramById($conn, $program_id) {
    $stmt = $conn->prepare("SELECT program_code, program_name FROM program WHERE program_id = ?");
    if (!$stmt) return null;
    $stmt->bind_param("i", $program_id);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res->fetch_assoc();
    $stmt->close();
    return $row;
}

// Helper function for sorting links
function getSortLink($column, $current_sort, $current_order) {
    $new_order = ($current_sort == $column && $current_order == 'asc') ? 'desc' : 'asc';
    $icon = ($current_sort == $column) ? ($current_order == 'asc' ? 'bi-sort-up-alt' : 'bi-sort-down-alt') : 'bi-sort-down';
    
    $params = array_merge($_GET, ['sort' => $column, 'order' => $new_order]);
    unset($params['status_msg'], $params['message']); 
    
    $query_string = http_build_query($params);

    return "<a href='?$query_string' class='text-decoration-none text-dark'>
                 <span class='me-1'>" . ucwords(str_replace('_', ' ', $column)) . "</span>
                 <i class='bi $icon'></i>
             </a>";
}


// 4. CRUD Logic (Handling POST Requests for CUD operations)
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
                // Determine the next section letter (NO LIMIT CHECK HERE)
                $stmt = $conn->prepare("SELECT section_name FROM section WHERE program_id = ? AND year_level = ? ORDER BY section_name DESC LIMIT 1 FOR UPDATE");
                $stmt->bind_param("ii", $program_id, $year_level);
                $stmt->execute();
                $res = $stmt->get_result();
                $last = $res->fetch_assoc();
                $stmt->close();

                $next_ord = $last ? ord(strtoupper(substr($last['section_name'], -1))) + 1 : ord('A');

                // Removed: if ($next_ord > ord('G')) { throw new Exception("Maximum section reached (A-G) for this program/year."); }

                $next_letter = chr($next_ord);
                $prog = getProgramById($conn, $program_id);
                if (!$prog) throw new Exception("Program not found.");

                $section_name = $next_letter;
                $section_code = $prog['program_code'] . '-' . $year_level . $section_name;

                $ins = $conn->prepare("INSERT INTO section (program_id, year_level, section_name, section_code, status) VALUES (?, ?, ?, ?, 'Active')");
                $ins->bind_param("iiss", $program_id, $year_level, $section_name, $section_code);
                if (!$ins->execute()) {
                    throw new Exception("Insert failed: " . $ins->error);
                }
                $ins->close();

                $conn->commit();
                $status_msg = 'success';
                $message = 'Section ' . $section_code . ' added successfully!';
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
                // Determine the starting letter
                $stmt = $conn->prepare("SELECT section_name FROM section WHERE program_id = ? AND year_level = ? ORDER BY section_name DESC LIMIT 1 FOR UPDATE");
                $stmt->bind_param("ii", $program_id, $year_level);
                $stmt->execute();
                $res = $stmt->get_result();
                $last = $res->fetch_assoc();
                $stmt->close();

                $next_ord = $last ? ord(strtoupper(substr($last['section_name'], -1))) + 1 : ord('A');
                $prog = getProgramById($conn, $program_id);
                if (!$prog) throw new Exception("Program not found.");

                $ins = $conn->prepare("INSERT INTO section (program_id, year_level, section_name, section_code, status) VALUES (?, ?, ?, ?, 'Active')");
                $inserted_count = 0;

                for ($i = 0; $i < $count; $i++) {
                    // Removed: if ($next_ord > ord('G')) { throw new Exception("Reached maximum section letter 'G'; added {$inserted_count} sections."); }
                    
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
                $status_msg = 'success';
                $message = $inserted_count . ' sections added successfully!';
            } catch (Exception $e) {
                $conn->rollback();
                $status_msg = 'danger';
                $message = $e->getMessage();
            }
        }
    }

    // --- Update: Edit section ---
    if ($action === 'edit_section') {
        $section_id = intval($_POST['section_id'] ?? 0);
        $program_id = intval($_POST['program_id'] ?? 0);
        $year_level = intval($_POST['year_level'] ?? 0);
        $section_name = strtoupper(substr($_POST['section_name'] ?? '', 0, 1));
        $status = ($_POST['status'] ?? 'Active') === 'Inactive' ? 'Inactive' : 'Active'; 

        $prog = getProgramById($conn, $program_id);
        if (!$prog) {
            $status_msg = 'danger';
            $message = "Program not found.";
        } else {
            $section_code = $prog['program_code'] . '-' . $year_level . $section_name;
            
            $stmt = $conn->prepare("UPDATE section SET program_id = ?, year_level = ?, section_name = ?, section_code = ?, status = ? WHERE section_id = ?");
            $stmt->bind_param("issssi", $program_id, $year_level, $section_name, $section_code, $status, $section_id);
            if ($stmt->execute()) {
                $stmt->close();
                $status_msg = 'success';
                $message = "Section " . $section_code . " updated successfully!";
            } else {
                $status_msg = 'danger';
                $message = "Update failed: " . $stmt->error;
            }
        }
    }

    // --- Delete/Inactivate: Archive (set to Inactive) ---
    if ($action === 'archive') {
        $id = intval($_POST['section_id'] ?? 0);
        $stmt = $conn->prepare("UPDATE section SET status='Inactive' WHERE section_id = ?");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            $status_msg = 'success';
            $message = "Section successfully archived (set to Inactive).";
        } else {
            $status_msg = 'danger';
            $message = "Archiving failed: " . $stmt->error;
        }
        $stmt->close();
    }
    
    // Redirect after POST
    if ($status_msg) {
        header("Location: sections.php?status_msg=" . urlencode($status_msg) . "&message=" . urlencode($message));
        exit;
    }
}


// 5. Data Fetching (Read operations)
function get_programs($conn) {
    $programs = [];
    $pr = $conn->query("SELECT program_id, program_code, program_name FROM program ORDER BY program_name");
    if ($pr) {
        while ($row = $pr->fetch_assoc()) {
            $programs[] = $row;
        }
    }
    return $programs;
}

function get_sections($conn) {
    $q = "
        SELECT 
            s.section_id, s.program_id, p.program_code, p.program_name, 
            s.year_level, s.section_name, s.section_code, s.status
        FROM section s
        JOIN program p ON s.program_id = p.program_id
        ORDER BY p.program_name, s.year_level, s.section_name
    ";
    
    $sections = [];
    $res = $conn->query($q);
    if ($res) {
        while ($r = $res->fetch_assoc()) {
            $sections[] = $r;
        }
    }
    return $sections;
}

// Fetch data for the page
$sections = get_sections($conn);   
$programs = get_programs($conn);   
$sections_json = json_encode($sections);

// Get current sort/order for the table header links
$current_sort = $_GET['sort'] ?? 'program_name'; 
$current_order = $_GET['order'] ?? 'asc';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Sections</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .custom-table-header {
            background-color: #f8f9fa;
        }
        .action-icon {
            cursor: pointer;
            font-size: 1.1rem;
            margin: 0 3px;
        }
        .edit-icon { color: orange; }
        .archive-icon { color: #dc3545; }
        .active-status { color: #198754; font-weight: bold; }
        .inactive-status { color: #6c757d; font-weight: bold; }
    </style>
</head>
<body>

    <?php include '../menu-header-sidebar/header.php'; ?> 

    <div class="d-flex">
        <?php include '../menu-header-sidebar/adminsidebar1.php'; ?> 

        <div class="flex-grow-1 p-4">
            
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2 class="mb-0">Section</h2>
                    <p class="text-muted">Manage sections</p>
                </div>
                <div>
                    <button class="btn btn-success me-2" data-bs-toggle="modal" data-bs-target="#addSectionModal">
                        <i class="bi bi-plus-circle"></i> Add Section
                    </button>
                    <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#batchAddSectionModal">
                        <i class="bi bi-plus-circle-fill"></i> Batch Add Section
                    </button>
                </div>
            </div>

            <?php if (isset($_GET['status_msg'])): ?>
                <div class="alert alert-<?php echo htmlspecialchars($_GET['status_msg']); ?> alert-dismissible fade show" role="alert">
                    <?php echo htmlspecialchars(urldecode($_GET['message'] ?? 'Action successful.')); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <div class="card shadow-sm">
                <div class="card-body">
                    <h4 class="card-title">Sections</h4>
                    <div class="d-flex justify-content-end mb-3">
                        <form method="GET" class="d-flex">
                            <input type="text" name="search" class="form-control me-2" placeholder="Search about sections..." value="<?php echo htmlspecialchars($_GET['search'] ?? ''); ?>">
                            <button type="submit" class="btn btn-outline-secondary"><i class="bi bi-search"></i></button>
                        </form>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="custom-table-header">
                                <tr>
                                    <th scope="col"><?php echo getSortLink('section_code', $current_sort, $current_order); ?></th>
                                    <th scope="col"><?php echo getSortLink('program_name', $current_sort, $current_order); ?></th>
                                    <th scope="col"><?php echo getSortLink('year_level', $current_sort, $current_order); ?></th>
                                    <th scope="col"><?php echo getSortLink('section_name', $current_sort, $current_order); ?></th>
                                    <th scope="col"><?php echo getSortLink('status', $current_sort, $current_order); ?></th>
                                    <th scope="col">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($sections) > 0): ?>
                                    <?php foreach ($sections as $section): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($section['section_code']); ?></td>
                                            <td><?php echo htmlspecialchars($section['program_name']); ?></td>
                                            <td><?php echo htmlspecialchars($section['year_level']); ?></td>
                                            <td><?php echo htmlspecialchars($section['section_name']); ?></td>
                                            <td>
                                                <span class="<?php echo $section['status'] == 'Active' ? 'active-status' : 'inactive-status'; ?>">
                                                    <?php echo htmlspecialchars($section['status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <i class="bi bi-pencil-square action-icon edit-icon" 
                                                    data-bs-toggle="modal" 
                                                    data-bs-target="#editSectionModal"
                                                    data-id="<?php echo $section['section_id']; ?>"
                                                    title="Edit"></i>
                                                
                                                <form method="POST" action="sections.php" style="display:inline;" onsubmit="return confirm('⚠️ WARNING: Are you sure you want to set section <?php echo $section['section_code']; ?> to INACTIVE? You can restore it later.');">
                                                    <input type="hidden" name="action" value="archive">
                                                    <input type="hidden" name="section_id" value="<?php echo $section['section_id']; ?>">
                                                    <button type="submit" class="btn p-0 bg-transparent border-0" title="Set to Inactive">
                                                        <i class="bi bi-archive action-icon archive-icon"></i> 
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6" class="text-center">No active sections found.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            
        </div>
    </div>

<div class="modal fade" id="addSectionModal" tabindex="-1" aria-labelledby="addSectionModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title" id="addSectionModalLabel"><i class="bi bi-plus-circle me-2"></i>Add New Section (Auto-Name)</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="sections.php" id="addSectionForm">
                <div class="modal-body">
                    <input type="hidden" name="action" value="add_section">
                    
                    <div class="mb-3">
                        <label for="program_id" class="form-label">Program</label>
                        <select class="form-select" id="program_id" name="program_id" required>
                            <option value="" disabled selected>Select Program</option>
                            <?php foreach ($programs as $program): ?>
                                <option value="<?php echo $program['program_id']; ?>">
                                    <?php echo htmlspecialchars($program['program_name']); ?> (<?php echo htmlspecialchars($program['program_code']); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="year_level" class="form-label">Year Level</label>
                        <input type="number" class="form-control" id="year_level" name="year_level" min="1" max="5" required>
                    </div>
                    
                    <p class="alert alert-info py-2"><i class="bi bi-info-circle-fill"></i> Section Name (A, B, C...) will be auto-generated based on the last section for this Program/Year.</p>

                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">Save Section</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="batchAddSectionModal" tabindex="-1" aria-labelledby="batchAddSectionModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title" id="batchAddSectionModalLabel"><i class="bi bi-plus-circle-fill me-2"></i>Batch Add Sections</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="sections.php" id="batchAddSectionForm">
                <div class="modal-body">
                    <input type="hidden" name="action" value="batch_add_section">

                    <div class="mb-3">
                        <label for="batch_program_id" class="form-label">Program</label>
                        <select class="form-select" id="batch_program_id" name="batch_program_id" required>
                            <option value="" disabled selected>Select Program</option>
                            <?php foreach ($programs as $program): ?>
                                <option value="<?php echo $program['program_id']; ?>">
                                    <?php echo htmlspecialchars($program['program_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="year_level_batch" class="form-label">Year Level</label>
                        <input type="number" class="form-control" id="year_level_batch" name="year_level" min="1" max="5" required>
                    </div>
                    <div class="mb-3">
                        <label for="num_sections" class="form-label">Number of Sections to Add</label>
                        <input type="number" class="form-control" id="num_sections" name="num_sections" min="1" required>
                        <div class="form-text">e.g., Enter '4' to create the next 4 sections (B, C, D, E).</div>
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

<div class="modal fade" id="editSectionModal" tabindex="-1" aria-labelledby="editSectionModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title" id="editSectionModalLabel"><i class="bi bi-pencil-square me-2"></i>Edit Section</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="sections.php" id="editSectionForm">
                <div class="modal-body">
                    <input type="hidden" name="action" value="edit_section">
                    <input type="hidden" name="section_id" id="edit_section_id">
                    
                    <div class="mb-3">
                        <label class="form-label">Section Code (Preview)</label>
                        <input type="text" class="form-control" id="edit_section_code" disabled>
                    </div>
                    
                    <div class="mb-3">
                        <label for="edit_program_id" class="form-label">Program</label>
                        <select class="form-select" id="edit_program_id" name="program_id" required>
                            <?php foreach ($programs as $program): ?>
                                <option value="<?php echo $program['program_id']; ?>">
                                    <?php echo htmlspecialchars($program['program_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="edit_year_level" class="form-label">Year Level</label>
                        <input type="number" class="form-control" id="edit_year_level" name="year_level" required>
                    </div>
                    <div class="mb-3">
                        <label for="edit_section_name" class="form-label">Section Name (e.g., A, B)</label>
                        <input type="text" class="form-control" id="edit_section_name" name="section_name" maxlength="1" required>
                    </div>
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
                    <button type="submit" class="btn btn-warning">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Data retrieved from PHP and encoded into JavaScript
    var sectionsData = <?php echo $sections_json; ?>;
    
    // ===================================
    // CONFIRMATION DIALOGS (Client Side)
    // ===================================

    // 1. Single Add Confirmation
    document.getElementById('addSectionForm').addEventListener('submit', function (e) {
        if (!confirm("Are you sure you want to add this new section?")) {
            e.preventDefault();
        }
    });

    // 2. Batch Add Confirmation
    document.getElementById('batchAddSectionForm').addEventListener('submit', function (e) {
        var count = document.getElementById('num_sections').value;
        if (!confirm("Are you sure you want to create " + count + " new sections in a batch?")) {
            e.preventDefault();
        }
    });

    // 3. Edit Confirmation
    document.getElementById('editSectionForm').addEventListener('submit', function (e) {
        if (!confirm("Are you sure you want to save changes to this section?")) {
            e.preventDefault();
        }
    });


    // ===================================
    // EDIT MODAL PREFILL
    // ===================================

    document.getElementById('editSectionModal').addEventListener('show.bs.modal', function (event) {
        var button = event.relatedTarget;
        var sectionId = button.getAttribute('data-id');
        var modal = this;

        modal.querySelector('#edit_section_code').value = 'Loading...';

        var section = sectionsData.find(s => s.section_id == sectionId);
        
        if (section) {
            modal.querySelector('#edit_section_id').value = section.section_id;
            modal.querySelector('#edit_section_code').value = section.section_code;
            modal.querySelector('#edit_year_level').value = section.year_level;
            modal.querySelector('#edit_section_name').value = section.section_name;
            modal.querySelector('#edit_program_id').value = section.program_id; 
            modal.querySelector('#edit_status').value = section.status;
        } else {
            modal.querySelector('#edit_section_code').value = 'Error loading data.';
        }
    });
</script>

</body>
</html>