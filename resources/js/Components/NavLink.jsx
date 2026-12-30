import { Button, Link } from '@heroui/react';

// import { Link } from '@inertiajs/react';
import { cn } from '@/lib/utils';

export default function NavLink({ active = false, color = 'text-white', url = '#', title, icon: Icon, ...props }) {
    return (
        <Button
            as={Link}
            size="md"
            radius="md"
            variant="light"
            {...props}
            href={url}
            className={cn(
                active
                    ? 'bg-gradient-to-r from-[#0980B8] via-[#043952] to-[#043952] font-semibold text-white hover:text-white'
                    : 'text-muted-foreground hover:text-[#ffffff] hover:bg-gradient-to-r from-[#0980B8] via-[#043952] to-[#043952]',
                `flex items-center justify-start w-full gap-3 font-medium transition-all p-2 ${color}`,
            )}
        >
            <Icon className="h-4 w-4" />
            {title}
        </Button>
    );
}
