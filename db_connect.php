<?php
// Database connection settings
$servername = "localhost";     
$username   = "root";          
$password   = "";              
$dbname     = "dbs14854877";  

$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");
?>
