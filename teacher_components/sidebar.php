<?php
// detect current page filename
$current_page = basename($_SERVER['PHP_SELF']);

// Get user role from session
$user_role = $_SESSION['role'];
?>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<?php
$BASE_URL = '/schedsync';
?>
<style>
    /* === Sidebar Wrapper === */
.sidebar {
    position: sticky;
    top: 0;
    left: 0;
    height: 100vh;
    width: 350px; /* thinner */
    background-color: #c6f1d6;
    padding: 1rem;
    display: flex;
    flex-direction: column;
    font-family: Arial, sans-serif;
    box-sizing: border-box;
    z-index: 1001;
}


    /* === Section Containers === */
    .user-section {
        margin-left: 1.5rem;
        padding: 1rem 1rem;
        margin-bottom: 1.5rem;
        margin-top: 1rem;
    }

   .nav-section {
    overflow: visible; /* removes scrolling */
}

    .logout-section {
        margin-top: auto;
        margin-bottom: 2.5rem;
    }

    /* === Profile === */
    .user-info {
        display: flex;
        align-items: center;
    }

    .user-info i {
        font-size: 2.5rem;
        color: #517b3d;
        margin-right: 15px;
    }

    .user-info h6 {
        margin: 0;
        color: #333;
        font-weight: 600;
    }

    .user-info small {
        color: #517b3d;
    }

    /* ================= USER TEXT ================= */
    .user-text h6, .user-text small {
        margin: 0;
        color: #333;
        font-weight: 600;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        max-width: 150px;
        display: block;
        font-size: 0.9rem;
    }

    .user-text h6.long-name {
        font-size: 0.75rem;
    }

    /* === Navigation === */
    .nav-section ul {
        list-style: none;
        padding: 0;
        margin: 0;
    }

    .nav-section ul li {
        margin: 0;
    }

    .nav-section ul li a {
        display: flex;
        align-items: center;
        width: 100%;
        text-decoration: none;
        color: #333;
        font-weight: 500;
        padding: 0.8rem 1rem;
        border-radius: 0;
        transition: background-color 0.2s, color 0.2s;
        box-sizing: border-box;
    }

    .nav-section ul li a:hover,
    .nav-section ul li a.active {
        background-color: #517b3d;
        color: white;
    }

    .nav-section ul li a i {
        margin-right: 10px;
        font-size: 1.2rem;
    }

    /* Submenu styling */
    .nav-section ul ul {
        padding-left: 0;
    }

    .nav-section ul ul li a {
        padding-left: 2.5rem;
        font-size: 0.9rem;
    }

    /* === Logout Button === */
    .logout-btn {
        display: block;
        width: 100%;
        text-decoration: none;
        background-color: #d9534f;
        padding: 0.8rem 1rem;
        color: white;
        font-weight: 600;
        transition: background-color 0.2s;
    }

    .logout-btn:hover {
        background-color: #c9302c;
    }

    /* === MOBILE VIEW === */
    @media (max-width: 768px) {
        .sidebar {
            top: auto;
            bottom: 0;
            left: 0;
            width: 100%;
            height: 60px;
            flex-direction: row;
            justify-content: space-between;
            padding: 0;
            background-color: #f2f8f4ff;
            box-shadow: 0 -2px 5px rgba(0,0,0,0.1);
        }

        .user-section, .nav-section, .logout-section {
            flex: 1;
            display: flex;
            justify-content: center;
            align-items: center;
            margin: 0;
            padding: 0;
        }

        .nav-section ul {
            display: flex;
            flex-direction: row;
            justify-content: space-between;
            width: 100%;
            margin: 0;
            padding: 0;
            list-style: none;
        }

        .nav-section ul li {
            flex: 1;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .user-text, .nav-section ul li a span, .logout-btn span {
            display: none;
        }

        .nav-section ul li a,
        .logout-btn {
            display: flex;
            justify-content: center;
            align-items: center;
            width: 100%;
            height: 100%;
            padding: 0;
            background-color: transparent !important;
            color: inherit;
        }

        .nav-section ul li a i,
        .user-info i {
            font-size: 1.5rem;
            color: #517b3d;
            border-radius: 50%;
            transition: all 0.2s;
        }

        .nav-section ul li a.active i {
            background-color: #517b3d;
            color: #ffffff;
            padding: 0.5rem;
        }

        .logout-btn i {
            background-color: transparent;
            color: #d9534f;
            padding: 0.5rem;
        }
    }
</style>

<!-- === Sidebar Structure === -->
<div class="sidebar">

    <!-- 🧍 USER SECTION -->
    <div class="user-section">
        <div class="user-info">
            <i class="bi bi-person-circle"></i>
            <div class="user-text">
                <h5><span><?php echo $_SESSION['first_name'] . ' ' . $_SESSION['last_name']; ?></span></h5>
                <small><span><?php echo ucfirst($_SESSION['role']); ?></span></small>
            </div>
        </div>
    </div>

    <!-- NAVIGATION SECTION -->
    <div class="nav-section">
        <ul>
            <!-- Dashboard - Available to all roles -->
           
             <?php if($user_role == 'instructor'): ?>
    
        <li>
            <a href="<?= $BASE_URL ?>/teachers/dashboard.php" class="<?= $current_page === 'dashboard.php' ? 'active' : '' ?>">
                <i class="bi bi-speedometer2"></i>
                <span>Dashboard</span>
            </a>
        </li>
        <li>
            <a href="<?= $BASE_URL ?>/teachers/roomoverview.php" class="<?= $current_page === 'roomoverview.php' ? 'active' : '' ?>">
                <i class="bi bi-door-open"></i>
                <span>Room Overview</span>
            </a>
        </li>
        <li>
          <a href="<?= $BASE_URL ?>/requests/teachers/my_requests.php" class="<?= $current_page === 'my_requests.php' ? 'active' : '' ?>">
                <i class="bi bi-file-earmark-text"></i>
                <span>My Requests</span>
            </a>
        </li>
        <li>
           <a href="<?= $BASE_URL ?>/teachers/subjectandsection.php" class="<?= $current_page === 'subjectandsection.php' ? 'active' : '' ?>">
                <i class="bi bi-book-half"></i>
                <span>Subject & Section Overview</span>
            </a>
        </li>
         <li>
          <a href="<?= $BASE_URL ?>/pages/Schedule_overview.php" class="<?= $current_page === 'schedule_overview.php' ? 'active' : '' ?>">
                <i class="bi bi-book-half"></i>
                <span>Schedules of Sections</span>
            </a>
        </li>
                
<?php endif; ?>


            <?php if($user_role == 'admin'): ?>
                <!-- ADMIN ONLY MENU ITEMS -->
                <li>
                    <a href="../pages/programs.php" class="<?php if($current_page=='programs.php') echo 'active'; ?>">
                        <i class="bi bi-clipboard"></i>
                        <span>Programs</span>
                    </a>
                </li>
                <li>
                    <a href="../pages/sections.php" class="<?php if($current_page=='sections.php') echo 'active'; ?>">
                        <i class="bi bi-grid"></i>
                        <span>Sections</span>
                    </a>
                </li>
                <li>
                    <a href="../pages/roommanagement.php" 
                       class="<?php if(in_array($current_page, ['roommanagement.php','roomtypes.php','rooms.php'])) echo 'active'; ?>">
                        <i class="bi bi-door-closed"></i>
                        <span>Room Management</span>
                    </a>

                    <?php if(in_array($current_page, ['roommanagement.php','roomtypes.php','rooms.php'])): ?>
                        <ul>
                            <li>
                                <a href="../pages/roomtypes.php" 
                                   class="<?php if($current_page=='roomtypes.php') echo 'active'; ?>">
                                    <span>Room Types</span>
                                </a>
                            </li>
                            <li>
                                <a href="../pages/rooms.php" 
                                   class="<?php if($current_page=='rooms.php') echo 'active'; ?>">
                                    <span>Rooms</span>
                                </a>
                            </li>
                        </ul>
                    <?php endif; ?>
                </li>

                <li>
                    <a href="../pages/subject_management.php" 
                       class="<?php if(in_array($current_page, ['subject_management.php','specialization.php','subjects.php','curriculum.php'])) echo 'active'; ?>">
                        <i class="bi bi-book"></i>
                        <span>Subject Management</span>
                    </a>

                    <?php if(in_array($current_page, ['subject_management.php','specialization.php','subjects.php','curriculum.php'])): ?>
                        <ul>
                            <li>
                                <a href="../pages/curriculum.php" 
                                   class="<?php if($current_page=='curriculum.php') echo 'active'; ?>">
                                    <span>Curriculum</span>
                                </a>
                            </li>
                            <li>
                                <a href="../pages/specialization.php" 
                                   class="<?php if($current_page=='specialization.php') echo 'active'; ?>">
                                    <span>Specialization</span>
                                </a>
                            </li>
                            <li>
                                <a href="../pages/subjects.php" 
                                   class="<?php if($current_page=='subjects.php') echo 'active'; ?>">
                                    <span>Subjects</span>
                                </a>
                            </li>
                        </ul>
                    <?php endif; ?>
                </li>

                <li>
                    <a href="../pages/user_management.php" 
                       class="<?php if(in_array($current_page, ['user_management.php','users.php','instructors.php'])) echo 'active'; ?>">
                        <i class="bi bi-people"></i>
                        <span>Users Management</span>
                    </a>

                    <?php if(in_array($current_page, ['user_management.php','users.php','instructors.php'])): ?>
                        <ul>
                            <li>
                                <a href="../pages/users.php" 
                                   class="<?php if($current_page=='users.php') echo 'active'; ?>">
                                    <i class="bi bi-people"></i>
                                    <span>Users</span>
                                </a>
                            </li>
                            <li>
                                <a href="../pages/instructors.php" 
                                   class="<?php if($current_page=='instructors.php') echo 'active'; ?>">
                                    <i class="bi bi-person-workspace"></i>
                                    <span>Instructors</span>
                                </a>
                            </li>
                        </ul>
                    <?php endif; ?>
                </li>

                <li>
                    <a href="../pages/schedulemanager.php" class="<?php if($current_page=='schedulemanager.php') echo 'active'; ?>">
                        <i class="bi bi-calendar-week"></i>
                        <span>Schedule Manager</span>
                    </a>
                </li>

            <?php endif; ?>
           
            <!-- CHANGE PASSWORD - Available to all roles -->
            <li>
                <a href="../changepassword/change_password.php" class="<?php if($current_page=='change_password.php') echo 'active'; ?>">
                    <i class="bi bi-key"></i>
                    <span>Change Password</span>
                </a>
            </li>
        </ul>
    </div>

    <!-- 🚪 LOGOUT SECTION -->
    <div class="logout-section">
        <a href="../logout.php" class="logout-btn">
            <i class="bi bi-box-arrow-right"></i>
            <span>Log Out</span>
        </a>
    </div>

</div>