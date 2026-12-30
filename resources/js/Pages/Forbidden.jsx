import { Button } from '@heroui/react';
import { IconLock } from '@tabler/icons-react';
import { router } from '@inertiajs/react';

export default function Forbidden({ message = 'You do not have permission to access this page.' }) {
    return (
        <div className="flex flex-col items-center justify-center min-h-[60vh] gap-6 text-center px-4">
            <div className="flex flex-col items-center gap-3">
                <div className="w-20 h-20 rounded-full bg-red-100 flex items-center justify-center">
                    <IconLock size={40} className="text-red-500" />
                </div>
                <div>
                    <h1 className="text-6xl font-black text-red-500 leading-none">403</h1>
                    <h2 className="text-xl font-bold text-slate-700 mt-2">Access Forbidden</h2>
                </div>
            </div>
            <p className="text-slate-500 max-w-md text-sm">{message}</p>
            <div className="flex gap-3">
                <Button
                    variant="flat"
                    color="default"
                    onPress={() => window.history.back()}
                >
                    Go Back
                </Button>
                <Button
                    color="primary"
                    onPress={() => router.visit('/demo/dashboard')}
                >
                    Go to Dashboard
                </Button>
            </div>
        </div>
    );
}
