import {
    Button,
    Card,
    CardBody,
    Divider,
    Image,
    Modal,
    ModalBody,
    ModalContent,
    ModalFooter,
    ModalHeader,
} from '@heroui/react';
import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';

import GuestLayout from '@/Layouts/GuestLayout';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import TextInput from '@/Components/TextInput';
import TokenManager from '@/utils/tokenManager';
import axios from '@/utils/axiosInterceptor';
import { cn } from '@/lib/utils';

export default function Login({ status, canResetPassword }) {
    const { data, setData, post, processing, errors, reset } = useForm({
        username: '',
        password: '',
    });

    const [error, setError] = useState(null);
    const [errorInvalid, setErrorInvalid] = useState(false);
    const [currentCarousel, setcurrentCarousel] = useState(0);
    const [showPasswordField, setShowPasswordField] = useState(true);

    const [showOtp, setShowOtp] = useState(false);
    const [showOtpModal, setShowOtpModal] = useState(false);
    const [vendorEmail, setVendorEmail] = useState('');
    const [errorMessage, setErrorMessage] = useState('');
    const [showErrorModal, setShowErrorModal] = useState(false);

    const [isLoading, setIsLoading] = useState(false);

    // ✅ Redirect to dashboard if already logged in
    useEffect(() => {
        const token = localStorage.getItem('token');
        const encodedType = localStorage.getItem('type');
        const tokenExpiresAt = localStorage.getItem('token_expires_at');

        if (token && encodedType && tokenExpiresAt) {
            const isExpired = new Date(tokenExpiresAt).getTime() <= Date.now();
            if (!isExpired) {
                const type = atob(encodedType);
                if (type === 'vendor') {
                    router.visit(route('vendor.dashboard.index'));
                } else {
                    router.visit(route('demo.dashboard.index'));
                }
                return;
            }
        }

        // ✅ Prevent token manager interference during login
        TokenManager.stopTokenManagement();
    }, []);

    // ✅ Check for error parameters in URL (from Azure callback)
    useEffect(() => {
        const params = new URLSearchParams(window.location.search);
        const error = params.get('error');
        const message = params.get('message');

        if (error === 'unauthorized_domain' && message) {
            setErrorMessage(decodeURIComponent(message));
            setShowErrorModal(true);
            // Clear URL parameters
            window.history.replaceState({}, document.title, window.location.pathname);
        }
    }, []);

    const { app_env } = usePage().props;
    const isLocal = app_env === 'local';

    const handleUsernameChange = (e) => {
        const value = e.target.value;
        setData('username', value);

        // Cek domain secara case-insensitive
        if (value.toLowerCase().includes('@demo.com') && !isLocal) {
            setShowPasswordField(false); // Sembunyikan password untuk demo di prod
        } else {
            setShowPasswordField(true); // Tampilkan password di lokal atau untuk user lain
        }
    };

    const submit = (e) => {
        e.preventDefault();
        setIsLoading(true);

        const isPtdemoUser = data.username.toLowerCase().includes('@ptdemo.com');
        const isDemoUser = data.username.toLowerCase().includes('@demo.com');

        // Bypass SSO di lokal agar bisa menggunakan password
        if (isDemoUser && !isLocal) {
            // Redirect ke Azure AD untuk @demo.com di production
            window.location.href = '/auth/azure';
            return;
        } else {
            // Proses login manual untuk @ptdemo.com, user lokal, atau @demo.com di lokal
            axios
                .post('/api/login', {
                    username: data.username,
                    password: data.password,
                })
                .then((response) => {
                    if (response.status === 200) {
                        const result = response.data.result;
                        console.log('Login response result:', result); // Debug log

                        const { access_token, type, user, expires_in, expires_at, is_active, message } = result;

                        // Store username for OTP verification
                        localStorage.setItem('uname', btoa(data.username));

                        // 1. If it's a vendor and NOT active, show the OTP verification modal first
                        if (type === 'vendor' && (!is_active || is_active === false || is_active === 0)) {
                            console.log('OTP required - vendor not active, showing modal');
                            console.log('is_active value:', is_active, 'type:', typeof is_active);

                            // Set vendor email for modal display
                            setVendorEmail(result.vendor_email || 'your registered email');

                            // ✅ Simpan otp_token & otp_expires_at ke localStorage jika ada
                            if (result.otp_token) {
                                localStorage.setItem('otp_token', result.otp_token);
                            }
                            if (result.otp_expires_at) {
                                localStorage.setItem('otp_expires_at', result.otp_expires_at);
                            } else {
                                const expiryTime = new Date(Date.now() + (result.expires_in_seconds || 600) * 1000).toISOString();
                                localStorage.setItem('otp_expires_at', expiryTime);
                            }

                            // Show OTP modal and stop loading
                            setShowOtpModal(true);
                            setIsLoading(false);
                            return; // Important: return here to prevent further execution
                        }

                        // 2. Handle MFA and OTP verification redirect (for active vendors with MFA or other users)
                        if (result.otp_required) {
                            if (result.otp_token) {
                                localStorage.setItem('otp_token', result.otp_token);
                            }
                            if (result.otp_expires_at) {
                                localStorage.setItem('otp_expires_at', result.otp_expires_at);
                            } else {
                                const expiryTime = new Date(Date.now() + (result.expires_in_seconds || 600) * 1000).toISOString();
                                localStorage.setItem('otp_expires_at', expiryTime);
                            }
                            
                            setIsLoading(false);
                            window.location.href = `/auth/otp-verification?otp_token=${result.otp_token || ''}&uname=${btoa(data.username)}`;
                            return;
                        }

                        // 3. Handle successful login without OTP
                        if (type === 'vendor') {
                            console.log('User already verified - proceeding to dashboard');
                            localStorage.setItem('type', btoa(type));
                            localStorage.setItem('user', btoa(user));
                            localStorage.setItem('token', access_token);
                            localStorage.setItem('token_expires_in', expires_in);
                            if (expires_at) {
                                localStorage.setItem('token_expires_at', expires_at);
                            }

                            // Set auto-logout timer
                            TokenManager.setExpirationTimer(expires_at);

                            setTimeout(() => {
                                setIsLoading(false);
                                router.visit(route('vendor.dashboard.index'));
                            }, 500);
                            return;
                        } else if (type === 'demo' || type === 'system-admin') {
                            localStorage.setItem('type', btoa(type));
                            localStorage.setItem('user', btoa(user));
                            localStorage.setItem('token', access_token);
                            localStorage.setItem('token_expires_in', expires_in);
                            if (expires_at) {
                                localStorage.setItem('token_expires_at', expires_at);
                            }

                            // Set auto-logout timer
                            TokenManager.setExpirationTimer(expires_at);

                            setTimeout(() => {
                                setIsLoading(false);
                                router.visit(route('demo.dashboard.index'));
                            }, 500);
                            return;
                        }

                        // Fallback - should not reach here normally
                        setIsLoading(false);
                    }
                })
                .catch((err) => {
                    console.log(err.response?.data?.error);
                    setErrorInvalid(true);
                    setIsLoading(false);
                    setError(err.response?.data?.data);
                });
        }
    };

    const carousels = [
        {
            quote: 'Welcome to Document Approval.',
            author: 'Demo',
        },
    ];

    return (
        <GuestLayout>
            <Head title="Log in" />
            <div className="flex min-h-screen">
                {/* Testimonial Section */}
                <div className="relative hidden w-1/2 bg-black lg:block">
                    <div
                        className="absolute inset-0 bg-center bg-cover overflow-hidden transform scale-100"
                        style={{
                            backgroundImage: `url('images/background2.jpeg')`,
                        }}
                    >
                        <div className="absolute inset-0 bg-black/40"></div>
                    </div>

                    <div className="absolute bottom-0 left-0 right-0 p-8 text-white">
                        <div className="flex flex-row justify-between">
                            <div className="max-w-md">
                                <p className="mb-4 text-2xl font-medium">
                                    <span className="text-white">
                                        {carousels[currentCarousel].quote.split('Document Approval.')[0]}
                                    </span>
                                    {carousels[currentCarousel].quote.includes('Document Approval.') && (
                                        <>
                                            <span className="text-white">
                                                {
                                                    carousels[currentCarousel].quote
                                                        .split('Document Approval.')[1]
                                                        .split('Document Approval.')[0]
                                                }
                                            </span>
                                            <span className="text-white">Document Approval.</span>
                                            <span className="text-white">
                                                {carousels[currentCarousel].quote.split('Document Approval.')[1]}
                                            </span>
                                        </>
                                    )}
                                </p>
                                <p className="text-xl font-bold">{carousels[currentCarousel].author}</p>
                                <p className="text-sm text-gray-300">{carousels[currentCarousel].position}</p>
                            </div>
                            <div>
                                <img src="/images/Demo Geo Full Monochrome.png" alt="logo" className="w-[200px]" />
                            </div>
                        </div>
                    </div>
                </div>

                {/* Sign Up Form */}
                <div className="flex w-full flex-col justify-center px-4 py-12 sm:px-6 lg:w-1/2 lg:px-8 bg-[#05374D]">
                    <img
                        src="/images/background-sidebar.png"
                        alt="logo"
                        radius="none"
                        className="flex h-[350px] absolute bottom-0 left-0 lg:left-[50%] lg:items-center"
                    />
                    <div className="mx-auto w-full max-w-sm z-10">
                        <Card>
                            <CardBody>
                                <div className="mb-8 flex justify-start">
                                    <Link className="flex items-center gap-4" href="/">
                                        <Image src="/images/Demo Geo Logo - Full Color.png" alt="" width={120} />
                                        <div className="flex flex-col">
                                            <span className={cn('font-bold leading-none text-black')}>
                                                Document Approval
                                            </span>
                                            <span className={cn('text-xs font-medium text-black')}>Demo</span>
                                        </div>
                                    </Link>
                                </div>
                                <h2 className="mb-1 text-left text-2xl font-bold text-gray-900">Sign In</h2>
                                <div className="space-y-6">
                                    <form className="space-y-6" onSubmit={submit}>
                                        <div>
                                            <InputLabel htmlFor="username" value="Username" />

                                            <TextInput
                                                id="username"
                                                type="text"
                                                name="username"
                                                value={data.username}
                                                className="mt-1 block w-full"
                                                autoComplete="username"
                                                isFocused={true}
                                                onChange={handleUsernameChange}
                                            />

                                            <InputError message={error?.username} className="mt-2" />
                                        </div>

                                        {showPasswordField && (
                                            <div className="mt-4">
                                                <InputLabel htmlFor="password" value="Password" />

                                                <TextInput
                                                    id="password"
                                                    type="password"
                                                    name="password"
                                                    value={data.password}
                                                    className="mt-1 block w-full"
                                                    autoComplete="current-password"
                                                    onChange={(e) => setData('password', e.target.value)}
                                                />

                                                <InputError message={error?.password} className="mt-2" />
                                            </div>
                                        )}

                                        <div>
                                            <Button
                                                type="submit"
                                                isLoading={isLoading}
                                                isDisabled={isLoading}
                                                color="primary"
                                                className="w-full"
                                                size="lg"
                                            >
                                                Login
                                            </Button>
                                        </div>
                                    </form>
                                </div>
                                <div className="relative my-6">
                                    <Divider />
                                    <div className="absolute left-1/2 top-1/2 -translate-x-1/2 -translate-y-1/2 bg-white px-4">
                                        <span className="text-sm text-gray-500 font-medium">OR</span>
                                    </div>
                                </div>
                                <div className="flex flex-col gap-4">
                                    <Button
                                        type="button"
                                        onClick={() => (window.location.href = '/auth/azure')}
                                        color="default"
                                        variant="bordered"
                                        className="w-full"
                                        size="lg"
                                        startContent={
                                            <svg
                                                className="w-5 h-5"
                                                viewBox="0 0 23 23"
                                                fill="none"
                                                xmlns="http://www.w3.org/2000/svg"
                                            >
                                                <path d="M0 0h10.931v10.931H0V0z" fill="#f25022" />
                                                <path d="M12.069 0H23v10.931H12.069V0z" fill="#00a4ef" />
                                                <path d="M0 12.069h10.931V23H0V12.069z" fill="#7fba00" />
                                                <path d="M12.069 12.069H23V23H12.069V12.069z" fill="#ffb900" />
                                            </svg>
                                        }
                                    >
                                        Login with Microsoft
                                    </Button>

                                    <div>
                                        <Link href="/register" color="primary" className="text-blue-500">
                                            Register Account Email @demo.com
                                        </Link>
                                    </div>
                                </div>
                            </CardBody>
                        </Card>
                        <Modal isOpen={errorInvalid} onOpenChange={setErrorInvalid}>
                            <ModalContent className="max-w-[400px] border-none">
                                {(onClose) => (
                                    <>
                                        <ModalBody>
                                            <div className="p-4">
                                                <h2 className="text-xl font-semibold mb-2">Wrong Credentials</h2>
                                                <p>Please check your username and password.</p>
                                            </div>
                                        </ModalBody>
                                        <ModalFooter>
                                            <div className="mt-4 flex justify-end gap-2">
                                                <Button variant="primary" onClick={onClose}>
                                                    Ok
                                                </Button>
                                            </div>
                                        </ModalFooter>
                                    </>
                                )}
                            </ModalContent>
                        </Modal>

                        {/* Error Modal for Unauthorized Domain */}
                        <Modal isOpen={showErrorModal} onOpenChange={setShowErrorModal}>
                            <ModalContent className="max-w-[400px] border-none">
                                {(onClose) => (
                                    <>
                                        <ModalHeader className="flex flex-col gap-1">
                                            <h2 className="text-xl font-semibold text-danger">Access Denied</h2>
                                        </ModalHeader>
                                        <ModalBody>
                                            <div className="p-4">
                                                <div className="flex flex-col items-center text-center gap-4">
                                                    <div className="w-16 h-16 bg-danger/10 rounded-full flex items-center justify-center">
                                                        <svg
                                                            className="w-8 h-8 text-danger"
                                                            fill="none"
                                                            stroke="currentColor"
                                                            viewBox="0 0 24 24"
                                                        >
                                                            <path
                                                                strokeLinecap="round"
                                                                strokeLinejoin="round"
                                                                strokeWidth={2}
                                                                d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"
                                                            />
                                                        </svg>
                                                    </div>
                                                    <p className="text-gray-700">{errorMessage}</p>
                                                </div>
                                            </div>
                                        </ModalBody>
                                        <ModalFooter>
                                            <Button color="danger" variant="light" onClick={onClose}>
                                                Close
                                            </Button>
                                        </ModalFooter>
                                    </>
                                )}
                            </ModalContent>
                        </Modal>

                        {/* OTP Notification Modal */}
                        <Modal
                            isOpen={showOtpModal}
                            onOpenChange={setShowOtpModal}
                            isDismissable={false}
                            isKeyboardDismissDisabled={true}
                            size="md"
                            backdrop="blur"
                            classNames={{
                                backdrop: 'bg-gradient-to-t from-zinc-900 to-zinc-900/10 backdrop-opacity-20',
                            }}
                        >
                            <ModalContent className="max-w-[500px] border-none">
                                {(onClose) => (
                                    <>
                                        <ModalHeader className="flex flex-col gap-1">
                                            <h2 className="text-xl font-semibold text-primary">
                                                🔐 OTP Verification Required
                                            </h2>
                                        </ModalHeader>
                                        <ModalBody>
                                            <div className="p-4">
                                                <div className="flex flex-col items-center text-center gap-4">
                                                    <div className="w-16 h-16 bg-success/10 rounded-full flex items-center justify-center">
                                                        <svg
                                                            className="w-8 h-8 text-success"
                                                            fill="none"
                                                            stroke="currentColor"
                                                            viewBox="0 0 24 24"
                                                        >
                                                            <path
                                                                strokeLinecap="round"
                                                                strokeLinejoin="round"
                                                                strokeWidth={2}
                                                                d="M3 8l7.89 4.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"
                                                            />
                                                        </svg>
                                                    </div>
                                                    <div>
                                                        <h3 className="text-lg font-semibold mb-2">
                                                            Check Your Email!
                                                        </h3>
                                                        <p className="text-gray-600 mb-2">
                                                            We've sent a 6-digit OTP verification code to:
                                                        </p>
                                                        <p className="font-semibold text-lg text-primary mb-4">
                                                            {vendorEmail}
                                                        </p>
                                                        <p className="text-sm text-gray-500">
                                                            Please check your email and enter the OTP code to verify
                                                            your account and continue to the dashboard.
                                                        </p>
                                                    </div>
                                                </div>
                                            </div>
                                        </ModalBody>
                                        <ModalFooter>
                                            <div className="flex justify-end gap-2 w-full">
                                                <Button
                                                    color="primary"
                                                    onClick={() => {
                                                        console.log('Proceeding to OTP verification page');
                                                        onClose();
                                                        // Small delay to ensure modal closes properly
                                                        setTimeout(() => {
                                                            const token = localStorage.getItem('otp_token') || '';
                                                            window.location.href = `/auth/otp-verification?otp_token=${token}&uname=${btoa(data.username)}`;
                                                        }, 100);
                                                    }}
                                                    className="flex-1"
                                                    size="lg"
                                                >
                                                    Continue to OTP Verification
                                                </Button>
                                            </div>
                                        </ModalFooter>
                                    </>
                                )}
                            </ModalContent>
                        </Modal>
                    </div>
                </div>
            </div>
        </GuestLayout>
    );
}
