/**
 * Token Management Utilities
 * Handles JWT token expiration, auto-logout, and session management
 */

class TokenManager {
    static instance = null;
    static isHandlingExpiry = false;
    static timers = {
        warningTimer: null,
        logoutTimer: null
    };
    static listenersRegistered = false;

    static getInstance() {
        if (!TokenManager.instance) {
            TokenManager.instance = new TokenManager();
        }
        return TokenManager.instance;
    }

    /**
     * Setup auto-logout timer based on token expiration
     * @param {string} expiresAt - ISO timestamp of token expiration
     */
    static setExpirationTimer(expiresAt) {
        if (!expiresAt) return;

        // Clear existing timers
        TokenManager.clearTimers();

        const expiryTime = new Date(expiresAt).getTime();
        const currentTime = new Date().getTime();
        const timeUntilExpiry = expiryTime - currentTime;

        if (timeUntilExpiry <= 0) {
            // Token already expired
            TokenManager.handleTokenExpired();
            return;
        }

        // Set warning timer (5 minutes before expiry)
        const warningTime = Math.max(0, timeUntilExpiry - 300000); // 5 minutes before

        if (warningTime > 0) {
            TokenManager.timers.warningTimer = setTimeout(() => {
                TokenManager.showExpirationWarning();
            }, warningTime);
        }

        // Set auto-logout timer
        TokenManager.timers.logoutTimer = setTimeout(() => {
            TokenManager.handleTokenExpired();
        }, timeUntilExpiry);

        console.log(`Token expiration timer set. Will expire at: ${new Date(expiresAt).toLocaleString()}`);
    }

    /**
     * Show expiration warning to user
     */
    static showExpirationWarning() {
        // Check if user wants to extend session
        if (confirm('Your session will expire in 5 minutes. Do you want to extend your session?')) {
            TokenManager.refreshToken();
        }
    }

    /**
     * Handle token expiration - logout user
     */
    static handleTokenExpired() {
        // Guard: prevent multiple simultaneous calls
        if (TokenManager.isHandlingExpiry) return;
        TokenManager.isHandlingExpiry = true;

        console.log('Token expired - logging out user');

        // Check if we're on OTP verification page - don't show alert
        const currentPath = window.location.pathname;
        const isOtpPage = currentPath.includes('verification-otp') || currentPath.includes('login');

        // Clear all timers
        TokenManager.clearTimers();

        // Clear all authentication-related items
        localStorage.removeItem('token');
        localStorage.removeItem('token_expires_at');
        localStorage.removeItem('token_expires_in');
        localStorage.removeItem('type');
        localStorage.removeItem('user');
        localStorage.removeItem('Project');
        localStorage.removeItem('Vendor');
        localStorage.removeItem('token_expired'); // Legacy
        localStorage.removeItem('token_issued_time'); // Legacy
        localStorage.removeItem('oreq');

        // Don't clear uname and otp_expires_at if we're on OTP page
        if (!isOtpPage) {
            localStorage.removeItem('uname');
            localStorage.removeItem('otp_expires_at');

            // Show expiration message only if not on OTP page
            alert('Your session has expired. Please login again.');
        }

        // Redirect to login only if not already on login/OTP page
        if (!isOtpPage) {
            window.location.href = '/login';
        }
    }

    /**
     * Stop all token management (useful for OTP flow)
     */
    static stopTokenManagement() {
        console.log('Stopping token management');
        TokenManager.clearTimers();

        // Remove event listeners temporarily if they exist
        try {
            window.removeEventListener('storage', TokenManager.storageHandler);
            document.removeEventListener('visibilitychange', TokenManager.visibilityHandler);
        } catch (e) {
            // Event listeners might not be attached yet, ignore error
        }
    }

    /**
     * Storage event handler
     */
    static storageHandler = (e) => {
        if (e.key === 'token_expires_at' && e.newValue) {
            const tokenExists = localStorage.getItem('token');
            if (tokenExists) {
                TokenManager.setExpirationTimer(e.newValue);
            }
        } else if (e.key === 'token' && !e.newValue) {
            // Token removed in another tab
            TokenManager.clearTimers();
        }
    }

