
// ============================================
// Dark Mode
// ============================================

/**
 * Initialize dark mode from localStorage
 */
function initDarkMode() {
    if (localStorage.getItem('darkMode') === 'true') {
        document.documentElement.classList.add('dark');
        const icon = document.getElementById('darkModeIcon');
        if (icon) {
            icon.classList.remove('fa-moon');
            icon.classList.add('fa-sun');
        }
    }
}

/**
 * Toggle dark mode
 */
function toggleDarkMode() {
    const html = document.documentElement;
    const icon = document.getElementById('darkModeIcon');
    
    html.classList.toggle('dark');
    
    if (html.classList.contains('dark')) {
        if (icon) {
            icon.classList.remove('fa-moon');
            icon.classList.add('fa-sun');
        }
        localStorage.setItem('darkMode', 'true');
    } else {
        if (icon) {
            icon.classList.remove('fa-sun');
            icon.classList.add('fa-moon');
        }
        localStorage.setItem('darkMode', 'false');
    }
}

// ============================================
// Toast Notifications
// ============================================

/**
 * Show a toast notification
 * @param {string} message - The message to display
 * @param {string} type - 'success', 'error', 'warning', 'info'
 * @param {string} color - Tailwind color name (green, red, yellow, blue)
 */
function showToast(message, type, color) {
    const container = document.getElementById('toast-container');
    if (!container) return;
    
    const icons = {
        success: 'fa-check-circle',
        error: 'fa-circle-exclamation',
        warning: 'fa-triangle-exclamation',
        info: 'fa-circle-info'
    };
    
    const toast = document.createElement('div');
    toast.className = 'toast bg-white dark:bg-dark-800 border border-gray-200 dark:border-gray-600 rounded-xl shadow-lg overflow-hidden';
    toast.innerHTML = `
        <div class="flex items-start gap-3 p-4">
            <div class="flex-shrink-0 w-8 h-8 bg-${color}-100 dark:bg-${color}-900/30 rounded-lg flex items-center justify-center text-${color}-600 dark:text-${color}-400">
                <i class="fas ${icons[type] || icons.info}"></i>
            </div>
            <div class="flex-1 min-w-0">
                <p class="text-sm font-medium text-gray-900 dark:text-white">${message}</p>
            </div>
            <button onclick="this.closest('.toast').remove()" class="flex-shrink-0 text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 transition-colors">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="h-0.5 bg-${color}-500 toast-progress"></div>
    `;
    
    container.appendChild(toast);
    
    // Start progress bar animation
    const progress = toast.querySelector('.toast-progress');
    if (progress) {
        progress.style.transition = 'width 4.5s linear';
        progress.style.width = '0%';
        // Force reflow
        toast.offsetHeight;
        progress.style.width = '0%';
        requestAnimationFrame(() => {
            progress.style.width = '100%';
        });
    }
    
    // Auto remove after animation
    setTimeout(() => {
        if (toast.parentNode) {
            toast.remove();
        }
    }, 5000);
}

// ============================================
// Form Helpers
// ============================================

/**
 * Toggle password visibility
 * @param {string} fieldId - The ID of the password field
 * @param {HTMLElement} btn - The toggle button element
 */
function togglePassword(fieldId, btn) {
    const field = document.getElementById(fieldId);
    const icon = btn.querySelector('i');
    
    if (!field) return;
    
    if (field.type === 'password') {
        field.type = 'text';
        if (icon) {
            icon.classList.remove('fa-eye');
            icon.classList.add('fa-eye-slash');
        }
    } else {
        field.type = 'password';
        if (icon) {
            icon.classList.remove('fa-eye-slash');
            icon.classList.add('fa-eye');
        }
    }
}

/**
 * Validate password strength
 * @param {string} password
 * @returns {{score: number, label: string, color: string}}
 */
