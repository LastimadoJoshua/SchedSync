<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php"); 
    exit(); 
}
include '../db_connect.php';

$user_id = $_SESSION['user_id'];

// Get instructor_id from user_id
$instructor_query = "SELECT instructor_id FROM instructors WHERE user_id = $user_id";
$instructor_result = $conn->query($instructor_query);

if (!$instructor_result || $instructor_result->num_rows == 0) {
    die("Error: Instructor profile not found.");
}

$instructor_row = $instructor_result->fetch_assoc();
$instructor_id = $instructor_row['instructor_id'];

// Query to get all subjects assigned to this instructor with their sections and schedules
$sql = "
SELECT 
    sub.subject_id,
    sub.subject_code,
    sub.subject_title,
    s.section_code,
    s.year_level,
    sch.day_of_week,
    sch.time_start,
    sch.time_end,
    r.room_code,
    rt.room_type_name
FROM schedules sch
INNER JOIN subjects sub ON sch.subject_id = sub.subject_id
INNER JOIN section s ON sch.section_id = s.section_id
INNER JOIN rooms r ON sch.room_id = r.room_id
INNER JOIN roomtype rt ON r.room_type_id = rt.room_type_id
WHERE sch.instructor_id = $instructor_id
ORDER BY sub.subject_code, s.section_code, sch.day_of_week, sch.time_start
";

$result = $conn->query($sql);

// Organize data into structured array
$subjects = [];
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $subject_id = $row['subject_id'];
        
        // Initialize subject if not exists
        if (!isset($subjects[$subject_id])) {
            $subjects[$subject_id] = [
                'name' => $row['subject_title'],
                'code' => $row['subject_code'],
                'sections' => []
            ];
        }
        
        $section_code = $row['section_code'];
        
        // Initialize section if not exists
        if (!isset($subjects[$subject_id]['sections'][$section_code])) {
            $subjects[$subject_id]['sections'][$section_code] = [
                'name' => $row['section_code'] . ' (Year ' . $row['year_level'] . ')',
                'schedules' => []
            ];
        }
        
        // Add schedule to section
        $subjects[$subject_id]['sections'][$section_code]['schedules'][] = [
            'days' => [$row['day_of_week']],
            'time' => date("h:i A", strtotime($row['time_start'])) . " - " . date("h:i A", strtotime($row['time_end'])),
            'room' => $row['room_code'] . ' (' . $row['room_type_name'] . ')'
        ];
    }
}

// Convert sections associative array to indexed array
foreach ($subjects as &$subject) {
    $subject['sections'] = array_values($subject['sections']);
}
unset($subject);

