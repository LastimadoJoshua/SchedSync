<?php
// detect current page filename
$current_page = basename($_SERVER['PHP_SELF']);
?>

<div id="sidebar" class="d-flex flex-column p-3">
    <div class="user-info d-flex align-items-center mb-4">
    <i class="bi bi-person-circle" style="font-size: 3rem; margin-right: 10px;"></i>
    <div>
        <h5 class="fw-bold mb-0">
            <?php echo $_SESSION['name']; ?>
        </h5>
        <small class="text-muted">
            <?php echo $_SESSION['role']; ?>
        </small>
    </div>
</div>


    <ul class="nav nav-pills flex-column mb-auto">
        <li class="nav-item">
            <a href="../dashboards/admindashboard.php" class="nav-link <?php if($current_page=='admindashboard.php') echo 'active'; ?>">
                <i class="bi bi-house"></i> Dashboard
            </a>
        </li>
        <li>
            <a href="../pages/programs.php" class="nav-link <?php if($current_page=='programs.php') echo 'active'; ?>">
                <i class="bi bi-clipboard"></i> Programs
            </a>
        </li>
          <li>
            <a href="../pages/sections.php" class="nav-link <?php if($current_page=='sections.php') echo 'active'; ?>">
                <i class="bi bi-grid"></i> Sections
            </a>
        </li>
        <li>
        <li>
    <a href="../pages/roommanagement.php" 
        class="nav-link <?php if(in_array($current_page, ['roommanagement.php','roomtypes.php','rooms.php'])) echo 'active'; ?>">
         <i class="bi bi-door-closed"></i> Room Management
    </a>

    <?php if(in_array($current_page, ['roommanagement.php','roomtypes.php','rooms.php'])): ?>
        <ul class="nav flex-column ms-3 mt-2">
            <li>
                <a href="../pages/roomtypes.php" 
                   class="nav-link <?php if($current_page=='roomtypes.php') echo 'active'; ?>">
                    Room Types
                </a>
            </li>
            <li>
                <a href="../pages/rooms.php" 
                   class="nav-link <?php if($current_page=='rooms.php') echo 'active'; ?>">
                    Rooms
                </a>
            </li>
        </ul>
    <?php endif; ?>
</li>

    <li>
    <a href="../pages/subject_management.php" 
        class="nav-link <?php if(in_array($current_page, ['subject_management.php','specialization.php','subjects.php','curriculum.php'])) echo 'active'; ?>">
        <i class="bi bi-book"></i> Subject Management
    </a>

    <?php if(in_array($current_page, ['subject_management.php','specialization.php','subjects.php','curriculum.php'])): ?>
        <ul class="nav flex-column ms-3 mt-2">
              <li>
                <a href="../pages/curriculum.php" 
                   class="nav-link <?php if($current_page=='curriculum.php') echo 'active'; ?>">
                    Curriculum
                </a>
            </li>
        <li>
                <a href="../pages/specialization.php" 
                   class="nav-link <?php if($current_page=='specialization.php') echo 'active'; ?>">
                    Specialization
                </a>
            </li>
            <li>
                <a href="../pages/subjects.php" 
                   class="nav-link <?php if($current_page=='subjects.php') echo 'active'; ?>">
                    Subjects
                </a>
            </li>
        </ul>
    <?php endif; ?>
</li>

        <li>
    <a href="../pages/user_management.php" 
        class="nav-link <?php if(in_array($current_page, ['user_management.php','users.php','instructors.php'])) echo 'active'; ?>">
        <i class="bi bi-people"></i>Users Management
    </a>

    <?php if(in_array($current_page, ['user_management.php','users.php','instructors.php'])): ?>
        <ul class="nav flex-column ms-3 mt-2">
              <li>
                <a href="../pages/users.php" 
                   class="nav-link <?php if($current_page=='users.php') echo 'active'; ?>">
                    <i class="bi bi-people"></i> Users
                </a>
            </li>
        <li>
                <a href="../pages/instructors.php" 
                   class="nav-link <?php if($current_page=='instructors.php') echo 'active'; ?>">
                       <i class="bi bi-person-workspace"></i> Instructors
                </a>
            </li>
            
        </ul>
    <?php endif; ?>
</li>
        <li>
            <a href="../pages/schedulemanager.php" class="nav-link <?php if($current_page=='schedulemanager.php') echo 'active'; ?>">
                <i class="bi bi-calendar-week"></i> Schedule Manager
            </a>
        </li>
    </ul>

    <div class="mt-3">
        <a href="../logout.php" class="btn w-100 nav-link logout">
            <i class="bi bi-box-arrow-left"></i> Logout
        </a>
    </div>
</div>

<style>
:root {
    --poppins: 'Poppins', sans-serif;
    --light: #ceefee;
    --green: #0c6220;
    --light-: #c6f1d6;
    --grey: #76c085;
    --dark-grey: #2c2b2b;
    --dark: #181818;
    --red: #DB504A;

    /* === NEW VARIABLES FOR FIXING LAYOUT === */
    --sidebar-width: 350px; 
    --header-height: 60px; /* Assuming your top fixed bar is approx 60px high */
}

/* Sidebar */
#sidebar {
    background-color: var(--light-);
    padding: 1rem;
    
    /* === CRITICAL FIXES FOR FIXED POSITION === */
    position: fixed;            /* Locks the sidebar to the viewport */
    top: var(--header-height);  /* Starts right below the fixed header */
    left: 0;                    /* Aligns to the left edge */
    
    /* Full height minus the header height */
    height: calc(100vh - var(--header-height)); 
    
    overflow-y: auto;           /* Allows the menu to scroll inside the fixed sidebar */
    z-index: 1030;              /* Ensure it's on top */
    /* ========================================= */
    
    width: var(--sidebar-width); 
}

/* User info */
#sidebar .text-center p {
    font-family: var(--poppins);
    font-size: 1rem;
}
#sidebar small {
    font-size: 0.85rem;
    color: var(--dark-grey);
}

/* Nav links */
#sidebar .nav-link {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    color: var(--green);
    border-radius: 0.375rem;
    padding: 0.5rem 0.75rem;
    transition: background-color 0.2s ease, color 0.2s ease;
}

#sidebar .nav-link:hover {
    background-color: var(--green);
    color: #fff;
}
#sidebar .nav-link.active {
    background-color: var(--green);
    color: #fff;
}

#sidebar .nav-link i {
    font-size: 1.1rem;
}

/* Submenu */
#sidebar ul ul .nav-link {
    font-size: 0.9rem;
    padding-left: 1.5rem;
}

/* Logout button */
#sidebar .nav-link.logout {
    background-color: var(--red);
    color: #fff !important;
}
#sidebar .nav-link.logout:hover {
    background-color: #b63b36;
    color: #fff !important;
}
.user-info {
    display: flex;
    align-items: center;
    gap: 0.75rem; /* space between icon and text */
}

.user-info h5 {
    font-size: 1rem;
    font-weight: 600;
    margin: 0;
}

.user-info small {
    font-size: 0.85rem;
    color: var(--dark-grey);
}

/* === CRITICAL: ADD THIS CSS TO OFFSET YOUR MAIN CONTENT === */
/* You MUST apply the class 'main-content-wrapper' to the div that holds the rest of your page content */
.main-content-wrapper {
    /* Pushes content right, past the sidebar */
    margin-left: var(--sidebar-width); 
    /* Pushes content down, past the fixed header */
    margin-top: var(--header-height); 
    padding: 1rem; /* Adjust inner padding as needed */
}

</style>