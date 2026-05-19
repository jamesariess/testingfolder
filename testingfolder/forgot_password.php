<?php
session_start();
require_once __DIR__ . '/includes/Database.php';
require_once __DIR__ . '/includes/helpers.php';

$pageTitle = 'Forgot Password';
$bodyClass = 'bg-gradient-to-br from-indigo-50 via-white to-purple-50 min-h-screen flex items-center justify-center p-4';
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($csrf)) {
        $error = 'Invalid form submission.';
    } else {
        $email = trim($_POST['email'] ?? '');
        if (empty($email) || !validate_email($email)) {
            $error = 'Please enter a valid email address.';
        } else {
            $db = Database::getInstance()->getConnection();
            $stmt = $db->prepare('SELECT id, email FROM users WHERE email = :email');
            $stmt->execute(['email' => $email]);
            $user = $stmt->fetch();

            if ($user) {
                // Generate reset token
                $token = bin2hex(random_bytes(32));
                $stmt = $db->prepare('INSERT INTO password_resets (user_id, token, expires_at) VALUES (:user_id, :token, DATE_ADD(NOW(), INTERVAL 1 HOUR))');
                $stmt->execute(['user_id' => $user['id'], 'token' => $token]);

                log_activity($user['id'], 'password_reset_request', 'Password reset requested');

                // In production, send email. For demo we show a link.
                $resetLink = "http://{$_SERVER['HTTP_HOST']}/testingfolder/reset_password.php?token=$token&email=" . urlencode($email);
                $success = "Password reset link (demo): <a href='$resetLink' class='underline font-medium'>Click here to reset</a>";
            } else {
                // Don't reveal if email exists
                $success = 'If the email exists, a reset link has been sent.';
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
            <div class="inline-flex items-center justify-center w-16 h-16 bg-gradient-to-br from-orange-500 to-red-500 rounded-2xl shadow-lg mb-4">
                <i class="fas fa-key text-white text-2xl"></i>
            </div>
            <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Forgot Password?</h1>
            <p class="mt-2 text-gray-500 dark:text-gray-400">Enter your email and we'll send you a reset link</p>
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
            <?php endif; ?>

            <form method="POST" action="" id="forgotForm">
                <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">

                <div class="mb-6">
                    <label for="email" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Email Address</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                            <i class="fas fa-envelope"></i>
                        </div>
                        <input type="email" name="email" id="email" required autocomplete="email" placeholder="you@example.com"
                               class="w-full pl-10 pr-4 py-3 bg-gray-50 dark:bg-dark-700 border border-gray-200 dark:border-gray-600 rounded-xl text-sm text-gray-900 dark:text-white placeholder-gray-400 focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-all duration-200">
                    </div>
                </div>

                <button type="submit" id="forgotBtn"
                        class="w-full bg-gradient-to-r from-orange-500 to-red-500 hover:from-orange-600 hover:to-red-600 text-white font-semibold py-3 px-6 rounded-xl shadow-lg shadow-orange-500/25 hover:shadow-xl hover:shadow-orange-500/30 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:ring-offset-2 dark:focus:ring-offset-dark-800 transition-all duration-200 transform hover:-translate-y-0.5">
                    <span class="inline-flex items-center gap-2">
                        <i class="fas fa-paper-plane"></i>
                        <span id="forgotBtnText">Send Reset Link</span>
                        <div id="forgotSpinner" class="hidden">
                            <svg class="animate-spin h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                        </div>
                    </span>
                </button>
            </form>
        </div>

        <p class="text-center mt-6 text-sm text-gray-500 dark:text-gray-400">
            Remember your password?
            <a href="login.php" class="font-medium text-primary-600 hover:text-primary-500 dark:text-primary-400 dark:hover:text-primary-300 transition-colors">Sign in</a>
        </p>
    </div>
</div>

<script>
document.getElementById('forgotForm').addEventListener('submit', function(e) {
    const btn = document.getElementById('forgotBtn');
    const text = document.getElementById('forgotBtnText');
    const spinner = document.getElementById('forgotSpinner');
    btn.disabled = true;
    text.textContent = 'Sending...';
    spinner.classList.remove('hidden');
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
