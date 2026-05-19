"\"/**
 * SecureAuth - Authentication JavaScript
 * Handles form validation, submissions, password strength
 */

// ================================================
// Password Show/Hide Toggle
// ================================================
document.querySelectorAll('.toggle-password').forEach(btn => {
    btn.addEventListener('click', function() {
        const targetId = this.getAttribute('data-target');
        const input = document.getElementById(targetId);
        const icon = this.querySelector('i');
        
        if (input) {
            if (input.type === 'password') {
                input.type = 'text';
                icon?.classList.replace('fa-eye', 'fa-eye-slash');
            } else {
                input.type = 'password';
                icon?.classList.replace('fa-eye-slash', 'fa-eye');
            }
        }
    });
});

// ================================================
// Login Form Handler
// ================================================
const loginForm = document.getElementById('loginForm');
if (loginForm) {
    loginForm.addEventListener('submit', function(e) {
        e.preventDefault();
        
        const btn = document.getElementById('loginBtn');
        const btnText = document.getElementById('loginBtnText');
        const spinner = document.getElementById('loginSpinner');
        const errorContainer = document.getElementById('errorContainer');
        const errorMessage = document.getElementById('errorMessage');
        
        // Reset UI
        btn.disabled = true;
        if (btnText) btnText.textContent = 'Signing in...';
        if (spinner) spinner.classList.remove('hidden');
        if (errorContainer) errorContainer.classList.add('hidden');
        
        // Client validation
        const email = document.getElementById('email')?.value.trim();
        const password = document.getElementById('password')?.value;
        
        if (!email || !password) {
            if (errorContainer && errorMessage) {
                errorContainer.classList.remove('hidden');
                errorMessage.textContent = 'Please fill in all fields.';
            }
            btn.disabled = false;
            if (btnText) btnText.textContent = 'Sign In';
            if (spinner) spinner.classList.add('hidden');
            return;
        }
        
        // Submit
        this.submit();
    });
}

