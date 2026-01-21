/**
 * Session Monitor
 * Monitors BOTH inactivity timeout and absolute session timeout
 * Shows warnings and notifications with countdown for each type
 */

class SessionMonitor {
    constructor() {
        this.checkInterval = 10000; // Check every 10 seconds (more responsive)
        this.activityThrottle = 30000; // Update activity every 30s max
        this.lastActivityUpdate = 0;
        this.warningShown = false;
        this.checking = false;
        this.countdownInterval = null;

        // Track both timeout types
        this.inactivityTimeRemaining = 0;
        this.absoluteTimeRemaining = 0;
        this.currentWarningType = null; // 'inactivity' or 'absolute'

        // Determine API base path based on current location
        this.apiBasePath = this.getApiBasePath();

        this.init();
    }

    getApiBasePath() {
        const path = window.location.pathname;
        // Check if we're in user panel or admin panel
        if (path.includes('/user/')) {
            return '../backend_api/';
        } else if (path.includes('/admin/')) {
            return '../backend_api/';
        }
        // Default fallback
        return '../backend_api/';
    }

    getLogoutPath() {
        const path = window.location.pathname;
        if (path.includes('/user/')) {
            return '../admin/logout.php';
        }
        return 'logout.php';
    }

    getLoginPath() {
        const path = window.location.pathname;
        if (path.includes('/user/')) {
            return '../admin/index.php';
        }
        return 'index.php';
    }

    init() {
        console.log('[SessionMonitor] Initialized with dual timeout support');
        console.log('[SessionMonitor] API Base Path:', this.apiBasePath);

        // Start monitoring
        this.startMonitoring();

        // Track user activity
        this.trackActivity();

        // Initial check
        this.checkSession();
    }

    startMonitoring() {
        setInterval(() => {
            if (!this.checking) {
                this.checkSession();
            }
        }, this.checkInterval);
    }

    async checkSession() {
        this.checking = true;

        try {
            const response = await fetch(this.apiBasePath + 'session_check.php');
            const data = await response.json();

            if (!data.authenticated) {
                this.forceLogout(data.expiredType || 'unknown');
                return;
            }

            // Update both time remainings
            this.inactivityTimeRemaining = data.timeRemaining;
            this.absoluteTimeRemaining = data.absoluteTimeRemaining;

            console.log(`[SessionMonitor] Inactivity: ${Math.floor(this.inactivityTimeRemaining / 60)}m, Absolute: ${Math.floor(this.absoluteTimeRemaining / 60)}m`);

            // CRITICAL: Force logout if either timeout expired
            if (this.inactivityTimeRemaining <= 0) {
                console.log('[SessionMonitor] Inactivity timeout expired - logging out');
                this.forceLogout('inactivity');
                return;
            }

            if (this.absoluteTimeRemaining <= 0) {
                console.log('[SessionMonitor] Absolute timeout expired - logging out');
                this.forceLogout('absolute');
                return;
            }

            // Determine which timeout is more urgent
            const minTimeRemaining = Math.min(this.inactivityTimeRemaining, this.absoluteTimeRemaining);
            const urgentType = this.inactivityTimeRemaining <= this.absoluteTimeRemaining ? 'inactivity' : 'absolute';

            // Show warning if < 5 minutes remaining for either
            if (minTimeRemaining < data.warningThreshold && !this.warningShown) {
                this.showWarning(minTimeRemaining, urgentType);
                this.startCountdown(urgentType);
            }

            // Reset warning if session extended past threshold
            if (minTimeRemaining >= data.warningThreshold && this.warningShown) {
                this.warningShown = false;
                this.currentWarningType = null;
                this.stopCountdown();
                const modal = document.getElementById('sessionWarning');
                if (modal) modal.remove();
            }

        } catch (error) {
            console.error('[SessionMonitor] Check failed:', error);
        } finally {
            this.checking = false;
        }
    }

    startCountdown(timeoutType) {
        this.stopCountdown();
        this.currentWarningType = timeoutType;

        this.countdownInterval = setInterval(() => {
            // Decrement the appropriate counter
            if (this.currentWarningType === 'inactivity') {
                this.inactivityTimeRemaining -= 1;
            }
            // Always decrement absolute (it ticks regardless of activity)
            this.absoluteTimeRemaining -= 1;

            // Update display with the smaller value
            const displayTime = Math.min(this.inactivityTimeRemaining, this.absoluteTimeRemaining);
            this.updateCountdownDisplay(displayTime);

            // Force logout when either reaches 0
            if (this.inactivityTimeRemaining <= 0) {
                this.forceLogout('inactivity');
            } else if (this.absoluteTimeRemaining <= 0) {
                this.forceLogout('absolute');
            }
        }, 1000);
    }

    stopCountdown() {
        if (this.countdownInterval) {
            clearInterval(this.countdownInterval);
            this.countdownInterval = null;
        }
    }

    updateCountdownDisplay(timeRemaining) {
        const countdownEl = document.getElementById('sessionCountdown');
        if (countdownEl) {
            const minutes = Math.floor(Math.max(0, timeRemaining) / 60);
            const seconds = Math.max(0, timeRemaining) % 60;
            countdownEl.textContent = `${minutes}:${seconds.toString().padStart(2, '0')}`;

            // Change color when less than 1 minute
            if (timeRemaining < 60) {
                countdownEl.style.color = '#dc2626';
                countdownEl.style.fontWeight = 'bold';
            }
        }
    }

