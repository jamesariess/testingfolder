"<?php
session_start();
require_once __DIR__ . '/includes/Database.php';
require_once __DIR__ . '/includes/helpers.php';

// Check if already logged in
if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
    header('Location: dashboard.php');
    exit;
}

// Handle registration form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/controllers/AuthController.php';
    $auth = new AuthController();
    $auth->register();
    exit;
}

$pageTitle = 'Register';
$bodyClass = 'bg-gradient-to-br from-indigo-50 via-white to-purple-50 min-h-screen flex items-center justify-center p-4';
include __DIR__ . '/includes/header.php';
?>

<div class=\"w-full max-w-md\">
    <!-- Animated background decoration -->
    <div class=\"absolute inset-0 overflow-hidden pointer-events-none\" aria-hidden=\"true\">
        <div class=\"absolute -top-40 -right-40 w-80 h-80 bg-gradient-to-br from-primary-400/20 to-purple-400/20 rounded-full blur-3xl animate-pulse\"></div>
        <div class=\"absolute -bottom-20 -left-20 w-60 h-60 bg-gradient-to-tr from-cyan-400/20 to-blue-500/20 rounded-full blur-3xl animate-pulse\" style=\"animation-delay: 1s;\"></div>
    </div>

    <!-- Main Card -->
    <div class=\"relative\">
        <!-- Logo/Brand -->
        <div class=\"text-center mb-8\">
            <div class=\"inline-flex items-center justify-center w-16 h-16 bg-gradient-to-br from-primary-500 to-primary-700 rounded-2xl shadow-lg mb-4\">
                <i class=\"fas fa-user-plus text-white text-2xl\"></i>
            </div>
            <h1 class=\"text-3xl font-bold text-gray-900 dark:text-white\">Create Account</h1>
            <p class=\"mt-2 text-gray-500 dark:text-gray-400\">Get started with your free account</p>
        </div>

        <!-- Glassmorphism Card -->
        <div class=\"bg-white/80 dark:bg-dark-800/80 backdrop-blur-xl rounded-2xl shadow-2xl shadow-primary-500/10 border border-white/20 dark:border-gray-700/50 p-8\">
            <form method=\"POST\" action=\"\" id=\"registerForm\" novalidate>
                <!-- CSRF Token -->
                <input type=\"hidden\" name=\"csrf_token\" value=\"<?= generate_csrf_token() ?>\">

                <!-- Error Container -->
                <div id=\"errorContainer\" class=\"hidden\">
                    <div class=\"bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 text-red-600 dark:text-red-400 px-4 py-3 rounded-xl text-sm mb-6 flex items-center gap-2\">
                        <i class=\"fas fa-circle-exclamation\"></i>
                        <span id=\"errorMessage\"></span>
                    </div>
                </div>

                <!-- Username Field -->
                <div class=\"mb-4\">
                    <label for=\"username\" class=\"block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5\">Username</label>
                    <div class=\"relative\">
                        <div class=\"absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400\">
                            <i class=\"fas fa-user\"></i>
                        </div>
                        <input type=\"text\" name=\"username\" id=\"username\" required autocomplete=\"username\" minlength=\"3\" maxlength=\"50\" placeholder=\"johndoe\"
                               class=\"w-full pl-10 pr-4 py-3 bg-gray-50 dark:bg-dark-700 border border-gray-200 dark:border-gray-600 rounded-xl text-sm text-gray-900 dark:text-white placeholder-gray-400 focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-all duration-200\">
                    </div>
                    <p id=\"usernameHelp\" class=\"mt-1 text-xs text-gray-400\">Letters, numbers, and underscores (3-50 chars)</p>
                </div>

                <!-- Email Field -->
                <div class=\"mb-4\">
                    <label for=\"email\" class=\"block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5\">Email Address</label>
                    <div class=\"relative\">
                        <div class=\"absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400\">
                            <i class=\"fas fa-envelope\"></i>
                        </div>
                        <input type=\"email\" name=\"email\" id=\"email\" required autocomplete=\"email\" placeholder=\"you@example.com\"
                               class=\"w-full pl-10 pr-4 py-3 bg-gray-50 dark:bg-dark-700 border border-gray-200 dark:border-gray-600 rounded-xl text-sm text-gray-900 dark:text-white placeholder-gray-400 focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-all duration-200\">
                    </div>
                </div>

                <!-- Password Field -->
                <div class=\"mb-4\">
                    <label for=\"password\" class=\"block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5\">Password</label>
                    <div class=\"relative\">
                        <div class=\"absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400\">
                            <i class=\"fas fa-lock\"></i>
                        </div>
                        <input type=\"password\" name=\"password\" id=\"password\" required autocomplete=\"new-password\" placeholder=\"Create a strong password\"
                               class=\"w-full pl-10 pr-12 py-3 bg-gray-50 dark:bg-dark-700 border border-gray-200 dark:border-gray-600 rounded-xl text-sm text-gray-900 dark:text-white placeholder-gray-400 focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-all duration-200\">
                        <button type=\"button\" onclick=\"togglePassword('password', this)\" class=\"absolute inset-y-0 right-0 pr-3.5 flex items-center text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 transition-colors\">
                            <i class=\"fas fa-eye\"></i>
                        </button>
                    </div>
                    <!-- Password Strength Meter -->
                    <div class=\"mt-2 space-y-1\">
                        <div class=\"flex gap-1\">
                            <div id=\"strengthBar1\" class=\"h-1.5 flex-1 rounded-full bg-gray-200 dark:bg-gray-600 transition-all duration-300\"></div>
                            <div id=\"strengthBar2\" class=\"h-1.5 flex-1 rounded-full bg-gray-200 dark:bg-gray-600 transition-all duration-300\"></div>
                            <div id=\"strengthBar3\" class=\"h-1.5 flex-1 rounded-full bg-gray-200 dark:bg-gray-600 transition-all duration-300\"></div>
                            <div id=\"strengthBar4\" class=\"h-1.5 flex-1 rounded-full bg-gray-200 dark:bg-gray-600 transition-all duration-300\"></div>
                        </div>
                        <p id=\"strengthText\" class=\"text-xs text-gray-400\">Password strength: <span id=\"strengthLabel\">None</span></p>
                    </div>
                </div>

                <!-- Confirm Password Field -->
                <div class=\"mb-6\">
                    <label for=\"confirm_password\" class=\"block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5\">Confirm Password</label>
                    <div class=\"relative\">
                        <div class=\"absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400\">
                            <i class=\"fas fa-lock\"></i>
                        </div>
                        <input type=\"password\" name=\"confirm_password\" id=\"confirm_password\" required autocomplete=\"new-password\" placeholder=\"Repeat your password\"
                               class=\"w-full pl-10 pr-12 py-3 bg-gray-50 dark:bg-dark-700 border border-gray-200 dark:border-gray-600 rounded-xl text-sm text-gray-900 dark:text-white placeholder-gray-400 focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-all duration-200\">
                        <button type=\"button\" onclick=\"togglePassword('confirm_password', this)\" class=\"absolute inset-y-0 right-0 pr-3.5 flex items-center text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 transition-colors\">
                            <i class=\"fas fa-eye\"></i>
                        </button>
                    </div>
                    <p id=\"matchHelp\" class=\"mt-1 text-xs text-gray-400\">Passwords must match</p>
                </div>

                <!-- Terms Checkbox -->
                <div class=\"mb-6\">
                    <label class=\"flex items-start gap-2 cursor-pointer group\">
                        <input type=\"checkbox\" name=\"agree\" id=\"agree\" required class=\"mt-0.5 w-4 h-4 rounded border-gray-300 text-primary-600 focus:ring-primary-500 cursor-pointer\">
                        <span class=\"text-sm text-gray-600 dark:text-gray-400 group-hover:text-gray-800 dark:group-hover:text-gray-200 transition-colors\">
                            I agree to the <a href=\"#\" class=\"font-medium text-primary-600 hover:text-primary-500 dark:text-primary-400 dark:hover:text-primary-300\">Terms of Service</a> and <a href=\"#\" class=\"font-medium text-primary-600 hover:text-primary-500 dark:text-primary-400 dark:hover:text-primary-300\">Privacy Policy</a>
                        </span>
                    </label>
                </div>

                <!-- Submit Button -->
                <button type=\"submit\" id=\"registerBtn\"
                        class=\"w-full bg-gradient-to-r from-primary-600 to-primary-500 hover:from-primary-700 hover:to-primary-600 text-white font-semibold py-3 px-6 rounded-xl shadow-lg shadow-primary-500/25 hover:shadow-xl hover:shadow-primary-500/30 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2 dark:focus:ring-offset-dark-800 transition-all duration-200 transform hover:-translate-y-0.5 disabled:opacity-70 disabled:cursor-not-allowed\">
                    <span class=\"inline-flex items-center gap-2\">
                        <i class=\"fas fa-user-plus\"></i>
                        <span id=\"registerBtnText\">Create Account</span>
                        <div id=\"registerSpinner\" class=\"hidden\">
                            <svg class=\"animate-spin h-5 w-5 text-white\" xmlns=\"http://www.w3.org/2000/svg\" fill=\"none\" viewBox=\"0 0 24 24\">
                                <circle class=\"opacity-25\" cx=\"12\" cy=\"12\" r=\"10\" stroke=\"currentColor\" stroke-width=\"4\"></circle>
                                <path class=\"opacity-75\" fill=\"currentColor\" d=\"M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z\"></path>
                            </svg>
                        </div>
                    </span>
                </button>
            </form>
        </div>

        <!-- Login Link -->
        <p class=\"text-center mt-6 text-sm text-gray-500 dark:text-gray-400\">
            Already have an account?
            <a href=\"login.php\" class=\"font-medium text-primary-600 hover:text-primary-500 dark:text-primary-400 dark:hover:text-primary-300 transition-colors\">Sign in</a>
        </p>
    </div>
