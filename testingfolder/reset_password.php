"<?php
session_start();
require_once __DIR__ . '/includes/Database.php';
require_once __DIR__ . '/includes/helpers.php';

$pageTitle = 'Reset Password';
$bodyClass = 'bg-gradient-to-br from-indigo-50 via-white to-purple-50 min-h-screen flex items-center justify-center p-4';

$error = '';
$success = '';
$token = $_GET['token'] ?? '';
$email = $_GET['email'] ?? '';

if (empty($token) || empty($email)) {
    $error = 'Invalid reset link. This link may have expired.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$error) {
    $csrf = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($csrf)) {
        $error = 'Invalid form submission.';
    } else {
        $password = $_POST['password'] ?? '';
        $confirm  = $_POST['confirm_password'] ?? '';
        $token_post = $_POST['token'] ?? $token;
        $email_post = $_POST['email'] ?? $email;

        $passwordValidation = validate_password($password);
        if ($passwordValidation !== true) {
            $error = $passwordValidation;
        } elseif ($password !== $confirm) {
            $error = 'Passwords do not match.';
        } else {
            $db = Database::getInstance()->getConnection();
            // Verify token from password_resets table
            $stmt = $db->prepare('SELECT pr.user_id, u.email FROM password_resets pr 
                                  JOIN users u ON pr.user_id = u.id 
                                  WHERE pr.token = :token AND pr.used = 0 AND pr.expires_at > NOW()
                                  LIMIT 1');
            $stmt->execute(['token' => $token_post]);
            $reset = $stmt->fetch();

            if ($reset && $reset['email'] === $email_post) {
                // Update password
                $hash = password_hash($password, PASSWORD_BCRYPT);
                $stmt = $db->prepare('UPDATE users SET password = :password WHERE id = :id');
                $stmt->execute(['password' => $hash, 'id' => $reset['user_id']]);

                // Mark token as used
                $stmt = $db->prepare('UPDATE password_resets SET used = 1 WHERE token = :token');
                $stmt->execute(['token' => $token_post]);

                log_activity($reset['user_id'], 'password_reset', 'Password reset completed');

                $success = 'Password reset successfully! You can now <a href="login.php" class="underline font-medium">login with your new password</a>.';
            } else {
                $error = 'Invalid or expired reset link. Please request a new one.';
            }
        }
    }
}

include __DIR__ . '/includes/header.php';
?>

<div class="w-full max-w-md">
    <div class="absolute inset-0 overflow-hidden pointer-events-none" aria-hidden="true">
        <div class="absolute -top-40 -right-40 w-80 h-80 bg-gradient-to-br from-primary-400/20 to-purple-400/20 rounded-full blur-3xl animate-pulse"></div>
        <div class="absolute -bottom-20 -left-20 w-60 h-60 bg-gradient-to-tr from-cyan-400/20 to-blue-500/20 rounded-full blur-3xl animate-pulse" style="animation-delay: 1s;"></div>
    </div>

    <div class="relative">
        <div class="text-center mb-8">
            <div class="inline-flex items-center justify-center w-16 h-16 bg-gradient-to-br from-green-500 to-emerald-500 rounded-2xl shadow-lg mb-4">
                <i class="fas fa-unlock-keyhole text-white text-2xl"></i>
            </div>
            <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Reset Password</h1>
            <p class="mt-2 text-gray-500 dark:text-gray-400">Choose a new strong password</p>
        </div>

        <div class="bg-white/80 dark:bg-dark-800/80 backdrop-blur-xl rounded-2xl shadow-2xl shadow-primary-500/10 border border-white/20 dark:border-gray-700/50 p-8">
            <?php if ($error): ?>
                <div class="bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 text-red-600 dark:text-red-400 px-4 py-3 rounded-xl text-sm mb-6 flex items-center gap-2">
                    <i class="fas fa-circle-exclamation"></i>
                    <span><?= e($error) ?></span>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 text-green-600 dark:text-green-400 px-4 py-3 rounded-xl text-sm mb-6">
                    <?= $success ?>
                </div>
            <?php else: ?>
            <form method="POST" action="" id="resetForm">
                <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
                <input type="hidden" name="token" value="<?= e($token) ?>">
                <input type="hidden" name="email" value="<?= e($email) ?>">

                <div class="mb-4">
                    <label for="password" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">New Password</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                            <i class="fas fa-lock"></i>
                        </div>
                        <input type="password" name="password" id="password" required autocomplete="new-password" placeholder="Min 8 chars with uppercase, number & special"
                               class="w-full pl-10 pr-12 py-3 bg-gray-50 dark:bg-dark-700 border border-gray-200 dark:border-gray-600 rounded-xl text-sm text-gray-900 dark:text-white placeholder-gray-400 focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-all duration-200">
                        <button type="button" onclick="togglePassword('password', this)" class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 transition-colors">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>

                <div class="mb-6">
                    <label for="confirm_password" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Confirm New Password</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                            <i class="fas fa-lock"></i>
                        </div>
                        <input type="password" name="confirm_password" id="confirm_password" required autocomplete="new-password" placeholder="Repeat password"
                               class="w-full pl-10 pr-12 py-3 bg-gray-50 dark:bg-dark-700 border border-gray-200 dark:border-gray-600 rounded-xl text-sm text-gray-900 dark:text-white placeholder-gray-400 focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-all duration-200">
                        <button type="button" onclick="togglePassword('confirm_password', this)" class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 transition-colors">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" id="resetBtn"
                        class="w-full bg-gradient-to-r from-green-500 to-emerald-500 hover:from-green-600 hover:to-emerald-600 text-white font-semibold py-3 px-6 rounded-xl shadow-lg shadow-green-500/25 hover:shadow-xl hover:shadow-green-500/30 focus:outline-none focus:ring-2 focus:ring-green-500 focus:ring-offset-2 dark:focus:ring-offset-dark-800 transition-all duration-200 transform hover:-translate-y-0.5 disabled:opacity-70 disabled:cursor-not-allowed">
                    <span class="inline-flex items-center gap-2">
                        <i class="fas fa-check-circle"></i>
                        <span id="resetBtnText">Reset Password</span>
                        <div id="resetSpinner" class="hidden">
                            <svg class="animate-spin h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                        </div>
                    </span>
                </button>
            </form>
            <?php endif; ?>
        </div>

        <p class="text-center mt-6 text-sm text-gray-500 dark:text-gray-400">
            <a href="login.php" class="font-medium text-primary-600 hover:text-primary-500 dark:text-primary-400 dark:hover:text-primary-300 transition-colors">
                <i class="fas fa-arrow-left mr-1"></i> Back to login
            </a>
        </p>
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

document.getElementById('resetForm')?.addEventListener('submit', function(e) {
    const btn = document.getElementById('resetBtn');
    const text = document.getElementById('resetBtnText');
    const spinner = document.getElementById('resetSpinner');
    btn.disabled = true;
    text.textContent = 'Resetting...';
    spinner.classList.remove('hidden');
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>"
