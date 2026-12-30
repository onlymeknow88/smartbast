import '../css/app.css';
import './bootstrap';
import './utils/axiosInterceptor'; // Import axios interceptor

import { createRoot, hydrateRoot } from 'react-dom/client';

import { HeroUIProvider } from '@heroui/react';
import TokenManager from './utils/tokenManager';
import { createInertiaApp, router } from '@inertiajs/react';

const appName = import.meta.env.VITE_APP_NAME || 'DocumentApproval';

const appEnv = import.meta.env.APP_ENV || 'production';

// Attach JWT token to every Inertia request so HandleInertiaRequests
// can resolve the authenticated user via JWTAuth::parseToken()
router.on('before', (event) => {
    const token = localStorage.getItem('token');
    if (token) {
        event.detail.visit.headers = {
            ...event.detail.visit.headers,
            Authorization: `Bearer ${token}`,
        };
    }
});

// Glob semua pages dari resources/js dan Modules/*/resources/js
const appPages = import.meta.glob('./Pages/**/*.jsx');
const modulePages = import.meta.glob('../../Modules/*/resources/js/Pages/**/*.jsx');

createInertiaApp({
    title: (title) => `${title} - ${appName}`,
    resolve: (name) => {
        if (name === '404') {
            return import(`./Pages/404.jsx`).then((module) => module.default);
        }

        // Coba resolve dari resources/js/Pages/ dulu
        const appPath = `./Pages/${name}.jsx`;
        if (appPages[appPath]) {
            return appPages[appPath]().then((m) => m.default || m);
        }

        // Fallback: cari di semua module pages
        // name contoh: "ProjectVendor/Index" → cari di Modules/*/resources/js/Pages/ProjectVendor/Index.jsx
        for (const [modulePath, importer] of Object.entries(modulePages)) {
            if (modulePath.endsWith(`/Pages/${name}.jsx`)) {
                return importer().then((m) => m.default || m);
            }
        }

        // Jika tidak ditemukan, tampilkan 404
        return import(`./Pages/404.jsx`).then((module) => module.default);
    },
    setup({ el, App, props }) {
        if (import.meta.env.SSR) {
            hydrateRoot(
                el,
                <HeroUIProvider>
                    <App {...props} />
                </HeroUIProvider>,
            );
            return;
        }

        createRoot(el).render(
            <HeroUIProvider>
                <App {...props} />
            </HeroUIProvider>,
        );

        // Initialize TokenManager after React app is mounted, but only for authenticated routes
        const currentPath = window.location.pathname;
        const otpPaths = ['/verification-otp-login', '/login', '/auth/azure/callback-success'];
        const isOtpFlow = otpPaths.some(path => currentPath.includes(path));

        if (!isOtpFlow) {
            TokenManager.init();
        }
    },
    progress: {
        color: '#4B5563',
    },
});
