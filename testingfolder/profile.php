<?php
session_start();
require_once __DIR__ . '/includes/Database.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/middleware/AuthMiddleware.php';

// Require authentication
AuthMiddleware::requireAuth();

$db = Database::getInstance()->getConnection();

// Get user data
$stmt = $db->prepare('SELECT * FROM users WHERE id = :id');
$stmt->execute(['id' => $_SESSION['user_id']]);
$user = $stmt->fetch();

$error = '';
$success = '';

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $csrf = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($csrf)) {
        $error = 'Invalid form submission.';
    } else {
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        
        if (empty($username) || strlen($username) < 3 || strlen($username) > 50) {
            $error = 'Username must be between 3 and 50 characters.';
        } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
            $error = 'Username can only contain letters, numbers, and underscores.';
        } elseif (empty($email) || !validate_email($email)) {
            $error = 'Please enter a valid email address.';
        } else {
            // Check if username taken by another user
            $stmt = $db->prepare('SELECT id FROM users WHERE username = :username AND id != :id');
            $stmt->execute(['username' => $username, 'id' => $_SESSION['user_id']]);
            if ($stmt->fetch()) {
                $error = 'Username already taken.';
            } else {
                // Check email taken
                $stmt = $db->prepare('SELECT id FROM users WHERE email = :email AND id != :id');
                $stmt->execute(['email' => $email, 'id' => $_SESSION['user_id']]);
                if ($stmt->fetch()) {
                    $error = 'Email already registered.';
                } else {
                    // Handle avatar upload
                    $profileImage = $user['profile_image'];
                    if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
                        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                        $ext = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION));
                        if (in_array($ext, $allowed) && $_FILES['avatar']['size'] <= 2097152) { // 2MB max
                            $filename = 'user_' . $user['id'] . '_' . time() . '.' . $ext;
                            $uploadPath = __DIR__ . '/assets/images/' . $filename;
                            if (move_uploaded_file($_FILES['avatar']['tmp_name'], $uploadPath)) {
                                // Delete old if not default
                                if ($profileImage !== 'default.png' && file_exists(__DIR__ . '/assets/images/' . $profileImage)) {
                                    unlink(__DIR__ . '/assets/images/' . $profileImage);
                                }
                                $profileImage = $filename;
                            }
                        } else {
                            $error = 'Invalid image. Allowed: jpg, jpeg, png, gif, webp (max 2MB).';
                        }
                    }
                    
                    if (empty($error)) {
                        // Update user
                        $stmt = $db->prepare('UPDATE users SET username = :username, email = :email, profile_image = :profile_image WHERE id = :id');
                        $stmt->execute([
                            'username' => $username,
                            'email' => $email,
                            'profile_image' => $profileImage,
                            'id' => $_SESSION['user_id']
                        ]);
                        
                        // Update session
                        $_SESSION['username'] = $username;
                        $_SESSION['email'] = $email;
                        
                        log_activity($_SESSION['user_id'], 'profile_update', 'Profile updated');
                        $success = 'Profile updated successfully!';
                        
                        // Refresh user data
                        $stmt = $db->prepare('SELECT * FROM users WHERE id = :id');
                        $stmt->execute(['id' => $_SESSION['user_id']]);
                        $user = $stmt->fetch();
                    }
                }
            }
        }
    }
}

$pageTitle = 'Profile';
$bodyClass = 'bg-gray-50 dark:bg-dark-900 min-h-screen';
include __DIR__ . '/includes/header.php';
?>

<div class="max-w-2xl mx-auto p-6">
    <!-- Back button -->
    <a href="dashboard.php" class="inline-flex items-center gap-2 text-sm text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200 mb-6 transition-colors">
        <i class="fas fa-arrow-left"></i>
        Back to Dashboard
    </a>

    <h1 class="text-2xl font-bold text-gray-900 dark:text-white mb-6">Profile Settings</h1>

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
        <form method="POST" action="" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
            <input type="hidden" name="update_profile" value="1">

            <!-- Avatar -->
            <div class="flex items-center gap-6 mb-6 pb-6 border-b border-gray-200 dark:border-gray-700">
                <div class="relative">
                    <img id="avatarPreview" src="assets/images/<?= e($user['profile_image'] ?? 'default.png') ?>" alt="Avatar" 
                         class="w-20 h-20 rounded-2xl object-cover bg-gray-200 dark:bg-dark-600 border-2 border-gray-200 dark:border-gray-600"
                         onerror="this.src='https://ui-avatars.com/api/?name=<?= urlencode($user['username']) ?>&background=4f46e5&color=fff&size=80'">
                </div>
                <div class="flex-1">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Profile Picture</label>
                    <input type="file" name="avatar" id="avatarUpload" accept="image/jpeg,image/png,image/gif,image/webp" class="text-sm text-gray-500 dark:text-gray-400 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-primary-50 dark:file:bg-primary-900/20 file:text-primary-600 dark:file:text-primary-400 hover:file:bg-primary-100 dark:hover:file:bg-primary-900/30">
                    <p class="text-xs text-gray-400 mt-1">JPEG, PNG, GIF, WebP. Max 2MB.</p>
                </div>
            </div>

            <!-- Username -->
            <div class="mb-4">
                <label for="username" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Username</label>
                <input type="text" name="username" id="username" required minlength="3" maxlength="50"
                       value="<?= e($user['username']) ?>"
                       class="w-full px-4 py-3 bg-gray-50 dark:bg-dark-700 border border-gray-200 dark:border-gray-600 rounded-xl text-sm text-gray-900 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-all duration-200">
            </div>

            <!-- Email -->
            <div class="mb-4">
                <label for="email" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Email</label>
                <input type="email" name="email" id="email" required
                       value="<?= e($user['email']) ?>"
                       class="w-full px-4 py-3 bg-gray-50 dark:bg-dark-700 border border-gray-200 dark:border-gray-600 rounded-xl text-sm text-gray-900 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-all duration-200">
            </div>

            <!-- Role (read-only) -->
            <div class="mb-6">
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Role</label>
                <div class="px-4 py-3 bg-gray-100 dark:bg-dark-700 border border-gray-200 dark:border-gray-600 rounded-xl text-sm text-gray-500 dark:text-gray-400 capitalize">
                    <?= e($user['role']) ?>
                </div>
            </div>

            <button type="submit" class="w-full bg-gradient-to-r from-primary-600 to-primary-500 hover:from-primary-700 hover:to-primary-600 text-white font-semibold py-3 px-6 rounded-xl shadow-lg shadow-primary-500/25 transition-all duration-200 transform hover:-translate-y-0.5">
                <i class="fas fa-save mr-2"></i>
                Save Changes
            </button>
        </form>

        <div class="mt-6 pt-6 border-t border-gray-200 dark:border-gray-700">
            <a href="change_password.php" class="flex items-center justify-center gap-2 py-3 px-6 border border-gray-200 dark:border-gray-600 rounded-xl text-sm font-medium text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-dark-700 transition-all duration-200">
                <i class="fas fa-lock"></i>
                Change Password
            </a>
        </div>
    </div>
</div>

<script>
document.getElementById('avatarUpload')?.addEventListener('change', function(e) {
    const file = e.target.files[0];
    const preview = document.getElementById('avatarPreview');
    if (file && preview) {
        const reader = new FileReader();
        reader.onload = function(e) { preview.src = e.target.result; };
        reader.readAsDataURL(file);
    }
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>