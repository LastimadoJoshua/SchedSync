<?php
session_start();
include '../db_connect.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

// Get JSON input
$data = json_decode(file_get_contents('php://input'), true);

$user_id = $_SESSION['user_id'];
$current_password = $data['currentPassword'] ?? '';
$new_password = $data['newPassword'] ?? '';
$confirm_password = $data['confirmPassword'] ?? '';

// Validate inputs
if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
    echo json_encode(['success' => false, 'message' => 'All fields are required']);
    exit;
}

if ($new_password !== $confirm_password) {
    echo json_encode(['success' => false, 'message' => 'New passwords do not match']);
    exit;
}

// Validate password requirements
if (strlen($new_password) < 8 || 
    !preg_match('/[A-Z]/', $new_password) || 
    !preg_match('/[a-z]/', $new_password) || 
    !preg_match('/[0-9]/', $new_password) || 
    !preg_match('/[!@#$%^&*(),.?":{}|<>]/', $new_password)) {
    echo json_encode(['success' => false, 'message' => 'Password does not meet all requirements']);
    exit;
}

// Get current user data
$stmt = $conn->prepare("SELECT password, role_id FROM users WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'User not found']);
    exit;
}

$user = $result->fetch_assoc();
$stmt->close();

// Verify current password
if (!password_verify($current_password, $user['password'])) {
    echo json_encode(['success' => false, 'message' => 'Current password is incorrect']);
    exit;
}

// Hash new password
$new_password_hash = password_hash($new_password, PASSWORD_DEFAULT);

// Update password in database
$stmt = $conn->prepare("UPDATE users SET password = ? WHERE user_id = ?");
$stmt->bind_param("si", $new_password_hash, $user_id);

if ($stmt->execute()) {
    // Determine redirect URL based on role_id
    $redirect_url = '';
    switch ($user['role_id']) {
        case 1:
            $redirect_url = '../dashboards/admindashboard.php';
            break;
        case 2:
            $redirect_url = '../teachers/index.php';
            break;
        case 3:
            $redirect_url = '../students/index.php';
            break;
        default:
            $redirect_url = 'index.php';
    }
    
    echo json_encode([
        'success' => true, 
        'message' => 'Password changed successfully!',
        'redirect' => $redirect_url
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to update password']);
}

$stmt->close();
$conn->close();
?>