// Convert subjects to indexed array
$subjects = array_values($subjects);
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>My Subjects</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body>

  <!-- Full-width header -->
  <?php include '../menu-header-sidebar/header.php'; ?> 

  <div class="d-flex">
      <!-- Sidebar -->
      <?php include '../teacher_components/sidebar.php'; ?> 

      <!-- Main content -->
      <div class="flex-grow-1 p-4">

        <!-- ========================= SUBJECT & SECTION OVERVIEW SECTION ========================= -->
        <style>
        /* Paste your CSS exactly here */
        /* ================== SUBJECT & SECTION OVERVIEW SECTION ================ */
        /* Header */
        .date-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem;
            background: #fff;
            border-radius: 0.5rem;
            flex-wrap: nowrap;
            overflow-x: auto;
            white-space: nowrap;
        }
        .date-container h2 {
            font-size: 1.25rem;
            font-weight: 600;
            margin-bottom: 0.3rem;
        }
        .date-container p {
            font-size: 0.9rem;
            color: #6c757d;
        }
        .search-bar {
            max-width: 300px;
            width: 100%;
        }
        .search-bar input {
            border: 1px solid #d6e9c6;
            border-radius: 20px;
            padding: 0.5rem 1rem;
            font-size: 0.9rem;
            transition: all 0.3s ease;
        }
        .search-bar input:focus {
            outline: none;
            border-color: #60592cff;
            box-shadow: 0 0 0 0.2rem rgba(96, 89, 44, 0.15);
        }
        /* Subject Table */
        .subject-table-container {
            background: #fff;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.08);
            border: 1px solid #bccdbeff;
        }
        .subject-table {
            width: 100%;
            margin: 0;
            border-collapse: collapse;
        }
        .subject-table thead {
            background-color: #60592cff;
            color: white;
        }
        .subject-table thead th {
            padding: 1rem;
            font-weight: 600;
            text-align: left;
            border: none;
            white-space: nowrap;
        }
        .subject-table tbody tr.subject-row {
            border-bottom: 1px solid #e9ecef;
            transition: background-color 0.2s ease;
            cursor: pointer;
        }
        .subject-table tbody tr.subject-row:hover {
            background-color: #f7fff7ff;
        }
        .subject-table tbody td {
            padding: 1rem;
            color: #333;
            vertical-align: middle;
        }
        .subject-table tbody td:first-child {
            font-weight: 600;
            color: #1a571c;
        }
        /* Toggle Icon */
        .toggle-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 24px;
            height: 24px;
            border-radius: 50%;
            background-color: #deead2ff;
            color: #1a571c;
            transition: all 0.3s ease;
            margin-right: 0.5rem;
        }
        .subject-row.expanded .toggle-icon {
            transform: rotate(90deg);
            background-color: #1a571c;
            color: white;
        }
        /* Dropdown Details Row */
        .details-row {
            display: none;
            background-color: #f7fff7ff;
        }
        .details-row.show {
            display: table-row;
        }
        .details-row td {
            padding: 0 !important;
            border-bottom: 1px solid #e9ecef;
        }
        .details-content {
            padding: 1.5rem;
            background: linear-gradient(135deg, #f7fff7ff 0%, #ffffff 100%);
        }
        .section-details {
            background: white;
            border: 1px solid #d6e9c6;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 0.75rem;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
        }
        .section-details:last-child {
            margin-bottom: 0;
        }
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.75rem;
            padding-bottom: 0.75rem;
            border-bottom: 2px solid #deead2ff;
        }
        .section-name {
            font-weight: 600;
            color: #1a571c;
            font-size: 1.05rem;
        }
        .student-count {
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            padding: 0.25rem 0.75rem;
            border-radius: 15px;
            font-size: 0.85rem;
            font-weight: 600;
            background-color: #deead2ff;
            color: #1a571c;
        }
        .schedule-item {
            margin-bottom: 0.75rem;
            padding: 0.75rem;
            background: #f8f9fa;
            border-radius: 6px;
            border-left: 3px solid #60592cff;
        }
        .schedule-item:last-child {
            margin-bottom: 0;
        }
        .section-info {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 0.75rem;
        }
        .info-item {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
        }
        .info-label {
            font-size: 0.8rem;
            color: #6c757d;
            font-weight: 500;
        }
        .info-value {
            font-size: 0.95rem;
            color: #333;
            font-weight: 600;
        }
        .day-badge {
            display: inline-block;
            padding: 0.25rem 0.5rem;
            border-radius: 5px;
            font-size: 0.8rem;
            font-weight: 600;
            margin-right: 0.25rem;
            background-color: #deead2ff;
            color: #1a571c;
        }
        .total-sections {
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            padding: 0.25rem 0.75rem;
            border-radius: 15px;
            font-size: 0.85rem;
            font-weight: 600;
            background-color: #60592cff;
            color: white;
        }
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
        }
        .empty-state i {
            font-size: 4rem;
            color: #d1d5db;
            margin-bottom: 1rem;
        }
        .empty-state h5 {
            color: #333;
            margin-bottom: 0.5rem;
        }
        .empty-state p {
            color: #6b7280;
        }
        @media (max-width: 992px) {
            .subject-table thead th,
            .subject-table tbody td {
                padding: 0.75rem;
                font-size: 0.9rem;
            }
            .section-info {
                grid-template-columns: 1fr;
            }
        }
        @media (max-width: 768px) {
            .subject-table-container {
                display: none;
            }
            .subject-cards-container {
                display: block !important;
            }
            .date-container {
                flex-direction: column;
                align-items: flex-start !important;
                gap: 1rem;
            }
            .search-bar {
                max-width: 100%;
            }
        }
        .subject-cards-container {
            display: none;
        }
        .subject-card {
            background: #fff;
            border: 1px solid #d6e9c6;
            border-radius: 10px;
            padding: 1rem;
            margin-bottom: 1rem;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.05);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .subject-card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem;
            background: linear-gradient(135deg, #f7fff7ff, #ffffff);
            border-radius: 8px;
            margin-bottom: 1rem;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .subject-card-header:hover {
            background: linear-gradient(135deg, #deead2ff, #f7fff7ff);
        }
        .subject-card-left {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
        }
        .subject-card-title {
            margin: 0;
            font-size: 1.1rem;
            font-weight: 600;
            color: #333;
        }
        .subject-card-code {
            font-size: 0.85rem;
            color: #6c757d;
        }
        .card-toggle-icon {
            transition: transform 0.3s ease;
            color: #1a571c;
            font-size: 1.2rem;
        }
        .subject-card.expanded .card-toggle-icon {
            transform: rotate(90deg);
        }
        .subject-card-body {
            display: none;
            padding-top: 0.5rem;
        }
        .subject-card.expanded .subject-card-body {
            display: block;
        }
        @media (max-width: 576px) {
            .subject-card {
                padding: 0.75rem;
            }
            .subject-card-title {
                font-size: 1rem;
            }
            .section-details {
                padding: 0.75rem;
            }
        }
        </style>

        <div class="container-fluid mt-4">
            <!-- Header -->
            <div id="formContainer" class="p-1 border bg-white rounded mb-4">
                <div class="date-container d-flex justify-content-between align-items-center p-3 shadow-sm rounded">
                    <!-- Left Side -->
                    <div class="date-left">
                        <h2 class="h5 d-flex align-items-center mb-1">
                            <i class="bi bi-book-half me-2"></i> My Subjects & Sections
                        </h2>                  
                    </div>     
                    <!-- Searchbar --> 
                    <div class="search-bar">
                        <input type="text" id="subjectSearch" class="form-control" placeholder="Search subjects...">
                    </div>
                </div>
            </div>

            <?php if (empty($subjects)): ?>
                <!-- Empty State -->
                <div class="empty-state">
                    <i class="bi bi-inbox"></i>
                    <h5>No Subjects Assigned</h5>
                    <p>You don't have any subjects assigned yet. Please contact your administrator.</p>
                </div>
            <?php else: ?>
                <!-- Desktop Table View -->
                <div class="subject-table-container">
                    <table class="subject-table">
                        <thead>
                            <tr>
                                <th>Subject</th>
                                <th>Subject Code</th>
                                <th>Total Sections</th>
                            </tr>
                        </thead>
                        <tbody id="subjectTable">
                            <?php foreach ($subjects as $index => $subject): 
                                $totalSections = count($subject['sections']);
                            ?>
                            <tr class='subject-row' data-index='<?= $index ?>' data-subject-name='<?= htmlspecialchars($subject['name']) ?>' data-subject-code='<?= htmlspecialchars($subject['code']) ?>'>
                                <td>
                                    <i class='bi bi-chevron-right toggle-icon'></i>
                                    <?= htmlspecialchars($subject['name']) ?>
                                </td>
                                <td><?= htmlspecialchars($subject['code']) ?></td>
                                <td><span class='total-sections'><i class='bi bi-collection'></i> <?= $totalSections ?></span></td>
                            </tr>
                            <tr class='details-row' data-index='<?= $index ?>'>
                                <td colspan='3'>
                                    <div class='details-content'>
                                        <?php foreach ($subject['sections'] as $section): ?>
                                        <div class='section-details'>
                                            <div class='section-header'>
                                                <span class='section-name'><?= htmlspecialchars($section['name']) ?></span>
                                            </div>
                                            <?php foreach ($section['schedules'] as $schedule): ?>
                                            <div class='schedule-item'>
                                                <div class='section-info'>
                                                    <div class='info-item'>
                                                        <span class='info-label'>Days</span>
                                                        <span class='info-value'>
                                                            <?php foreach ($schedule['days'] as $day): ?>
                                                                <span class='day-badge'><?= htmlspecialchars($day) ?></span>
                                                            <?php endforeach; ?>
                                                        </span>
                                                    </div>
                                                    <div class='info-item'>
                                                        <span class='info-label'>Time</span>
                                                        <span class='info-value'><?= htmlspecialchars($schedule['time']) ?></span>
                                                    </div>
                                                    <div class='info-item'>
                                                        <span class='info-label'>Room</span>
                                                        <span class='info-value'><?= htmlspecialchars($schedule['room']) ?></span>
                                                    </div>
                                                </div>
                                            </div>
                                            <?php endforeach; ?>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Mobile Card View -->
                <div class="subject-cards-container">
                    <?php foreach ($subjects as $index => $subject): 
                        $totalSections = count($subject['sections']);
                    ?>
                    <div class='subject-card' data-index='<?= $index ?>' data-subject-name='<?= htmlspecialchars($subject['name']) ?>' data-subject-code='<?= htmlspecialchars($subject['code']) ?>'>
                        <div class='subject-card-header'>
                            <div class='subject-card-left'>
                                <h5 class='subject-card-title'><?= htmlspecialchars($subject['name']) ?></h5>
                                <span class='subject-card-code'><?= htmlspecialchars($subject['code']) ?></span>
                                <div class='mt-2'>
                                    <span class='total-sections'><i class='bi bi-collection'></i> <?= $totalSections ?></span>
                                </div>
                            </div>
                            <i class='bi bi-chevron-right card-toggle-icon'></i>
                        </div>
                        <div class='subject-card-body'>
                            <?php foreach ($subject['sections'] as $section): ?>
                            <div class='section-details'>
                                <div class='section-header'>
                                    <span class='section-name'><?= htmlspecialchars($section['name']) ?></span>
                                </div>
                                <?php foreach ($section['schedules'] as $schedule): ?>
                                <div class='schedule-item'>
                                    <div class='section-info'>
                                        <div class='info-item'>
                                            <span class='info-label'>Days</span>
                                            <span class='info-value'>
                                                <?php foreach ($schedule['days'] as $day): ?>
                                                    <span class='day-badge'><?= htmlspecialchars($day) ?></span>
                                                <?php endforeach; ?>
                                            </span>
                                        </div>
                                        <div class='info-item'>
                                            <span class='info-label'>Time</span>
                                            <span class='info-value'><?= htmlspecialchars($schedule['time']) ?></span>
                                        </div>
                                        <div class='info-item'>
                                            <span class='info-label'>Room</span>
                                            <span class='info-value'><?= htmlspecialchars($schedule['room']) ?></span>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <script>
        // Toggle Details and Search functionality
        document.addEventListener('DOMContentLoaded', function() {
            const tableBody = document.getElementById('subjectTable');
            if (tableBody) {
                tableBody.addEventListener('click', function(e) {
                    const subjectRow = e.target.closest('.subject-row');
                    if (!subjectRow) return;
                    const index = subjectRow.getAttribute('data-index');
                    const detailsRow = document.querySelector(`.details-row[data-index="${index}"]`);
                    if (!detailsRow) return;
                    const isExpanded = subjectRow.classList.contains('expanded');
                    document.querySelectorAll('.subject-row').forEach(row => row.classList.remove('expanded'));
                    document.querySelectorAll('.details-row').forEach(row => row.classList.remove('show'));
                    if (!isExpanded) {
                        subjectRow.classList.add('expanded');
                        detailsRow.classList.add('show');
                    }
                });
            }
            const cardsContainer = document.querySelector('.subject-cards-container');
            if (cardsContainer) {
                cardsContainer.addEventListener('click', function(e) {
                    const cardHeader = e.target.closest('.subject-card-header');
                    if (!cardHeader) return;
                    const card = cardHeader.closest('.subject-card');
                    const isExpanded = card.classList.contains('expanded');
                    document.querySelectorAll('.subject-card').forEach(c => c.classList.remove('expanded'));
                    if (!isExpanded) card.classList.add('expanded');
                });
            }

            const searchInput = document.getElementById('subjectSearch');
            if (searchInput) {
                searchInput.addEventListener('input', function(e) {
                    const searchValue = e.target.value.toLowerCase().trim();
                    const tableRows = document.querySelectorAll('.subject-row');
                    tableRows.forEach(row => {
                        const subjectName = (row.dataset.subjectName || '').toLowerCase();
                        const subjectCode = (row.dataset.subjectCode || '').toLowerCase();
                        const shouldShow = searchValue === '' || subjectName.includes(searchValue) || subjectCode.includes(searchValue);
                        row.style.display = shouldShow ? '' : 'none';
                        const index = row.getAttribute('data-index');
                        const detailsRow = document.querySelector(`.details-row[data-index="${index}"]`);
                        if (detailsRow) detailsRow.style.display = shouldShow ? '' : 'none';
                    });
                    const cards = document.querySelectorAll('.subject-card');
                    cards.forEach(card => {
                        const subjectName = (card.dataset.subjectName || '').toLowerCase();
                        const subjectCode = (card.dataset.subjectCode || '').toLowerCase();
                        const shouldShow = searchValue === '' || subjectName.includes(searchValue) || subjectCode.includes(searchValue);
                        card.style.display = shouldShow ? 'block' : 'none';
                    });
                });
            }
        });
        </script>

      </div>
  </div>

</body>
</html>