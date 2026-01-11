<?php
/**
 * Auto Release Rooms
 * 
 * Automatically sets room status back to 'available' after approved request time expires
 * This should be run as a cron job every 5-10 minutes
 * 
 * Location: requests/shared/auto_release_rooms.php
 * 
 * CRON JOB SETUP (add to your server's crontab):
 * */

date_default_timezone_set('Asia/Manila');
include '../../db_connect.php';

$current_datetime = date('Y-m-d H:i:s');
$current_date = date('Y-m-d');
$current_time = date('H:i:s');
$current_day = date('l');

// Find rooms that should be released
// (Approved requests where the end time has passed)
$release_query = "
    SELECT DISTINCT rr.room_id, r.room_code
    FROM room_requests rr
    INNER JOIN rooms r ON rr.room_id = r.room_id
    WHERE rr.status = 'approved'
    AND rr.archived = 0
    AND (
        (rr.request_date < '$current_date')
        OR 
        (rr.request_date = '$current_date' AND rr.time_end <= '$current_time')
    )
    AND r.status = 'occupied'
";

$result = $conn->query($release_query);

if ($result && $result->num_rows > 0) {
    $released_count = 0;
    
    while ($row = $result->fetch_assoc()) {
        $room_id = $row['room_id'];
        $room_code = $row['room_code'];
        
        // Check if there's a current schedule using this room
        $schedule_check = "
            SELECT COUNT(*) as count
            FROM schedules
            WHERE room_id = $room_id
            AND day_of_week = '$current_day'
            AND '$current_time' BETWEEN time_start AND time_end
        ";
        
        $schedule_result = $conn->query($schedule_check);
        $schedule_row = $schedule_result->fetch_assoc();
        
        // Only release if no current schedule is using it
        if ($schedule_row['count'] == 0) {
            // Set room back to available
            $update = "UPDATE rooms SET status = 'available' WHERE room_id = $room_id";
            if ($conn->query($update)) {
                $released_count++;
                echo "Released room: $room_code (ID: $room_id)\n";
            }
        } else {
            echo "Room $room_code still in use by scheduled class\n";
        }
    }
    
    echo "Total rooms released: $released_count\n";
} else {
    echo "No rooms to release at this time\n";
}

$conn->close();

// Log execution
$log_file = __DIR__ . '/auto_release.log';
$log_message = date('Y-m-d H:i:s') . " - Auto release completed\n";
file_put_contents($log_file, $log_message, FILE_APPEND);
?>