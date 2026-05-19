"<?php
session_start();
require_once __DIR__ . '/includes/Database.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/middleware/AuthMiddleware.php';

// Require authentication
AuthMiddleware::requireAuth();

// Log activity
log_activity($_SESSION['user_id'], 'view_dashboard', 'User viewed dashboard');

$db = Database::getInstance()->getConnection();

// Get user data
$stmt = $db->prepare('SELECT * FROM users WHERE id = :id');
$stmt->execute(['id' => $_SESSION['user_id']]);
$user = $stmt->fetch();

// Get recent activity
$stmt = $db->prepare('SELECT * FROM activity_logs WHERE user_id = :user_id ORDER BY created_at DESC LIMIT 10');
$stmt->execute(['user_id' => $_SESSION['user_id']]);
$activities = $stmt->fetchAll();

$pageTitle = 'Dashboard';
$bodyClass = 'bg-gray-50 dark:bg-dark-900 min-h-screen';
include __DIR__ . '/includes/header.php';
?>

<!-- Sidebar -->
<div class="flex h-screen overflow-hidden">
    <!-- Mobile backdrop -->
    <div id="sidebarBackdrop" class="fixed inset-0 bg-black/50 z-30 hidden lg:hidden" onclick="toggleSidebar()"></div>

    <!-- Sidebar -->
    <aside id="sidebar" class="fixed lg:static inset-y-0 left-0 z-40 w-64 bg-white dark:bg-dark-800 border-r border-gray-200 dark:border-gray-700 transform -translate-x-full lg:translate-x-0 transition-transform duration-300 ease-in-out flex flex-col">
        <!-- Logo -->
        <div class="p-6 border-b border-gray-200 dark:border-gray-700">
            <div class="flex items-center gap-3">
                <div class="inline-flex items-center justify-center w-10 h-10 bg-gradient-to-br from-primary-500 to-primary-700 rounded-xl shadow-lg">
                    <i class="fas fa-shield-halved text-white text-lg"></i>
                </div>
                <div>
                    <h2 class="text-lg font-bold text-gray-900 dark:text-white">SecureAuth</h2>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Admin Panel</p>
                </div>
            </div>
        </div>

        <!-- Navigation -->
        <nav class="flex-1 p-4 space-y-1 overflow-y-auto">
            <a href="dashboard.php" class="flex items-center gap-3 px-4 py-3 text-sm font-medium text-primary-600 bg-primary-50 dark:bg-primary-900/20 rounded-xl transition-colors">
                <i class="fas fa-chart-simple w-5"></i>
                Dashboard
            </a>
            <a href="#" class="flex items-center gap-3 px-4 py-3 text-sm font-medium text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-dark-700 rounded-xl transition-colors">
                <i class="fas fa-user w-5"></i>
                Profile
            </a>
            <a href="#" class="flex items-center gap-3 px-4 py-3 text-sm font-medium text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-dark-700 rounded-xl transition-colors">
                <i class="fas fa-lock w-5"></i>
                Change Password
            </a>
            <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
            <a href="#" class="flex items-center gap-3 px-4 py-3 text-sm font-medium text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-dark-700 rounded-xl transition-colors">
                <i class="fas fa-users-gear w-5"></i>
                Users
            </a>
            <?php endif; ?>
            <hr class="my-4 border-gray-200 dark:border-gray-700">
            <a href="logout.php" class="flex items-center gap-3 px-4 py-3 text-sm font-medium text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-900/20 rounded-xl transition-colors">
                <i class="fas fa-right-from-bracket w-5"></i>
                Logout
            </a>
        </nav>

        <!-- User info at bottom -->
        <div class="p-4 border-t border-gray-200 dark:border-gray-700">
            <div class="flex items-center gap-3">
                <img src="assets/images/<?= e($user['profile_image'] ?? 'default.png') ?>" alt="Avatar" class="w-10 h-10 rounded-xl object-cover bg-gray-200 dark:bg-dark-600" onerror="this.src='https://ui-avatars.com/api/?name=<?= urlencode($user['username']) ?>&background=4f46e5&color=fff&size=40'">
                <div class="flex-1 min-w-0">
                    <p class="text-sm font-medium text-gray-900 dark:text-white truncate"><?= e($user['username']) ?></p>
                    <p class="text-xs text-gray-500 dark:text-gray-400 truncate"><?= e($user['email']) ?></p>
                </div>
            </div>
        </div>
    </aside>

    <!-- Main Content -->
    <div class="flex-1 flex flex-col overflow-hidden">
        <!-- Top Navbar -->
        <header class="bg-white dark:bg-dark-800 border-b border-gray-200 dark:border-gray-700 px-6 py-4 flex items-center justify-between">
            <button id="sidebarToggle" onclick="toggleSidebar()" class="lg:hidden text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white">
                <i class="fas fa-bars text-xl"></i>
            </button>
            <div class="flex-1"></div>
            <div class="flex items-center gap-4">
                <!-- Dark mode toggle -->
                <button onclick="toggleDarkMode()" class="p-2 text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-dark-700 rounded-lg transition-colors">
                    <i id="darkModeIcon" class="fas fa-moon"></i>
                </button>
                <!-- Notifications -->
                <button class="relative p-2 text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-dark-700 rounded-lg transition-colors">
                    <i class="fas fa-bell"></i>
                    <span class="absolute top-1 right-1 w-2 h-2 bg-red-500 rounded-full"></span>
                </button>
                <!-- User dropdown -->
                <div class="relative" x-data="{ open: false }">
                    <button onclick="this.nextElementSibling.classList.toggle('hidden')" class="flex items-center gap-2 p-2 hover:bg-gray-100 dark:hover:bg-dark-700 rounded-lg transition-colors">
                        <img src="assets/images/<?= e($user['profile_image'] ?? 'default.png') ?>" alt="Avatar" class="w-8 h-8 rounded-lg object-cover bg-gray-200 dark:bg-dark-600" onerror="this.src='https://ui-avatars.com/api/?name=<?= urlencode($user['username']) ?>&background=4f46e5&color=fff&size=32'">
                        <span class="hidden md:block text-sm font-medium text-gray-700 dark:text-gray-300"><?= e($user['username']) ?></span>
                        <i class="fas fa-chevron-down text-xs text-gray-400"></i>
                    </button>
                    <div class="hidden absolute right-0 mt-2 w-48 bg-white dark:bg-dark-700 border border-gray-200 dark:border-gray-600 rounded-xl shadow-lg py-1 z-50">
                        <a href="#" class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-dark-600"><i class="fas fa-user mr-2"></i>Profile</a>
                        <a href="#" class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-dark-600"><i class="fas fa-lock mr-2"></i>Change Password</a>
                        <hr class="border-gray-200 dark:border-gray-600">
                        <a href="logout.php" class="block px-4 py-2 text-sm text-red-600 dark:text-red-400 hover:bg-gray-50 dark:hover:bg-dark-600"><i class="fas fa-right-from-bracket mr-2"></i>Logout</a>
                    </div>
                </div>
            </div>
        </header>

        <!-- Page Content -->
        <main class="flex-1 overflow-y-auto p-6">
            <!-- Welcome Section -->
            <div class="mb-8">
                <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Welcome back, <?= e($user['username']) ?>!</h1>
                <p class="mt-1 text-gray-500 dark:text-gray-400">Here's what's happening with your account today.</p>
            </div>

            <!-- Stats Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                <div class="bg-white dark:bg-dark-800 rounded-2xl p-6 border border-gray-200 dark:border-gray-700 shadow-sm">
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 bg-primary-100 dark:bg-primary-900/20 rounded-xl flex items-center justify-center text-primary-600">
                            <i class="fas fa-user text-xl"></i>
                        </div>
                        <div>
                            <p class="text-sm text-gray-500 dark:text-gray-400">Account Status</p>
                            <p class="text-lg font-semibold text-gray-900 dark:text-white capitalize"><?= e($user['status']) ?></p>
                        </div>
                    </div>
                </div>
                <div class="bg-white dark:bg-dark-800 rounded-2xl p-6 border border-gray-200 dark:border-gray-700 shadow-sm">
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 bg-green-100 dark:bg-green-900/20 rounded-xl flex items-center justify-center text-green-600">
                            <i class="fas fa-shield text-xl"></i>
                        </div>
                        <div>
                            <p class="text-sm text-gray-500 dark:text-gray-400">Role</p>
                            <p class="text-lg font-semibold text-gray-900 dark:text-white capitalize"><?= e($user['role']) ?></p>
                        </div>
                    </div>
                </div>
                <div class="bg-white dark:bg-dark-800 rounded-2xl p-6 border border-gray-200 dark:border-gray-700 shadow-sm">
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 bg-amber-100 dark:bg-amber-900/20 rounded-xl flex items-center justify-center text-amber-600">
                            <i class="fas fa-clock text-xl"></i>
                        </div>
                        <div>
                            <p class="text-sm text-gray-500 dark:text-gray-400">Last Login</p>
                            <p class="text-lg font-semibold text-gray-900 dark:text-white"><?= $user['last_login'] ? date('M j, g:i a', strtotime($user['last_login'])) : 'First time' ?></p>
                        </div>
                    </div>
                </div>
                <div class="bg-white dark:bg-dark-800 rounded-2xl p-6 border border-gray-200 dark:border-gray-700 shadow-sm">
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 bg-purple-100 dark:bg-purple-900/20 rounded-xl flex items-center justify-center text-purple-600">
                            <i class="fas fa-calendar-check text-xl"></i>
                        </div>
                        <div>
                            <p class="text-sm text-gray-500 dark:text-gray-400">Member Since</p>
                            <p class="text-lg font-semibold text-gray-900 dark:text-white"><?= date('M Y', strtotime($user['created_at'])) ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Activity -->
            <div class="bg-white dark:bg-dark-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm">
                <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Recent Activity</h3>
                </div>
                <div class="divide-y divide-gray-200 dark:divide-gray-700">
                    <?php if (empty($activities)): ?>
                        <div class="px-6 py-8 text-center text-gray-500 dark:text-gray-400">
                            <i class="fas fa-inbox text-3xl mb-3 block"></i>
                            <p>No recent activity</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($activities as $activity): ?>
                        <div class="px-6 py-4 flex items-start gap-4">
                            <div class="w-8 h-8 bg-gray-100 dark:bg-dark-700 rounded-lg flex items-center justify-center text-gray-500 dark:text-gray-400 flex-shrink-0">
                                <i class="fas fa-circle text-xs"></i>
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-medium text-gray-900 dark:text-white capitalize"><?= e(str_replace('_', ' ', $activity['action'])) ?></p>
                                <?php if ($activity['details']): ?>
                                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5"><?= e($activity['details']) ?></p>
                                <?php endif; ?>
                            </div>
                            <p class="text-xs text-gray-400 dark:text-gray-500 flex-shrink-0"><?= date('M j, g:i a', strtotime($activity['created_at'])) ?></p>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
</div>

<script>
// Sidebar toggle
function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    const backdrop = document.getElementById('sidebarBackdrop');
    sidebar.classList.toggle('-translate-x-full');
    backdrop.classList.toggle('hidden');
}

// Dark mode toggle
function toggleDarkMode() {
    document.documentElement.classList.toggle('dark');
    const icon = document.getElementById('darkModeIcon');
    if (document.documentElement.classList.contains('dark')) {
        icon.classList.remove('fa-moon');
        icon.classList.add('fa-sun');
        localStorage.setItem('darkMode', 'true');
    } else {
        icon.classList.remove('fa-sun');
        icon.classList.add('fa-moon');
        localStorage.setItem('darkMode', 'false');
    }
}

// Init dark mode from localStorage
if (localStorage.getItem('darkMode') === 'true') {
    document.documentElement.classList.add('dark');
    document.getElementById('darkModeIcon')?.classList.replace('fa-moon', 'fa-sun');
}

// Close sidebar on escape
 document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        const sidebar = document.getElementById('sidebar');
        if (!sidebar.classList.contains('-translate-x-full')) {
            toggleSidebar();
        }
    }
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>"
