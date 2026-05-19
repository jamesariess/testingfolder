"<?php
session_start();
require_once __DIR__ . '/includes/Database.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/middleware/AuthMiddleware.php';

// Require authentication
AuthMiddleware::requireAuth();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($csrf)) {
        $error = 'Invalid form submission.';
    } else {
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare('SELECT password FROM users WHERE id = :id');
        $stmt->execute(['id' => $_SESSION['user_id']]);
        $user = $stmt->fetch();
        
        if (!password_verify($currentPassword, $user['password'])) {
            $error = 'Current password is incorrect.';
        } else {
            $validation = validate_password($newPassword);
            if ($validation !== true) {
                $error = $validation;
            } elseif ($newPassword !== $confirmPassword) {
                $error = 'New passwords do not match.';
            } elseif ($newPassword === $currentPassword) {
                $error = 'New password must be different from current password.';
            } else {
                $hash = password_hash($newPassword, PASSWORD_BCRYPT);
                $stmt = $db->prepare('UPDATE users SET password = :password WHERE id = :id');
                $stmt->execute(['password' => $hash, 'id' => $_SESSION['user_id']]);
                
                log_activity($_SESSION['user_id'], 'password_change', 'Password changed');
                $success = 'Password changed successfully!';
            }
        }
    }
}

$pageTitle = 'Change Password';
$bodyClass = 'bg-gray-50 dark:bg-dark-900 min-h-screen';
include __DIR__ . '/includes/header.php';
?>

<div class="max-w-xl mx-auto p-6">
    <a href="dashboard.php" class="inline-flex items-center gap-2 text-sm text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200 mb-6 transition-colors">
        <i class="fas fa-arrow-left"></i>
        Back to Dashboard
    </a>

    <h1 class="text-2xl font-bold text-gray-900 dark:text-white mb-6">Change Password</h1>

    <?php if ($error): ?>
        <div class="bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 text-red-600 dark:text-red-400 px-4 py-3 rounded-xl text-sm mb-6 flex items-center gap-2">
            <i class="fas fa-circle-exclamation"></i>
            <span><?= e($error) ?></span>
        </div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 text-green-600 dark:text-green-400 px-4 py-3 rounded-xl text-sm mb-6 flex items-center gap-2">
            <i class="fas fa-check-circle"></i>
            <span><?= e($success) ?></span>
        </div>
    <?php endif; ?>

    <div class="bg-white dark:bg-dark-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm p-6">
        <form method="POST" action="" id="changePasswordForm">
            <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
            
            <div class="mb-4">
                <label for="current_password" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Current Password</label>
                <div class="relative">
                    <input type="password" name="current_password" id="current_password" required autocomplete="current-password"
                           class="w-full pl-4 pr-12 py-3 bg-gray-50 dark:bg-dark-700 border border-gray-200 dark:border-gray-600 rounded-xl text-sm text-gray-900 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-all duration-200">
                    <button type="button" onclick="togglePassword('current_password', this)" class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 transition-colors">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
            </div>

            <div class="mb-4">
                <label for="new_password" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">New Password</label>
                <div class="relative">
                    <input type="password" name="new_password" id="new_password" required autocomplete="new-password"
                           class="w-full pl-4 pr-12 py-3 bg-gray-50 dark:bg-dark-700 border border-gray-200 dark:border-gray-600 rounded-xl text-sm text-gray-900 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-all duration-200">
                    <button type="button" onclick="togglePassword('new_password', this)" class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 transition-colors">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
                <p class="mt-1 text-xs text-gray-400">Min 8 chars, uppercase, lowercase, number, and special character</p>
            </div>

            <div class="mb-6">
                <label for="confirm_password" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Confirm New Password</label>
                <div class="relative">
                    <input type="password" name="confirm_password" id="confirm_password" required autocomplete="new-password"
                           class="w-full pl-4 pr-12 py-3 bg-gray-50 dark:bg-dark-700 border border-gray-200 dark:border-gray-600 rounded-xl text-sm text-gray-900 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-all duration-200">
                    <button type="button" onclick="togglePassword('confirm_password', this)" class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 transition-colors">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
            </div>

            <button type="submit" id="changePwdBtn"
                    class="w-full bg-gradient-to-r from-primary-600 to-primary-500 hover:from-primary-700 hover:to-primary-600 text-white font-semibold py-3 px-6 rounded-xl shadow-lg shadow-primary-500/25 transition-all duration-200 transform hover:-translate-y-0.5">
                <i class="fas fa-lock mr-2"></i>
                Update Password
            </button>
        </form>
    </div>
</div>

<script>
function togglePassword(fieldId, btn) {
    const field = document.getElementById(fieldId);
    const icon = btn.querySelector('i');
    if (field.type === 'password') {
        field.type = 'text';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
    } else {
        field.type = 'password';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
    }
}

document.getElementById('changePasswordForm')?.addEventListener('submit', function(e) {
    const current = document.getElementById('current_password').value;
    const newPwd = document.getElementById('new_password').value;
    const confirm = document.getElementById('confirm_password').value;
    
    if (!current) { e.preventDefault(); alert('Please enter your current password.'); return; }
    if (newPwd.length < 8) { e.preventDefault(); alert('New password must be at least 8 characters.'); return; }
    if (newPwd !== confirm) { e.preventDefault(); alert('New passwords do not match.'); return; }
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>"