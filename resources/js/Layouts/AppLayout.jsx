// import './style.css';

import { Head, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';

import { LanguageProvider } from '@/contexts/LanguageContext';
import AppSidebar from './Partials/Sidebar';
import Cookies from 'js-cookie';
import Navbar from './Partials/Navbar';
import { ProtectedRoute } from '@/Pages/ProtectedRoute';
import { SidebarProvider } from '@/Components/ui/sidebar';
import { Toaster } from '@/Components/ui/sonner';
import axios from 'axios';

export default function AppLayout({ title, children }) {
    // const auth = usePage().props.auth.user;

    const [defaultOpen, setDefaultOpen] = useState(true);

    // useEffect(() => {
    //     const saved = Cookies.get('sidebar_state');
    //     setDefaultOpen(saved === 'true');
    // }, []);

    // Optional: Save state when it changes
    const handleSidebarToggle = (open) => {
        Cookies.set('sidebar_state', open.toString(), { expires: 365 }); // 1 year
    };

    const [authUser, setAuthUser] = useState([]);
    const [authVendor, setAuthVendor] = useState([]);

    const encodedType = localStorage.getItem('type');

    const type = encodedType ? atob(encodedType) : 'demo';

    const getInitialName = (fullName) => {
        if (!fullName) return '';

        const nameParts = fullName.trim().split(' ');

        const initials = nameParts.map((name) => name[0].toUpperCase()).join('');

        return initials;
    };

    const fetchUser = async () => {
        try {
            const response = await axios.get('/api/user?type=' + type, {
                headers: {
                    Authorization: `Bearer ${localStorage.getItem('token')}`,
                },
            });

            if (type === 'vendor') {
                setAuthVendor(response.data);
            } else {
                setAuthUser(response.data);
            }
        } catch (error) {
            console.error('Error fetching user:', error);
        }
    };

    // useAuth();

    const logout = async () => {
        try {
            const response = await axios.post(
                '/api/logout',
                {}, // Pass an empty object for the body (if no other data is needed)
                {
                    headers: {
                        Accept: 'application/json',
                        Authorization: `Bearer ${localStorage.getItem('token')}`,
                    },
                },
            );
            console.log(response);
            if (response.status === 200) {
                localStorage.removeItem('token');
                localStorage.removeItem('type');
                localStorage.removeItem('user');
                localStorage.removeItem('Project');
                localStorage.removeItem('Vendor');
                localStorage.removeItem('token_expired');
                localStorage.removeItem('oreq');
                window.location.href = route('login');
            }
        } catch (error) {
            console.error('Error during logout:', error);
        }
    };

    useEffect(() => {
        fetchUser();
    }, []);

    const { url: currentPath } = usePage();
    return (
        <LanguageProvider>
            <ProtectedRoute>
                <Head title={title} />
                <Toaster position="top-center" richColors />
                <div className="flex flex-row max-w-full min-h-screen ">
                    {/* Sidebar */}
                    <SidebarProvider defaultOpen={defaultOpen}>
                        <AppSidebar url={currentPath} auth={authUser} />
                        {/* Main Content */}
                        <div className="flex flex-col w-full lg:w-4/3">
                            <Navbar authUser={authUser} authVendor={authVendor} logout={logout} type={type} />

                            {/* Main Content Area */}
                            <main className="overflow-auto flex-1 ">
                                <div className="main-background"></div>
                                {/* </div> */}
                                <div className="gap-4 p-4 lg:gap-6">{children}</div>
                            </main>
                            <div className="flex bg-[#063D56] w-full h-[60px]">
                                <span className="text-white p-4 text-sm">© 2025 Demo</span>
                            </div>
                        </div>
                    </SidebarProvider>
                </div>
            </ProtectedRoute>
        </LanguageProvider>
    );
}
