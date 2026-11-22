import { Link } from '@inertiajs/react';
import Icon from '@/components/icon';
import ImageSlider from '@/components/image-slider';
import type { Theme } from '@/types';

/** Theme with a slider of example photos, so customers see what each theme looks like. */
export default function ThemeCard({ theme }: { theme: Theme }) {
    return (
        <article className="overflow-hidden rounded-[10px] border border-brand bg-white">
            <ImageSlider images={theme.images} alt={`Contoh tema ${theme.name}`} aspect="aspect-[4/5]" rounded="rounded-none" />
            <div className="p-4">
                <h3 className="text-xl leading-display font-bold">{theme.name}</h3>
                {theme.tagline && <p className="mt-1 text-sm font-medium text-brand/70">{theme.tagline}</p>}
                <Link
                    href={`/booking?tema=${theme.code}`}
                    className="mt-3 inline-flex h-8 items-center gap-1 rounded-2xl bg-brand-light pr-[7px] pl-[11px] text-[15px] font-medium text-white/90 transition-colors hover:bg-brand"
                >
                    Pakai tema ini
                    <Icon name="nextLight" size={22} />
                </Link>
            </div>
        </article>
    );
}
