import { router } from '@inertiajs/react';
export default function GuestLayout({ children }) {
    const encodedType = localStorage.getItem('type');
    const required = localStorage.getItem('oreq');

    const type = encodedType ? atob(encodedType) : null;

    if ((type === 'vendor' && required === true) || type === 'vendor' || type === 'demo' || type === 'system-admin') {
        router.visit(type === 'vendor' ? route('vendor.dashboard.index') : route('demo.dashboard.index'));
        return null;
    }

    return (
        <div>
            {children}
        </div>
    );
}