// ================================================
// Register Form Handler with Password Strength
// ================================================
const registerForm = document.getElementById('registerForm');
if (registerForm) {
    // Password strength meter
    const pwdInput = document.getElementById('password');
    if (pwdInput) {
        pwdInput.addEventListener('input', function() {
            if (typeof updatePasswordStrength === 'function') {
                updatePasswordStrength(this.value);
            }
        });
    }
    
    // Password match check
    const confirmInput = document.getElementById('confirm_password');
    const matchHelp = document.getElementById('matchHelp');
    
    if (confirmInput && matchHelp) {
        confirmInput.addEventListener('input', function() {
            const pwd = document.getElementById('password')?.value || '';
            if (this.value.length === 0) {
                matchHelp.textContent = 'Passwords must match';
                matchHelp.className = 'mt-1 text-xs text-gray-400';
                this.classList.remove('input-success', 'input-error');
            } else if (this.value === pwd) {
                matchHelp.textContent = '✓ Passwords match';
                matchHelp.className = 'mt-1 text-xs text-green-500';
                this.classList.add('input-success');
                this.classList.remove('input-error');
            } else {
                matchHelp.textContent = '✗ Passwords do not match';
                matchHelp.className = 'mt-1 text-xs text-red-500';
                this.classList.add('input-error');
                this.classList.remove('input-success');
            }
        });
    }
    
    // Form submission
    registerForm.addEventListener('submit', function(e) {
        e.preventDefault();
        
        const btn = document.getElementById('registerBtn');
        const btnText = document.getElementById('registerBtnText');
        const spinner = document.getElementById('registerSpinner');
        const errorContainer = document.getElementById('errorContainer');
        const errorMessage = document.getElementById('errorMessage');
        
        btn.disabled = true;
        if (btnText) btnText.textContent = 'Creating account...';
        if (spinner) spinner.classList.remove('hidden');
        if (errorContainer) errorContainer.classList.add('hidden');
        
        // Validate
        const username = document.getElementById('username')?.value.trim();
        const email = document.getElementById('email')?.value.trim();
        const password = document.getElementById('password')?.value;
        const confirm = document.getElementById('confirm_password')?.value;
        const agree = document.getElementById('agree')?.checked;
        
        const errors = [];
        
        if (!username || username.length < 3 || username.length > 50) {
            errors.push('Username must be 3-50 characters.');
        } else if (!/^[a-zA-Z0-9_]+$/.test(username)) {
            errors.push('Username: letters, numbers, underscores only.');
        }
        if (!email) errors.push('Email is required.');
        if (!password || password.length < 8) errors.push('Password must be at least 8 characters.');
        if (password && !/[A-Z]/.test(password)) errors.push('Password needs an uppercase letter.');
        if (password && !/[a-z]/.test(password)) errors.push('Password needs a lowercase letter.');
        if (password && !/[0-9]/.test(password)) errors.push('Password needs a number.');
        if (password && !/[!@#$%^&*(),.?\":{}|<>_\\-]/.test(password)) errors.push('Password needs a special character.');
        if (password !== confirm) errors.push('Passwords do not match.');
        if (!agree) errors.push('You must agree to the terms.');
        
        if (errors.length > 0) {
            if (errorContainer && errorMessage) {
                errorContainer.classList.remove('hidden');
                errorMessage.innerHTML = errors.join('<br>');
            }
            btn.disabled = false;
            if (btnText) btnText.textContent = 'Create Account';
            if (spinner) spinner.classList.add('hidden');
            return;
        }
        
        this.submit();
    });
}

// ================================================
// Forgot Password Form
// ================================================
const forgotForm = document.getElementById('forgotForm');
if (forgotForm) {
    forgotForm.addEventListener('submit', function(e) {
        const btn = document.getElementById('forgotBtn');
        const btnText = document.getElementById('forgotBtnText');
        const spinner = document.getElementById('forgotSpinner');
        
        btn.disabled = true;
        if (btnText) btnText.textContent = 'Sending...';
        if (spinner) spinner.classList.remove('hidden');
        
        // Server will handle validation
        // Submit naturally
    });
}

// ================================================
// Reset Password Form
// ================================================
const resetForm = document.getElementById('resetForm');
if (resetForm) {
    resetForm.addEventListener('submit', function(e) {
        e.preventDefault();
        
        const btn = document.getElementById('resetBtn');
        const btnText = document.getElementById('resetBtnText');
        const spinner = document.getElementById('resetSpinner');
        
        btn.disabled = true;
        if (btnText) btnText.textContent = 'Resetting...';
        if (spinner) spinner.classList.remove('hidden');
        
        // Client validation
        const password = document.getElementById('password')?.value;
        const confirm = document.getElementById('confirm_password')?.value;
        
        const errors = [];
        if (!password || password.length < 8) errors.push('Password must be at least 8 characters.');
        if (password && !/[A-Z]/.test(password)) errors.push('Password needs uppercase.');
        if (password && !/[a-z]/.test(password)) errors.push('Password needs lowercase.');
        if (password && !/[0-9]/.test(password)) errors.push('Password needs a number.');
        if (password && !/[!@#$%^&*(),.?\":{}|<>_\\-]/.test(password)) errors.push('Password needs a special char.');
        if (password !== confirm) errors.push('Passwords do not match.');
        
        if (errors.length > 0) {
            const errorContainer = document.getElementById('errorContainer');
            const errorMessage = document.getElementById('errorMessage');
            if (errorContainer && errorMessage) {
                errorContainer.classList.remove('hidden');
                errorMessage.innerHTML = errors.join('<br>');
            }
            btn.disabled = false;
            if (btnText) btnText.textContent = 'Reset Password';
            if (spinner) spinner.classList.add('hidden');
            return;
        }
        
        this.submit();
    });
}

// ================================================
// Logout confirmation
// ================================================
document.querySelectorAll('.logout-link').forEach(link => {
    link.addEventListener('click', function(e) {
        if (!confirm('Are you sure you want to logout?')) {
            e.preventDefault();
        }
    });
});

// ================================================
// Profile image upload preview
// ================================================
const avatarUpload = document.getElementById('avatarUpload');
const avatarPreview = document.getElementById('avatarPreview');
if (avatarUpload && avatarPreview) {
    avatarUpload.addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(e) {
                avatarPreview.src = e.target.result;
                avatarPreview.style.display = 'block';
            };
            reader.readAsDataURL(file);
        }
    });
}

// ================================================
// Remember checkbox animation
// ================================================
document.querySelectorAll('input[type=\"checkbox\"]').forEach(cb => {
    cb.addEventListener('change', function() {
        const label = this.closest('label');
        if (label) {
            label.classList.toggle('opacity-80', !this.checked);
        }
    });
});

// ================================================
// Input focus effects
// ================================================
document.querySelectorAll('input, textarea').forEach(input => {
    input.addEventListener('focus', function() {
        this.closest('.input-wrapper')?.classList.add('ring-2', 'ring-primary-500/20');
    });
    input.addEventListener('blur', function() {
        this.closest('.input-wrapper')?.classList.remove('ring-2', 'ring-primary-500/20');
    });
});\""