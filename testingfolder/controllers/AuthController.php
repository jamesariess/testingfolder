"<?php
/**
 * Authentication Controller - Handles login, register, logout, password reset
 */
require_once __DIR__ . '/../includes/Database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../models/User.php';

class AuthController {
    private $user;
    
    public function __construct() {
        $this->user = new User();
    }
    
    /**
     * Handle login request
     */
    public function login() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('login.php');
        }
        
        // Verify CSRF token
        $csrf = $_POST['csrf_token'] ?? '';
        if (!verify_csrf_token($csrf)) {
            set_flash('error', 'Invalid form submission.');
            redirect('login.php');
        }
        
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $remember = isset($_POST['remember']);
        
        // Validate input
        if (empty($email) || empty($password)) {
            set_flash('error', 'Email and password are required.');
            redirect('login.php');
        }
        
        // Check login rate limit
        if (check_login_attempts($email)) {
            record_login_attempt($email, false);
            set_flash('error', 'Too many login attempts. Please try again in 15 minutes.');
            redirect('login.php');
        }
        
        // Find user
        $user = $this->user->findByEmail($email);
        
        if (!$user || !password_verify($password, $user['password'])) {
            record_login_attempt($email, false);
            set_flash('error', 'Invalid email or password.');
            redirect('login.php');
        }
        
        // Check account status
        if ($user['status'] === 'banned') {
            record_login_attempt($email, false);
            set_flash('error', 'Your account has been suspended.');
            redirect('login.php');
        }
        
        if ($user['status'] === 'inactive') {
            record_login_attempt($email, false);
            set_flash('error', 'Your account is inactive. Please contact support.');
            redirect('login.php');
        }
        
        // Login successful
        record_login_attempt($email, true);
        session_regenerate_id(true);
        
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['logged_in'] = true;
        
        // Update last login
        $this->user->updateLastLogin($user['id']);
        
        // Log activity
        log_activity($user['id'], 'login', 'User logged in from IP: ' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
        
        // Handle remember me
        if ($remember) {
            $this->setRememberToken($user['id']);
        }
        
        set_flash('success', 'Welcome back, ' . htmlspecialchars($user['username']) . '!');
        redirect('dashboard.php');
    }
    
    /**
     * Handle registration
     */
    public function register() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('register.php');
        }
        
        $csrf = $_POST['csrf_token'] ?? '';
        if (!verify_csrf_token($csrf)) {
            set_flash('error', 'Invalid form submission.');
            redirect('register.php');
        }
        
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';
        $agree = isset($_POST['agree']);
        
        // Validate
        $errors = [];
        
        if (empty($username) || strlen($username) < 3 || strlen($username) > 50) {
            $errors[] = 'Username must be between 3 and 50 characters.';
        } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
            $errors[] = 'Username can only contain letters, numbers, and underscores.';
        }
        
        if (empty($email) || !validate_email($email)) {
            $errors[] = 'Please enter a valid email address.';
        }
        
        $passwordValidation = validate_password($password);
        if ($passwordValidation !== true) {
            $errors[] = $passwordValidation;
        }
        
        if ($password !== $confirm) {
            $errors[] = 'Passwords do not match.';
        }
        
        if (!$agree) {
            $errors[] = 'You must agree to the terms and conditions.';
        }
        
        // Check existing
        if ($this->user->findByEmail($email)) {
            $errors[] = 'Email already registered.';
        }
        if ($this->user->findByUsername($username)) {
            $errors[] = 'Username already taken.';
        }
        
        if (!empty($errors)) {
            set_flash('error', implode('<br>', $errors));
            redirect('register.php');
        }
        
        // Create user
        $hash = password_hash($password, PASSWORD_BCRYPT);
        $data = [
            'username' => $username,
            'email' => $email,
            'password' => $hash,
            'role' => 'user',
            'status' => 'active',
            'email_verified' => 0
        ];
        
        if ($this->user->create($data)) {
            log_activity(null, 'register', "New user registered: $email");
            set_flash('success', 'Account created successfully! You can now login.');
            redirect('login.php');
        } else {
            set_flash('error', 'Registration failed. Please try again.');
            redirect('register.php');
        }
    }
    
    /**
     * Handle logout
     */
    public function logout() {
        if (isset($_SESSION['user_id'])) {
            log_activity($_SESSION['user_id'], 'logout', 'User logged out');
            
            // Remove remember me token
            $db = Database::getInstance()->getConnection();
            $stmt = $db->prepare('DELETE FROM remember_tokens WHERE user_id = :user_id');
            $stmt->execute(['user_id' => $_SESSION['user_id']]);
        }
        
        $_SESSION = [];
        
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params['path'], $params['domain'],
                $params['secure'], $params['httponly']
            );
        }
        
        session_destroy();
        redirect('login.php');
    }
    
    /**
     * Set remember me token
     */
    private function setRememberToken($userId) {
        $db = Database::getInstance()->getConnection();
        $token = bin2hex(random_bytes(32));
        $hash = hash('sha256', $token);
        $device = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown device';
        
        // Clean old tokens
        $stmt = $db->prepare('DELETE FROM remember_tokens WHERE user_id = :user_id OR expires_at < NOW()');
        $stmt->execute(['user_id' => $userId]);
        
        $stmt = $db->prepare('INSERT INTO remember_tokens (user_id, token, token_hash, device_name, expires_at)
                              VALUES (:user_id, :token, :hash, :device, DATE_ADD(NOW(), INTERVAL 30 DAY))');
        $stmt->execute([
            'user_id' => $userId,
            'token' => $token,
            'hash' => $hash,
            'device' => $device
        ]);
        
        // Set cookie for 30 days
        setcookie('remember_token', $token, time() + 86400 * 30, '/', '', false, true);
    }
}
"