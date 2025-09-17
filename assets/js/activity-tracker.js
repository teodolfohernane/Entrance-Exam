// Activity tracking for student monitoring
class ActivityTracker {
    constructor() {
        this.userId = this.getUserId();
        this.currentPage = window.location.pathname;
        this.startTime = Date.now();
        this.lastActivity = Date.now();
        this.activityQueue = [];
        this.isOnline = navigator.onLine;
        
        this.init();
    }

    getUserId() {
        // Try to get user ID from various sources
        if (typeof window.userId !== 'undefined') {
            return window.userId;
        }
        
        // Check for user ID in meta tag
        const userIdMeta = document.querySelector('meta[name="user-id"]');
        if (userIdMeta) {
            return userIdMeta.getAttribute('content');
        }
        
        return null;
    }

    getPageName() {
        const path = this.currentPage;
        if (path.includes('dashboard.php')) return 'Dashboard';
        if (path.includes('exam.php')) return 'Exam List';
        if (path.includes('take_exam.php')) return 'Take Exam';
        if (path.includes('results.php')) return 'Results';
        if (path.includes('recommendation.php')) return 'Recommendation';
        if (path.includes('settings.php')) return 'Settings';
        return 'Student Portal';
    }

    init() {
        if (!this.userId) {
            console.warn('ActivityTracker: No user ID found, tracking disabled');
            return;
        }

        console.log('ActivityTracker: Initialized for user', this.userId);
        this.trackActivity('page_view', `Visited ${this.getPageName()}`);
        
        // Track only meaningful user activities
        this.trackNavigation();
        this.trackExamActivity();
        this.trackFormActivity();
        
        // Send queued activities periodically
        setInterval(() => this.flushActivityQueue(), 10000);
        
        // Track when user leaves
        window.addEventListener('beforeunload', () => {
            this.trackActivity('page_leave', `Left ${this.getPageName()}`);
            this.flushActivityQueue(true);
        });
    }

    trackActivity(type, description, additionalData = {}) {
        // Get current time in Manila timezone
        const now = new Date();
        const manilaTime = new Date(now.toLocaleString("en-US", {timeZone: "Asia/Manila"}));
        
        const activity = {
            user_id: this.userId,
            activity_type: type,
            activity_description: description,
            page_url: this.currentPage,
            ip_address: '', // Will be filled by server
            user_agent: navigator.userAgent,
            timestamp: manilaTime.toISOString(),
            ...additionalData
        };

        this.activityQueue.push(activity);
        this.lastActivity = Date.now();
        console.log('ActivityTracker: Tracked activity', type, description);
    }

    // Removed unnecessary tracking functions (mouse, keyboard, scroll, page visibility)

    trackFormActivity() {
        // Track only important form submissions
        document.addEventListener('submit', (e) => {
            const formId = e.target.id || e.target.className || 'unknown';
            
            // Only track meaningful form submissions
            if (formId.includes('exam') || formId.includes('login') || formId.includes('settings')) {
                this.trackActivity('form_submit', `Form submitted: ${formId}`, {
                    form_id: e.target.id,
                    form_class: e.target.className
                });
            }
        });
    }

    trackExamActivity() {
        // Track exam-specific activities
        if (this.currentPage.includes('take_exam')) {
            this.trackActivity('exam_start', 'Started taking exam');
            
            // Track tab switching during exam
            this.trackTabSwitching();
            
            // Track exam submission
            const submitBtn = document.querySelector('button[type="submit"], input[type="submit"]');
            if (submitBtn) {
                submitBtn.addEventListener('click', () => {
                    this.trackActivity('exam_submit', 'Submitted exam');
                });
            }
        }

        // Track important exam actions
        if (this.currentPage.includes('exam.php')) {
            // Track "Take Exam" button clicks
            document.addEventListener('click', (e) => {
                if (e.target.textContent && e.target.textContent.includes('Take Exam')) {
                    this.trackActivity('take_exam_click', 'Clicked Take Exam button');
                }
            });
        }

        // Track results page
        if (this.currentPage.includes('results')) {
            this.trackActivity('results_view', 'Viewed exam results');
        }
    }

    trackTabSwitching() {
        let tabSwitchCount = 0;
        let isExamActive = true;
        
        // Track when user switches tabs during exam
        document.addEventListener('visibilitychange', () => {
            if (isExamActive) {
                if (document.hidden) {
                    tabSwitchCount++;
                    this.trackActivity('tab_switch', `Switched to another tab (${tabSwitchCount} times)`, {
                        switch_count: tabSwitchCount,
                        exam_page: this.currentPage
                    });
                } else {
                    this.trackActivity('tab_return', 'Returned to exam tab', {
                        switch_count: tabSwitchCount,
                        exam_page: this.currentPage
                    });
                }
            }
        });

        // Track when exam is submitted to stop monitoring
        document.addEventListener('submit', (e) => {
            if (e.target.tagName === 'FORM') {
                isExamActive = false;
                this.trackActivity('exam_monitoring_stop', 'Stopped monitoring tab switches', {
                    total_switches: tabSwitchCount
                });
            }
        });

        // Track page unload to stop monitoring
        window.addEventListener('beforeunload', () => {
            if (isExamActive) {
                this.trackActivity('exam_monitoring_stop', 'Stopped monitoring tab switches (page unload)', {
                    total_switches: tabSwitchCount
                });
            }
        });
    }

    trackNavigation() {
        // Track important navigation actions
        document.addEventListener('click', (e) => {
            const link = e.target.closest('a');
            if (link && link.href && !link.href.startsWith('http')) {
                const linkText = link.textContent?.trim();
                
                // Only track meaningful navigation
                if (linkText && (
                    linkText.includes('Dashboard') || 
                    linkText.includes('Exam') || 
                    linkText.includes('Results') || 
                    linkText.includes('Recommendation') || 
                    linkText.includes('Settings') ||
                    linkText.includes('View') ||
                    linkText.includes('Take')
                )) {
                    this.trackActivity('navigation', `Navigated to ${linkText}`, {
                        link_text: linkText,
                        link_href: link.href
                    });
                }
            }
        });
    }

    async flushActivityQueue(sync = false) {
        if (this.activityQueue.length === 0) return;

        const activities = [...this.activityQueue];
        this.activityQueue = [];

        // Try multiple API paths
        const apiPaths = [
            '../../page/admin/api/log_activity.php',
            '../admin/api/log_activity.php',
            'page/admin/api/log_activity.php',
            '/entrance-exam-strand-recommendation-system/page/admin/api/log_activity.php'
        ];

        let success = false;
        for (const apiPath of apiPaths) {
            try {
                const response = await fetch(apiPath, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ activities }),
                    ...(sync && { keepalive: true })
                });

                if (response.ok) {
                    const result = await response.json();
                    console.log('ActivityTracker: Successfully logged activities', result);
                    success = true;
                    break;
                } else {
                    console.warn(`ActivityTracker: API returned ${response.status} for ${apiPath}`);
                }
            } catch (error) {
                console.warn(`Failed to log activities via ${apiPath}:`, error);
                continue;
            }
        }

        if (!success) {
            console.warn('Failed to log activities via all API paths');
            // Re-queue activities if all failed
            this.activityQueue.unshift(...activities);
        }
    }

    // Public method to manually track activities
    track(type, description, data = {}) {
        this.trackActivity(type, description, data);
    }
}

// Initialize activity tracker when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    window.activityTracker = new ActivityTracker();
});

// Export for use in other scripts
if (typeof module !== 'undefined' && module.exports) {
    module.exports = ActivityTracker;
}
