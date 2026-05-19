"<?php
/**
 * Authentication Middleware - Protects routes, checks session and remember me
 */
require_once __DIR__ . '/../includes/Database.php';

class AuthMiddleware {
    
    /**
     * Require authentication - redirects to login if not authenticated
     */
    public static function requireAuth() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
            // Try remember me
            if (!self::checkRememberMe()) {
                set_flash('error', 'Please login to continue.');
                redirect('login.php');
            }
        }
        
        // Check session timeout (30 minutes inactivity)
        if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > 1800)) {
            session_destroy();
            set_flash('error', 'Session expired. Please login again.');
            redirect('login.php');
        }
        
        $_SESSION['last_activity'] = time();
    }
    
    /**
     * Require admin role
     */
    public static function requireAdmin() {
        self::requireAuth();
        if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
            set_flash('error', 'Access denied. Admin only.');
            redirect('dashboard.php');
        }
    }
    
    /**
     * Check remember me token from cookie
     */
    private static function checkRememberMe() {
        if (!isset($_COOKIE['remember_token'])) {
            return false;
        }
        
        $token = $_COOKIE['remember_token'];
        $db = Database::getInstance()->getConnection();
        
        $stmt = $db->prepare('SELECT rt.*, u.username, u.email, u.role, u.status 
                              FROM remember_tokens rt 
                              JOIN users u ON rt.user_id = u.id 
                              WHERE rt.token = :token AND rt.expires_at > NOW()
                              LIMIT 1');
        $stmt->execute(['token' => $token]);
        $row = $stmt->fetch();
        
        if (!$row || $row['status'] !== 'active') {
            return false;
        }
        
        // Regenerate session
        session_regenerate_id(true);
        
        $_SESSION['user_id'] = $row['user_id'];
        $_SESSION['username'] = $row['username'];
        $_SESSION['email'] = $row['email'];
        $_SESSION['role'] = $row['role'];
        $_SESSION['logged_in'] = true;
        $_SESSION['last_activity'] = time();
        
        return true;
    }
}
"