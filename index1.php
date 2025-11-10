<?php
session_start();
include 'db_connect.php'; // connection file

$message = "";

// =========================
// 1️⃣ AUTO LOGIN USING COOKIE
// =========================
if (!isset($_SESSION['user_id']) && isset($_COOKIE['remember_token'])) {
    $token = $_COOKIE['remember_token'];

    $stmt = $conn->prepare("SELECT u.user_id, u.name, u.email, r.role_name 
                            FROM users u 
                            JOIN roles r ON u.role_id = r.role_id 
                            WHERE u.remember_token = ?");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();

        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['name'] = $user['name'];
        $_SESSION['role'] = $user['role_name'];

        // Redirect by role
        if ($user['role_name'] === "Admin") {
            header("Location: dashboards/admindashboard.php");
            exit;
        } elseif ($user['role_name'] === "Student") {
            header("Location: student_pages/studentindex.php");
            exit;
        } elseif ($user['role_name'] === "Instructor") {
            header("Location: dashboards/instructordashboard.php");
            exit;
        }
    }
}

// =========================
// 2️⃣ LOGIN VALIDATION
// =========================
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $remember = isset($_POST['remember']);

    if (empty($email) || empty($password)) {
        $message = "Please fill in all fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Please enter a valid email address.";
    } else {
        $stmt = $conn->prepare("SELECT u.user_id, u.name, u.email, u.password, r.role_name 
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
                $_SESSION['name'] = $user['name'];
                $_SESSION['role'] = $user['role_name'];

                // ✅ Remember Me logic
                if ($remember) {
                    $token = bin2hex(random_bytes(32));
                    setcookie('remember_token', $token, time() + (86400 * 30), "/", "", true, true); // 30 days, secure + httponly
                    $update = $conn->prepare("UPDATE users SET remember_token = ? WHERE user_id = ?");
                    $update->bind_param("si", $token, $user['user_id']);
                    $update->execute();
                }

                // Redirect by role
                if ($user['role_name'] === "Admin") {
                    header("Location: dashboards/admindashboard.php");
                    exit;
                } elseif ($user['role_name'] === "Student") {
                    header("Location: student_pages/studentindex.php");
                    exit;
                } elseif ($user['role_name'] === "Instructor") {
                    header("Location: dashboards/instructordashboard.php");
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
        body { overflow: hidden; }
        .login-container {
            max-width: 500px;
            margin: 0 auto;
            padding: 25px;
            background-color: #fff;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }
        .login-container h2 { text-align: center; color: #333; font-weight: bold; }
        .form-label { font-weight: bold; }
        .btn-primary { background-color: #0069d9; border-color: #0062cc; }
        .btn-primary:hover { background-color: #0056b3; border-color: #004085; }
        .error { color: red; text-align: center; }
        #togglePassword { display: none; }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-light shadow-sm fixed-top">
        <div class="container-fluid d-flex">
            <a class="navbar-brand d-flex ms-lg-5 align-items-center flex-grow-1 pe-2 mb-0" href="https://bpc.edu.ph/" target="_blank" rel="noopener">
                <img src="images/BPC_logo.png" alt="BPC Logo" width="32" height="32" class="me-2">
                <span class="brand-text fw-bold text-yellow">BULACAN POLYTECHNIC COLLEGE</span>
            </a>
            <button class="navbar-toggler navbar-dark ms-2" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar" aria-controls="mainNavbar" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="mainNavbar">
                <ul class="navbar-nav align-items-lg-center me-lg-auto">
                    <li class="nav-item"><a class="nav-link text-light" href="index.php">Home</a></li>
                    <li class="nav-item ms-lg-3"><a class="nav-link text-light" href="#signin-wrapper">Login</a></li>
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
            <div class="login-container">
                <h2>Login to SchedSync</h2>

                <?php if ($message != ""): ?>
                    <p class="error"><?= htmlspecialchars($message) ?></p>
                <?php endif; ?>

                <form method="post" action="" id="loginForm">
                    <div class="mb-3">
                        <label for="signinInput" class="form-label">Email</label>
                        <input type="email" class="form-control" id="signinInput" name="email" placeholder="Enter your email" required>
                    </div>
                    <div class="mb-3 position-relative">
                        <label for="signinPassword" class="form-label">Password</label>
                        <div class="input-group">
                            <input type="password" class="form-control border-right-0" id="signinPassword" name="password" placeholder="Enter your password" required>
                            <button type="button" class="btn border border-right-0" id="togglePassword" tabindex="-1">
                                <i class="bi bi-eye" id="toggleIcon"></i>
                            </button>
                        </div>
                    </div>

                    <div class="form-check mb-3">
                        <input type="checkbox" class="form-check-input" id="remember" name="remember">
                        <label for="remember" class="form-check-label">Remember Me</label>
                    </div>

                    <button type="submit" class="btn btn-primary w-100">Login</button>
                </form>
            </div>
        </div>
    </div>

    <script src="assets/js/bootstrap.bundle.min.js"></script>
    <script>
        // =====================
        // JS Form Validation
        // =====================
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            const email = document.getElementById('signinInput').value.trim();
            const password = document.getElementById('signinPassword').value.trim();

            if (email === '' || password === '') {
                e.preventDefault();
                alert("Please fill in all fields.");
            } else if (!/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(email)) {
                e.preventDefault();
                alert("Please enter a valid email address.");
            }
        });

        // Toggle password visibility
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
            togglePassword.style.display = passwordInput.value.trim() ? 'inline-block' : 'none';
        });

        // Hero/Login switch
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
