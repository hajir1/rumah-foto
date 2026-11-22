import copyright from '@/assets/icons/copyright.svg';
import heroBadge from '@/assets/icons/hero-badge.svg';
import instagram from '@/assets/icons/instagram.svg';
import linkedin from '@/assets/icons/linkedin.svg';
import next from '@/assets/icons/next.svg';
import nextLight from '@/assets/icons/next2.svg';
import nextLarge from '@/assets/icons/next3.svg';
import profile from '@/assets/icons/profile.svg';
import tiktok from '@/assets/icons/tiktok.svg';
import whatsapp from '@/assets/icons/wa.svg';
import { cn } from '@/lib/utils';

/** Icons exported from the Figma file, keyed by name. */
const icons = {
    copyright,
    heroBadge,
    instagram,
    linkedin,
    next,
    nextLight,
    nextLarge,
    profile,
    tiktok,
    whatsapp,
} as const;

export type IconName = keyof typeof icons;

type IconProps = {
    name: IconName;
    size: number;
    className?: string;
};

export default function Icon({ name, size, className }: IconProps) {
    return (
        <img
            src={icons[name]}
            alt=""
            aria-hidden="true"
            width={size}
            height={size}
            className={cn('shrink-0', className)}
            style={{ width: size, height: size }}
        />
    );
}
