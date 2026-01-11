<?php
session_start();
include 'db_connect.php';

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT u.user_id, u.first_name, u.last_name, u.email, u.password, r.role_name 
                            FROM users u 
                            JOIN roles r ON u.role_id = r.role_id 
                            WHERE u.email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();

        if (password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['first_name'] = $user['first_name'];
            $_SESSION['last_name'] = $user['last_name'];
            $_SESSION['role'] = strtolower($user['role_name']);

            if ($user['role_name'] === "Admin") {
                header("Location: dashboards/admindashboard.php");
                exit;
            } elseif ($user['role_name'] === "Student") {
                header("Location: students/dashboard.php");
                exit;
            } elseif ($user['role_name'] === "Instructor") {
                header("Location: teachers/dashboard.php");
                exit;
            } else {
                $message = "Role not recognized.";
            }
        } else {
            $message = "Invalid password.";
        }
    } else {
        $message = "No account found with that email.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BPC:SchedSync - Login</title>
    <link href="assets/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body, html {
            height: 100%;
            overflow: hidden;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .split-container {
            display: flex;
            height: 100vh;
            width: 100%;
        }
        
        .left-side {
            flex: 1;
            background: linear-gradient(rgba(0, 0, 0, 0.5), rgba(0, 0, 0, 0.5)), url('images/BPC_campus.png');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 40px;
            color: white;
            text-align: center;
        }
        
        .left-side .logo-section {
            margin-bottom: 30px;
        }
        
        .left-side .logo-section img {
            width: 100px;
            height: 100px;
            margin-bottom: 20px;
            filter: drop-shadow(0 4px 8px rgba(0, 0, 0, 0.3));
        }
        
        .left-side h1 {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 15px;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.5);
        }
        
        .left-side h2 {
            font-size: 1.5rem;
            font-weight: 500;
            margin-bottom: 10px;
            text-shadow: 1px 1px 3px rgba(0, 0, 0, 0.5);
        }
        
        .left-side p {
            font-size: 1.1rem;
            margin-top: 15px;
        }
        
        .left-side .text-warning {
            color: #ffc107 !important;
            font-weight: 700;
        }
        
        .right-side {
            flex: 0 0 500px;
            background: white;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 60px 50px;
            box-shadow: -5px 0 15px rgba(0, 0, 0, 0.1);
        }
        
        .login-container {
            width: 100%;
            max-width: 400px;
        }
        
        .login-header {
            text-align: center;
            margin-bottom: 40px;
        }
        
        .login-header .logo-circle {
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
        
        .login-header .logo-circle i {
            font-size: 40px;
            color: white;
        }
        
        .login-container h2 {
            color: #2c3e50;
            font-weight: 700;
            font-size: 28px;
            margin-bottom: 8px;
        }
        
        .login-container .subtitle {
            color: #7f8c8d;
            font-size: 14px;
            font-weight: 400;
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
        
        .btn-login {
            background: linear-gradient(135deg, #517b3d 0%, #6a9b50 100%);
            border: none;
            border-radius: 10px;
            padding: 14px;
            font-weight: 600;
            font-size: 16px;
            color: white;
            margin-top: 10px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(81, 123, 61, 0.3);
        }
        
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(81, 123, 61, 0.4);
            background: linear-gradient(135deg, #6a9b50 0%, #517b3d 100%);
        }
        
        .btn-login:active {
            transform: translateY(0);
        }
        
        .error-message {
            background-color: #fee;
            border: 1px solid #fcc;
            color: #c33;
            padding: 12px;
            border-radius: 10px;
            text-align: center;
            margin-bottom: 20px;
            font-size: 14px;
            animation: shake 0.5s;
        }
        
        .forgot-password-link {
            text-align: right;
            margin-top: 10px;
            margin-bottom: 20px;
        }
        
        .forgot-password-link a {
            color: #517b3d;
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .forgot-password-link a:hover {
            color: #6a9b50;
            text-decoration: underline;
        }
        
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-10px); }
            75% { transform: translateX(10px); }
        }
        
        #togglePassword {
            display: none;
        }

        @media (max-width: 992px) {
            .split-container {
                flex-direction: column;
            }
            
            .left-side {
                flex: 0 0 40%;
                min-height: 40vh;
            }
            
            .left-side h1 {
                font-size: 1.8rem;
            }
            
            .left-side h2 {
                font-size: 1.2rem;
            }
            
            .right-side {
                flex: 1;
                padding: 40px 30px;
            }
        }
        
        @media (max-width: 576px) {
            .left-side {
                padding: 30px 20px;
            }
            
            .left-side .logo-section img {
                width: 70px;
                height: 70px;
            }
            
            .left-side h1 {
                font-size: 1.5rem;
            }
            
            .left-side h2 {
                font-size: 1rem;
            }
            
            .right-side {
                padding: 30px 20px;
            }
        }
    </style>
</head>
<body>
    <div class="split-container">
        <div class="left-side">
            <div class="logo-section">
                <img src="images/BPC_logo.png" alt="BPC Logo">
            </div>
            <div>
                <h1>Bulacan Polytechnic College</h1>
                <h2>Class Scheduling and Room Management System</h2>
                <p>Powered by <span class="text-warning">SchedSync</span></p>
            </div>
        </div>

        <div class="right-side">
            <div class="login-container">
                <div class="login-header">
                    <div class="logo-circle">
                        <i class="bi bi-lock-fill"></i>
                    </div>
                    <h2>Welcome Back</h2>
                    <p class="subtitle">Sign in to access SchedSync</p>
                </div>

                <?php if ($message != ""): ?>
                    <div class="error-message">
                        <i class="bi bi-exclamation-circle me-2"></i><?= htmlspecialchars($message) ?>
                    </div>
                <?php endif; ?>

                <form method="post" action="">
                    <div class="mb-3">
                        <label for="signinInput" class="form-label">
                            <i class="bi bi-envelope me-2"></i>Email Address
                        </label>
                        <input type="email" class="form-control" id="signinInput" name="email" placeholder="Enter your email" required>
                    </div>
                    
                    <div class="mb-2 position-relative">
                        <label for="signinPassword" class="form-label">
                            <i class="bi bi-shield-lock me-2"></i>Password
                        </label>
                        <div class="input-group">
                            <input type="password" class="form-control" id="signinPassword" name="password" placeholder="Enter your password" required>
                            <button type="button" class="btn" id="togglePassword" tabindex="-1">
                                <i class="bi bi-eye" id="toggleIcon"></i>
                            </button>
                        </div>
                    </div>

                    <div class="forgot-password-link">
                        <a href="forgot_password.php">
                            <i class="bi bi-question-circle me-1"></i>Forgot Password?
                        </a>
                    </div>

                    <button type="submit" class="btn btn-login w-100">
                        <i class="bi bi-box-arrow-in-right me-2"></i>Sign In
                    </button>
                </form>
            </div>
        </div>
    </div>

    <script src="assets/js/bootstrap.bundle.min.js"></script>
    <script>
        const togglePassword = document.querySelector('#togglePassword');
        const passwordInput = document.querySelector('#signinPassword');
        const toggleIcon = document.querySelector('#toggleIcon');

        togglePassword.addEventListener('click', function () {
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            toggleIcon.classList.toggle('bi-eye');
            toggleIcon.classList.toggle('bi-eye-slash');
        });

        passwordInput.addEventListener('input', function () {
            if (passwordInput.value.trim() === '') {
                togglePassword.style.display = 'none';
            } else {
                togglePassword.style.display = 'inline-block';
            }
        });
    </script>
</body>
</html>