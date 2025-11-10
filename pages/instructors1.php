<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php"); 
    exit(); 
}
include '../db_connect.php';

// ---------------- Handle Actions ---------------- //
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // ADD INSTRUCTOR
    if (isset($_POST['action']) && $_POST['action'] === 'add') {
        $user_id = $_POST['user_id'];
        $specializations = $_POST['specializations'] ?? [];
        $programs = $_POST['programs'] ?? [];
        $availability_days = $_POST['availability'] ?? [];

        $stmt = $conn->prepare("INSERT INTO instructors (user_id, archived) VALUES (?,0)");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $instructor_id = $stmt->insert_id;

        foreach ($specializations as $spec_id) {
            $stmt = $conn->prepare("INSERT INTO instructor_specializations (instructor_id, specialization_id) VALUES (?,?)");
            $stmt->bind_param("ii", $instructor_id, $spec_id);
            $stmt->execute();
        }
        foreach ($programs as $prog_id) {
            $stmt = $conn->prepare("INSERT INTO instructor_programs (instructor_id, program_id) VALUES (?,?)");
            $stmt->bind_param("ii", $instructor_id, $prog_id);
            $stmt->execute();
        }
        foreach ($availability_days as $day) {
            $stmt = $conn->prepare("INSERT INTO availability (instructor_id, day_of_week) VALUES (?,?)");
            $stmt->bind_param("is", $instructor_id, $day);
            $stmt->execute();
        }
        header("Location: instructors.php");
        exit();
    }
}

// TOGGLE ARCHIVE
if (isset($_GET['toggle'])) {
    $id = intval($_GET['toggle']);
    $archived = intval($_GET['status']);
    $newStatus = ($archived == 1) ? 0 : 1;
    $stmt = $conn->prepare("UPDATE instructors SET archived=? WHERE instructor_id=?");
    $stmt->bind_param("ii", $newStatus, $id);
    $stmt->execute();
    header("Location: instructors.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Manage Instructors</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body>
<?php include '../menu-header-sidebar/header.php'; ?>

<div class="d-flex">
<?php include '../menu-header-sidebar/adminsidebar1.php'; ?>

<div class="flex-grow-1 p-4">
<div class="container">

<div class="d-flex justify-content-between align-items-center mb-3">
<div>
<h4>Instructors</h4>
<small>Manage instructors</small>
</div>
<div>
<!-- Only Add Instructor button -->
<button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addInstructorModal">
<i class="bi bi-plus-circle"></i> Add Instructor
</button>
</div>
</div>

<!-- Instructors Table -->
<table class="table table-bordered align-middle">
<thead class="table-light">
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
SELECT i.instructor_id, u.name AS instructor_name, i.archived,
GROUP_CONCAT(DISTINCT s.specialization_id) AS spec_ids,
GROUP_CONCAT(DISTINCT p.program_id) AS prog_ids,
GROUP_CONCAT(DISTINCT a.day_of_week) AS days
FROM instructors i
LEFT JOIN users u ON i.user_id = u.user_id
LEFT JOIN instructor_specializations s ON i.instructor_id = s.instructor_id
LEFT JOIN instructor_programs p ON i.instructor_id = p.instructor_id
LEFT JOIN availability a ON i.instructor_id = a.instructor_id
GROUP BY i.instructor_id";
$result = $conn->query($sql);

if ($result->num_rows > 0) {
while ($row = $result->fetch_assoc()) {
$status = ($row['archived'] == 1) ? "Archived" : "Active";

$spec_names = [];
$prog_names = [];
if ($row['spec_ids']) {
$ids = explode(',', $row['spec_ids']);
$spec_sql = "SELECT specialization_name FROM specializations WHERE specialization_id IN (".implode(',', $ids).")";
$spec_res = $conn->query($spec_sql);
while ($s = $spec_res->fetch_assoc()) $spec_names[] = $s['specialization_name'];
}
if ($row['prog_ids']) {
$ids = explode(',', $row['prog_ids']);
$prog_sql = "SELECT program_name FROM programs WHERE program_id IN (".implode(',', $ids).")";
$prog_res = $conn->query($prog_sql);
while ($p = $prog_res->fetch_assoc()) $prog_names[] = $p['program_name'];
}

echo "<tr>
<td>".htmlspecialchars($row['instructor_name'])."</td>
<td>".implode(', ', $spec_names)."</td>
<td>".implode(', ', $prog_names)."</td>
<td>".htmlspecialchars($row['days'])."</td>
<td>$status</td>
<td>
<button class='btn btn-sm btn-danger' onclick='toggleArchive(".$row['instructor_id'].",".$row['archived'].")'><i class='bi bi-archive'></i></button>
</td>
</tr>";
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

<!-- ADD INSTRUCTOR MODAL -->
<div class="modal fade" id="addInstructorModal" tabindex="-1">
<div class="modal-dialog">
<div class="modal-content">
<form method="POST" action="instructors.php">
<input type="hidden" name="action" value="add">
<div class="modal-header"><h5 class="modal-title">Add Instructor</h5>
<button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
<div class="modal-body">
<select name="user_id" class="form-control mb-2" required>
<option value="">Select User</option>
<?php
$users = $conn->query("SELECT user_id, name FROM users");
while($u=$users->fetch_assoc()){
    echo "<option value='".$u['user_id']."'>".$u['name']."</option>";
}
?>
</select>
<select name="specializations[]" multiple class="form-control mb-2" required>
<option value="">Select Specializations</option>
<?php
$specs = $conn->query("SELECT * FROM specializations");
while($s=$specs->fetch_assoc()){
    echo "<option value='".$s['specialization_id']."'>".$s['specialization_name']."</option>";
}
?>
</select>
<select name="programs[]" multiple class="form-control mb-2" required>
<option value="">Select Programs</option>
<?php
$progs = $conn->query("SELECT * FROM programs");
while($p=$progs->fetch_assoc()){
    echo "<option value='".$p['program_id']."'>".$p['program_name']."</option>";
}
?>
</select>
<div class="mb-2">Availability:</div>
<?php $days=['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'];
foreach($days as $day){
    echo "<div class='form-check form-check-inline'>
    <input class='form-check-input' type='checkbox' name='availability[]' value='$day'>
    <label class='form-check-label'>$day</label></div>";
}
?>
</div>
<div class="modal-footer"><button type="submit" class="btn btn-success">Save</button></div>
</form>
</div>
</div>
</div>

<script>
function toggleArchive(id, archived){
let action = archived==1?"unarchive":"archive";
if(confirm("Are you sure you want to "+action+" this instructor?")){
window.location.href="instructors.php?toggle="+id+"&status="+archived;
}}
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
