"<?php
/**
 * Helper functions: CSRF, validation, sanitization, flash messages
 */

// Start session if not started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Generate CSRF token
 */
function generate_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF token
 */
function verify_csrf_token($token) {
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Clean output for HTML (XSS prevention)
 */
function e($data) {
    return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
}

/**
 * Validate email
 */
function validate_email($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Validate password strength
 */
function validate_password($password) {
    // Min 8 chars, uppercase, lowercase, number, special
    if (strlen($password) < 8) {
        return 'Password must be at least 8 characters.';
    }
    if (!preg_match('/[A-Z]/', $password)) {
        return 'Password must contain at least one uppercase letter.';
    }
    if (!preg_match('/[a-z]/', $password)) {
        return 'Password must contain at least one lowercase letter.';
    }
    if (!preg_match('/[0-9]/', $password)) {
        return 'Password must contain at least one number.';
    }
    if (!preg_match('/[!@#$%^&*(),.?\":{}|<>_\-]/', $password)) {
        return 'Password must contain at least one special character.';
    }
    return true;
}

/**
 * Set flash message
 */
function set_flash($type, $message) {
    $_SESSION['flash'][$type] = $message;
}

/**
 * Get flash message
 */
function get_flash($type) {
    if (isset($_SESSION['flash'][$type])) {
        $message = $_SESSION['flash'][$type];
        unset($_SESSION['flash'][$type]);
        return $message;
    }
    return null;
}

/**
 * Log activity
 */
function log_activity($user_id, $action, $details = null) {
    $db = Database::getInstance()->getConnection();
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    
    $stmt = $db->prepare('INSERT INTO activity_logs (user_id, action, details, ip_address, user_agent) VALUES (:user_id, :action, :details, :ip, :ua)');
    $stmt->execute([
        'user_id' => $user_id,
        'action' => $action,
        'details' => $details,
        'ip' => $ip,
        'ua' => $user_agent
    ]);
}

/**
 * Redirect with status code
 */
function redirect($url, $statusCode = 302) {
    header('Location: ' . $url, true, $statusCode);
    exit;
}

/**
 * Check login attempt rate limit
 */
function check_login_attempts($email) {
    $db = Database::getInstance()->getConnection();
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    
    // Allow max 5 attempts per 15 minutes
    $stmt = $db->prepare('SELECT COUNT(*) as attempts FROM login_attempts 
                          WHERE (email = :email OR ip_address = :ip) 
                          AND attempted_at > DATE_SUB(NOW(), INTERVAL 15 MINUTE)');
    $stmt->execute(['email' => $email, 'ip' => $ip]);
    $row = $stmt->fetch();
    
    return $row['attempts'] >= 5;
}

/**
 * Record login attempt
 */
function record_login_attempt($email, $success) {
    $db = Database::getInstance()->getConnection();
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    
    $stmt = $db->prepare('INSERT INTO login_attempts (email, ip_address, success) VALUES (:email, :ip, :success)');
    $stmt->execute(['email' => $email, 'ip' => $ip, 'success' => $success ? 1 : 0]);
}
"