import { useEffect, useState } from 'react';

import { Spinner } from '@heroui/react';
import TokenManager from '@/utils/tokenManager';
import axios from '@/utils/axiosInterceptor';
import { usePage, router } from '@inertiajs/react';

export const ProtectedRoute = ({ children }) => {
    const token = localStorage.getItem('token');
    const tokenExpiresAt = localStorage.getItem('token_expires_at');
    const [isLoading, setIsLoading] = useState(true);
    const [isAuthenticated, setIsAuthenticated] = useState(false);
    const encodedType = localStorage.getItem('type');
    const type = encodedType ? atob(encodedType) : null;
    const { url } = usePage();

    const logout = async () => {
        try {
            await axios.post('/api/logout', {}, {
                headers: {
                    Accept: 'application/json',
                    Authorization: `Bearer ${localStorage.getItem('token')}`,
                },
            });
        } catch {
            // ignore
        } finally {
            TokenManager.logout();
        }
    };

    const updateActiveOtp = async () => {
        try {
            await axios.post('/api/update-active', {}, {
                headers: {
                    Accept: 'application/json',
                    Authorization: `Bearer ${localStorage.getItem('token')}`,
                },
            });
        } catch (error) {
            console.error('Error during update active:', error);
        }
    };

    useEffect(() => {
        const checkAuth = async () => {
            setIsLoading(true);

            // No token → login
            if (!token) {
                localStorage.clear();
                window.location.href = '/login';
                return;
            }

            // Token expired locally
            if (TokenManager.isTokenExpired()) {
                TokenManager.handleTokenExpired();
                return;
            }

            try {
                const res = await axios.get('/api/validate-token', {
                    headers: { Authorization: `Bearer ${token}` },
                });

                const { is_active, roles = [], permissions = {}, is_system_admin = false } = res.data;

                // User deactivated → force logout
                if (!is_active) {
                    console.warn('User deactivated, logging out');
                    localStorage.clear();
                    TokenManager.logout();
                    return;
                }

                // Sync roles and permissions to localStorage
                localStorage.setItem('roles', JSON.stringify(roles));
                localStorage.setItem('permissions', JSON.stringify(permissions));
                localStorage.setItem('is_system_admin', is_system_admin ? 'true' : 'false');
                // Remove legacy isActiveAccess
                localStorage.removeItem('isActiveAccess');

                setIsAuthenticated(true);
                setIsLoading(false);

                // Debug token expiry
                const remainingTime = TokenManager.getTimeUntilExpiry();
                if (remainingTime > 0) {
                    const h = Math.floor(remainingTime / (1000 * 60 * 60));
                    const m = Math.floor((remainingTime % (1000 * 60 * 60)) / (1000 * 60));
                    console.log(`Token expires in ${h}h ${m}m`);
                    if (tokenExpiresAt) {
                        console.log(`Token expires at: ${new Date(tokenExpiresAt).toLocaleString()}`);
                    }
                    // Schedule updateActiveOtp 5 min before expiry
                    if (remainingTime > 300000) {
                        setTimeout(async () => {
                            await updateActiveOtp();
                        }, remainingTime - 300000);
                    }
                }

            } catch (error) {
                console.error('Token validation failed:', error);
                if (error.response?.status === 401) {
                    TokenManager.handleTokenExpired();
                } else {
                    localStorage.clear();
                    window.location.href = '/login';
                }
            }
        };

        checkAuth();
    }, [token]);

    if (isLoading) {
        return (
            <div style={styles.loadingContainer}>
                <Spinner size="lg" color="primary" />
            </div>
        );
    }

    // Cross-type access guards
    // system-admin can access demo routes
    const isDemoType = type === 'demo' || type === 'system-admin';

    if (url.includes('/vendor') && isDemoType) {
        router.visit('/404?message=Not have permission', { replace: true });
        return null;
    }
    if (url.includes('/demo') && type === 'vendor') {
        router.visit('/404?message=Not have permission', { replace: true });
        return null;
    }
    if (url.includes('/admin') && type === 'vendor') {
        router.visit('/404?message=Not have permission', { replace: true });
        return null;
    }

    // No type for a typed route → logout
    if (!type && (url.includes('/vendor') || url.includes('/demo'))) {
        TokenManager.handleTokenExpired();
        return null;
    }

    return isAuthenticated ? children : null;
};

const styles = {
    loadingContainer: {
        display: 'flex',
        flexDirection: 'column',
        alignItems: 'center',
        justifyContent: 'center',
        height: '100vh',
        backgroundColor: '#f9f9f9',
        color: '#333',
        fontFamily: 'Arial, sans-serif',
    },
};

// Spinner keyframes
if (typeof document !== 'undefined') {
    const styleSheet = document.createElement('style');
    styleSheet.type = 'text/css';
    styleSheet.innerText = `@keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }`;
    document.head.appendChild(styleSheet);
}
