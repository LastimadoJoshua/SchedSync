<?php
/**
 * Role-Based Access Control (RBAC)
 * Place this file in: includes/rbac.php
 * 
 * Usage: Add this to the TOP of every protected page:
 * require_once('../includes/rbac.php');
 * AccessControl::checkAccess();
 */

class AccessControl {
    
    /**
     * Define which roles can access which pages
     * 
     * SUPPORTS TWO FORMATS:
     * 1. Filename only: 'programs.php' => ['admin']
     * 2. With folder path: 'dashboards/admindashboard.php' => ['admin']
     * 
     * Use folder paths when you have duplicate filenames (like multiple index.php)
     */
    private static $page_permissions = [
        // ==========================================
        // DASHBOARDS
        // ==========================================
        'dashboards/admindashboard.php' => ['admin'],
        'students/index.php' => ['student'],
        'teachers/index.php' => ['instructor'],
        
        // If you also use just filename (will check both):
        'admindashboard.php' => ['admin'],
        'studentdashboard.php' => ['student'],
        
        // ==========================================
        // ADMIN-ONLY PAGES
        // ==========================================
        
        // Programs
        'programs.php' => ['admin'],
        
        // Sections
        'sections.php' => ['admin'],
        
        // Room Management
        'roommanagement.php' => ['admin'],
        'roomtypes.php' => ['admin'],
        'rooms.php' => ['admin'],
        
        // Subject Management
        'subject_management.php' => ['admin'],
        'curriculum.php' => ['admin'],
        'specialization.php' => ['admin'],
        'subjects.php' => ['admin'],
        
        // User Management
        'user_management.php' => ['admin'],
        'users.php' => ['admin'],
        'admin.php' => ['admin'],
        'students.php' => ['admin'],
        'instructors.php' => ['admin'],
        
        // Schedule Manager
        'schedulemanager.php' => ['admin'],
        
        // ==========================================
        // PAGES AVAILABLE TO ALL ROLES
        // ==========================================
        'change_password.php' => ['admin', 'student'],
        'changepassword/change_password.php' => ['admin', 'student','instructor'],
        
        // ==========================================
        // INDEX PAGES (if you have multiple)
        // ==========================================
        // Example:
        // 'admin/index.php' => ['admin'],
        // 'student/index.php' => ['student'],
        // 'public/index.php' => ['admin', 'student'], // Available to all
        
        // ==========================================
        // ADD MORE PAGES HERE AS YOUR PROJECT GROWS
        // ==========================================
    ];
    
    /**
     * Main access control method
     * Call this at the top of every protected page
     */
    public static function checkAccess() {
        // Start session if not already started
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        // Check if user is logged in
        if (!isset($_SESSION['user_id']) || !isset($_SESSION['role'])) {
            self::redirectToLogin();
        }
        
        // Get current page info
        $current_file = basename($_SERVER['PHP_SELF']); // e.g., "index.php"
        $current_path = self::getRelativePath($_SERVER['PHP_SELF']); // e.g., "admin/index.php"
        
        // Try to find permissions (check path first, then filename)
        $allowed_roles = null;
        
        // First, try exact path match (more specific)
        if (isset(self::$page_permissions[$current_path])) {
            $allowed_roles = self::$page_permissions[$current_path];
        }
        // If no path match, try filename only (less specific)
        elseif (isset(self::$page_permissions[$current_file])) {
            $allowed_roles = self::$page_permissions[$current_file];
        }
        
        // If permissions are defined, check access
        if ($allowed_roles !== null) {
            if (!in_array($_SESSION['role'], $allowed_roles)) {
                self::handleUnauthorizedAccess($current_path);
            }
        }
        // If page is not in the list, allow access by default
        // (Change this behavior if you want to deny by default)
    }
    
    /**
     * Get relative path from document root
     * Converts: /var/www/html/myproject/admin/index.php
     * To: admin/index.php
     */
    private static function getRelativePath($full_path) {
        // Get the script filename
        $script = $_SERVER['PHP_SELF'];
        
        // Remove leading slash and extract folder/file structure
        $script = ltrim($script, '/');
        
        // Find common project structure patterns
        // This extracts everything after common root folders
        $patterns = ['/dashboards/', '/pages/', '/admin/', '/student/', '/changepassword/', '/includes/'];
        
        foreach ($patterns as $pattern) {
            if (strpos($script, $pattern) !== false) {
                $parts = explode($pattern, $script);
                if (count($parts) > 1) {
                    return trim($pattern, '/') . '/' . $parts[1];
                }
            }
        }
        
        // If no pattern found, return the script path as-is
        return $script;
    }
    
