<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php"); 
    exit(); 
}
include '../db_connect.php';

// Get user's role_id for sidebar
$user_id = $_SESSION['user_id'];
$role_query = $conn->query("SELECT role_id FROM users WHERE user_id = $user_id");
$user_role = $role_query->fetch_assoc();
$role_id = $user_role['role_id'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Change Password</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root {
            --primary-green: #1a571c;
            --olive-dark: #60592c;
            --light-green: #f7fff7;
            --mint-green: #deead2;
            --coral-red: #f97c7c;
            --border-color: #bccdbe;
            --text-gray: #555;
        }

        body {
            background:linear-gradient(135deg, #deead2, #f7fff7);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .password-change-wrapper {
            max-width: 600px;
            margin: 2rem auto;
        }

        .password-card {
            background: white;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            border: 1px solid var(--border-color);
        }

        .password-header {
            background: linear-gradient(135deg, var(--primary-green), var(--olive-dark));
            color: white;
            padding: 1.5rem;
            text-align: center;
        }

        .password-header h2 {
            font-size: 1.4rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            margin: 0;
        }

        .password-header i {
            font-size: 1.5rem;
        }

        .password-body {
            padding: 2rem;
        }

        .password-alert {
            display: none;
            padding: 0.75rem 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
            font-size: 0.9rem;
            align-items: center;
            gap: 0.5rem;
        }

        .password-alert.show {
            display: flex;
        }

        .password-alert-success {
            background: #d4edda;
            color: #155724;
            border-left: 3px solid #28a745;
        }

        .password-alert-danger {
            background: #f8d7da;
            color: #721c24;
            border-left: 3px solid #dc3545;
        }

        .password-form-group {
            margin-bottom: 1.25rem;
        }

        .password-form-label {
            display: block;
            font-weight: 600;
            color: var(--olive-dark);
            margin-bottom: 0.5rem;
            font-size: 0.9rem;
        }

        .password-input-wrapper {
            position: relative;
        }

        .password-form-control {
            width: 100%;
            border: 2px solid var(--border-color);
            border-radius: 8px;
            padding: 0.75rem 2.5rem 0.75rem 1rem;
            font-size: 1rem;
            transition: all 0.2s;
        }

        .password-form-control:focus {
            outline: none;
            border-color: var(--primary-green);
            box-shadow: 0 0 0 3px rgba(26, 87, 28, 0.1);
        }

        .password-toggle-btn {
            position: absolute;
            right: 8px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: var(--text-gray);
            cursor: pointer;
            padding: 0.5rem;
            font-size: 1.1rem;
            border-radius: 4px;
            transition: all 0.2s;
            display: none;
        }

        .password-toggle-btn.visible {
            display: block;
        }

        .password-toggle-btn:hover {
            color: var(--primary-green);
            background: var(--mint-green);
        }

        .password-requirements {
            background: var(--mint-green);
            border-radius: 8px;
            padding: 1.25rem;
            margin-top: 1.25rem;
        }

        .password-requirements-title {
            font-size: 0.9rem;
            font-weight: 600;
            color: var(--primary-green);
            margin-bottom: 0.75rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .password-requirements-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 0.6rem;
        }

        .password-requirement {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.85rem;
            color: var(--text-gray);
        }

        .password-requirement i {
            font-size: 1rem;
            color: var(--border-color);
            transition: color 0.2s;
        }

        .password-requirement.valid i {
            color: var(--primary-green);
        }

        .password-btn {
            width: 100%;
            border: none;
            border-radius: 8px;
            padding: 0.85rem;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }

        .password-btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }

        .password-btn-primary {
            background: linear-gradient(135deg, var(--primary-green), var(--olive-dark));
            color: white;
            margin-top: 1.5rem;
        }

        .password-btn-primary:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(26, 87, 28, 0.3);
        }

        .password-btn-secondary {
            background: white;
            color: var(--coral-red);
            border: 2px solid var(--coral-red);
            margin-top: 0.75rem;
        }

        .password-btn-secondary:hover {
            background: var(--coral-red);
            color: white;
        }

        @media (max-width: 768px) {
            .password-change-wrapper {
                margin: 1rem;
            }

            .password-body {
                padding: 1.5rem;
            }

            .password-requirements-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <?php 
    // Include the appropriate sidebar based on role
    if ($role_id == 1) {
        include '../menu-header-sidebar/header.php';
    } elseif ($role_id == 2) {
        include '../menu-header-sidebar/header.php'; 
    } elseif ($role_id == 3) {
        include '../student_components/header.php';
    }
    ?> 

<div class="d-flex">
    <?php 
    // Include the appropriate sidebar based on role
    if ($role_id == 1) {
        include '../menu-header-sidebar/adminsidebar1.php';
    } elseif ($role_id == 2) {
        include '../teacher_components/sidebar.php'; 
    } elseif ($role_id == 3) {
        include '../student_components/sidebar.php';
    }
    ?> 

    <div class="flex-grow-1 p-4">
        <div class="container-fluid">
            <div class="password-change-wrapper">
                <div class="password-card">
                    <div class="password-header">
                        <h2>
                            <i class="bi bi-shield-lock"></i>
                            Change Password
                        </h2>
                    </div>
                    
                    <div class="password-body">
                        <div id="passwordAlertMessage" class="password-alert"></div>

                        <form id="changePasswordForm">
                            <div class="password-form-group">
                                <label for="currentPassword" class="password-form-label">
                                    <i class="bi bi-lock me-2"></i>Current Password
                                </label>
                                <div class="password-input-wrapper">
                                    <input 
                                        type="password" 
                                        class="password-form-control" 
                                        id="currentPassword" 
                                        placeholder="Enter current password"
                                        required
                                    >
                                    <button type="button" class="password-toggle-btn" data-target="currentPassword">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                            </div>

                            <div class="password-form-group">
                                <label for="newPassword" class="password-form-label">
                                    <i class="bi bi-key me-2"></i>New Password
                                </label>
                                <div class="password-input-wrapper">
                                    <input 
                                        type="password" 
                                        class="password-form-control" 
                                        id="newPassword" 
                                        placeholder="Enter new password"
                                        required
                                    >
                                    <button type="button" class="password-toggle-btn" data-target="newPassword">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                            </div>

                            <div class="password-form-group">
                                <label for="confirmPassword" class="password-form-label">
                                    <i class="bi bi-check-circle me-2"></i>Confirm New Password
                                </label>
                                <div class="password-input-wrapper">
                                    <input 
                                        type="password" 
                                        class="password-form-control" 
                                        id="confirmPassword" 
                                        placeholder="Confirm new password"
                                        required
                                    >
                                    <button type="button" class="password-toggle-btn" data-target="confirmPassword">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                            </div>

                            <div class="password-requirements">
                                <div class="password-requirements-title">
                                    <i class="bi bi-info-circle"></i>
                                    Password Requirements
                                </div>
                                <div class="password-requirements-grid">
                                    <div class="password-requirement" data-requirement="length">
                                        <i class="bi bi-circle"></i>
                                        <span>8+ characters</span>
                                    </div>
                                    <div class="password-requirement" data-requirement="uppercase">
                                        <i class="bi bi-circle"></i>
                                        <span>Uppercase (A-Z)</span>
                                    </div>
                                    <div class="password-requirement" data-requirement="lowercase">
                                        <i class="bi bi-circle"></i>
                                        <span>Lowercase (a-z)</span>
                                    </div>
                                    <div class="password-requirement" data-requirement="number">
                                        <i class="bi bi-circle"></i>
                                        <span>Number (0-9)</span>
                                    </div>
                                    <div class="password-requirement" data-requirement="special">
                                        <i class="bi bi-circle"></i>
                                        <span>Special (!@#$%)</span>
                                    </div>
                                </div>
                            </div>

                            <button type="submit" class="password-btn password-btn-primary" id="submitBtn">
                                <i class="bi bi-check-circle"></i>
                                Update Password
                            </button>
                            <button type="button" class="password-btn password-btn-secondary" onclick="window.history.back()">
                                <i class="bi bi-x-circle"></i>
                                Cancel
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Show/hide eye button based on input
    document.querySelectorAll('.password-form-control').forEach(input => {
        const targetId = input.id;
        const toggleBtn = document.querySelector(`[data-target="${targetId}"]`);
        
        input.addEventListener('input', function() {
            if (this.value.length > 0) {
                toggleBtn.classList.add('visible');
            } else {
                toggleBtn.classList.remove('visible');
                // Reset to password type when cleared
                this.type = 'password';
                const icon = toggleBtn.querySelector('i');
                icon.classList.remove('bi-eye-slash');
                icon.classList.add('bi-eye');
            }
        });
    });

    // Toggle password visibility
    document.querySelectorAll('.password-toggle-btn').forEach(button => {
        button.addEventListener('click', function() {
            const targetId = this.getAttribute('data-target');
            const input = document.getElementById(targetId);
            const icon = this.querySelector('i');
            
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('bi-eye');
                icon.classList.add('bi-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.remove('bi-eye-slash');
                icon.classList.add('bi-eye');
            }
        });
    });

    // Password validation
    const newPasswordInput = document.getElementById('newPassword');
    const passwordRequirements = {
        length: /.{8,}/,
        uppercase: /[A-Z]/,
        lowercase: /[a-z]/,
        number: /[0-9]/,
        special: /[!@#$%^&*(),.?":{}|<>]/
    };

    newPasswordInput.addEventListener('input', function() {
        const password = this.value;
        
        Object.keys(passwordRequirements).forEach(req => {
            const item = document.querySelector(`[data-requirement="${req}"]`);
            const icon = item.querySelector('i');
            
            if (passwordRequirements[req].test(password)) {
                item.classList.add('valid');
                icon.classList.remove('bi-circle');
                icon.classList.add('bi-check-circle-fill');
            } else {
                item.classList.remove('valid');
                icon.classList.remove('bi-check-circle-fill');
                icon.classList.add('bi-circle');
            }
        });
    });

    // Form submission
    document.getElementById('changePasswordForm').addEventListener('submit', function(e) {
        e.preventDefault();
        
        const currentPassword = document.getElementById('currentPassword').value;
        const newPassword = document.getElementById('newPassword').value;
        const confirmPassword = document.getElementById('confirmPassword').value;
        const submitBtn = document.getElementById('submitBtn');
        
        if (newPassword !== confirmPassword) {
            showPasswordAlert('danger', 'New passwords do not match!');
            return;
        }
        
        const allValid = Object.keys(passwordRequirements).every(req => 
            passwordRequirements[req].test(newPassword)
        );
        
        if (!allValid) {
            showPasswordAlert('danger', 'Password does not meet all requirements!');
            return;
        }
        
        // Disable submit button
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="bi bi-hourglass-split"></i> Updating...';
        
        // Send to backend
        fetch('change_password_handler.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                currentPassword: currentPassword,
                newPassword: newPassword,
                confirmPassword: confirmPassword
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showPasswordAlert('success', data.message);
                this.reset();
                
                // Reset password requirement indicators
                document.querySelectorAll('.password-requirement').forEach(item => {
                    item.classList.remove('valid');
                    const icon = item.querySelector('i');
                    icon.classList.remove('bi-check-circle-fill');
                    icon.classList.add('bi-circle');
                });
                
                // Hide toggle buttons
                document.querySelectorAll('.password-toggle-btn').forEach(btn => {
                    btn.classList.remove('visible');
                });
                
                // Redirect after 2 seconds
                setTimeout(() => {
                    window.location.href = data.redirect;
                }, 2000);
            } else {
                showPasswordAlert('danger', data.message);
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<i class="bi bi-check-circle"></i> Update Password';
            }
        })
        .catch(error => {
            showPasswordAlert('danger', 'An error occurred. Please try again.');
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<i class="bi bi-check-circle"></i> Update Password';
        });
    });

    function showPasswordAlert(type, message) {
        const alertMessage = document.getElementById('passwordAlertMessage');
        alertMessage.className = `password-alert password-alert-${type} show`;
        alertMessage.innerHTML = `
            <i class="bi bi-${type === 'success' ? 'check-circle' : 'exclamation-triangle'}"></i>
            <span>${message}</span>
        `;
        
        if (type !== 'success') {
            setTimeout(() => {
                alertMessage.classList.remove('show');
            }, 5000);
        }
    }
</script>

</body>
</html>