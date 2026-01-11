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
    width: 350px;
    background-color: #c6f1d6;
    padding: 1rem;
    display: flex;
    flex-direction: column;
    font-family: Arial, sans-serif;
    box-sizing: border-box;
    z-index: 1001;
    transition: width 0.3s ease;
}

/* === COLLAPSIBLE SIDEBAR === */
.sidebar.collapsed {
    width: 80px !important;
}

.sidebar.collapsed .user-text,
.sidebar.collapsed span {
    display: none !important;
}

.sidebar.collapsed a {
    justify-content: center !important;
}

.sidebar.collapsed a i {
    margin-right: 0 !important;
}

.sidebar.collapsed .user-info {
    justify-content: center;
}

.sidebar.collapsed .logout-btn i {
    margin-right: 0 !important;
}

.collapse-btn {
    position: absolute;
    top: 15px;
    right: -20px;
    background: #517b3d;
    color: white;
    border-radius: 50%;
    width: 35px;
    height: 35px;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    z-index: 2000;
    transition: 0.2s;
}

.sidebar.collapsed .collapse-btn i {
    transform: rotate(180deg);
}

/* === Section Containers === */
.user-section {
    margin-left: 1.5rem;
    padding: 1rem 1rem;
    margin-bottom: 1.5rem;
    margin-top: 1rem;
}

.nav-section {
    overflow: visible;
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

.user-text h5 {
    margin: 0;
    color: #333;
    font-weight: 600;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    max-width: 180px;
    display: block;
    font-size: 1rem;
}

.user-text small {
    color: #517b3d;
    font-weight: 400;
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
    justify-content: space-between;
    width: 100%;
    text-decoration: none;
    color: #333;
    font-weight: 500;
    padding: 0.8rem 1rem;
    border-radius: 0;
    transition: background-color 0.2s, color 0.2s;
    box-sizing: border-box;
}

.nav-section ul li a:hover {
    background-color: #a0be92ff;
    color: #24520fff;
}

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
    background-color: #c9ead7ff;
}

.nav-section ul ul li a {
    padding-left: 2.5rem;
    font-size: 0.9rem;
    background-color: #d8f7e5ff;
    border-bottom: 1px solid #839c8dff;
}

.nav-section ul ul li a:hover {
    background-color: #b8d4c3;
    color: #24520fff;
}