</div>

<script>
// Toggle password visibility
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

// Password strength meter
document.getElementById('password').addEventListener('input', function() {
    const val = this.value;
    const bars = [
        document.getElementById('strengthBar1'),
        document.getElementById('strengthBar2'),
        document.getElementById('strengthBar3'),
        document.getElementById('strengthBar4')
    ];
    const label = document.getElementById('strengthLabel');
    
    // Reset bars
    bars.forEach(b => { b.className = 'h-1.5 flex-1 rounded-full bg-gray-200 dark:bg-gray-600 transition-all duration-300'; });
    
    let score = 0;
    if (val.length >= 8) score++;
    if (/[A-Z]/.test(val)) score++;
    if (/[a-z]/.test(val)) score++;
    if (/[0-9]/.test(val)) score++;
    if (/[!@#$%^&*(),.?\":{}|<>_\-]/.test(val)) score++;
    
    // Convert to 0-4 scale
    const strength = Math.min(Math.floor(score * 0.8), 4);
    
    const colors = ['', 'bg-red-500', 'bg-orange-500', 'bg-yellow-500', 'bg-green-500'];
    const labels = ['None', 'Weak', 'Fair', 'Good', 'Strong'];
    
    for (let i = 0; i < strength; i++) {
        bars[i].className = `h-1.5 flex-1 rounded-full ${colors[strength]} transition-all duration-300`;
    }
    label.textContent = labels[strength];
    label.className = colors[strength] ? `text-${colors[strength].replace('bg-', '')}-600` : 'text-gray-400';
});

// Password match check
document.getElementById('confirm_password').addEventListener('input', function() {
    const match = document.getElementById('matchHelp');
    const pwd = document.getElementById('password').value;
    if (this.value.length === 0) {
        match.textContent = 'Passwords must match';
        match.className = 'mt-1 text-xs text-gray-400';
    } else if (this.value === pwd) {
        match.textContent = '✓ Passwords match';
        match.className = 'mt-1 text-xs text-green-500';
    } else {
        match.textContent = '✗ Passwords do not match';
        match.className = 'mt-1 text-xs text-red-500';
    }
});

// Form validation and submission
document.getElementById('registerForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const btn = document.getElementById('registerBtn');
    const text = document.getElementById('registerBtnText');
    const spinner = document.getElementById('registerSpinner');
    const errorContainer = document.getElementById('errorContainer');
    const errorMessage = document.getElementById('errorMessage');
    
    btn.disabled = true;
    text.textContent = 'Creating account...';
    spinner.classList.remove('hidden');
    errorContainer.classList.add('hidden');
    
    // Client-side validation
    const username = document.getElementById('username').value.trim();
    const email = document.getElementById('email').value.trim();
    const password = document.getElementById('password').value;
    const confirm = document.getElementById('confirm_password').value;
    const agree = document.getElementById('agree').checked;
    
    let errors = [];
    
    if (!username || username.length < 3 || username.length > 50) {
        errors.push('Username must be between 3 and 50 characters.');
    } else if (!/^[a-zA-Z0-9_]+$/.test(username)) {
        errors.push('Username can only contain letters, numbers, and underscores.');
    }
    
    if (!email) errors.push('Email is required.');
    if (!password || password.length < 8) errors.push('Password must be at least 8 characters.');
    if (!/[A-Z]/.test(password)) errors.push('Password needs an uppercase letter.');
    if (!/[a-z]/.test(password)) errors.push('Password needs a lowercase letter.');
    if (!/[0-9]/.test(password)) errors.push('Password needs a number.');
    if (!/[!@#$%^&*(),.?\":{}|<>_\-]/.test(password)) errors.push('Password needs a special character.');
    if (password !== confirm) errors.push('Passwords do not match.');
    if (!agree) errors.push('You must agree to the terms.');
    
    if (errors.length > 0) {
        errorContainer.classList.remove('hidden');
        errorMessage.innerHTML = errors.join('<br>');
        btn.disabled = false;
        text.textContent = 'Create Account';
        spinner.classList.add('hidden');
        return;
    }
    
    this.submit();
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>"
