<?php
/**
 * Get Available Time Slots for Room Request
 * 
 * This file returns available time slots for a specific room on a specific date
 * Only returns times from CURRENT TIME onwards (real-time availability)
 * 
 * Location: requests/teacher/get_available_times.php
 */

// Set timezone to Philippine Time
date_default_timezone_set('Asia/Manila');

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 0); // Don't display errors in JSON response
ini_set('log_errors', 1);

session_start();
header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit();
}

// Check if db_connect.php exists
if (!file_exists('../../db_connect.php')) {
    echo json_encode(['success' => false, 'message' => 'Database connection file not found']);
    exit();
}

include '../../db_connect.php';

// Check database connection
if (!isset($conn) || $conn->connect_error) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit();
}

// Get POST parameters
$room_id = isset($_POST['room_id']) ? intval($_POST['room_id']) : 0;
$date = isset($_POST['date']) ? $_POST['date'] : '';

// Validate inputs
if ($room_id <= 0 || empty($date)) {
    echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
    exit();
}

// Get day of week for the requested date
$day_of_week = date('l', strtotime($date));

// Get current time (only if requesting for today)
$current_time = date('H:i:s');
$is_today = ($date === date('Y-m-d'));

// Get all scheduled times for this room on this day
$schedule_query = "
    SELECT 
        time_start, 
        time_end,
        section_code,
        subject_code
    FROM schedules s
    LEFT JOIN section sec ON s.section_id = sec.section_id
    LEFT JOIN subjects sub ON s.subject_id = sub.subject_id
    WHERE s.room_id = ? 
    AND s.day_of_week = ?
    ORDER BY time_start ASC
";

$stmt = $conn->prepare($schedule_query);
$stmt->bind_param("is", $room_id, $day_of_week);
$stmt->execute();
$result = $stmt->get_result();

$scheduled_times = [];
while ($row = $result->fetch_assoc()) {
    $scheduled_times[] = [
        'start' => $row['time_start'],
        'end' => $row['time_end'],
        'section' => $row['section_code'],
        'subject' => $row['subject_code']
    ];
}

// Define operating hours (adjust based on your school's schedule)
$operating_start = '07:00:00';
$operating_end = '19:00:00'; // 7 PM

// If today, use current time as start if it's later than operating start
if ($is_today && $current_time > $operating_start) {
    $operating_start = $current_time;
}

// Generate available time slots
$available_slots = [];

// Convert times to timestamps for easier comparison
$current_timestamp = strtotime($operating_start);
$end_timestamp = strtotime($operating_end);

// Function to check if a time range is available
function isTimeAvailable($start, $end, $scheduled_times) {
    $start_time = strtotime($start);
    $end_time = strtotime($end);
    
    foreach ($scheduled_times as $schedule) {
        $sched_start = strtotime($schedule['start']);
        $sched_end = strtotime($schedule['end']);
        
        // Check if there's any overlap
        if (($start_time >= $sched_start && $start_time < $sched_end) ||
            ($end_time > $sched_start && $end_time <= $sched_end) ||
            ($start_time <= $sched_start && $end_time >= $sched_end)) {
            return false;
        }
    }
    return true;
}

// Generate time slots (1-hour intervals minimum, but can request longer)
if (empty($scheduled_times)) {
    // No schedule today, entire day is available
    // Round current time to next hour
    $rounded_start = ceil($current_timestamp / 3600) * 3600;
    
    while ($rounded_start < $end_timestamp) {
        $slot_start = date('H:i:s', $rounded_start);
        
        // Offer different duration options
        $durations = [1, 2, 3]; // 1 hour, 2 hours, 3 hours
        
        foreach ($durations as $duration) {
            $slot_end_timestamp = $rounded_start + ($duration * 3600);
            
            if ($slot_end_timestamp <= $end_timestamp) {
                $slot_end = date('H:i:s', $slot_end_timestamp);
                
                $available_slots[] = [
                    'start' => $slot_start,
                    'end' => $slot_end,
                    'display' => date('h:i A', strtotime($slot_start)) . ' - ' . 
                                date('h:i A', strtotime($slot_end)) . 
                                ' (' . $duration . 'h)'
                ];
            }
        }
        
        // Move to next hour
        $rounded_start += 3600;
    }
} else {
    // Room has schedule, find gaps between classes
    $check_time = $current_timestamp;
    
    // Round to next 30 minutes for cleaner slots
    $check_time = ceil($check_time / 1800) * 1800;
    
    while ($check_time < $end_timestamp) {
        $slot_start = date('H:i:s', $check_time);
        
        // Try different durations
        $durations = [1, 2, 3]; // hours
        
        foreach ($durations as $duration) {
            $slot_end_timestamp = $check_time + ($duration * 3600);
            
            if ($slot_end_timestamp <= $end_timestamp) {
                $slot_end = date('H:i:s', $slot_end_timestamp);
                
                // Check if this time slot is available
                if (isTimeAvailable($slot_start, $slot_end, $scheduled_times)) {
                    $available_slots[] = [
                        'start' => $slot_start,
                        'end' => $slot_end,
                        'display' => date('h:i A', strtotime($slot_start)) . ' - ' . 
                                    date('h:i A', strtotime($slot_end)) . 
                                    ' (' . $duration . 'h)'
                    ];
                }
            }
        }
        
        // Move to next 30 minutes
        $check_time += 1800;
    }
}

// Remove duplicate slots (keep longer durations)
$unique_slots = [];
$seen_starts = [];

foreach ($available_slots as $slot) {
    if (!in_array($slot['start'], $seen_starts)) {
        $seen_starts[] = $slot['start'];
    }
}

// Filter to keep all unique combinations
$final_slots = array_values(array_unique($available_slots, SORT_REGULAR));

// Limit to reasonable number of options
$final_slots = array_slice($final_slots, 0, 20);

if (empty($final_slots)) {
    // Check if room is currently occupied or just no time left today
    $is_occupied_now = false;
    foreach ($scheduled_times as $schedule) {
        if ($current_time >= $schedule['start'] && $current_time < $schedule['end']) {
            $is_occupied_now = true;
            break;
        }
    }
    
    $message = $is_occupied_now 
        ? 'Room is currently occupied. No available time slots remaining today.'
        : 'No available time slots remaining for today.';
    
    echo json_encode([
        'success' => false, 
        'message' => $message,
        'slots' => []
    ]);
} else {
    echo json_encode([
        'success' => true, 
        'slots' => $final_slots,
        'total' => count($final_slots)
    ]);
}

$stmt->close();
$conn->close();
?>