<!-- User info with icon -->
<div class="px-3 pb-3 border-bottom d-flex align-items-center gap-3 mb-3">
    <i class="bi bi-person-circle fs-3"></i> <!-- Icon -->
    <div>
        <h5 class="mb-0" data-form="profile.php">User Name</h5>
        <p class="text-muted mb-0 text-sub-title" style="font-size: 0.85rem;">Role</p>
    </div>
</div>
<div class="nav flex-column nav-pills px-2" id="sidebarTabs" role="tablist">
    <button class="nav-link mb-1" data-form="admin-dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</button>
    <button class="nav-link mb-1" data-form="departments.html"><i class="bi bi-building"></i> Departments</button>
    <button class="nav-link mb-1" data-form="year_levels.html"><i class="bi bi-calendar"></i> Year Levels</button>
    <button class="nav-link mb-1" data-form="cohorts.html"><i class="bi bi-people"></i> Cohorts</button>
    <button class="nav-link mb-1" data-form="sections.html"><i class="bi bi-grid"></i> Sections</button>
    <button class="nav-link mb-1" data-form="courses.html"><i class="bi bi-journal-bookmark"></i> Courses</button>
    <button class="nav-link mb-1" data-form="rooms.html"><i class="bi bi-door-closed"></i> Rooms</button>
    <button class="nav-link mb-5" data-form="teachers.html"><i class="bi bi-person-badge"></i> Teachers</button>
    <a href="../../landing-page.php" class="nav-link logout mb-1"><i class="bi bi-box-arrow-left"></i> Logout</a>
</div>
<style>
  
/* =============================
   CSS Variables (Green Palette)
============================= */
:root {
    --poppins: 'Poppins', sans-serif;
    --lato: 'Lato', sans-serif;

    --light: #ceefee;       /* light background */
    --green: #0c6220;        /* primary green for active sidebar */
    --light-: #c6f1d6;  /* light green accent */
    --grey: #76c085;        /* sidebar light background */
    --dark-grey: #2c2b2b;      /* nav-link text */
    --dark: #181818;        /* headings / main text */
    --red: #DB504A;         /* logout button */
    --yellow: #8d8f16;      /* greenish highlight */
    --light-yellow: #a79d12;
    --orange: #b94717;
    --light-orange: #fbded2;
}

/* =============================
   Utility Classes
============================= */
.bg-light { background-color: #E0F2F1; }
.bg-dark { background-color: #032a24; }
.bg-default { background-color: #0c311c; }

.text-yellow { color: #d5b647; }
.text-dark { color: #181818; }
.text-light { color: #E0F2F1; }
.text-sub-title { font-size: 11px; }

/* Responsive text for navbar brand */
.navbar-brand { min-width: 0; }
.navbar-brand .brand-text { font-size: 1rem; white-space: nowrap; }

@media (max-width: 991.98px) {
    .navbar-brand .brand-text { font-size: 0.9rem; }
}
@media (max-width: 575.98px) {
    .navbar-brand .brand-text { font-size: 0.85rem; }
}

/* Show dropdown on hover */
@media (min-width: 992px) {
    .navbar .dropdown:hover .dropdown-menu {
        display: block;
        margin-top: 0;
    }
}

/*====================
    Sidebar
================*/
/* Sidebar background */
#sidebar {
    background-color: var(--light-); 
    padding-top: 1rem;
     height: 100vh;
}

/* Sidebar nav links */
#sidebar .nav-link {
    text-align: left;
    display: flex;
    align-items: center;
    gap: 0.5rem;
    color: var(--green); 
    border-radius: 0.375rem; 
    transition: background-color 0.2s ease, color 0.2s ease;
}

/* Hover state */
#sidebar .nav-link:hover {
    background-color: var(--green); 
    color: #fff;
}

/* Active state */
#sidebar .nav-link.active {
    background-color: var(--green);
    color: #fff;
}

/* Sidebar icons */
#sidebar .nav-link i {
    font-size: 1.1rem;
}

/* Logout button with red background */
#sidebar .nav-link.logout {
    background-color: var(--red);
    color: #fff !important;
}

