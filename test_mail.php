<?php
// Temporary diagnostic file - DELETE after testing!

echo "<h2>Server Mail Configuration Test</h2>";
echo "<hr>";

// Test 1: Check if mail() function exists
echo "<h3>Test 1: PHP mail() function</h3>";
if (function_exists('mail')) {
    echo "✅ mail() function is available<br>";
    
    // Try sending a test email
    $to = "joshua.lastimado@bpc.edu.ph"; // Change to your email
    $subject = "Test Email from BPC SchedSync";
    $message = "This is a test email to verify mail functionality.";
    $headers = "From: noreply@bpc-schedsync.com\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    
    if (mail($to, $subject, $message, $headers)) {
        echo "✅ Test email sent successfully! Check your inbox (and spam folder).<br>";
    } else {
        echo "❌ mail() function exists but failed to send. Server mail might be disabled.<br>";
    }
} else {
    echo "❌ mail() function is NOT available on this server<br>";
}

echo "<hr>";

// Test 2: Check PHPMailer
echo "<h3>Test 2: PHPMailer Installation</h3>";
if (file_exists('vendor/autoload.php')) {
    echo "✅ PHPMailer vendor folder exists<br>";
    require 'vendor/autoload.php';
    
    if (class_exists('PHPMailer\PHPMailer\PHPMailer')) {
        echo "✅ PHPMailer class is loaded<br>";
    } else {
        echo "❌ PHPMailer class not found<br>";
    }
} else {
    echo "❌ vendor/autoload.php not found<br>";
}

echo "<hr>";

// Test 3: Server Info
echo "<h3>Test 3: Server Information</h3>";
echo "Server: " . $_SERVER['SERVER_SOFTWARE'] . "<br>";
echo "PHP Version: " . phpversion() . "<br>";
echo "Host: " . $_SERVER['HTTP_HOST'] . "<br>";

echo "<hr>";

// Test 4: SMTP Port Check
echo "<h3>Test 4: SMTP Port Availability</h3>";
$smtp_servers = [
    'Gmail SMTP' => ['host' => 'smtp.gmail.com', 'port' => 587],
    'Gmail SMTP SSL' => ['host' => 'smtp.gmail.com', 'port' => 465],
];

foreach ($smtp_servers as $name => $config) {
    $connection = @fsockopen($config['host'], $config['port'], $errno, $errstr, 5);
    if ($connection) {
        echo "✅ $name ({$config['host']}:{$config['port']}) - Port is open<br>";
        fclose($connection);
    } else {
        echo "❌ $name ({$config['host']}:{$config['port']}) - Port is blocked (Error: $errstr)<br>";
    }
}

echo "<hr>";
echo "<p><strong>What to do next:</strong></p>";
echo "<ul>";
echo "<li>If mail() test succeeded: Check your email inbox (and spam folder)</li>";
echo "<li>If mail() failed: Your hosting doesn't support PHP mail() - we need to use SMTP</li>";
echo "<li>If SMTP ports are blocked: Contact your hosting provider to enable SMTP</li>";
echo "<li><strong>DELETE this test_mail.php file after testing!</strong></li>";
echo "</ul>";
?>