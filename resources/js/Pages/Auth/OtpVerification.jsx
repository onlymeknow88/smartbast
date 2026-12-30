import {
    Button,
    Card,
    CardBody,
    CardHeader,
    Chip,
    Divider,
    Input,
    Progress,
    Spacer
} from '@heroui/react';
import { showErrorToast, showSuccessToast } from '@/lib/toastUtlis';
import { useEffect, useRef, useState } from 'react';

import { Head, router } from '@inertiajs/react';
import { Toaster } from '@/Components/ui/sonner';
import TokenManager from '@/utils/tokenManager';
import axios from '@/utils/axiosInterceptor';

const OtpVerification = () => {
    const [otp, setOtp] = useState(Array(6).fill(''));
    const [timeLeft, setTimeLeft] = useState(600);
    const inputRefs = useRef([]);
    const encodeUname = localStorage.getItem('uname');

    const [isLoadingVerify, setIsLoadingVerify] = useState(false);
    const [isLoadingResend, setIsLoadingResend] = useState(false);
    const [isLoading, setIsLoading] = useState(true);

    // ✅ Prevent token manager interference during OTP verification
    useEffect(() => {
        console.log('OtpVerification mounted - stopping token management');

        // Stop all token management during OTP flow
        TokenManager.stopTokenManagement();

        // Also clear any existing localStorage token data that might trigger expiration checks
        const existingToken = localStorage.getItem('token');
        if (existingToken) {
            console.log('Clearing existing token during OTP flow');
            localStorage.removeItem('token');
            localStorage.removeItem('token_expires_at');
            localStorage.removeItem('token_expires_in');
        }

        // Cleanup on unmount
        return () => {
            console.log('OtpVerification unmounting');
            // Only clear timers if we're not navigating to dashboard (successful verification)
            const token = localStorage.getItem('token');
            if (!token) {
                TokenManager.clearTimers();
            }
        };
    }, []);

    // ✅ Function untuk menghitung sisa waktu dari otp_expires_at
    const calculateTimeLeft = () => {
        const otpExpiresAt = localStorage.getItem('otp_expires_at');
        if (otpExpiresAt) {
            const expiryTime = new Date(otpExpiresAt).getTime();
            const currentTime = new Date().getTime();
            const difference = expiryTime - currentTime;

            if (difference > 0) {
                return Math.floor(difference / 1000); // Convert to seconds
            }
        }
        return 0; // Expired or no expiry time
    };

    useEffect(() => {
        const checkTokenAndUser = () => {
            console.log('checkTokenAndUser called');

            // Clear any existing token expiration timers to prevent session expired popup
            TokenManager.clearTimers();

            const token = localStorage.getItem('token');
            console.log('Existing token found:', token ? 'yes' : 'no');

            if (token) {
                console.log('Token found, redirecting to dashboard');
                const encodedType = localStorage.getItem('type');
                const existingType = encodedType ? atob(encodedType) : 'demo';
                if (existingType === 'vendor') {
                    router.visit(route('vendor.dashboard.index'));
                } else {
                    router.visit(route('demo.dashboard.index'));
                }
                return;
            }

            const params = new URLSearchParams(window.location.search);
            const queryOtpToken = params.get('otp_token');
            const queryUname = params.get('uname');

            if (queryOtpToken) {
                localStorage.setItem('otp_token', queryOtpToken);
            }
            if (queryUname) {
                localStorage.setItem('uname', queryUname);
            }

            const activeUname = queryUname || encodeUname;

            if (!activeUname) {
                console.log('No encoded username found, redirecting to login');
                window.location.href = '/login';
                return;
            }

            let uname;
            try {
                uname = atob(activeUname);
                console.log('Decoded username:', uname);
            } catch (e) {
                console.error('Error decoding username:', e);
                window.location.href = '/login';
                return;
            }

            // ✅ Set initial time left from localStorage
            const initialTimeLeft = calculateTimeLeft();
            console.log('Initial time left:', initialTimeLeft);
            setTimeLeft(initialTimeLeft || 600); // fallback to 600s if calculateTimeLeft is 0

            setIsLoading(false);
            console.log('OTP page setup complete');
        };

        const timer = setTimeout(() => {
            checkTokenAndUser();
        }, 500);

        return () => clearTimeout(timer);
    }, [encodeUname]);

    useEffect(() => {
        inputRefs.current = inputRefs.current.slice(0, 6);
    }, []);

    useEffect(() => {
        if (timeLeft <= 0) return;

        const timer = setInterval(() => {
            // ✅ Update dengan waktu real-time dari localStorage
            const currentTimeLeft = calculateTimeLeft();
            setTimeLeft(Math.max(0, currentTimeLeft));
        }, 1000);

        return () => clearInterval(timer);
    }, [timeLeft]);

    const formatTime = (seconds) => {
        const minutes = Math.floor(seconds / 60);
        const remainingSeconds = seconds % 60;
        return `${minutes.toString().padStart(2, '0')}:${remainingSeconds.toString().padStart(2, '0')}s`;
    };

    const handleChange = (e, index) => {
        const value = e.target.value;
        if (value.length > 1 || !/^\d*$/.test(value)) return;

        const newOtp = [...otp];
        newOtp[index] = value;
        setOtp(newOtp);

        // Auto-focus next input
        if (value && index < 5) {
            inputRefs.current[index + 1]?.focus();
        }
    };

    const handleKeyDown = (e, index) => {
        // Handle backspace to move to previous input
        if (e.key === 'Backspace') {
            if (!otp[index] && index > 0) {
                inputRefs.current[index - 1]?.focus();
            } else {
                // Clear current input
                const newOtp = [...otp];
                newOtp[index] = '';
                setOtp(newOtp);
            }
        }
        // Handle arrow keys for navigation
        else if (e.key === 'ArrowLeft' && index > 0) {
            inputRefs.current[index - 1]?.focus();
        }
        else if (e.key === 'ArrowRight' && index < 5) {
            inputRefs.current[index + 1]?.focus();
        }
        // Handle Enter to submit
        else if (e.key === 'Enter' && otp.join('').length === 6) {
            handleVerify();
        }
    };

    const handlePaste = (e) => {
        e.preventDefault();
        const pastedData = e.clipboardData.getData('text').trim();

        if (/^\d{6}$/.test(pastedData)) {
            const digits = pastedData.split('');
            setOtp(digits);
            inputRefs.current[5]?.focus();

            // Show success feedback for paste
            showSuccessToast('OTP berhasil ditempel!');
        } else {
            showErrorToast('Format OTP tidak valid. Harap masukkan 6 digit angka.');
        }
    };

    const handlePasteFromClipboard = async () => {
        try {
            const text = await navigator.clipboard.readText();
            const pastedData = text.trim();

            if (/^\d{6}$/.test(pastedData)) {
                const digits = pastedData.split('');
                setOtp(digits);
                inputRefs.current[5]?.focus();

                // Show success feedback for paste
                showSuccessToast('OTP berhasil ditempel!');
            } else {
                showErrorToast('Format OTP tidak valid. Harap masukkan 6 digit angka.');
            }
        } catch (err) {
            showErrorToast('Gagal mengakses clipboard. Silakan paste manual pada input field.');
        }
    };

    const handleResend = async () => {
        const currentEncodeUname = localStorage.getItem('uname');
        if (!currentEncodeUname) {
            showErrorToast('Sesi berakhir. Silakan login ulang.');
            return;
        }

        let uname;
        try {
            uname = atob(currentEncodeUname);
        } catch (e) {
            showErrorToast('Sesi tidak valid. Silakan login ulang.');
            return;
        }

        try {
            setIsLoadingResend(true);

            // Use fetch instead of axios to avoid token interceptor issues
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            const otpToken = localStorage.getItem('otp_token') || new URLSearchParams(window.location.search).get('otp_token') || '';
            const res = await fetch('/api/resend-otp-mfa', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    ...(csrfToken && { 'X-CSRF-TOKEN': csrfToken })
                },
                body: JSON.stringify({
                    otp_token: otpToken,
                })
            });

            if (!res.ok) {
                const errorData = await res.json();
                throw new Error(errorData.error || errorData.message || 'Failed to resend OTP');
            }

            const responseData = await res.json();

            // ✅ Update localStorage dengan waktu expire baru jika ada
            if (responseData.result?.otp_expires_at) {
                localStorage.setItem('otp_expires_at', responseData.result.otp_expires_at);
                const newTimeLeft = calculateTimeLeft();
                setTimeLeft(newTimeLeft);
            } else {
                // Fallback jika tidak ada otp_expires_at dari server
                setTimeLeft(600); // 10 minutes default
            }

            setOtp(Array(6).fill(''));
            inputRefs.current[0]?.focus();

            showSuccessToast('OTP berhasil dikirim ulang');
        } catch (err) {
            showErrorToast(err.message || 'Gagal mengirim ulang OTP');
        } finally {
            setIsLoadingResend(false);
        }
    };

    const handleVerify = async () => {
        console.log('handleVerify called - start');

        const otpValue = otp.join('');
        console.log('OTP Value:', otpValue);

        if (otpValue.length !== 6) {
            showErrorToast('Harap masukkan OTP 6 digit');
            return;
        }

        const currentEncodeUname = localStorage.getItem('uname');
        console.log('Encoded username from localStorage:', currentEncodeUname);

        if (!currentEncodeUname) {
            showErrorToast('Sesi berakhir. Silakan login ulang.');
            window.location.href = '/login';
            return;
        }

        let uname;
        try {
            uname = atob(currentEncodeUname);
            console.log('Decoded username:', uname);
        } catch (e) {
            console.error('Error decoding username:', e);
            showErrorToast('Sesi tidak valid. Silakan login ulang.');
            window.location.href = '/login';
            return;
        }

        try {
            setIsLoadingVerify(true);
            console.log('Sending OTP verification request...');

            // Make sure TokenManager is not interfering
            TokenManager.clearTimers();

            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            const otpToken = localStorage.getItem('otp_token') || new URLSearchParams(window.location.search).get('otp_token') || '';
            const res = await fetch('/api/verify-otp-mfa', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    ...(csrfToken && { 'X-CSRF-TOKEN': csrfToken })
                },
                body: JSON.stringify({
                    otp_token: otpToken,
                    otp_code: otpValue,
                })
            });

            if (!res.ok) {
                const errorData = await res.json();
                throw new Error(errorData.error || errorData.message || 'OTP verification failed');
            }

            const responseData = await res.json();
            console.log('OTP verification response:', responseData);

            const result = responseData.result;
            const { access_token, type, user, expires_in, expires_at, uname: returnedUname, name } = result;

            console.log('Extracted data:', { access_token: access_token ? 'present' : 'missing', type, user, expires_in, expires_at });

            // Store authentication data
            localStorage.setItem('type', btoa(type));
            localStorage.setItem('user', btoa(user));
            localStorage.setItem('uname', btoa(returnedUname || uname));
            localStorage.setItem('name', btoa(name || ''));
            localStorage.setItem('token', access_token);
            localStorage.setItem('token_expires_in', expires_in);

            if (expires_at) {
                localStorage.setItem('token_expires_at', expires_at);
            }

            console.log('Authentication data stored in localStorage');

            // Setup token expiration timer AFTER successful verification
            const expirationTime = expires_at || new Date(Date.now() + expires_in * 1000).toISOString();
            console.log('Setting up token expiration timer for:', expirationTime);
            TokenManager.setExpirationTimer(expirationTime);

            showSuccessToast('OTP berhasil diverifikasi!');

            if (type === 'vendor') {
                console.log('Redirecting to vendor dashboard...');
                setTimeout(() => {
                    // Clean up OTP-related localStorage items
                    localStorage.removeItem('otp_expires_at');
                    console.log('Navigating to vendor dashboard');
                    router.visit(route('vendor.dashboard.index'));
                }, 1000);
            } else if (type === 'demo' || type === 'system-admin') {
                console.log('Redirecting to demo dashboard...');
                setTimeout(() => {
                    localStorage.removeItem('otp_expires_at');
                    console.log('Navigating to demo dashboard');
                    router.visit(route('demo.dashboard.index'));
                }, 1000);
            }
        } catch (err) {
            console.error('OTP verification error:', err);

            let errorMessage = 'OTP tidak valid atau telah kadaluarsa';

            if (err.message) {
                errorMessage = err.message;
            }

            showErrorToast(errorMessage);

            // Clear OTP inputs on error
            setOtp(Array(6).fill(''));
            inputRefs.current[0]?.focus();
        } finally {
            setIsLoadingVerify(false);
            console.log('handleVerify finished');
        }
    };

    const handleCancel = () => {
        // Clean up all authentication and OTP related localStorage items
        const itemsToRemove = [
            'uname', 'type', 'token', 'user', 'name',
            'Project', 'Vendor', 'token_expired', 'token_expires_in',
            'token_expires_at', 'otp_expires_at'
        ];

        itemsToRemove.forEach(item => localStorage.removeItem(item));

        router.visit(route('login'));
    };

    return (
        <>
            {isLoading ? (
                <div className="flex justify-center items-center min-h-screen bg-gradient-to-br from-[#05374D] to-[#13848C]">
                    <Card className="w-96 p-8">
                        <CardBody className="flex flex-col items-center gap-4">
                            <div className="w-12 h-12 border-4 border-primary/30 border-t-primary rounded-full animate-spin"></div>
                            <p className="text-default-600">Loading...</p>
                        </CardBody>
                    </Card>
                </div>
            ) : (
                <>
                    <Head title="OTP Verification" />
                    <Toaster position="top-center" richColors />
                    <div className="min-h-screen bg-gradient-to-br from-[#05374D] to-[#13848C] flex items-center justify-center p-4">
                        {/* Background Elements */}
                        <div className="absolute top-8 right-8 z-10">
                            <img
                                src="/images/Demo Geo Full Monochrome.png"
                                alt="Demo Logo"
                                className="h-20 opacity-90"
                            />
                        </div>
                        <div className="absolute bottom-0 left-0 z-0">
                            <img
                                src="/images/background-sidebar.png"
                                alt="Background"
                                className="h-80 opacity-30"
                            />
                        </div>

                        {/* Main Card */}
                        <Card className="w-full max-w-md z-20 shadow-2xl border-none bg-white/95 backdrop-blur-sm">
                            <CardHeader className="flex flex-col gap-2 items-center text-center pb-4">
                                <div className="w-16 h-16 bg-gradient-to-br from-[#05374D] to-[#13848C] rounded-full flex items-center justify-center mb-2">
                                    <svg className="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                    </svg>
                                </div>
                                <h1 className="text-2xl font-bold text-gray-900">Verifikasi OTP</h1>
                                <p className="text-small text-default-600 text-center">
                                    Masukkan kode OTP 6 digit yang telah dikirim ke email Anda untuk melanjutkan.
                                </p>
                            </CardHeader>

                            <CardBody className="pt-0">
                                {/* OTP Input Section */}
                                <div className="space-y-6">
                                    <div className="flex justify-center gap-3">
                                        {[0, 1, 2, 3, 4, 5].map((index) => (
                                            <Input
                                                key={index}
                                                ref={(el) => (inputRefs.current[index] = el)}
                                                type="text"
                                                inputMode="numeric"
                                                maxLength={1}
                                                value={otp[index]}
                                                onChange={(e) => handleChange(e, index)}
                                                onKeyDown={(e) => handleKeyDown(e, index)}
                                                onPaste={handlePaste}
                                                className="w-14"
                                                classNames={{
                                                    input: "text-center text-xl font-bold",
                                                    inputWrapper: "h-16 w-14 min-h-16"
                                                }}
                                                variant="bordered"
                                                color={otp[index] ? "primary" : "default"}
                                            />
                                        ))}
                                    </div>

                                    {/* Success indicator when all 6 digits are filled */}
                                    {otp.join('').length === 6 && (
                                        <div className="flex justify-center">
                                            <div className="flex items-center gap-2 text-success">
                                                <svg className="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                                                    <path fillRule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clipRule="evenodd" />
                                                </svg>
                                                <span className="text-sm font-medium">OTP lengkap</span>
                                            </div>
                                        </div>
                                    )}

                                    {/* Paste Button */}
                                    {/* <div className="flex justify-center">
                                        <Button
                                            variant="flat"
                                            color="primary"
                                            size="sm"
                                            onPress={handlePasteFromClipboard}
                                            startContent={
                                                <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
                                                </svg>
                                            }
                                            className="text-xs"
                                        >
                                            Paste OTP dari Clipboard
                                        </Button>
                                    </div> */}

                                    {/* Timer and Resend Section */}
                                    <div className="bg-default-50 rounded-lg p-4">
                                        <div className="flex items-center justify-between mb-3">
                                            <span className="text-small font-medium text-default-700">
                                                Sisa Waktu
                                            </span>
                                            <Chip
                                                color={timeLeft <= 60 ? "danger" : "primary"}
                                                variant="flat"
                                                size="sm"
                                            >
                                                {formatTime(timeLeft)}
                                            </Chip>
                                        </div>
                                        <Progress
                                            value={Math.max(0, Math.min(100, (timeLeft / 600) * 100))}
                                            color={timeLeft <= 60 ? "danger" : timeLeft <= 120 ? "warning" : "primary"}
                                            className="mb-3"
                                            size="sm"
                                        />
                                        <Button
                                            variant="light"
                                            color="primary"
                                            size="sm"
                                            onPress={handleResend}
                                            isDisabled={timeLeft > 0 || isLoadingResend}
                                            isLoading={isLoadingResend}
                                            className="w-full"
                                        >
                                            {isLoadingResend ? 'Mengirim Ulang...' : 'Kirim Ulang OTP'}
                                        </Button>
                                    </div>

                                    <Divider />

                                    {/* Action Buttons */}
                                    <div className="space-y-3">
                                        <Button
                                            color="primary"
                                            size="lg"
                                            className="w-full bg-gradient-to-r from-[#05374D] to-[#13848C] text-white font-semibold"
                                            onPress={handleVerify}
                                            isLoading={isLoadingVerify}
                                            isDisabled={isLoadingVerify || otp.join('').length !== 6}
                                        >
                                            {isLoadingVerify ? 'Memverifikasi...' : 'Verifikasi OTP'}
                                        </Button>

                                        <Button
                                            variant="bordered"
                                            color="default"
                                            size="lg"
                                            className="w-full"
                                            onPress={handleCancel}
                                        >
                                            Kembali ke Login
                                        </Button>
                                    </div>

                                    {/* Help Text */}
                                    {/* <div className="bg-warning-50 border border-warning-200 rounded-lg p-3">
                                        <div className="flex items-start gap-2">
                                            <svg className="w-5 h-5 text-warning-600 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                            </svg>
                                            <div className="text-small text-warning-800">
                                                <p className="font-medium mb-1">Tidak menerima kode?</p>
                                                <p className="text-warning-700">
                                                    Periksa folder spam atau tunggu hingga timer habis untuk mengirim ulang.
                                                </p>
                                            </div>
                                        </div>
                                    </div> */}
                                </div>
                            </CardBody>
                        </Card>
                    </div>
                </>
            )}
        </>
    );
};

export default OtpVerification;
