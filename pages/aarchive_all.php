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
  <title>Archived Records</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body>

<?php include '../menu-header-sidebar/header.php'; ?> 

<div class="d-flex">
<?php include '../menu-header-sidebar/adminsidebar1.php'; ?> 

<div class="flex-grow-1 p-4">

<div class="container">
    <h2 class="mb-4"><i class="bi bi-archive me-2"></i>Archived Records</h2>

    <!-- Bootstrap Tabs -->
    <ul class="nav nav-tabs" id="archiveTabs" role="tablist">
        <li class="nav-item"><a class="nav-link active" data-bs-toggle="tab" href="#programs">Programs</a></li>
        <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#curriculum">Curriculum</a></li>
        <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#subjects">Subjects</a></li>
        <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#sections">Sections</a></li>
        <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#users">Users</a></li>
        <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#instructors">Instructors</a></li>
        <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#specializations">Specializations</a></li>
    </ul>

    <div class="tab-content mt-3">

        <!-- PROGRAMS TAB -->
        <div class="tab-pane fade show active" id="programs">
            <?php 
            $programs = $conn->query("SELECT * FROM program WHERE archived = 1");
            include "tables/program_table.php";
            ?>
        </div>

        <!-- CURRICULUM TAB -->
        <div class="tab-pane fade" id="curriculum">
            <?php 
            $curriculum = $conn->query("SELECT * FROM curriculum WHERE archived = 1");
            include "tables/curriculum_table.php";
            ?>
        </div>

        <!-- SUBJECTS TAB -->
        <div class="tab-pane fade" id="subjects">
            <?php 
            $subjects = $conn->query("SELECT * FROM subjects WHERE archived = 1");
            include "tables/subjects_table.php";
            ?>
        </div>

        <!-- SECTIONS TAB -->
        <div class="tab-pane fade" id="sections">
            <?php 
            $sections = $conn->query("SELECT * FROM section WHERE status = 1");
            include "tables/section_table.php";
            ?>
        </div>

        <!-- USERS TAB -->
        <div class="tab-pane fade" id="users">
            <?php 
            $users = $conn->query("SELECT * FROM users WHERE archived = 1");
            include "tables/users_table.php";
            ?>
        </div>

        <!-- INSTRUCTORS TAB -->
        <div class="tab-pane fade" id="instructors">
            <?php 
            $instructors = $conn->query("SELECT * FROM instructors WHERE archived = 1");
            include "tables/instructors_table.php";
            ?>
        </div>

        <!-- SPECIALIZATIONS TAB -->
        <div class="tab-pane fade" id="specializations">
            <?php 
            $specializations = $conn->query("SELECT * FROM specialization WHERE archived = 1");
            include "tables/specialization_table.php";
            ?>
        </div>

    </div>
</div>

</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
