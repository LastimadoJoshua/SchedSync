<?php
session_start();
include 'db_connect.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';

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

        // Generate token + expiration
        $token = bin2hex(random_bytes(32));
        $expires = date("Y-m-d H:i:s", strtotime("+1 hour"));

        // Delete previous tokens
        $conn->query("DELETE FROM password_resets WHERE email='$email'");

        // Insert new token
        $stmtToken = $conn->prepare("
            INSERT INTO password_resets (email, token, expires_at)
            VALUES (?, ?, ?)
        ");
        $stmtToken->bind_param("sss", $email, $token, $expires);
        $stmtToken->execute();

        // Create reset link
        $resetLink = "https://bpc-schedsync.com/reset_password.php?token=$token";

        // Send email
        $mail = new PHPMailer(true);

        try {
            $mail->isSMTP();
            $mail->Host = 'smtp.gmail.com';
            $mail->SMTPAuth = true;
            $mail->Username = 'BPCSchedsync@gmail.com';
            $mail->Password = 'banf wzmp hrxr mrgj';
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = 587;

            $mail->setFrom('BPCSchedsync@gmail.com', 'BPC SchedSync');
            $mail->addAddress($email, $user['first_name']);

            $mail->isHTML(true);
            $mail->Subject = 'Password Reset Request - BPC SchedSync';
            $mail->Body = "
                <h3>Hello {$user['first_name']},</h3>
                <p>Click the button below to reset your password:</p>
                <p>
                    <a href='$resetLink' style='padding:10px 20px; background:#517b3d; color:white; text-decoration:none; border-radius:5px;'>
                        Reset Password
                    </a>
                </p>
                <p>If the button doesn't work, copy this link:</p>
                <p>$resetLink</p>
                <p><i>This link expires in 1 hour.</i></p>
            ";

            $mail->send();
            $message = "Password reset instructions sent to your email.";
            $messageType = "success";

        } catch (Exception $e) {
            $message = "Email could not be sent. Error: " . $mail->ErrorInfo;
            $messageType = "error";
        }
    } else {
        $message = "If that email exists, a reset link has been sent.";
        $messageType = "success";
    }
}
?>
