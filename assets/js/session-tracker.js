class SessionTracker {
    constructor() {
        this.userId = this.getUserId();
        this.sessionId = this.getSessionId();
        this.isLoggedIn = false;
        this.activityInterval = null;
        
        if (this.userId) {
            this.init();
        }
    }

    getUserId() {
        // Try to get user ID from meta tag
        const metaTag = document.querySelector('meta[name="user-id"]');
        if (metaTag) {
            return metaTag.getAttribute('content');
        }
        
        // Try to get from window variable
        if (typeof window.userId !== 'undefined') {
            return window.userId;
        }
        
        return null;
    }

    getSessionId() {
        // Generate a unique session ID
        return 'session_' + Date.now() + '_' + Math.random().toString(36).substr(2, 9);
    }

    async init() {
        if (!this.userId) {
            console.warn('SessionTracker: No user ID found, tracking disabled');
            return;
        }

        console.log('SessionTracker: Initialized for user', this.userId);
        
        // Always track activity for logged-in users (not on login page)
        if (!this.isLoginPage()) {
            // First, try to update existing session or create new one
            await this.trackActivity();
        }

        // Set up activity tracking
        this.startActivityTracking();
        
        // Track when user leaves
        window.addEventListener('beforeunload', () => {
            this.trackLogout();
        });
    }

    isLoginPage() {
        return window.location.pathname.includes('index.php') || 
               window.location.pathname.includes('login');
    }

    async trackLogin() {
        try {
            const response = await fetch('../../page/admin/api/session_tracker.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    action: 'login',
                    user_id: this.userId
                })
            });

            const data = await response.json();
            if (data.success) {
                this.isLoggedIn = true;
                console.log('SessionTracker: Login tracked successfully');
            }
        } catch (error) {
            console.error('SessionTracker: Login tracking failed', error);
        }
    }

    async trackLogout() {
        if (!this.isLoggedIn) return;

        try {
            // Use sendBeacon for reliable logout tracking
            const data = JSON.stringify({
                action: 'logout',
                user_id: this.userId
            });

            if (navigator.sendBeacon) {
                navigator.sendBeacon('../../page/admin/api/session_tracker.php', data);
            } else {
                // Fallback for older browsers
                await fetch('../../page/admin/api/session_tracker.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: data,
                    keepalive: true
                });
            }

            console.log('SessionTracker: Logout tracked');
        } catch (error) {
            console.error('SessionTracker: Logout tracking failed', error);
        }
    }

    async trackActivity() {
        try {
            const response = await fetch('../../page/admin/api/session_tracker.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    action: 'activity',
                    user_id: this.userId
                })
            });

            const data = await response.json();
            if (data.success) {
                this.isLoggedIn = true;
                console.log('SessionTracker: Activity tracked successfully');
            } else {
                // If activity tracking fails, try to create a new session
                console.log('SessionTracker: Activity tracking failed, trying to create new session');
                await this.trackLogin();
            }
        } catch (error) {
            console.error('SessionTracker: Activity tracking failed', error);
            // Try to create a new session as fallback
            await this.trackLogin();
        }
    }

    startActivityTracking() {
        // Track activity every 2 minutes
        this.activityInterval = setInterval(() => {
            this.trackActivity();
        }, 120000); // 2 minutes

        // Also track on user interactions
        ['click', 'keypress', 'scroll', 'mousemove'].forEach(event => {
            let timeout;
            document.addEventListener(event, () => {
                clearTimeout(timeout);
                timeout = setTimeout(() => {
                    this.trackActivity();
                }, 30000); // Track after 30 seconds of inactivity
            });
        });
    }

    destroy() {
        if (this.activityInterval) {
            clearInterval(this.activityInterval);
        }
        this.trackLogout();
    }
}

// Initialize session tracker when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    window.sessionTracker = new SessionTracker();
});

// Also initialize immediately if DOM is already loaded
if (document.readyState === 'loading') {
    // DOM is still loading, wait for DOMContentLoaded
} else {
    // DOM is already loaded
    window.sessionTracker = new SessionTracker();
}
