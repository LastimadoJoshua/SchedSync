<?php
// ===================== CONFIGURATION ===================== //
$page = isset($_GET['page']) ? $_GET['page'] : 'dashboard'; // default to dashboard

// Whitelist of allowed pages for security
$allowed_pages = ['dashboard', 'roomoverview', 'subjectandsection', 'changepassword'];

// Validate the page parameter
if (!in_array($page, $allowed_pages)) {
    $page = 'dashboard'; // fallback to dashboard if invalid
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Teacher Dashboard</title>

<style>
    /* ================== PAGE LAYOUT ================== */
    .content {
        margin-left: 260px; 
        padding: 1rem;
        margin-top:0;
    }

    @media (max-width: 768px) {
        .content { margin-left:0; margin-bottom:60px; padding:1rem; }
    }

        body { font-family: Arial, sans-serif; background:#f4f4f4; }
        h2 { text-align:center; margin-bottom:20px;
    }
</style>
</head>
<body>
    <!-- Header & Sidebar -->
    <?php include '../teacher_components/header.php'; ?>
    <?php include '../teacher_components/sidebar.php'; ?>

    <div class="content">
        <div>    
            <?php
        switch($page) {
            case 'dashboard.php':
                include 'dashboard.php';
                break;
            case '../teachers/roomoverview.php':
                include '../teachers/roomoverview.php';
                break;
            case '../teachers/subjectandsection.php':
                include '../teachers/subjectandsection.php';
                break;
            case '../changepassword/changepassword.php':
                include '../changepassword/change_password.php';
                break;
            default:
                include 'dashboard.php';
        }
        ?>
        </div>
    </div>
</body>
</html>
