<?php
// detect current page filename
$current_page = basename($_SERVER['PHP_SELF']);
?>

<div class="d-flex flex-column flex-shrink-0 p-3" style="width: 250px; min-height: 100vh; background-color: #b7e3c0;">
    <!-- User info -->
    <div class="mb-4 text-center">
        <i class="bi bi-person-circle" style="font-size: 3rem;"></i>
        <p class="fw-bold mb-0">User name</p>
        <small class="text-muted">Admin</small>
    </div>

    <!-- Menu -->
    <ul class="nav nav-pills flex-column mb-auto">
        <li class="nav-item">
            <a href="../dashboards/admindashboard.php" 
               class="nav-link <?php if($current_page=='dashboards/admindashboard.php') echo 'active'; ?>">
               <i class="bi bi-house"></i> Dashboard
            </a>
        </li>
        <li>
            <a href="../pages/programs.php" 
               class="nav-link <?php if($current_page=='programs.php') echo 'active'; ?>">
               <i class="bi bi-clipboard"></i> Programs
            </a>
        </li>
        <li>
            <a href="../pages/rooms.php" 
               class="nav-link <?php if($current_page=='rooms.php') echo 'active'; ?>">
               <i class="bi bi-door-closed"></i> Room Management
            </a>
        </li>
        <li>
            <a href="../pages/subjects.php" 
               class="nav-link <?php if($current_page=='subjects.php') echo 'active'; ?>">
               <i class="bi bi-book"></i> Subjects
            </a>
        </li>
        <li>
            <a href="../pages/sections.php" 
               class="nav-link <?php if($current_page=='sections.php') echo 'active'; ?>">
               <i class="bi bi-grid"></i> Section
            </a>
        </li>
        <li>
            <a href="../pages/instructors.php" 
               class="nav-link <?php if($current_page=='instructors.php') echo 'active'; ?>">
               <i class="bi bi-person-workspace"></i> Instructor
            </a>
        </li>
        <li>
            <a href="../pages/users.php" 
               class="nav-link <?php if($current_page=='users.php') echo 'active'; ?>">
               <i class="bi bi-people"></i> Users
            </a>
        </li>
        <li>
            <a href="../pages/schedules.php" 
               class="nav-link <?php if($current_page=='schedules.php') echo 'active'; ?>">
               <i class="bi bi-calendar-week"></i> Schedule Manager
            </a>
        </li>
    </ul>

    <!-- Logout -->
    <div class="mt-auto">
        <a href="../index.php" class="btn w-100 text-white" style="background-color:#d9534f;">
            <i class="bi bi-box-arrow-left"></i> Log out
        </a>
    </div>
</div>

<!-- Bootstrap CSS + Icons (if not already included in header.php) -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">

<style>
    .nav-link {
        color: #000;
        background-color: #d7f5dc;
        margin-bottom: 5px;
    }
    .nav-link:hover {
        background-color: #9cc69b;
        color: white;
    }
    .nav-link.active {
        background-color: #4d734f !important;
        color: white !important;
    }
</style>