function checkPasswordStrength(password) {
    let score = 0;
    
    if (password.length >= 8) score++;
    if (/[A-Z]/.test(password)) score++;
    if (/[a-z]/.test(password)) score++;
    if (/[0-9]/.test(password)) score++;
    if (/[!@#$%^&*(),.?\":{}|<>_\-]/.test(password)) score++;
    
    // Map to 4-level strength
    const strength = Math.min(Math.floor(score * 0.8), 4);
    
    const labels = ['None', 'Weak', 'Fair', 'Good', 'Strong'];
    const colors = ['', 'red', 'orange', 'yellow', 'green'];
    
    return { score: strength, label: labels[strength], color: colors[strength] };
}

/**
 * Update password strength meter UI
 * @param {string} password
 */
function updatePasswordStrength(password) {
    const bars = [
        document.getElementById('strengthBar1'),
        document.getElementById('strengthBar2'),
        document.getElementById('strengthBar3'),
        document.getElementById('strengthBar4')
    ];
    const label = document.getElementById('strengthLabel');
    
    if (!bars[0] || !label) return;
    
    // Reset bars
    bars.forEach(b => {
        if (b) b.className = 'h-1.5 flex-1 rounded-full bg-gray-200 dark:bg-gray-600 transition-all duration-300';
    });
    
    if (!password) {
        label.textContent = 'None';
        label.className = 'text-gray-400';
        return;
    }
    
    const result = checkPasswordStrength(password);
    
    for (let i = 0; i < result.score; i++) {
        if (bars[i]) {
            bars[i].className = \`h-1.5 flex-1 rounded-full bg-\${result.color}-500 transition-all duration-300\`;
        }
    }
    
    label.textContent = result.label;
    label.className = \`text-\${result.color === 'yellow' ? 'amber' : result.color}-600\`;
}


function showFormError(message) {
    const container = document.getElementById('errorContainer');
    const el = document.getElementById('errorMessage');
    if (container && el) {
        el.innerHTML = message;
        container.classList.remove('hidden');
    }
}

/**
 * Hide form validation error
 */
function hideFormError() {
    const container = document.getElementById('errorContainer');
    if (container) {
        container.classList.add('hidden');
    }
}

// ============================================
// Sidebar
// ============================================

/**
 * Toggle sidebar visibility (mobile)
 */
function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    const backdrop = document.getElementById('sidebarBackdrop');
    
    if (sidebar) {
        sidebar.classList.toggle('-translate-x-full');
    }
    if (backdrop) {
        backdrop.classList.toggle('hidden');
    }
}

// ============================================
// Animations with Intersection Observer
// ============================================

/**
 * Animate elements when they enter the viewport
 */
document.addEventListener('DOMContentLoaded', function() {
    // Init dark mode
    initDarkMode();
    
    // Animate cards on page load
    const cards = document.querySelectorAll('.stat-card, .glass-card');
    cards.forEach((card, index) => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(20px)';
        setTimeout(() => {
            card.style.transition = 'all 0.4s ease-out';
            card.style.opacity = '1';
            card.style.transform = 'translateY(0)';
        }, 100 * (index + 1));
    });
    
    // Close dropdowns on outside click
    document.addEventListener('click', function(e) {
        document.querySelectorAll('.dropdown-menu:not(.hidden)').forEach(menu => {
            if (!menu.parentElement.contains(e.target)) {
                menu.classList.add('hidden');
            }
        });
    });
});

// ============================================
// Utility: Scroll to top
// ============================================
function scrollToTop() {
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

// ============================================
// Utility: Copy to clipboard
// ============================================
function copyToClipboard(text) {
    if (navigator.clipboard) {
        navigator.clipboard.writeText(text).then(() => {
            showToast('Copied to clipboard!', 'success', 'green');
        }).catch(() => {
            // Fallback
            const textarea = document.createElement('textarea');
            textarea.value = text;
            document.body.appendChild(textarea);
            textarea.select();
            document.execCommand('copy');
            document.body.removeChild(textarea);
            showToast('Copied!', 'success', 'green');
        });
    } else {
        // Fallback for older browsers
        const textarea = document.createElement('textarea');
        textarea.value = text;
        document.body.appendChild(textarea);
        textarea.select();
        document.execCommand('copy');
        document.body.removeChild(textarea);
        showToast('Copied!', 'success', 'green');
    }
}