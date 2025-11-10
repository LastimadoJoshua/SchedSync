<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    http_response_code(403);
    echo "Unauthorized";
    exit();
}

include '../db_connect.php';

if (!isset($_GET['curriculum_id'])) {
    echo "<p class='text-danger'>No curriculum selected.</p>";
    exit();
}

$curriculum_id = intval($_GET['curriculum_id']);

// First, get curriculum info
$stmt = $conn->prepare("SELECT program_id, year_effective AS year_level FROM curriculum WHERE curriculum_id = ?");
$stmt->bind_param("i", $curriculum_id);
$stmt->execute();
$res = $stmt->get_result();
if ($res->num_rows === 0) {
    echo "<p class='text-danger'>Curriculum not found.</p>";
    exit();
}
$curriculum = $res->fetch_assoc();
$stmt->close();

// Fetch subjects that belong to this curriculum
$stmt = $conn->prepare("
    SELECT subject_id, subject_code, subject_title, units, semester
    FROM subjects
    WHERE curriculum_id = ?
    ORDER BY semester ASC, subject_code ASC
");
$stmt->bind_param("i", $curriculum_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo "<p>No subjects found for this curriculum.</p>";
    exit();
}
?>

<div class="table-responsive">
<table class="table table-striped align-middle">
<thead class="table-primary">
<tr>
    <th>Code</th>
    <th>Title</th>
    <th>Units</th>
    <th>Semester</th>
</tr>
</thead>
<tbody>
<?php while($row = $result->fetch_assoc()): ?>
<tr>
    <td><?= htmlspecialchars($row['subject_code']) ?></td>
    <td><?= htmlspecialchars($row['subject_title']) ?></td>
    <td><?= htmlspecialchars($row['units']) ?></td>
    <td><?= htmlspecialchars($row['semester']) ?></td>
</tr>
<?php endwhile; ?>
</tbody>
</table>
</div>

<?php $stmt->close(); ?>
