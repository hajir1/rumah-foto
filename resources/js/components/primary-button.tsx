import { Link } from '@inertiajs/react';
import type { ReactNode } from 'react';
import Icon from '@/components/icon';
import { cn } from '@/lib/utils';

type PrimaryButtonProps = {
    href: string;
    children: ReactNode;
    className?: string;
    external?: boolean;
};

/** Filled brown variant of the hero button, for main calls to action on inner pages. */
export default function PrimaryButton({ href, children, className, external = false }: PrimaryButtonProps) {
    const classes = cn(
        'inline-flex h-[52px] min-w-[204px] items-center justify-center gap-[10px] rounded-[10px] bg-brand px-5 text-[15px] leading-display font-bold text-white transition-colors hover:bg-brand-light',
        className,
    );

    const content = (
        <>
            <span>{children}</span>
            <Icon name="nextLight" size={22} />
        </>
    );

    return external ? (
        <a href={href} target="_blank" rel="noreferrer" className={classes}>
            {content}
        </a>
    ) : (
        <Link href={href} className={classes}>
            {content}
        </Link>
    );
}