    /**
     * Visibility change handler
     */
    static visibilityHandler = () => {
        if (!document.hidden) {
            const tokenExists = localStorage.getItem('token');
            if (tokenExists && TokenManager.isTokenExpired()) {
                TokenManager.handleTokenExpired();
            }
        }
    }

    /**
     * Clear all active timers
     */
    static clearTimers() {
        console.log('Clearing TokenManager timers');
        if (TokenManager.timers.warningTimer) {
            clearTimeout(TokenManager.timers.warningTimer);
            TokenManager.timers.warningTimer = null;
        }
        if (TokenManager.timers.logoutTimer) {
            clearTimeout(TokenManager.timers.logoutTimer);
            TokenManager.timers.logoutTimer = null;
        }
    }

    /**
     * Check if token is expired
     * @returns {boolean}
     */
    static isTokenExpired() {
        const token = localStorage.getItem('token');
        const expiresAt = localStorage.getItem('token_expires_at');

        // If no token exists, don't treat as expired (might be in OTP flow)
        if (!token || !expiresAt) return false;

        const expiryTime = new Date(expiresAt).getTime();
        const currentTime = new Date().getTime();

        return currentTime >= expiryTime;
    }

    /**
     * Get remaining time until token expires (in milliseconds)
     * @returns {number}
     */
    static getTimeUntilExpiry() {
        const expiresAt = localStorage.getItem('token_expires_at');
        if (!expiresAt) return 0;

        const expiryTime = new Date(expiresAt).getTime();
        const currentTime = new Date().getTime();

        return Math.max(0, expiryTime - currentTime);
    }

    /**
     * Refresh token (placeholder - implement according to your API)
     * @returns {string|null} New token or null if failed
     */
    static async refreshToken() {
        try {
            const token = localStorage.getItem('token');
            if (!token) {
                TokenManager.handleTokenExpired();
                return null;
            }

            // Make API call to refresh token
            const response = await fetch('/api/refresh', {
                method: 'POST',
                headers: {
                    'Authorization': `Bearer ${token}`,
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                }
            });

            if (response.ok) {
                const data = await response.json();

                // Update stored token info
                const newToken = data.result.access_token;
                localStorage.setItem('token', newToken);
                if (data.result.expires_at) {
                    localStorage.setItem('token_expires_at', data.result.expires_at);
                }
                if (data.result.expires_in) {
                    localStorage.setItem('token_expires_in', data.result.expires_in);
                }

                // Reset timers with new expiration
                TokenManager.setExpirationTimer(data.result.expires_at);

                console.log('Token refreshed successfully');
                return newToken;
            } else {
                throw new Error('Token refresh failed');
            }
        } catch (error) {
            console.error('Token refresh error:', error);
            TokenManager.handleTokenExpired();
            return null;
        }
    }

    /**
     * Initialize token manager on app startup
     */
    static init() {
        const token = localStorage.getItem('token');
        const expiresAt = localStorage.getItem('token_expires_at');

        // Only initialize if we have both token and expiration
        if (token && expiresAt) {
            if (TokenManager.isTokenExpired()) {
                TokenManager.handleTokenExpired();
            } else {
                TokenManager.setExpirationTimer(expiresAt);
            }
        }

        // Register event listeners only once to prevent duplicate handlers
        if (!TokenManager.listenersRegistered) {
            // Listen for storage changes (multi-tab support)
            window.addEventListener('storage', TokenManager.storageHandler);

            // Check token expiration on page focus
            document.addEventListener('visibilitychange', TokenManager.visibilityHandler);

            TokenManager.listenersRegistered = true;
        }
    }

    /**
     * Manual logout - clear everything
     */
    static logout() {
        TokenManager.clearTimers();

        // Clear all authentication-related items
        localStorage.removeItem('token');
        localStorage.removeItem('token_expires_at');
        localStorage.removeItem('token_expires_in');
        localStorage.removeItem('type');
        localStorage.removeItem('user');
        localStorage.removeItem('Project');
        localStorage.removeItem('Vendor');
        localStorage.removeItem('token_expired'); // Legacy
        localStorage.removeItem('token_issued_time'); // Legacy
        localStorage.removeItem('oreq');
        localStorage.removeItem('uname');
        localStorage.removeItem('otp_expires_at');

        window.location.href = '/login';
    }
}

export default TokenManager;
