<?php
session_start();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Student Dashboard</title>

<style>
/* ================== PAGE LAYOUT ================== */
.content {
    margin-left: 260px; 
    padding: 1rem;
}

@media (max-width: 768px) {
    .content { margin-left:0; margin-bottom:60px; padding:1rem; }
}

body { font-family: Arial, sans-serif; background:#f4f4f4; }
h2 { text-align:center; margin-bottom:20px; }
</style>
</head>
<body>

<!-- Header & Sidebar -->
<?php include '../student_components/header.php'; ?>
<?php include '../student_components/sidebar.php'; ?>

<div class="content">
    <div>    
        <!-- Include the timetable -->
        <?php include 'dashboard.php'; ?>
    </div>
</div>

</body>
</html>