#sidebar .nav-link.logout:hover {
    background-color: #b63b36;
    color: #fff !important;
}


/* Mobile Tabs Container */
.mtabs {
    background-color: var(--grey);   
    border-top: 1px solid #dee2e6;
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
}

/* Tabs inside the container */
.mtabs .nav-link {
    color: var(--green);
    font-family: var(--poppins);
    font-size: 0.9rem;
    border: none;                   
    background: transparent;
    border-radius: 0.375rem;
    padding: 0.5rem 0.75rem;
    transition: background-color 0.2s ease, color 0.2s ease;
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    white-space: nowrap;
}

/* Hover state */
.mtabs .nav-link:hover {
    background-color: var(--green);
    color: #fff;
}

/* Active state */
.mtabs .nav-link.active {
    background-color: var(--green);
    color: #fff;
}

/* Mobile Tab Icons */
.mtabs .nav-link i {
    font-size: 1.1rem;
}

/* Scrollbar hiding for mobile */
.mtabs::-webkit-scrollbar {
    display: none;
}

/* =======================
   Mobile Bottom Menu
======================= */
.mobile-menu button {
  color: var(--green);
  transition: background-color 0.2s ease, color 0.2s ease;
  border-radius: 8px;
}

/* Hover */
.mobile-menu button:hover {
  background-color: var(--green);
  color: #fff;
}
.mobile-menu button:hover i {
  color: #fff !important;
}

/* Active */
.mobile-menu button.active {
  background-color: var(--green);
  color: #fff;
}
.mobile-menu button.active i {
  color: #fff !important;
}



/*==================
Responsive Dashboard Cards
=============================*/
.icon-responsive {
  font-size: 2rem; /* default large */
}

.title-responsive {
  font-size: 1rem; /* default h6 */
  font-weight: 600;
}

.text-responsive {
  font-size: 0.9rem;
}

/* Medium screens */
@media (max-width: 991.98px) {
  .icon-responsive {
    font-size: 1.75rem;
  }
  .title-responsive {
    font-size: 0.95rem;
  }
  .text-responsive {
    font-size: 0.8rem;
  }
}

/* Small screens */
@media (max-width: 575.98px) {
  .icon-responsive {
    font-size: 1.5rem;
  }
  .title-responsive {
    font-size: 0.85rem;
  }
  .text-responsive {
    font-size: 0.75rem;
  }
}
/*======================
NAV BAR LOGO 
=========================*/

/* Medium screens */
@media (max-width: 991.98px) {
    .navbar-brand .brand-text {
    font-size: 0.9rem; /* slightly smaller */
    } 
}
/* Small screens */
 @media (max-width: 575.98px) {
    .navbar-brand .brand-text {
        font-size: 0.85rem; 
    }
}
/* Show dropdown on hover for lg and up */
@media (min-width: 992px) {
        .navbar .dropdown:hover .dropdown-menu {
        display: block;
        margin-top: 0; /* optional: remove spacing */
    }
}

/* ===============================
   Smooth Hover & Active Transitions
=============================== */
#sidebar .nav-link,
#sidebar .nav-link.logout,
.mtabs .nav-link,
.mobile-menu button {
    transition: all 0.2s ease; /* smooth for color, background, etc. */
}

/* Hover */
#sidebar .nav-link:hover,
#sidebar .nav-link.logout:hover,
.mtabs .nav-link:hover,
.mobile-menu button:hover {
    background-color: var(--green);
    color: #fff;
}

/* Active */
#sidebar .nav-link.active,
.mtabs .nav-link.active,
.mobile-menu button.active {
    background-color: var(--green);
    color: #fff;
}

/* Optional: smooth icon color transition */
#sidebar .nav-link i,
.mtabs .nav-link i,
.mobile-menu button i {
    transition: color 0.2s ease;
}

</style>