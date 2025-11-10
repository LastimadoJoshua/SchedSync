<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php"); 
    exit(); 
}
include '../db_connect.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Admin Dashboard</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body>

  <!-- Full-width header -->
  <?php include '../menu-header-sidebar/header.php'; ?> 

  <div class="d-flex">
      <!-- Sidebar -->
      <?php include '../menu-header-sidebar/adminsidebar1.php'; ?> 

      <!-- Main content -->
      <div class="flex-grow-1 p-4">

       

          <?php
          // --- Counts ---
          $programs = $conn->query("SELECT COUNT(*) AS total FROM program")->fetch_assoc()['total'];
          $subjects = $conn->query("SELECT COUNT(*) AS total FROM subjects")->fetch_assoc()['total'];
          $available_rooms = $conn->query("SELECT COUNT(*) AS total FROM rooms WHERE status = 1")->fetch_assoc()['total'];
          $occupied_rooms = $conn->query("SELECT COUNT(*) AS total FROM rooms WHERE status = 2")->fetch_assoc()['total'];

          // --- Current day for schedule ---
          $current_day = date("l"); // Monday, Tuesday, etc.

          $sql = "
          SELECT r.room_code, rt.room_type_name, s.section_code, 
                sch.time_start, sch.time_end,
                u.name AS instructor,
                r.status
          FROM rooms r
          LEFT JOIN roomtype rt ON r.room_type_id = rt.room_type_id
          LEFT JOIN schedules sch ON sch.room_id = r.room_id
          LEFT JOIN availability a ON sch.availability_id = a.availability_id AND a.day_of_week = '$current_day'
          LEFT JOIN section s ON sch.section_id = s.section_id
          LEFT JOIN instructors i ON sch.instructor_id = i.instructor_id
          LEFT JOIN users u ON i.user_id = u.user_id
          ";
          $result = $conn->query($sql);
          ?>

          <!-- Summary Cards -->
          <div class="row g-4 mb-4">
              <div class="col-md-3">
                  <a href="../pages/programs.php" class="text-decoration-none">
                      <div class="card text-center shadow-sm h-100">
                          <div class="card-body">
                              <i class="bi bi-clipboard" style="font-size:2rem;"></i>
                              <h5 class="card-title mt-2">Programs</h5>
                              <p class="card-text"><?= $programs ?> Available</p>
                          </div>
                      </div>
                  </a>
              </div>
              <div class="col-md-3">
                  <a href="../pages/subjects.php" class="text-decoration-none">
                      <div class="card text-center shadow-sm h-100">
                          <div class="card-body">
                              <i class="bi bi-book" style="font-size:2rem;"></i>
                              <h5 class="card-title mt-2">Subjects</h5>
                              <p class="card-text"><?= $subjects ?> Offered</p>
                          </div>
                      </div>
                  </a>
              </div>
              <div class="col-md-3">
                  <a href="../pages/rooms.php" class="text-decoration-none">
                      <div class="card text-center shadow-sm h-100">
                          <div class="card-body">
                              <i class="bi bi-door-open" style="font-size:2rem;"></i>
                              <h5 class="card-title mt-2">Available Rooms</h5>
                              <p class="card-text"><?= $available_rooms ?> Available</p>
                          </div>
                      </div>
                  </a>
              </div>
              <div class="col-md-3">
                  <div class="card text-center shadow-sm h-100">
                      <div class="card-body">
                          <i class="bi bi-people" style="font-size:2rem;"></i>
                          <h5 class="card-title mt-2">Occupied Rooms</h5>
                          <p class="card-text"><?= $occupied_rooms ?> Rooms in use</p>
                      </div>
                  </div>
              </div>
          </div>
             <!-- Date Container -->
          <div id="formContainer" class="p-1 border bg-white rounded mb-4">
              <div class="date-container d-flex justify-content-between align-items-center p-3 shadow-sm rounded">
                  <!-- Left Side -->
                  <div class="date-left">
                      <h2 class="h5 d-flex align-items-center mb-1">
                          <i class="bi bi-calendar3 me-2"></i>Realtime Rooms Overview
                      </h2>
                      <p id="todayDate" class="mb-2 text-muted"></p>
                    <!--  <div class="d-flex gap-2">
                          <button class="active-day-btn btn btn-sm px-3 py-1 rounded-3" id="activeDayBtn">
                               <span class="dot"></span>
                          </button>
                          <button class="not-active-btn btn btn-sm px-3 py-1 rounded-3" id="notActiveBtn">
                              <span class="dot"></span>
                          </button>
                      </div>-->
                  </div>

                  <!-- Right Side -->
                  <div class="date-right text-end">
                      <div class="current-time mb-2" id="currentTime">--:--</div>
                  </div>
              </div>
          </div>

          <!-- Room Schedule Table -->
          <div class="card shadow-sm">
              <div class="card-header bg-light">
             
              </div>
              <div class="card-body">
                  <table class="table table-bordered table-striped align-middle">
                      <thead>
                          <tr>
                              <th onclick="sortTable(0)">Room</th>
                              <th onclick="sortTable(1)">Room Type</th>
                              <th>Section</th>
                              <th>Duration</th>
                              <th>Instructor</th>
                              <th onclick="sortTable(5)">Status</th>
                          </tr>
                      </thead>
                      <tbody>
                          <?php while($row = $result->fetch_assoc()): ?>
                          <tr>
                              <td><?= $row['room_code']; ?></td>
                              <td><?= $row['room_type_name']; ?></td>
                              <td><?= $row['section_code'] ?? 'N/A'; ?></td>
                              <td>
                                <?php 
                                if ($row['time_start'] && $row['time_end']) {
                                    echo date("h:i A", strtotime($row['time_start'])) . " - " . date("h:i A", strtotime($row['time_end']));
                                } else {
                                    echo "N/A";
                                }
                                ?>
                              </td>
                              <td><?= $row['instructor'] ?? 'N/A'; ?></td>
                              <td>
                                <?php
                                  if ($row['status'] == 1) {
                                    echo "<span class='text-success fw-bold'>Available</span>";
                                  } elseif ($row['status'] == 2) {
                                    echo "<span class='text-danger fw-bold'>Occupied</span>";
                                  } else {
                                    echo "<span class='text-warning fw-bold'>Maintenance</span>";
                                  }
                                ?>
                              </td>
                          </tr>
                          <?php endwhile; ?>
                      </tbody>
                  </table>
              </div>
          </div>

      </div> <!-- End main content -->
  </div> <!-- End flex container -->

  <script>
  // Simple table sorting
  function sortTable(n) {
    var table, rows, switching, i, x, y, shouldSwitch, dir, switchcount = 0;
    table = document.querySelector("table");
    switching = true;
    dir = "asc"; 
    while (switching) {
      switching = false;
      rows = table.rows;
      for (i = 1; i < (rows.length - 1); i++) {
        shouldSwitch = false;
        x = rows[i].getElementsByTagName("TD")[n];
        y = rows[i + 1].getElementsByTagName("TD")[n];
        if (dir == "asc") {
          if (x.innerText.toLowerCase() > y.innerText.toLowerCase()) {
            shouldSwitch = true;
            break;
          }
        } else if (dir == "desc") {
          if (x.innerText.toLowerCase() < y.innerText.toLowerCase()) {
            shouldSwitch = true;
            break;
          }
        }
      }
      if (shouldSwitch) {
        rows[i].parentNode.insertBefore(rows[i + 1], rows[i]);
        switching = true;
        switchcount ++;
      } else {
        if (switchcount == 0 && dir == "asc") {
          dir = "desc";
          switching = true;
        }
      }
    }
  }

  // Dynamic Date & Time
  function updateDateTime() {
      const now = new Date();
      const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
      document.getElementById("todayDate").innerText = now.toLocaleDateString("en-US", options);
      document.getElementById("currentTime").innerText = now.toLocaleTimeString("en-US", {
          hour: '2-digit', minute: '2-digit'
      });
  }
  updateDateTime();
  setInterval(updateDateTime, 1000);
  </script>

</body>
</html>
