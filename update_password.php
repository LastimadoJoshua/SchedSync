<?php
include 'db_connect.php';

$token = $_POST['token'];
$newPass = $_POST['password'];

$stmt = $conn->prepare("
    SELECT email, expires_at FROM password_resets WHERE token = ?
");
$stmt->bind_param("s", $token);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("Invalid token.");
}

$row = $result->fetch_assoc();

if (strtotime($row['expires_at']) < time()) {
    die("Token expired.");
}

$email = $row['email'];
$hashed = password_hash($newPass, PASSWORD_DEFAULT);

// Update password
$stmt2 = $conn->prepare("UPDATE users SET password = ? WHERE email = ?");
$stmt2->bind_param("ss", $hashed, $email);
$stmt2->execute();

// Delete token so it cannot be reused
$conn->query("DELETE FROM password_resets WHERE token='$token'");

echo "Password updated successfully. <a href='login.php'>Login</a>";
