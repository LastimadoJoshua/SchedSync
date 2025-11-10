<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

<style>
    /* === Sidebar Wrapper === */
    .sidebar {
        position: fixed;
        top: 55px; /* height of header */
        left: 0;
        bottom: 0;
        width: 250px;
        background-color: #c6f1d6;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        font-family: Arial, sans-serif;
        box-sizing: border-box;
        z-index: 1001;
    }

    /* === Section Containers === */
    .user-section {
        margin-left:1.5rem;
        padding: 1 1rem;
        margin-bottom: 1.5rem;
        margin-top:1rem;
    }

    .nav-section {
        flex: 1;
        overflow-y: auto;
    }

    .logout-section {
        margin-top: 1.5rem;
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
        white-space: nowrap;        /* keep in one line */
        overflow: hidden;           /* hide overflow */
        text-overflow: ellipsis;    /* add ... at end */
        max-width: 150px;           /* limit width of name box */
        display: block;
        font-size: 0.9rem;          /* default size */
    }

    /* Optional: reduce font size for really long names dynamically */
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

    .nav-section ul li a span {
        white-space: nowrap;
        font-size:em;

    }


    .nav-section ul li a:hover {
        background-color: #a0be92ff;
        color: #24520fff ;
    }
    .nav-section ul li a.active {
        background-color: #517b3d;
        color: white;
    }

    .nav-section ul li a i {
        margin-right: 10px;
        font-size: 1.2rem;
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
        .user-section {
            flex: 0.7;
        }

        .nav-section {
            flex: 2;
        }

        .logout-section {
            flex: 0.5;
        }

        .user-section, .nav-section, .logout-section {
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
            display: none; /* hide all text */
        }

        .nav-section ul li a,
        .logout-btn {
            display: flex;
            justify-content: center;
            align-items: center;
            width: 100%;
            height: 100%;
            padding: 0;
            background-color: transparent !important; /* remove bg */
            color: inherit; /* keep icon color */
        }

        /* NAV ICONS */
        .nav-section ul li a i,
        .user-info i {
            font-size: 1.5rem;
            color: #517b3d;
            border-radius: 20%; /* WHEN ACTIVE  */
            transition: all 0.2s;
        }

        /* ACTIVE NAV ITEM ICON */
        .nav-section ul li a.active i {
            background-color: #517b3d;
            color: #ffffff;
            padding: 0.5rem;
        }

        /* LOGOUT ICON ONLY */
        .logout-btn i {
            background-color: transparent; /* no background */
            color: #d9534f; /* red icon */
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
                <h6><span>Juan Dela Cruz Dela Cruz</span></h6>
                <small><span>Instructor ID</span></small>
            </div>
        </div>
    </div>

    <!-- NAVIGATION SECTION -->
    <div class="nav-section">
        <ul>
            <li>
                <!-- <a href="index.php?page=dashboard" class="copy class below"> -->
                <a href="dashboard" class="<?= $page === 'dashboard' ? 'active' : '' ?>">
                    <i class="bi bi-speedometer2"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            <li>
                <!-- <a href="index.php?page=roomoverview" class=""> -->
                <a href="roomoverview" class="<?= $page === 'roomoverview' ? 'active' : '' ?>">
                    <i class="bi bi-door-open"></i>
                    <span>Room Overview</span>
                </a>
            </li>
            <li>
                <!-- <a href="index.php?page=subjectandsection"> -->
                    <a href="subjectandsection" class="<?= $page === 'subjectandsection' ? 'active' : '' ?>">
                        <i class="bi-book-half"></i>
                        <span style="font-size:15px;">Subject & Section Overview</span>
                    </a>
                </li>
                <li>
                    <!-- <a href="index.php?page=change-password"> -->
                    <a href="changepassword" class="<?= $page === 'changepassword' ? 'active' : '' ?>">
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

