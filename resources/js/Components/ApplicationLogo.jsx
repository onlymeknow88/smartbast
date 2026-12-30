import { cn } from '@/lib/utils';
import { Link } from '@inertiajs/react';

export default function ApplicationLogo({
    color = 'text-white',
    url = '#',
    size = 'w-[80px]',
    colorBg = 'bg-[#063D56]', // Added but unused; consider removing if unnecessary
    isFullColorImg = false, // Default value added
    isTitle = true,
    isMobile = false,
}) {
    return (
        <Link href={url} className={`flex gap-2 ${isMobile ? 'flex-col items-start' : 'flex-row items-center'}`}>
            {/* Conditional Rendering of Logo */}
            {isFullColorImg ? (
                <img src="/images/Demo Geo Logo - Full Color 1.png" alt="logo" className={cn(size)} />
            ) : (
                <img src="/images/Demo Geo Monochrome - Full Color.png" alt="logo" className={cn(size)} />
            )}

            {/* Optional Title Section */}
            {isTitle && (
                <div className="flex flex-col">
                    <span className={cn('font-bold leading-none', color)}>Document Approval</span>
                    <span className={cn('text-xs font-medium', color)}>Demo</span>
                </div>
            )}
        </Link>
    );
}
