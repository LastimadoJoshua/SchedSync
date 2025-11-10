<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php"); 
    exit(); 
}
// This file MUST define the MySQLi connection object $conn:
include '../db_connect.php'; 

// Include the CRUD logic and functions
// Make sure this file is in the same directory as sections.php
include 'functions.php'; 

// Fetch data for the page, passing the $conn object
$sections = get_sections($conn);   
$programs = get_programs($conn);   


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
                <div class="alert alert-<?php echo ($_GET['status_msg'] == 'success') ? 'success' : 'danger'; ?> alert-dismissible fade show" role="alert">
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
                                    <?php 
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
                                    $current_sort = $_GET['sort'] ?? 'year_level';
                                    $current_order = $_GET['order'] ?? 'asc';
                                    ?>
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
                                                
                                                <form method="POST" action="functions.php" style="display:inline;" onsubmit="return confirm('Are you sure you want to set section <?php echo $section['section_code']; ?> to INACTIVE?');">
                                                    <input type="hidden" name="action" value="archive">
                                                    <input type="hidden" name="section_id" value="<?php echo $section['section_id']; ?>">
                                                    <button type="submit" class="btn p-0 bg-transparent border-0" title="Set to Inactive">
                                                        <i class="bi bi-download action-icon archive-icon"></i> 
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
      <form method="POST" action="functions.php">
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
            
            <p class="alert alert-info py-2"><i class="bi bi-info-circle-fill"></i> Section Name (A, B, C...) will be auto-generated.</p>

        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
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
      <form method="POST" action="functions.php">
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
    <label for="num_sections" class="form-label">Number of Sections to Add</label>
    <input type="number" class="form-control" id="num_sections" name="num_sections" min="1" max="26" required>
    <div class="form-text">e.g., Enter '4' to create the next 4 sections (B, C, D, E).</div>
</div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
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
      <form method="POST" action="functions.php">
        <div class="modal-body">
            <input type="hidden" name="action" value="edit_section">
            <input type="hidden" name="section_id" id="edit_section_id">
            
            <div class="mb-3">
                <label class="form-label">Section Code</label>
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
                <label for="edit_section_name" class="form-label">Section Name</label>
                <input type="text" class="form-control" id="edit_section_name" name="section_name" required>
            </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
          <button type="submit" class="btn btn-warning">Save Changes</button>
        </div>
      </form>
    </div>
  </div>
</div>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // JavaScript/AJAX to handle the prefilling of the Edit Modal
    document.getElementById('editSectionModal').addEventListener('show.bs.modal', function (event) {
        var button = event.relatedTarget;
        var sectionId = button.getAttribute('data-id');
        var modal = this;

        // Reset previous data
        modal.querySelector('#edit_section_code').value = 'Loading...';

        // --- Mock Data Retrieval ---
        // For production, replace this with an AJAX call to a dedicated PHP script 
        // (e.g., fetch_section.php?id=...) for security and efficiency.
        var sectionsData = <?php echo json_encode($sections); ?>;
        var section = sectionsData.find(s => s.section_id == sectionId);
        
        if (section) {
            modal.querySelector('#edit_section_id').value = section.section_id;
            modal.querySelector('#edit_section_code').value = section.section_code;
            modal.querySelector('#edit_year_level').value = section.year_level;
            modal.querySelector('#edit_section_name').value = section.section_name;
            // Set the correct program in the dropdown
            modal.querySelector('#edit_program_id').value = section.program_id; 
        } else {
            modal.querySelector('#edit_section_code').value = 'Error loading data.';
        }
        // --- End of Mock Data Retrieval ---
    });
</script>

</body>
</html>