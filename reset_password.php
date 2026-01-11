<?php
session_start();
include 'db_connect.php';

$message = "";
$messageType = "";
$tokenValid = false;
$email = "";

// Check if token exists and is valid
if (isset($_GET['token'])) {
    $token = $_GET['token'];
    
    // Check token validity (1 hour expiration)
    $stmt = $conn->prepare("SELECT email, created_at FROM password_resets WHERE token = ?");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $resetData = $result->fetch_assoc();
        $createdAt = strtotime($resetData['created_at']);
        $currentTime = time();
        $timeElapsed = $currentTime - $createdAt;
        
        // Token expires after 1 hour (3600 seconds)
        if ($timeElapsed <= 3600) {
            $tokenValid = true;
            $email = $resetData['email'];
        } else {
            $message = "This password reset link has expired. Please request a new one.";
            $messageType = "error";
        }
    } else {
        $message = "Invalid password reset link.";
        $messageType = "error";
    }
} else {
    $message = "No reset token provided.";
    $messageType = "error";
}

// Handle password reset submission
if ($_SERVER["REQUEST_METHOD"] == "POST" && $tokenValid) {
    $newPassword = $_POST['password'];
    $confirmPassword = $_POST['confirm_password'];
    $token = $_POST['token'];
    
    // Validate passwords
    if (strlen($newPassword) < 8) {
        $message = "Password must be at least 8 characters long.";
        $messageType = "error";
    } elseif ($newPassword !== $confirmPassword) {
        $message = "Passwords do not match.";
        $messageType = "error";
    } else {
        // Hash the new password
        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
        
        // Update user password
        $updateStmt = $conn->prepare("UPDATE users SET password = ? WHERE email = ?");
        $updateStmt->bind_param("ss", $hashedPassword, $email);
        
        if ($updateStmt->execute()) {
            // Delete the used token
            $deleteStmt = $conn->prepare("DELETE FROM password_resets WHERE token = ?");
            $deleteStmt->bind_param("s", $token);
            $deleteStmt->execute();
            
            $message = "Password successfully reset! You can now log in with your new password.";
            $messageType = "success";
            $tokenValid = false; // Prevent form from showing again
        } else {
            $message = "Failed to reset password. Please try again.";
            $messageType = "error";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - BPC SchedSync</title>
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
        
        .reset-password-container {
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
        
        .input-group .form-control {
            border-right: none;
        }
        
        .input-group .btn {
            border: 2px solid #e0e0e0;
            border-left: none;
            border-radius: 0 10px 10px 0;
            background: transparent;
            color: #7f8c8d;
            transition: all 0.3s ease;
        }
        
        .input-group .btn:hover {
            color: #517b3d;
        }
        
        .input-group .form-control:focus + .btn {
            border-color: #517b3d;
        }
        
        .password-requirements {
            font-size: 12px;
            color: #7f8c8d;
            margin-top: 8px;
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
    <div class="reset-password-container">
        <div class="header-section">
            <div class="icon-circle">
                <i class="bi bi-shield-lock-fill"></i>
            </div>
            <h2>Reset Password</h2>
            <p class="subtitle">Enter your new password below.</p>
        </div>

        <?php if ($message != ""): ?>
            <div class="alert alert-<?= $messageType === 'success' ? 'success' : 'danger' ?>">
                <i class="bi bi-<?= $messageType === 'success' ? 'check-circle' : 'exclamation-circle' ?> me-2"></i>
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <?php if ($tokenValid): ?>
        <form method="post" action="" id="resetForm">
            <input type="hidden" name="token" value="<?= htmlspecialchars($_GET['token']) ?>">
            
            <div class="mb-3">
                <label for="password" class="form-label">
                    <i class="bi bi-lock me-2"></i>New Password
                </label>
                <div class="input-group">
                    <input type="password" class="form-control" id="password" name="password" placeholder="Enter new password" required minlength="8">
                    <button type="button" class="btn" id="togglePassword">
                        <i class="bi bi-eye" id="toggleIcon1"></i>
                    </button>
                </div>
                <div class="password-requirements">
                    <i class="bi bi-info-circle me-1"></i>Password must be at least 8 characters long
                </div>
            </div>

            <div class="mb-3">
                <label for="confirm_password" class="form-label">
                    <i class="bi bi-lock-fill me-2"></i>Confirm Password
                </label>
                <div class="input-group">
                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" placeholder="Confirm new password" required minlength="8">
                    <button type="button" class="btn" id="toggleConfirmPassword">
                        <i class="bi bi-eye" id="toggleIcon2"></i>
                    </button>
                </div>
            </div>

            <button type="submit" class="btn btn-reset">
                <i class="bi bi-check-circle me-2"></i>Reset Password
            </button>
        </form>
        <?php endif; ?>

        <div class="back-to-login">
            <a href="login.php">
                <i class="bi bi-arrow-left me-1"></i>Back to Login
            </a>
        </div>
    </div>

    <script src="assets/js/bootstrap.bundle.min.js"></script>
    <script>
        // Toggle password visibility
        const togglePassword = document.querySelector('#togglePassword');
        const passwordInput = document.querySelector('#password');
        const toggleIcon1 = document.querySelector('#toggleIcon1');

        if (togglePassword) {
            togglePassword.addEventListener('click', function () {
                const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
                passwordInput.setAttribute('type', type);
                toggleIcon1.classList.toggle('bi-eye');
                toggleIcon1.classList.toggle('bi-eye-slash');
            });
        }

        const toggleConfirmPassword = document.querySelector('#toggleConfirmPassword');
        const confirmPasswordInput = document.querySelector('#confirm_password');
        const toggleIcon2 = document.querySelector('#toggleIcon2');

        if (toggleConfirmPassword) {
            toggleConfirmPassword.addEventListener('click', function () {
                const type = confirmPasswordInput.getAttribute('type') === 'password' ? 'text' : 'password';
                confirmPasswordInput.setAttribute('type', type);
                toggleIcon2.classList.toggle('bi-eye');
                toggleIcon2.classList.toggle('bi-eye-slash');
            });
        }

        // Password matching validation
        const form = document.getElementById('resetForm');
        if (form) {
            form.addEventListener('submit', function(e) {
                if (passwordInput.value !== confirmPasswordInput.value) {
                    e.preventDefault();
                    alert('Passwords do not match!');
                }
            });
        }
    </script>
</body>
</html>