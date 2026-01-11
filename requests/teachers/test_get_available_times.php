<?php
/**
 * Test file for get_available_times.php
 * This will help us debug the issue
 * 
 * Location: requests/teacher/test_get_available_times.php
 * Access via browser: http://your-site.com/requests/teacher/test_get_available_times.php
 */

// Set timezone to Philippine Time
date_default_timezone_set('Asia/Manila');

// Enable error display
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Testing Get Available Times</h2>";
echo "<hr>";

// Test 1: Check if session works
echo "<h3>Test 1: Session</h3>";
session_start();
if (isset($_SESSION['user_id'])) {
    echo "✅ Session user_id: " . $_SESSION['user_id'] . "<br>";
    if (isset($_SESSION['instructor_id'])) {
        echo "✅ Session instructor_id: " . $_SESSION['instructor_id'] . "<br>";
    } else {
        echo "⚠️ Session instructor_id not set<br>";
    }
} else {
    echo "❌ No session user_id found. Please login first.<br>";
    echo "<a href='../../teachers/room_overview.php'>Go to Room Overview</a>";
    exit();
}

// Test 2: Check database connection
echo "<h3>Test 2: Database Connection</h3>";
if (file_exists('../../db_connect.php')) {
    echo "✅ db_connect.php exists<br>";
    include '../../db_connect.php';
    
    if (isset($conn)) {
        if ($conn->connect_error) {
            echo "❌ Connection error: " . $conn->connect_error . "<br>";
        } else {
            echo "✅ Database connected successfully<br>";
            echo "Database name: " . $conn->query("SELECT DATABASE()")->fetch_row()[0] . "<br>";
        }
    } else {
        echo "❌ \$conn variable not set<br>";
    }
} else {
    echo "❌ db_connect.php not found at ../../db_connect.php<br>";
}

// Test 3: Check if rooms exist
echo "<h3>Test 3: Available Rooms</h3>";
$rooms_query = "SELECT room_id, room_code, status FROM rooms WHERE status = 'available' LIMIT 5";
$rooms_result = $conn->query($rooms_query);

if ($rooms_result && $rooms_result->num_rows > 0) {
    echo "✅ Found " . $rooms_result->num_rows . " available rooms:<br>";
    echo "<ul>";
    while ($room = $rooms_result->fetch_assoc()) {
        echo "<li>Room ID: {$room['room_id']}, Code: {$room['room_code']}, Status: {$room['status']}</li>";
    }
    echo "</ul>";
} else {
    echo "❌ No available rooms found<br>";
}

// Test 4: Check current time
echo "<h3>Test 4: Current Time (Philippine Time)</h3>";
echo "Current date: " . date('Y-m-d') . "<br>";
echo "Current time: " . date('H:i:s') . " (" . date('h:i A') . ")<br>";
echo "Current day: " . date('l') . "<br>";

// Test 5: Simulate the actual request
echo "<h3>Test 5: Simulate Request</h3>";
$test_room_id = 1; // Change this to a valid room_id from your database
$test_date = date('Y-m-d');
$day_of_week = date('l');
$current_time = date('H:i:s');

echo "Testing with:<br>";
echo "- Room ID: $test_room_id<br>";
echo "- Date: $test_date<br>";
echo "- Day: $day_of_week<br>";
echo "- Current Time: $current_time<br><br>";

// Get schedules for this room
$schedule_query = "
    SELECT 
        time_start, 
        time_end,
        section_code,
        subject_code
    FROM schedules s
    LEFT JOIN section sec ON s.section_id = sec.section_id
    LEFT JOIN subjects sub ON s.subject_id = sub.subject_id
    WHERE s.room_id = $test_room_id 
    AND s.day_of_week = '$day_of_week'
    ORDER BY time_start ASC
";

$schedule_result = $conn->query($schedule_query);

if ($schedule_result) {
    if ($schedule_result->num_rows > 0) {
        echo "✅ Found " . $schedule_result->num_rows . " schedule(s) for this room today:<br>";
        echo "<ul>";
        while ($sched = $schedule_result->fetch_assoc()) {
            echo "<li>{$sched['time_start']} - {$sched['time_end']} ({$sched['section_code']} - {$sched['subject_code']})</li>";
        }
        echo "</ul>";
    } else {
        echo "✅ No schedules found - room is free all day!<br>";
    }
} else {
    echo "❌ Query error: " . $conn->error . "<br>";
}

// Test 6: Test the actual PHP file
echo "<h3>Test 6: Call Actual get_available_times.php</h3>";
echo "<div id='test-result'>Testing...</div>";

echo "
<script>
console.log('Starting test...');
fetch('get_available_times.php', {
    method: 'POST',
    headers: {
        'Content-Type': 'application/x-www-form-urlencoded',
    },
    body: 'room_id=$test_room_id&date=$test_date'
})
.then(response => response.text())
.then(text => {
    console.log('Raw response:', text);
    document.getElementById('test-result').innerHTML = '<pre>' + text + '</pre>';
})
.catch(error => {
    console.error('Error:', error);
    document.getElementById('test-result').innerHTML = '❌ Error: ' + error;
});
</script>
";

$conn->close();
?>

<style>
body {
    font-family: Arial, sans-serif;
    padding: 20px;
    background: #f5f5f5;
}
h2 {
    color: #333;
    border-bottom: 2px solid #4CAF50;
    padding-bottom: 10px;
}
h3 {
    color: #666;
    margin-top: 20px;
    background: white;
    padding: 10px;
    border-left: 4px solid #2196F3;
}
pre {
    background: #fff;
    padding: 15px;
    border-radius: 5px;
    border: 1px solid #ddd;
    overflow-x: auto;
}
ul {
    background: white;
    padding: 15px 30px;
    border-radius: 5px;
}
</style>