// Toast Notification System
class Toast {
    constructor() {
        this.toasts = [];
        this.duration = 4000; // 4 seconds default
        this.initContainer();
    }

    initContainer() {
        // Create container if it doesn't exist
        if (!document.getElementById('toast-container')) {
            const container = document.createElement('div');
            container.id = 'toast-container';
            container.className = 'toast-container';
            document.body.appendChild(container);
        }
    }

    show(message, type = 'info', duration = 4000) {
        const container = document.getElementById('toast-container');
        const toast = document.createElement('div');
        const toastId = 'toast-' + Date.now();
        
        toast.id = toastId;
        toast.className = `toast toast-${type} toast-enter`;
        
        // Determine icon based on type
        let icon = 'fa-info-circle';
        let bgColor = 'from-blue-500 to-blue-600';
        let textColor = 'text-white';
        
        if (type === 'success') {
            icon = 'fa-check-circle';
            bgColor = 'from-emerald-500 to-green-600';
        } else if (type === 'error') {
            icon = 'fa-times-circle';
            bgColor = 'from-red-500 to-rose-600';
        } else if (type === 'warning') {
            icon = 'fa-exclamation-circle';
            bgColor = 'from-amber-500 to-orange-600';
        }
        
        toast.innerHTML = `
            <div class="toast-content bg-gradient-to-r ${bgColor} ${textColor} px-6 py-4 rounded-xl shadow-lg backdrop-blur-sm border border-white/20">
                <div class="flex items-start gap-4">
                    <div class="w-6 h-6 flex-shrink-0 mt-0.5">
                        <i class="fas ${icon}"></i>
                    </div>
                    <div class="flex-1">
                        <p class="font-semibold text-sm leading-snug">${message}</p>
                    </div>
                    <button class="toast-close ml-4 flex-shrink-0 hover:opacity-80 transition" onclick="toast.removeToast('${toastId}')">
                        <i class="fas fa-times text-lg"></i>
                    </button>
                </div>
                <div class="toast-progress mt-3 h-1 bg-white/30 rounded-full overflow-hidden">
                    <div class="toast-progress-bar h-full bg-white rounded-full" style="animation: progress ${duration}ms linear forwards;"></div>
                </div>
            </div>
        `;
        
        container.appendChild(toast);
        
        // Trigger animation
        setTimeout(() => {
            toast.classList.add('toast-show');
            toast.classList.remove('toast-enter');
        }, 10);
        
        // Auto remove
        setTimeout(() => {
            this.removeToast(toastId);
        }, duration);
        
        this.toasts.push(toastId);
        return toastId;
    }

    success(message, duration = 4000) {
        return this.show(message, 'success', duration);
    }

    error(message, duration = 5000) {
        return this.show(message, 'error', duration);
    }

    warning(message, duration = 4000) {
        return this.show(message, 'warning', duration);
    }

    info(message, duration = 4000) {
        return this.show(message, 'info', duration);
    }

    removeToast(toastId) {
        const toast = document.getElementById(toastId);
        if (toast) {
            toast.classList.add('toast-exit');
            setTimeout(() => {
                toast.remove();
                this.toasts = this.toasts.filter(id => id !== toastId);
            }, 300);
        }
    }
}

// Create global toast instance
const toast = new Toast();

// Show toast on page load if there's a success/error parameter
document.addEventListener('DOMContentLoaded', function() {
    const urlParams = new URLSearchParams(window.location.search);
    
    if (urlParams.has('success')) {
        const successType = urlParams.get('success');
        if (successType === 'added') {
            toast.success('Your time entry has been recorded successfully! ✓');
        } else if (successType === 'updated') {
            toast.success('Time entry updated successfully! ✓');
        }
        // Remove success param from URL
        window.history.replaceState({}, document.title, window.location.pathname);
    }
    
    if (urlParams.has('error')) {
        const errorType = urlParams.get('error');
        if (errorType === 'empty') {
            toast.error('Please fill in all required fields.');
        } else if (errorType === 'db_error') {
            toast.error('Database error occurred. Please try again.');
        } else if (errorType === 'exception') {
            toast.error('An unexpected error occurred. Please try again.');
        }
        // Remove error param from URL
        window.history.replaceState({}, document.title, window.location.pathname);
    }
});
