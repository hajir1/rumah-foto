import { Link } from '@inertiajs/react';
import type { ReactNode } from 'react';
import Icon from '@/components/icon';
import { cn } from '@/lib/utils';

type OutlineButtonProps = {
    href: string;
    children: ReactNode;
    className?: string;
    external?: boolean;
};

/** Bordered 204 × 52 button with a chevron, as in the Figma hero. */
export default function OutlineButton({ href, children, className, external = false }: OutlineButtonProps) {
    const classes = cn(
        'group inline-flex h-[52px] min-w-[204px] items-center justify-center gap-[10px] rounded-[10px] border border-brand px-4 text-[15px] leading-display font-medium text-brand transition-colors hover:bg-brand hover:text-white',
        className,
    );

    const content = (
        <>
            <span>{children}</span>
            <Icon name="next" size={24} className="transition group-hover:brightness-0 group-hover:invert" />
        </>
    );

    if (external) {
        return (
            <a href={href} target="_blank" rel="noreferrer" className={classes}>
                {content}
            </a>
        );
    }

    return (
        <Link href={href} className={classes}>
            {content}
        </Link>
    );
}
