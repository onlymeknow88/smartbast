import * as React from 'react';

import { cn } from '@/lib/utils';
import { Slot } from '@radix-ui/react-slot';
import { cva } from 'class-variance-authority';

const buttonVariants = cva(
    'inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-md text-sm font-medium transition-colors focus-visible:outline-none focus-visible:ring-ring focus-visible:ring-1 disabled:pointer-events-none disabled:opacity-50 [&_svg]:pointer-events-none [&_svg]:size-4 [&_svg]:shrink-0',
    {
        variants: {
            variant: {
                default: 'text-white bg-gradient-to-r from-gray-700 via-gray-800 to-gray-800',
                destructive: 'bg-destructive text-destructive-foreground shadow-sm hover:bg-destructive/90',
                outline: 'border border-input bg-background shadow-sm hover:bg-accent hover:text-accent-foreground',
                secondary: 'bg-secondary text-secondary-foreground shadow-sm hover:bg-secondary/80',
                ghost: 'hover:bg-accent hover:text-accent-foreground',
                link: 'text-[#043952] underline-offset-4 hover:underline',
                orange: 'text-white bg-gradient-to-r from-orange-500 via-orange-500 to-orange-500',
                red: 'text-white bg-gradient-to-r from-red-500 via-red-500 to-red-500',
                blue: 'text-white bg-gradient-to-r from-blue-500 via-blue-500 to-blue-500',
                green: 'text-white bg-gradient-to-r from-green-500 via-green-500 to-green-500',
                purple: 'text-white bg-gradient-to-r from-purple-500 via-purple-500 to-purple-500',
                blueDark:
                    'text-white bg-gradient-to-r from-[#043952] via-[#043952] to-[#043952] hover:bg-gradient-to-r hover:from-[#0980B8] hover:via-[#0980B8] hover:to-[#0980B8]',
                blueLight: 'text-white bg-gradient-to-r from-[#0980B8] via-[#0980B8] to-[#0980B8]',
                blueLight1: 'text-white bg-gradient-to-r from-[#5AA9AF] via-[#5AA9AF] to-[#5AA9AF]',
                orangeLight: 'text-black bg-gradient-to-r from-[#F2936B] via-[#F2936B] to-[#F2936B]',
            },
            size: {
                default: 'h-9 px-4 py-2',
                sm: 'h-8 rounded-md px-3 text-sm',
                lg: 'h-10 rounded-md px-8',
                xl: 'h-12 rounded-xl px-8',
                icon: 'h-7 w-7',
            },
        },
        defaultVariants: {
            variant: 'default',
            size: 'default',
        },
    },
);

const Button = React.forwardRef(({ className, variant, size, asChild = false, ...props }, ref) => {
    const Comp = asChild ? Slot : 'button';
    return <Comp className={cn(buttonVariants({ variant, size, className }))} ref={ref} {...props} />;
});
Button.displayName = 'Button';

export { Button, buttonVariants };
