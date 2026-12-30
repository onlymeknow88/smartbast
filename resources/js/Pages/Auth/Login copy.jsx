import { AlertDialog, AlertDialogAction, AlertDialogContent, AlertDialogTitle } from '@/Components/ui/alert-dialog';
import { Head, Link, router, useForm } from '@inertiajs/react';

import ApplicationLogo from '@/Components/ApplicationLogo';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import TextInput from '@/Components/TextInput';
import { Button } from '@/Components/ui/button';
import GuestLayout from '@/Layouts/GuestLayout';
import { IconRefresh } from '@tabler/icons-react';
import axios from 'axios';
import { useState } from 'react';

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

    const [isLoading, setIsLoading] = useState(false);

    const handleUsernameChange = (e) => {
        const value = e.target.value;
        setData('username', value);

        // Check if the username contains a domain (e.g., @ptdemo.com)
        const isDomainUser = value.includes('@ptdemo.com');
        setShowPasswordField(!isDomainUser); // Hide password field for domain users
    };

    const submit = (e) => {
        e.preventDefault();

        setIsLoading(true);

        // Check if the username contains a domain (e.g., @ptdemo.com)
        const isDomainUser = data.username.includes('@ptdemo.com');

        if (isDomainUser) {
            // Redirect to Azure AD for domain users
            window.location.href = '/auth/azure';
        } else {
            // Submit form for local users
            axios
                .post('/api/login', {
                    username: data.username,
                    password: data.password,
                })
                .then((response) => {
                    if (response.status === 200) {
                        // const token = response.data.result.access_token;
                        // const type = response.data.result.type;
                        // const user = response.data.result.user;
                        // const token_expired = response.data.result.expires_in;

                        // const otp_required = response.data.result.otp_required;
                        // // const token_expired = Date.now() + 300000;

                        // // Save data to localStorage
                        // localStorage.setItem('type', btoa(type));
                        // localStorage.setItem('user', btoa(user));
                        // localStorage.setItem('token', token);
                        // localStorage.setItem('token_expired', token_expired);

                        const result = response.data.result;

                        if (result.otp_required) {
                            // Show OTP verification screen
                            setShowOtp(true);
                            setIsLoading(false);
                            return;
                        }

                        // Handle successful login without OTP
                        const { access_token, type, user, expires_in } = result;

                        localStorage.setItem('type', btoa(type));
                        localStorage.setItem('user', btoa(user));
                        localStorage.setItem('token', access_token);
                        localStorage.setItem('token_expired', expires_in);

                        setTimeout(() => {
                            setIsLoading(false);
                        }, 500);

                        if (type === 'vendor') {
                            router.visit(route('vendor.dashboard.index'));
                        } else if (type === 'ami') {
                            router.visit(route('ami.dashboard.index'));
                        }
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
            // position:
            //     'PT Demo Resources Indonesia Tbk previously known as PT Demo Energy, this company focuses on metallurgical coal mining, mineral processing, mining services, and renewable energy businesses. It envisions becoming a leading Indonesian mining and energy group. Through its subsidiaries, PT Demo Resources Indonesia Tbk is committed to achieving sustainable long-term growth.',
            // image: 'images/Slide Demo Minerals 3.jpg',
        },
    ];

    // const nextCarousel = () => {
    //     setcurrentCarousel((prev) => (prev + 1) % testimonials.length);
    // };

    // const prevCarousel = () => {
    //     setcurrentCarousel((prev) => (prev - 1 + testimonials.length) % testimonials.length);
    // };

    return (
        <GuestLayout>
            <Head title="Log in" />
            <div className="flex min-h-screen">
                {/* Testimonial Section */}
                <div className="relative hidden w-1/2 bg-black lg:block">
                    <div
                        className="absolute inset-0 bg-center bg-cover overflow-hidden transform scale-100"
                        style={{ backgroundImage: `url('images/background1.png')` }}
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

                    {/* <div className="absolute bottom-8 right-8 flex space-x-2">
          <button
            onClick={prevCarousel}
            className="flex h-10 w-10 items-center justify-center rounded-full border border-white/30 bg-black/30 text-white transition hover:bg-black/50"
          >
            <ChevronLeft size={20} />
          </button>
          <button
            onClick={nextCarousel}
            className="flex h-10 w-10 items-center justify-center rounded-full border border-white/30 bg-black/30 text-white transition hover:bg-black/50"
          >
            <ChevronRight size={20} />
          </button>
        </div> */}
                </div>

                {/* Sign Up Form */}
                <div className="flex w-full flex-col justify-center px-4 py-12 sm:px-6 lg:w-1/2 lg:px-8 ">
                    <div className="mx-auto w-full max-w-sm">
                        <div className="mb-8 flex justify-start">
                            {/* <div className="h-12 w-12 rounded-full bg-black"></div> */}
                            <Link href="/">
                                <ApplicationLogo color={'text-black'} isFullColorImg={true} isMobile={false} />
                            </Link>
                        </div>

                        <h2 className="mb-1 text-left text-2xl font-bold text-gray-900">Sign In</h2>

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
                                <button
                                    disabled={isLoading}
                                    // type="submit"
                                    className="flex w-full justify-center gap-2 rounded-md bg-[#043952] px-4 py-3 text-sm font-medium text-white shadow-sm hover:bg-[#043952] focus:outline-none focus:ring-2 focus:ring-[#043952] focus:ring-offset-2"
                                >
                                    {isLoading && <IconRefresh className="animate-spin" />}
                                    Login
                                </button>
                            </div>
                        </form>
                        <AlertDialog open={errorInvalid} onOpenChange={setErrorInvalid}>
                            <AlertDialogContent className="max-w-[400px] border-none">
                                <AlertDialogTitle></AlertDialogTitle>
                                <div className="p-4">
                                    <h2 className="text-xl font-semibold mb-2">Wrong Credentials</h2>
                                    <p>Please check your username and password.</p>
                                    <div className="mt-4 flex justify-end gap-2">
                                        {/* <AlertDialogCancel asChild>
                                                            <Button variant="secondary">Cancel</Button>
                                                        </AlertDialogCancel> */}
                                        <AlertDialogAction asChild>
                                            <Button variant="primary">Ok</Button>
                                        </AlertDialogAction>
                                    </div>
                                </div>
                            </AlertDialogContent>
                        </AlertDialog>
                    </div>
                </div>
            </div>
        </GuestLayout>
    );
}
