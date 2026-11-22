import { Head } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import Container from '@/components/container';
import PageBanner from '@/components/page-banner';
import PhotoLightbox from '@/components/photo-lightbox';
import { useLightbox } from '@/hooks/use-lightbox';
import { cn } from '@/lib/utils';
import type { Category, GalleryItem } from '@/types';

type GalleryProps = {
    categories: Category[];
    items: GalleryItem[];
};

export default function Gallery({ categories, items }: GalleryProps) {
    const [active, setActive] = useState<string>('semua');

    const visible = useMemo(
        () => (active === 'semua' ? items : items.filter((item) => item.category === active)),
        [active, items],
    );
    const lightbox = useLightbox(visible.length);

    const filters = [{ slug: 'semua', name: 'Semua' }, ...categories];

    return (
        <>
            <Head title="Galeri" />
            <PageBanner
                title="Gallery"
                description="Setiap foto memiliki cerita. Intip deretan momen berharga yang pernah tercipta di sini."
            />

            <Container className="py-[46px]">
                <div role="group" aria-label="Filter kategori" className="flex flex-wrap justify-center gap-3">
                    {filters.map((filter) => (
                        <button
                            key={filter.slug}
                            type="button"
                            onClick={() => setActive(filter.slug)}
                            aria-pressed={active === filter.slug}
                            className={cn(
                                'h-10 rounded-full border border-brand px-5 text-[15px] font-medium transition-colors',
                                active === filter.slug ? 'bg-brand text-white' : 'text-brand hover:bg-brand/10',
                            )}
                        >
                            {filter.name}
                        </button>
                    ))}
                </div>

                <ul className="mt-[35px] columns-2 gap-[14px] sm:columns-3 lg:columns-4">
                    {visible.map((item, index) => (
                        <li key={item.id} className="mb-[14px] break-inside-avoid">
                            <button
                                type="button"
                                onClick={() => lightbox.open(index)}
                                className="group block w-full overflow-hidden rounded-[10px] bg-placeholder"
                                aria-label={`Perbesar foto ${item.title}`}
                            >
                                <img
                                    src={item.image}
                                    alt={item.title}
                                    loading="lazy"
                                    className="w-full transition-transform duration-500 group-hover:scale-105"
                                />
                            </button>
                        </li>
                    ))}
                </ul>

                {visible.length === 0 && (
                    <p className="mt-10 text-center font-medium">Belum ada foto untuk kategori ini.</p>
                )}
            </Container>

            <PhotoLightbox photos={visible} index={lightbox.index} onClose={lightbox.close} onStep={lightbox.step} />
        </>
    );
}
