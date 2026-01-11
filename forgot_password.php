<?php
session_start();
include 'db_connect.php';
require 'vendor/autoload.php'; // PHPMailer autoload

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$message = "";
$messageType = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);
    
    // Check if email exists
    $stmt = $conn->prepare("SELECT user_id, first_name FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        
        // Generate unique token
        $token = bin2hex(random_bytes(32));
        
        // Delete old tokens for this email
        $deleteStmt = $conn->prepare("DELETE FROM password_resets WHERE email = ?");
        $deleteStmt->bind_param("s", $email);
        $deleteStmt->execute();
        
        // Store token in database
        $insertStmt = $conn->prepare("INSERT INTO password_resets (email, token) VALUES (?, ?)");
        $insertStmt->bind_param("ss", $email, $token);
        $insertStmt->execute();
        
        // Determine if we're on localhost or live server
        $isLocalhost = ($_SERVER['HTTP_HOST'] == 'localhost' || strpos($_SERVER['HTTP_HOST'], '127.0.0.1') !== false);
        
        if ($isLocalhost) {
            $resetLink = "http://localhost/schedsync/reset_password.php?token=" . $token;
        } else {
            $resetLink = "https://bpc-schedsync.com/reset_password.php?token=" . $token;
        }
        
        $mail = new PHPMailer(true);
        
        try {
            // Server settings
            $mail->isSMTP();
            $mail->Host = 'smtp.gmail.com';
            $mail->SMTPAuth = true;
            $mail->Username = 'BPCSchedSync@gmail.com';
            $mail->Password = 'banfwzmphrxrmrgj';
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = 587;
            
            // Recipients
            $mail->setFrom('BPCSchedSync@gmail.com', 'BPC SchedSync');
            $mail->addAddress($email, $user['first_name']);
            
            // Content
            $mail->isHTML(true);
            $mail->Subject = 'Password Reset Request - BPC SchedSync';
            $mail->Body = "
                <html>
                <body style='font-family: Arial, sans-serif;'>
                    <div style='max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd; border-radius: 10px;'>
                        <h2 style='color: #517b3d;'>Password Reset Request</h2>
                        <p>Hello {$user['first_name']},</p>
                        <p>We received a request to reset your password for your BPC SchedSync account.</p>
                        <p>Click the button below to reset your password:</p>
                        <p style='text-align: center; margin: 30px 0;'>
                            <a href='{$resetLink}' style='background-color: #517b3d; color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px; display: inline-block;'>Reset Password</a>
                        </p>
                        <p>Or copy and paste this link into your browser:</p>
                        <p style='word-break: break-all; color: #666;'>{$resetLink}</p>
                        <p style='color: #999; font-size: 12px; margin-top: 30px;'>This link will expire in 1 hour.</p>
                        <p style='color: #999; font-size: 12px;'>If you didn't request this, please ignore this email.</p>
                    </div>
                </body>
                </html>
            ";
            
            $mail->send();
            $message = "Password reset instructions have been sent to your email.";
            $messageType = "success";
        } catch (Exception $e) {
            $message = "Failed to send email. Please try again later.";
            $messageType = "error";
        }
    } else {
        // Don't reveal if email exists or not (security best practice)
        $message = "If that email exists in our system, you will receive password reset instructions.";
        $messageType = "success";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - BPC SchedSync</title>
    <link href="assets/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #517b3d 0%, #6a9b50 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .forgot-password-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
            max-width: 500px;
            width: 100%;
            padding: 50px 40px;
        }
        
        .header-section {
            text-align: center;
            margin-bottom: 40px;
        }
        
        .icon-circle {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #517b3d 0%, #6a9b50 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 25px;
            box-shadow: 0 5px 15px rgba(81, 123, 61, 0.3);
        }
        
        .icon-circle i {
            font-size: 40px;
            color: white;
        }
        
        h2 {
            color: #2c3e50;
            font-weight: 700;
            font-size: 28px;
            margin-bottom: 10px;
        }
        
        .subtitle {
            color: #7f8c8d;
            font-size: 14px;
            line-height: 1.6;
        }
        
        .alert {
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 25px;
        }
        
        .alert-success {
            background-color: #d4edda;
            border: 1px solid #c3e6cb;
            color: #155724;
        }
        
        .alert-danger {
            background-color: #f8d7da;
            border: 1px solid #f5c6cb;
            color: #721c24;
        }
        
        .form-label {
            font-weight: 600;
            color: #34495e;
            font-size: 14px;
            margin-bottom: 8px;
        }
        
        .form-control {
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            padding: 12px 15px;
            font-size: 15px;
            transition: all 0.3s ease;
        }
        
        .form-control:focus {
            border-color: #517b3d;
            box-shadow: 0 0 0 0.2rem rgba(81, 123, 61, 0.15);
            outline: none;
        }
        
        .btn-reset {
            background: linear-gradient(135deg, #517b3d 0%, #6a9b50 100%);
            border: none;
            border-radius: 10px;
            padding: 14px;
            font-weight: 600;
            font-size: 16px;
            color: white;
            width: 100%;
            margin-top: 20px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(81, 123, 61, 0.3);
        }
        
        .btn-reset:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(81, 123, 61, 0.4);
            background: linear-gradient(135deg, #6a9b50 0%, #517b3d 100%);
        }
        
        .back-to-login {
            text-align: center;
            margin-top: 25px;
        }
        
        .back-to-login a {
            color: #517b3d;
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .back-to-login a:hover {
            color: #6a9b50;
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="forgot-password-container">
        <div class="header-section">
            <div class="icon-circle">
                <i class="bi bi-key-fill"></i>
            </div>
            <h2>Forgot Password?</h2>
            <p class="subtitle">Enter your email address and we'll send you instructions to reset your password.</p>
        </div>

        <?php if ($message != ""): ?>
            <div class="alert alert-<?= $messageType === 'success' ? 'success' : 'danger' ?>">
                <i class="bi bi-<?= $messageType === 'success' ? 'check-circle' : 'exclamation-circle' ?> me-2"></i>
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <form method="post" action="">
            <div class="mb-3">
                <label for="email" class="form-label">
                    <i class="bi bi-envelope me-2"></i>Email Address
                </label>
                <input type="email" class="form-control" id="email" name="email" placeholder="Enter your registered email" required>
            </div>

            <button type="submit" class="btn btn-reset">
                <i class="bi bi-envelope-paper me-2"></i>Send Reset Link
            </button>
        </form>

        <div class="back-to-login">
            <a href="login.php">
                <i class="bi bi-arrow-left me-1"></i>Back to Login
            </a>
        </div>
    </div>

    <script src="assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>