    showWarning(timeRemaining, timeoutType) {
        this.warningShown = true;
        this.currentWarningType = timeoutType;

        const minutes = Math.floor(timeRemaining / 60);
        const seconds = timeRemaining % 60;

        // Different messages based on timeout type
        const isInactivity = timeoutType === 'inactivity';
        const titleText = isInactivity
            ? 'Session sắp hết hạn do không hoạt động'
            : 'Session sắp hết hạn theo giới hạn thời gian';
        const hintText = isInactivity
            ? 'Nhấn "Tiếp tục làm việc" để gia hạn session.'
            : 'Session đã đạt giới hạn thời gian tối đa. Bạn cần đăng nhập lại sau khi hết hạn.';
        const canExtend = isInactivity;

        // Remove existing modal if any
        const existing = document.getElementById('sessionWarning');
        if (existing) existing.remove();

        const modal = `
            <div class="session-warning-modal" id="sessionWarning">
                <div class="modal-overlay"></div>
                <div class="modal-content">
                    <div class="modal-icon warning">⚠️</div>
                    <h3>${titleText}</h3>
                    <p>Session sẽ hết hạn sau <strong id="sessionCountdown">${minutes}:${seconds.toString().padStart(2, '0')}</strong></p>
                    <p class="modal-hint">${hintText}</p>
                    <div class="modal-actions">
                        ${canExtend ? `
                        <button onclick="sessionMonitor.extendSession()" class="btn-primary">
                            <span class="material-icons-outlined">refresh</span>
                            Tiếp tục làm việc
                        </button>
                        ` : ''}
                        <button onclick="sessionMonitor.logout()" class="btn-secondary">
                            <span class="material-icons-outlined">logout</span>
                            Đăng xuất
                        </button>
                    </div>
                </div>
            </div>
        `;

        document.body.insertAdjacentHTML('beforeend', modal);
        console.log(`[SessionMonitor] Warning shown (${timeoutType}): ${minutes}:${seconds} remaining`);
    }

    forceLogout(reason = 'unknown') {
        this.stopCountdown();

        // Remove any existing modals
        const warningModal = document.getElementById('sessionWarning');
        if (warningModal) warningModal.remove();

        const reasonText = reason === 'inactivity'
            ? 'Bạn đã bị đăng xuất do không hoạt động.'
            : reason === 'absolute'
                ? 'Bạn đã bị đăng xuất do vượt quá thời gian phiên làm việc.'
                : 'Session của bạn đã hết hạn.';

        const loginPath = this.getLoginPath();
        const logoutPath = this.getLogoutPath();

        const modal = `
            <div class="session-warning-modal" id="sessionExpired">
                <div class="modal-overlay"></div>
                <div class="modal-content">
                    <div class="modal-icon error">🔒</div>
                    <h3>Session đã hết hạn</h3>
                    <p>${reasonText}</p>
                    <p class="modal-hint">Đang chuyển hướng đến trang đăng nhập...</p>
                    <div class="modal-actions">
                        <button onclick="window.location.href='${loginPath}'" class="btn-primary">
                            <span class="material-icons-outlined">login</span>
                            Đăng nhập lại
                        </button>
                    </div>
                </div>
            </div>
        `;

        document.body.innerHTML = modal;
        console.log(`[SessionMonitor] Session expired (${reason}) - forcing logout`);

        // Auto redirect after 3 seconds
        setTimeout(() => {
            window.location.href = logoutPath;
        }, 3000);
    }

    showLogoutNotification() {
        this.forceLogout();
    }

    async extendSession() {
        // Only extends inactivity timeout, NOT absolute timeout
        await this.updateActivity();

        this.stopCountdown();
        const modal = document.getElementById('sessionWarning');
        if (modal) modal.remove();

        this.warningShown = false;
        this.currentWarningType = null;
        console.log('[SessionMonitor] Inactivity session extended (absolute timeout unchanged)');

        // Show success message
        this.showToast('Session đã được gia hạn (inactivity reset)', 'success');

        // Re-check session to get new times
        this.checkSession();
    }

    logout() {
        this.stopCountdown();
        window.location.href = this.getLogoutPath();
    }

    trackActivity() {
        const events = ['mousemove', 'keydown', 'click', 'scroll'];

        events.forEach(event => {
            document.addEventListener(event, () => this.onActivity(), {
                passive: true,
                capture: false
            });
        });

        console.log('[SessionMonitor] Activity tracking enabled');
    }

    onActivity() {
        const now = Date.now();

        if (now - this.lastActivityUpdate > this.activityThrottle) {
            this.updateActivity();
            this.lastActivityUpdate = now;
        }
    }

    async updateActivity() {
        try {
            const response = await fetch(this.apiBasePath + 'session_activity.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                }
            });

            if (response.ok) {
                console.log('[SessionMonitor] Activity updated (inactivity timer reset)');
            }
        } catch (error) {
            console.error('[SessionMonitor] Activity update failed:', error);
        }
    }

    showToast(message, type = 'info') {
        const toast = document.createElement('div');
        toast.className = `session-toast ${type}`;
        toast.innerHTML = `
            <span class="material-icons-outlined">${type === 'success' ? 'check_circle' : 'info'}</span>
            <span>${message}</span>
        `;

        document.body.appendChild(toast);

        setTimeout(() => toast.classList.add('show'), 10);
        setTimeout(() => {
            toast.classList.remove('show');
            setTimeout(() => toast.remove(), 300);
        }, 3000);
    }
}

// Initialize session monitor when DOM is ready
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
        window.sessionMonitor = new SessionMonitor();
    });
} else {
    window.sessionMonitor = new SessionMonitor();
}
