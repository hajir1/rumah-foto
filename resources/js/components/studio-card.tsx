import { Link } from '@inertiajs/react';
import Icon from '@/components/icon';
import type { Studio } from '@/types';

/** 311 × 419 studio card: photo, brown gradient, title and a "Lihat Studio" pill. */
export default function StudioCard({ studio }: { studio: Studio }) {
    return (
        <article className="group relative aspect-[311/419] overflow-hidden rounded-[10px] border border-brand bg-white">
            <img
                src={studio.image ?? undefined}
                alt={studio.name}
                loading="lazy"
                className="absolute inset-0 size-full object-cover transition-transform duration-500 group-hover:scale-105"
            />
            <div className="card-gradient absolute inset-x-0 bottom-0 h-[58.5%] rounded-b-[10px]" />
            <div className="absolute inset-x-0 bottom-[5%] flex flex-col items-center gap-[5px] px-4 text-center">
                <h3 className="text-xl leading-display font-bold text-white lg:text-[25px]">{studio.name}</h3>
                <Link
                    href={`/booking?studio=${studio.slug}`}
                    className="inline-flex h-8 w-[140px] items-center justify-center gap-0 rounded-2xl bg-brand-light pl-[11px] pr-[7px] text-[15px] leading-display font-medium text-white/90 transition-colors hover:bg-brand"
                    aria-label={`Lihat ${studio.name}`}
                >
                    <span className="flex-1 text-center">Lihat Studio</span>
                    <Icon name="nextLight" size={22} />
                </Link>
            </div>
        </article>
    );
}