    /**
     * Check if current user has permission to access a specific page
     * Useful for conditional display in templates
     * 
     * Usage: if (AccessControl::hasPermission('users.php')) { ... }
     */
    public static function hasPermission($page) {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        if (!isset($_SESSION['role'])) {
            return false;
        }
        
        // Check if page exists in permissions
        if (!isset(self::$page_permissions[$page])) {
            return true; // Allow by default if not in list
        }
        
        return in_array($_SESSION['role'], self::$page_permissions[$page]);
    }
    
    /**
     * Check if current user has a specific role
     * 
     * Usage: if (AccessControl::hasRole('admin')) { ... }
     */
    public static function hasRole($role) {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        return isset($_SESSION['role']) && $_SESSION['role'] === $role;
    }
    
    // Convenience methods for common role checks
    public static function isAdmin() {
        return self::hasRole('admin');
    }
    
    public static function isStudent() {
        return self::hasRole('student');
    }
    
    /**
     * Get dashboard URL for a specific role
     */
    private static function getDashboardForRole($role) {
        switch($role) {
            case 'admin':
                return '../dashboards/admindashboard.php';
            case 'student':
                return '../students/index.php';
            case 'instructor':
                return '../teachers/index.php';
            // Add more roles as needed
            // case 'instructor':
            //     return '../dashboards/instructordashboard.php';
            default:
                return '../login.php';
        }
    }
    
    /**
     * Handle unauthorized access attempts
     */
    private static function handleUnauthorizedAccess($page) {
        // Log the unauthorized attempt (optional but recommended)
        error_log(
            "SECURITY: Unauthorized access attempt - " .
            "User ID: " . $_SESSION['user_id'] . " | " .
            "Role: " . $_SESSION['role'] . " | " .
            "Page: " . $page . " | " .
            "IP: " . $_SERVER['REMOTE_ADDR'] . " | " .
            "Time: " . date('Y-m-d H:i:s')
        );
        
        // Set error message for user
        $_SESSION['error_message'] = "Access Denied: You don't have permission to access that page.";
        
        // Redirect to appropriate dashboard
        $dashboard = self::getDashboardForRole($_SESSION['role']);
        header("Location: $dashboard");
        exit();
    }
    
    /**
     * Redirect to login page
     */
    private static function redirectToLogin() {
        // Save the attempted URL to redirect back after login (optional)
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
        
        header("Location: ../login.php");
        exit();
    }
    
    /**
     * Get list of all pages accessible to current user
     * Useful for generating dynamic menus
     */
    public static function getAccessiblePages() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        if (!isset($_SESSION['role'])) {
            return [];
        }
        
        $accessible = [];
        $user_role = $_SESSION['role'];
        
        foreach (self::$page_permissions as $page => $allowed_roles) {
            if (in_array($user_role, $allowed_roles)) {
                $accessible[] = $page;
            }
        }
        
        return $accessible;
    }
}

/**
 * ============================================
 * USAGE EXAMPLES:
 * ============================================
 * 
 * 1. PROTECT A PAGE (at the very top):
 * 
 *    <?php
 *    require_once('../rbac.php');
 *    AccessControl::checkAccess();
 *    ?>
 * 
 * 
 * 2. DEFINE PERMISSIONS IN RBAC.PHP:
 * 
 *    For unique filenames:
 *    'programs.php' => ['admin'],
 * 
 *    For duplicate filenames (like index.php):
 *    'admin/index.php' => ['admin'],
 *    'student/index.php' => ['student'],
 * 
 * 
 * 3. CHECK PERMISSION IN YOUR CODE:
 * 
 *    <?php if (AccessControl::hasPermission('users.php')): ?>
 *        <a href="users.php">Manage Users</a>
 *    <?php endif; ?>
 * 
 * 
 * 4. CHECK USER ROLE:
 * 
 *    <?php if (AccessControl::isAdmin()): ?>
 *        <button>Delete</button>
 *    <?php endif; ?>
 * 
 * 
 * 5. DISPLAY ERROR MESSAGE (add to your dashboard):
 * 
 *    <?php if (isset($_SESSION['error_message'])): ?>
 *        <div class="alert alert-danger alert-dismissible fade show">
 *            <?php 
 *            echo htmlspecialchars($_SESSION['error_message']); 
 *            unset($_SESSION['error_message']);
 *            ?>
 *            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
 *        </div>
 *    <?php endif; ?>
 * 
 * ============================================
 * HOW IT WORKS WITH DUPLICATE FILENAMES:
 * ============================================
 * 
 * The system checks in this order:
 * 1. First: Exact path match (e.g., "admin/index.php")
 * 2. Then: Filename only match (e.g., "index.php")
 * 
 * This means:
 * - Specific paths take priority over general filenames
 * - You can have different permissions for the same filename in different folders
 * - If no match found, access is ALLOWED by default
 * 
 * ============================================
 */
?>