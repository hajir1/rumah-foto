import { Link } from '@inertiajs/react';
import Icon from '@/components/icon';
import type { Service } from '@/types';

/** 397 × 506 service card with a white pill label, as in the Figma "Our Services" row. */
export default function ServiceCard({ service }: { service: Service }) {
    return (
        <Link
            href={`/layanan#${service.slug}`}
            className="group relative block aspect-[397/506] overflow-hidden rounded-[10px] bg-white"
        >
            <img
                src={service.image ?? undefined}
                alt=""
                loading="lazy"
                className="absolute inset-0 size-full object-cover transition-transform duration-500 group-hover:scale-105"
            />
            <div className="card-gradient absolute inset-x-0 bottom-0 h-[63.9%] rounded-b-[10px]" />
            <span className="absolute top-4 left-4 rounded-full bg-white/90 px-3 py-1 text-xs font-bold text-brand">
                {service.locations.length > 1 ? 'Indoor & outdoor' : service.locations[0] === 'outdoor' ? 'Outdoor' : 'Indoor'}
            </span>
            <span className="absolute inset-x-0 bottom-[6.5%] flex justify-center px-[6%]">
                <span className="inline-flex h-[54px] max-w-full items-center gap-0 rounded-[25px] bg-white pl-3 pr-2 text-xl leading-display font-bold text-brand lg:text-[18px]">
                    <span className="truncate px-1">{service.name}</span>
                    <Icon name="nextLarge" size={30} />
                </span>
            </span>
        </Link>
    );
}
