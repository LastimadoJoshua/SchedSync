<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php"); 
    exit(); 
}
include '../db_connect.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Instructors</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body>

  <!-- Full-width header -->
  <?php include '../menu-header-sidebar/header.php'; ?> 

  <div class="d-flex">
      <!-- Sidebar -->
      <?php include '../menu-header-sidebar/adminsidebar1.php'; ?> 

      <!-- Main content -->
      <div class="flex-grow-1 p-4">
       <?php if (isset($_GET['success']) && $_GET['success'] == 1): ?>
  <div class="alert alert-success alert-dismissible fade show" role="alert">
    Instructor added successfully!
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
  </div>
<?php elseif (isset($_GET['error']) && $_GET['error'] == 'duplicate_id'): ?>
  <div class="alert alert-danger alert-dismissible fade show" role="alert">
    Error: An instructor with this ID number already exists.
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
  </div>
<?php elseif (isset($_GET['error']) && $_GET['error'] == 'db'): ?>
  <div class="alert alert-danger alert-dismissible fade show" role="alert">
    Error: Something went wrong while saving. Please try again.
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
  </div>
<?php endif; ?>


        <div class="d-flex justify-content-between align-items-center mb-3">
          <h2>Instructors</h2>
          <div>
            <!-- Add Instructor button -->
            <button class="btn btn-primary me-2" data-bs-toggle="modal" data-bs-target="#addInstructorModal">
              <i class="bi bi-person-plus"></i> Add Instructor
            </button>

            <!-- Import Excel form -->
            <form action="import_instructor_excel.php" method="post" enctype="multipart/form-data" class="d-inline">
              <label class="btn btn-success mb-0">
                <i class="bi bi-file-earmark-excel"></i> Import Excel
                <input type="file" name="excel_file" accept=".xlsx,.xls" hidden onchange="this.form.submit()">
              </label>
            </form>
          </div>
        </div>

        <!-- Instructors Table -->
        <div class="table-responsive">
          <table class="table table-bordered table-hover align-middle">
            <thead class="table-dark">
              <tr>
                <th>Name</th>
                <th>Specializations</th>
                <th>Programs</th>
                <th>Availability</th>
                <th>Status</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php
              $sql = "
              SELECT 
                  i.instructor_id,
                  u.name AS instructor_name,
                  GROUP_CONCAT(DISTINCT s.specialization_name ORDER BY s.specialization_name SEPARATOR ', ') AS specializations,
                  GROUP_CONCAT(DISTINCT p.program_name ORDER BY p.program_name SEPARATOR ', ') AS programs,
                  GROUP_CONCAT(DISTINCT a.day_of_week ORDER BY FIELD(a.day_of_week, 'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday') SEPARATOR ', ') AS availability,
                  CASE 
                      WHEN i.archived = 1 THEN 'Archived'
                      ELSE 'Active'
                  END AS status
              FROM instructors i
              JOIN users u ON i.user_id = u.user_id
              LEFT JOIN instructor_specializations isp ON i.instructor_id = isp.instructor_id
              LEFT JOIN specialization s ON isp.specialization_id = s.specialization_id
              LEFT JOIN instructor_programs ip ON i.instructor_id = ip.instructor_id
              LEFT JOIN program p ON ip.program_id = p.program_id
              LEFT JOIN availability a ON i.instructor_id = a.instructor_id
              GROUP BY i.instructor_id, u.name, i.archived
              ";

              $result = $conn->query($sql);
              if ($result && $result->num_rows > 0) {
                  while ($row = $result->fetch_assoc()) {
                      echo "<tr>";
                      echo "<td>" . htmlspecialchars($row['instructor_name']) . "</td>";
                      echo "<td>" . htmlspecialchars($row['specializations'] ?? '-') . "</td>";
                      echo "<td>" . htmlspecialchars($row['programs'] ?? '-') . "</td>";
                      echo "<td>" . htmlspecialchars($row['availability'] ?? '-') . "</td>";
                      echo "<td>" . htmlspecialchars($row['status']) . "</td>";
                      echo "<td>
                              <a href='#' class='btn btn-sm btn-warning'><i class='bi bi-pencil'></i></a>
                              <a href='#' class='btn btn-sm btn-danger'><i class='bi bi-trash'></i></a>
                            </td>";
                      echo "</tr>";
                  }
              } else {
                  echo "<tr><td colspan='6' class='text-center'>No instructors found</td></tr>";
              }
              ?>
            </tbody>
          </table>
        </div>
      </div>
  </div>

  <!-- Add Instructor Modal -->
  <div class="modal fade" id="addInstructorModal" tabindex="-1" aria-labelledby="addInstructorModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
      <div class="modal-content">
        <form action="add_instructor.php" method="post">
          <div class="modal-header">
            <h5 class="modal-title" id="addInstructorModalLabel">Add Instructor</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label">Name</label>
                <input type="text" name="name" class="form-control" required>
              </div>
              <div class="col-md-6">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" required>
              </div>

              <div class="col-md-6">
                <label class="form-label">ID Number</label>
                <input type="text" name="id_number" class="form-control" required>
              </div>
              <div class="col-md-6">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control" required>
              </div>

              <div class="col-md-6">
                <label class="form-label">Specialization</label>
                <select name="specialization_id[]" class="form-select" multiple required>
                  <?php
                  $specResult = $conn->query("SELECT specialization_id, specialization_name FROM specialization");
                  while ($spec = $specResult->fetch_assoc()) {
                      echo "<option value='{$spec['specialization_id']}'>{$spec['specialization_name']}</option>";
                  }
                  ?>
                </select>
                <div class="form-text">Hold CTRL (Windows) or CMD (Mac) to select multiple</div>
              </div>

              <div class="col-md-6">
                <label class="form-label">Program</label>
                <select name="program_id[]" class="form-select" multiple required>
                  <?php
                  $progResult = $conn->query("SELECT program_id, program_name FROM program");
                  while ($prog = $progResult->fetch_assoc()) {
                      echo "<option value='{$prog['program_id']}'>{$prog['program_name']}</option>";
                  }
                  ?>
                </select>
              </div>

              <div class="col-12">
                <label class="form-label">Availability</label><br>
                <?php
                $days = ["Monday","Tuesday","Wednesday","Thursday","Friday","Saturday"];
                foreach ($days as $day) {
                    echo "<div class='form-check form-check-inline'>
                            <input class='form-check-input' type='checkbox' name='availability[]' value='{$day}'>
                            <label class='form-check-label'>{$day}</label>
                          </div>";
                }
                ?>
                <div class="form-check mt-2">
                  <input type="checkbox" class="form-check-input" id="everydayCheck">
                  <label class="form-check-label" for="everydayCheck">Everyday</label>
                </div>
              </div>

            </div>
          </div>
          <div class="modal-footer">
            <button type="submit" class="btn btn-primary">Save Instructor</button>
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <script>
  // Auto check all days if "Everyday" is selected
  document.getElementById('everydayCheck').addEventListener('change', function() {
      let checkboxes = document.querySelectorAll('input[name="availability[]"]');
      checkboxes.forEach(cb => cb.checked = this.checked);
  });
  </script>

</body>
</html>