.nav-section ul ul li a.active {
    background-color: #7a9d6f;
    color: white;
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

/* === Hover to Expand === */
.sidebar:hover {
    width: 350px !important;
}

.sidebar:hover .user-text,
.sidebar:hover span {
    display: inline-block !important;
}

.sidebar:hover a {
    justify-content: flex-start !important;
}

.sidebar:hover a i {
    margin-right: 10px !important;
}

.sidebar:hover .user-info {
    justify-content: flex-start !important;
}

.sidebar:hover .logout-btn i {
    margin-right: 10px !important;
}

/* === MOBILE VIEW === */
@media (max-width: 768px) {
    .sidebar {
        top: auto;
        bottom: 0;
        left: 0;
        width: 100% !important;
        height: 70px;
        flex-direction: row;
        justify-content: space-around;
        align-items: center;
        padding: 0 0.5rem;
        background: linear-gradient(180deg, #c6f1d6 0%, #d4e7dc 100%);
        box-shadow: 0 -3px 15px rgba(0,0,0,0.15);
        border-top: 2px solid #a0be92ff;
    }

    .collapse-btn {
        display: none;
    }

    /* Hide user section completely on mobile */
    .user-section {
        display: none;
    }

    .nav-section {
        flex: 1;
        overflow-y: visible;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }

    .logout-section {
        margin: 0;
    }

    .nav-section ul {
        display: flex;
        flex-direction: row;
        justify-content: space-around;
        align-items: center;
        width: 100%;
        height: 100%;
        margin: 0;
        padding: 0;
        list-style: none;
        gap: 0.25rem;
    }

    .nav-section ul li {
        flex: 0 0 auto;
        display: flex;
        justify-content: center;
        align-items: center;
    }

    /* Hide text labels */
    .user-text, 
    .nav-section ul li a span, 
    .logout-btn span {
        display: none !important;
    }

    /* Mobile nav links */
    .nav-section ul li a,
    .logout-btn {
        display: flex;
        flex-direction: column;
        justify-content: center;
        align-items: center;
        width: 50px;
        height: 50px;
        padding: 0;
        background-color: transparent !important;
        border-radius: 12px;
        transition: all 0.3s ease;
        position: relative;
    }

    /* NAV ICONS - Enhanced */
    .nav-section ul li a i,
    .logout-btn i {
        font-size: 1.6rem;
        color: #517b3d;
        transition: all 0.3s ease;
        margin: 0 !important;
    }

    /* Hover effect */
    .nav-section ul li a:hover i,
    .logout-btn:hover i {
        transform: scale(1.15);
    }

    /* ACTIVE NAV ITEM - Enhanced */
    .nav-section ul li a.active {
        background: linear-gradient(135deg, #517b3d 0%, #6a9c52 100%) !important;
        box-shadow: 0 4px 10px rgba(81, 123, 61, 0.4);
    }

    .nav-section ul li a.active i {
        color: #ffffff !important;
    }

    /* Active indicator dot */
    .nav-section ul li a.active::after {
        content: '';
        position: absolute;
        bottom: 4px;
        width: 4px;
        height: 4px;
        background-color: #ffffff;
        border-radius: 50%;
    }

    /* LOGOUT ICON */
    .logout-btn {
        background-color: transparent !important;
    }

    .logout-btn i {
        color: #d9534f !important;
    }

    .logout-btn:hover {
        background: rgba(217, 83, 79, 0.1) !important;
    }

    .logout-btn:hover i {
        color: #c9302c !important;
    }

    /* Hide submenus on mobile */
    .nav-section ul ul {
        display: none !important;
    }

    /* Smooth scrollbar for nav if needed */
    .nav-section::-webkit-scrollbar {
        height: 3px;
    }

    .nav-section::-webkit-scrollbar-track {
        background: transparent;
    }

    .nav-section::-webkit-scrollbar-thumb {
        background: #a0be92ff;
        border-radius: 10px;
    }

    /* Disable hover expand on mobile */
    .sidebar:hover {
        width: 100% !important;
    }
}
</style>

<!-- === Sidebar Structure === -->
<div class="sidebar">

    <!-- COLLAPSE BUTTON -->
    <div class="collapse-btn" onclick="toggleSidebar()">
        <i class="bi bi-chevron-left"></i>
    </div>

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
          <li>
    <a href="<?=
        ($user_role === 'admin')
            ? $BASE_URL . '/dashboards/admindashboard.php'
            : $BASE_URL . '/dashboards/studentdashboard.php';
    ?>"
       class="<?php if (in_array($current_page, ['admindashboard.php', 'studentdashboard.php'])) echo 'active'; ?>">
        <i class="bi bi-speedometer2"></i>
        <span>Dashboard</span>
    </a>
</li>

        
          

            <?php if($user_role == 'admin'): ?>
                <!-- ADMIN ONLY MENU ITEMS -->
                  <li>
                <a href="<?= $BASE_URL ?>/requests/admin/view_requests.php" class="<?php if($current_page=='view_requests.php') echo 'active'; ?>">
                    <i class="bi bi-inbox"></i>
                    <span>My Requests</span>
                </a>
            </li>
                <li>
                    <a href="<?= $BASE_URL ?>/pages/programs.php" class="<?php if($current_page=='programs.php') echo 'active'; ?>">
                        <i class="bi bi-clipboard"></i>
                        <span>Programs</span>
                    </a>
                </li>
                <li>
                    <a href="<?= $BASE_URL ?>/pages/sections.php" class="<?php if($current_page=='sections.php') echo 'active'; ?>">
                        <i class="bi bi-grid"></i>
                        <span>Sections</span>
                    </a>
                </li>
                <li>
                    <a href="<?= $BASE_URL ?>/pages/roommanagement.php" 
                       class="<?php if(in_array($current_page, ['roommanagement.php','roomtypes.php','rooms.php'])) echo 'active'; ?>">
                        <i class="bi bi-door-closed"></i>
                        <span>Room Management</span>
                    </a>

                    <?php if(in_array($current_page, ['roommanagement.php','roomtypes.php','rooms.php'])): ?>
                        <ul>
                            <li>
                                <a href="<?= $BASE_URL ?>/pages/roomtypes.php" 
                                   class="<?php if($current_page=='roomtypes.php') echo 'active'; ?>">
                                   <i class="bi bi-tags"></i>
                                    <span>Room Types</span>
                                </a>
                            </li>
                            <li>
                                <a href="<?= $BASE_URL ?>/pages/rooms.php" 
                                   class="<?php if($current_page=='rooms.php') echo 'active'; ?>">
                                   <i class="bi bi-door-open"></i>
                                    <span>Rooms</span>
                                </a>
                            </li>
                        </ul>
                    <?php endif; ?>
                </li>

                <li>
                    <a href="<?= $BASE_URL ?>/pages/subject_management.php" 
                       class="<?php if(in_array($current_page, ['subject_management.php','subjects.php','curriculum.php'])) echo 'active'; ?>">
                        <i class="bi bi-book-half"></i>
                        <span>Subject Management</span>
                    </a>

                    <?php if(in_array($current_page, ['subject_management.php','subjects.php','curriculum.php'])): ?>
                        <ul>
                            <li>
                                <a href="<?= $BASE_URL ?>/pages/curriculum.php" 
                                   class="<?php if($current_page=='curriculum.php') echo 'active'; ?>">
                                   <i class="bi bi-journal-text"></i>
                                    <span>Curriculum</span>
                                </a>
                            </li>
                            <li>
                                <a href="<?= $BASE_URL ?>/pages/subjects.php" 
                                   class="<?php if($current_page=='subjects.php') echo 'active'; ?>">
                                   <i class="bi bi-journals"></i>
                                    <span>Subjects</span>
                                </a>
                            </li>
                        </ul>
                    <?php endif; ?>
                </li>

                <!-- USER MANAGEMENT MAIN ITEM -->
                <li>
                    <a href="<?= $BASE_URL ?>/pages/admin.php" 
                       class="<?php if(in_array($current_page, ['admin.php','students.php','instructors.php','specialization.php'])) echo 'active'; ?>">
                        <i class="bi bi-people"></i>
                        <span>User Management</span>
                    </a>

                    <!-- User Management Submenu -->
                    <?php if(in_array($current_page, ['admin.php','students.php','instructors.php','specialization.php'])): ?>
                        <ul>
                            <li>
                                <a href="<?= $BASE_URL ?>/pages/students.php" 
                                   class="<?php if($current_page=='students.php') echo 'active'; ?>">
                                   <i class="bi bi-mortarboard"></i>
                                    <span>Students</span>
                                </a>
                            </li>

                            <li>
                                <a href="<?= $BASE_URL ?>/pages/instructors.php" 
                                   class="<?php if($current_page=='instructors.php') echo 'active'; ?>">
                                   <i class="bi bi-person-video3"></i>
                                    <span>Instructors</span>
                                </a>
                            </li>

                            <li>
                                <a href="<?= $BASE_URL ?>/pages/specialization.php" 
                                   class="<?php if($current_page=='specialization.php') echo 'active'; ?>">
                                   <i class="bi bi-award"></i>
                                    <span>Specializations</span>
                                </a>
                            </li>
                        </ul>
                    <?php endif; ?>
                </li>

                <li>
                    <a href="<?= $BASE_URL ?>/pages/schedule_overview.php" class="<?php if($current_page=='schedule_overview.php') echo 'active'; ?>">
                        <i class="bi bi-calendar-week"></i>
                        <span>Schedule Manager</span>
                    </a>
                </li>

            <?php endif; ?>
  <li>
                <a href="<?= $BASE_URL ?>/pages/archived.php" class="<?php if($current_page=='archived.php') echo 'active'; ?>">
                    <i class="bi bi-archive"></i>
                    <span>Archives</span>
                </a>
            </li>

            <!-- CHANGE PASSWORD - Available to all roles -->
            <li>
                <a href="<?= $BASE_URL ?>/changepassword/change_password.php" class="<?php if($current_page=='change_password.php') echo 'active'; ?>">
                    <i class="bi bi-key"></i>
                    <span>Change Password</span>
                </a>
            </li>
        </ul>
    </div>

    <!-- 🚪 LOGOUT SECTION -->
  <div class="logout-section">
    <a href="<?= $BASE_URL ?>/logout.php" class="logout-btn" onclick="return confirm('Are you sure you want to log out?');">
        <i class="bi bi-box-arrow-right"></i>
        <span>Log Out</span>
    </a>
</div>
</div>

<script>
const sidebar = document.querySelector(".sidebar");

// Always start collapsed
sidebar.classList.add("collapsed");

// Disable click toggle since hover will handle expansion
function toggleSidebar() {
    // Do nothing or remove this entire function
}
</script>