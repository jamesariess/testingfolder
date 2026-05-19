"<?php
/**
 * Logout handler - destroys session and clears cookies
 */
session_start();

require_once __DIR__ . '/includes/Database.php';
require_once __DIR__ . '/includes/helpers.php';

if (isset($_SESSION['user_id'])) {
    log_activity($_SESSION['user_id'], 'logout', 'User logged out from IP: ' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
    
    // Remove all remember me tokens for this user
    $db = Database::getInstance()->getConnection();
    $stmt = $db->prepare('DELETE FROM remember_tokens WHERE user_id = :user_id');
    $stmt->execute(['user_id' => $_SESSION['user_id']]);
    
    // Clear remember me cookie
    if (isset($_COOKIE['remember_token'])) {
        setcookie('remember_token', '', time() - 3600, '/', '', false, true);
    }
}

// Clear session
$_SESSION = [];

// Destroy session cookie
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params['path'], $params['domain'],
        $params['secure'], $params['httponly']
    );
}

session_destroy();

// Set flash and redirect
set_flash('info', 'You have been logged out successfully.');
header('Location: login.php');
exit;"
