<?php
session_start();
include 'db_connect.php'; // connection file

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    // Updated query to get first_name and last_name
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
            // Store session with first_name and last_name
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['first_name'] = $user['first_name'];
            $_SESSION['last_name'] = $user['last_name'];
            $_SESSION['role'] = strtolower($user['role_name']); // Store as lowercase for sidebar compatibility

            // Redirect by role
            if ($user['role_name'] === "Admin") {
                header("Location: dashboards/admindashboard.php");
                exit;
            } elseif ($user['role_name'] === "Student") {
                header("Location: students/index.php");
                exit;
            } elseif ($user['role_name'] === "Instructor") {
                header("Location: teachers/index.php");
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
    <title>BPC:SchedSync</title>
    <link href="assets/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="assets/customcss/landing-page.css" rel="stylesheet">

    <style>
        body {
            overflow: hidden;
        }
        
        /* Enhanced login form design */
        .login-container {
            max-width: 450px;
            margin: 0 auto;
            padding: 40px 35px;
            background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
            border-radius: 20px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.15);
            border: 1px solid rgba(0, 0, 0, 0.05);
        }
        
        .login-header {
            text-align: center;
            margin-bottom: 35px;
        }
        
        .login-header .logo-circle {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #517b3d 0%, #6a9b50 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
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
        
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-10px); }
            75% { transform: translateX(10px); }
        }
        
        #togglePassword {
            display: none;
        }
        
        .password-hint {
            font-size: 12px;
            color: #95a5a6;
            margin-top: 5px;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-light shadow-sm fixed-top">
        <div class="container-fluid d-flex">
            <a class="navbar-brand d-flex ms-lg-5 align-items-center flex-grow-1 pe-2 mb-0" href="https://bpc.edu.ph/" target="_blank" rel="noopener">
                <img src="images/BPC_logo.png" alt="BPC Logo" width="32" height="32" class="me-2">
                <span class="brand-text fw-bold text-yellow">BULACAN POLYTECHNIC COLLEGE</span>
            </a>

            <button class="navbar-toggler navbar-dark ms-2" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar"
                    aria-controls="mainNavbar" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="mainNavbar">
                <ul class="navbar-nav align-items-lg-center me-lg-auto">
                    <li class="nav-item">
                        <a class="nav-link text-light" href="index.php">Home</a>
                    </li>
                    <li class="nav-item ms-lg-3">
                        <a class="nav-link text-light" href="#signin-wrapper">Login</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero -->
    <div id="hero" class="hero text-light">
        <div>
            <h1 class="fw-bold display-4">Bulacan Polytechnic College</h1>
            <h2 class="fw-semibold">Class Scheduling and Room Management System</h2>
            <p class="lead mt-3">Powered by <span class="fw-bold text-warning">SchedSync</span></p>
        </div>
    </div>

    <!-- Signin wrapper -->
    <div id="signin-wrapper" style="display:none;" class="container">
        <div id="signin-container" class="d-flex justify-content-center align-items-center vh-100">
            
            <!-- Enhanced Login Card -->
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
                    
                    <div class="mb-4 position-relative">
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

                    <button type="submit" class="btn btn-login w-100">
                        <i class="bi bi-box-arrow-in-right me-2"></i>Sign In
                    </button>
                </form>
            </div>
            <!-- End enhanced login block -->

        </div>
    </div>

    <script src="assets/js/bootstrap.bundle.min.js"></script>
    <script>
        const togglePassword = document.querySelector('#togglePassword');
        const passwordInput = document.querySelector('#signinPassword');
        const toggleIcon = document.querySelector('#toggleIcon');

        // Toggle visibility of password
        togglePassword.addEventListener('click', function () {
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            toggleIcon.classList.toggle('bi-eye');
            toggleIcon.classList.toggle('bi-eye-slash');
        });

        // Hide/show eye icon depending on input content
        passwordInput.addEventListener('input', function () {
            if (passwordInput.value.trim() === '') {
                togglePassword.style.display = 'none';
            } else {
                togglePassword.style.display = 'inline-block';
            }
        });

        // Show/hide sections logic
        const heroSection = document.querySelector('#hero');
        const signinWrapper = document.querySelector('#signin-wrapper');
        const loginLink = document.querySelector('a[href="#signin-wrapper"]');
        const homeLink = document.querySelector('a[href="index.php"]');
        const navbarCollapse = document.querySelector('#mainNavbar');
        const bsCollapse = new bootstrap.Collapse(navbarCollapse, { toggle: false });

        function closeNavbar() {
            if (navbarCollapse.classList.contains('show')) bsCollapse.hide();
        }

        loginLink.addEventListener('click', function (e) {
            e.preventDefault();
            heroSection.style.display = 'none';
            signinWrapper.style.display = 'block';
            signinWrapper.scrollIntoView({ behavior: 'smooth' });
            closeNavbar();
        });

        homeLink.addEventListener('click', function (e) {
            e.preventDefault();
            signinWrapper.style.display = 'none';
            heroSection.style.display = 'flex';
            heroSection.scrollIntoView({ behavior: 'smooth' });
            closeNavbar();
        });
    </script>
</body>
</html>