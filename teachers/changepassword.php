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

    .password-change-wrapper {
        max-width: 480px;
        margin: 0 auto;
        padding: 0;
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
        padding: 1.5rem;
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
        margin-bottom: 1rem;
    }

    .password-form-label {
        display: block;
        font-weight: 600;
        color: var(--olive-dark);
        margin-bottom: 0.4rem;
        font-size: 0.85rem;
    }

    .password-input-wrapper {
        position: relative;
    }

    .password-form-control {
        width: 100%;
        border: 2px solid var(--border-color);
        border-radius: 8px;
        padding: 0.65rem 2.5rem 0.65rem 0.75rem;
        font-size: 0.95rem;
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
    }

    .password-toggle-btn:hover {
        color: var(--primary-green);
        background: var(--mint-green);
    }

    .password-requirements {
        background: var(--mint-green);
        border-radius: 8px;
        padding: 1rem;
        margin-top: 1rem;
    }

    .password-requirements-title {
        font-size: 0.85rem;
        font-weight: 600;
        color: var(--primary-green);
        margin-bottom: 0.5rem;
        display: flex;
        align-items: center;
        gap: 0.4rem;
    }

    .password-requirements-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
        gap: 0.4rem;
    }

    .password-requirement {
        display: flex;
        align-items: center;
        gap: 0.4rem;
        font-size: 0.8rem;
        color: var(--text-gray);
    }

    .password-requirement i {
        font-size: 0.9rem;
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
        padding: 0.75rem;
        font-size: 1rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.2s;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
    }

    .password-btn-primary {
        background: linear-gradient(135deg, var(--primary-green), var(--olive-dark));
        color: white;
        margin-top: 1rem;
    }

    .password-btn-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(26, 87, 28, 0.3);
    }

    .password-btn-secondary {
        background: white;
        color: var(--coral-red);
        border: 2px solid var(--coral-red);
        margin-top: 0.5rem;
    }

    .password-btn-secondary:hover {
        background: var(--coral-red);
        color: white;
    }

    @media (max-width: 576px) {
        .password-header {
            padding: 1.2rem 1rem;
        }

        .password-header h2 {
            font-size: 1.2rem;
        }

        .password-body {
            padding: 1.2rem;
        }

        .password-requirements-grid {
            grid-template-columns: 1fr;
        }

        .password-form-control {
            font-size: 16px; /* Prevents zoom on iOS */
        }
    }

    @media (max-width: 380px) {
        .password-change-wrapper {
            padding: 0;
        }

        .password-header h2 {
            font-size: 1.1rem;
        }

        .password-requirement span {
            font-size: 0.75rem;
        }
    }
</style>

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
                    <label for="currentPassword" class="password-form-label">Current Password</label>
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
                    <label for="newPassword" class="password-form-label">New Password</label>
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
                    <label for="confirmPassword" class="password-form-label">Confirm Password</label>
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

                <button type="submit" class="password-btn password-btn-primary">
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

<script>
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
        
        // Simulate password change (replace with actual API call)
        setTimeout(() => {
            showPasswordAlert('success', 'Password changed successfully!');
            this.reset();
            
            document.querySelectorAll('.password-requirement').forEach(item => {
                item.classList.remove('valid');
                const icon = item.querySelector('i');
                icon.classList.remove('bi-check-circle-fill');
                icon.classList.add('bi-circle');
            });
        }, 500);
    });

    function showPasswordAlert(type, message) {
        const alertMessage = document.getElementById('passwordAlertMessage');
        alertMessage.className = `password-alert password-alert-${type} show`;
        alertMessage.innerHTML = `
            <i class="bi bi-${type === 'success' ? 'check-circle' : 'exclamation-triangle'}"></i>
            <span>${message}</span>
        `;
        
        setTimeout(() => {
            alertMessage.classList.remove('show');
        }, 5000);
    }
</script>