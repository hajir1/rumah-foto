import type { ComponentProps } from 'react';
import { cn } from '@/lib/utils';

/** Page width used by the Figma design: 1440px frame with 57px side gutters. */
export default function Container({ className, ...props }: ComponentProps<'div'>) {
    return (
        <div
            className={cn(
                'mx-auto w-full max-w-[1440px] px-5 sm:px-8 lg:px-[57px]',
                className,
            )}
            {...props}
        />
    );
}
