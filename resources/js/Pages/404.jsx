import { Button, Link } from '@heroui/react';

import { Head } from '@inertiajs/react';

export default function NotFound({ message }) {
    const encodedType = localStorage.getItem('type');

    const type = atob(encodedType);

    return (
        <div className="min-h-screen bg-gradient-to-br from-[#05374D] to-[#13848C] flex items-center justify-center p-4">
            <div className="absolute top-8 right-8 z-10">
                <img src="/images/Demo Geo Full Monochrome.png" alt="Demo Logo" className="h-20 opacity-90" />
            </div>
            <div className="absolute bottom-0 left-0 z-0">
                <img src="/images/background-sidebar.png" alt="Background" className="h-80 opacity-30" />
            </div>

            <div className="text-center">
                <Head title="404 Not Found" />
                <h1 className="text-6xl font-bold text-red-600">404</h1>
                <h2 className="mt-4 text-2xl font-semibold text-white">Page Not Found</h2>
                <p className="mt-2 text-lg text-white">{message}</p>
                <div className="mt-6">
                    <Button as={Link} href="/" variant="flat" className="bg-blue-600 text-white text-md" size="lg">
                        Go Back Home
                    </Button>
                </div>
            </div>
        </div>
    );
}
