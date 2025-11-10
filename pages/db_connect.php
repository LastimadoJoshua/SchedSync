<?php
// Database connection settings
$servername = "localhost";      // stays "localhost" on most servers
$username   = "root";           // default for XAMPP/WAMP is "root"
$password   = "";               // default is empty (change if you set one)
$dbname     = "schedsync_db";  // <-- replace with your database name

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");
?>
