import { Head, usePage } from '@inertiajs/react';
import { useMemo } from 'react';
import Container from '@/components/container';
import OutlineButton from '@/components/outline-button';
import PageBanner from '@/components/page-banner';
import PhotoLightbox from '@/components/photo-lightbox';
import { useLightbox } from '@/hooks/use-lightbox';
import { queryParam } from '@/lib/query';
import type { CafePhoto, Category } from '@/types';

type CafeProps = {
    photos: CafePhoto[];
    categories: Category[];
};

export default function Cafe({ photos, categories }: CafeProps) {
    const { site } = usePage().props;
    const { url } = usePage();
    const requested = queryParam(url, 'kategori');
    const active = categories.some((category) => category.slug === requested) ? requested : null;

    const visible = useMemo(() => (active ? photos.filter((photo) => photo.category === active) : photos), [active, photos]);
    const lightbox = useLightbox(visible.length);

    return (
        <>
            <Head title="Piyee Cafe">
                <meta name="description" content="Piyee, cafe di Rumah Foto Malang. Intip foto cafe, suasana, dan menu kami." />
            </Head>
            <PageBanner title="Piyee" description="Cafe di Rumah Foto. Ngopi sebelum atau sesudah sesi foto, terbuka juga untuk umum." />

            <Container className="py-[46px]">
                <div className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <h2 className="text-[22px] leading-display font-bold">{categories.find((category) => category.slug === active)?.name ?? 'Semua foto'}</h2>
                    <p className="text-sm font-medium text-brand/80">
                        Buka {site.openingHours.map((hours) => `${hours.day} ${hours.time}`).join(' · ')}
                    </p>
                </div>

                <ul className="mt-[35px] columns-1 gap-[14px] sm:columns-2 lg:columns-3">
                    {visible.map((photo, index) => (
                        <li key={photo.id} className="mb-[14px] break-inside-avoid">
                            <button
                                type="button"
                                onClick={() => lightbox.open(index)}
                                className="group relative block w-full overflow-hidden rounded-[10px] bg-placeholder"
                                aria-label={`Perbesar foto ${photo.title}`}
                            >
                                <img
                                    src={photo.image ?? undefined}
                                    alt={photo.title}
                                    loading="lazy"
                                    className="w-full transition-transform duration-500 group-hover:scale-105"
                                />
                                <span className="absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/60 to-transparent p-4 pt-10 text-left font-bold text-white">
                                    {photo.title}
                                </span>
                            </button>
                        </li>
                    ))}
                </ul>

                {visible.length === 0 && <p className="mt-10 text-center font-medium">Belum ada foto untuk kategori ini.</p>}

                <section aria-labelledby="kunjungi-piyee" className="mt-12 grid gap-6 rounded-[10px] bg-cream p-6 sm:grid-cols-[1fr_auto] sm:items-center lg:p-8">
                    <div>
                        <h2 id="kunjungi-piyee" className="text-[24px] leading-display font-bold lg:text-[28px]">
                            Mampir ke Piyee
                        </h2>
                        <p className="mt-2 font-medium text-brand/80">{site.address}</p>
                        <p className="mt-1 font-medium text-brand/80">Sedang menunggu giliran foto? Pesan di kasir dan tunjukkan kode booking Anda.</p>
                    </div>
                    <OutlineButton href={site.mapsUrl} external>
                        Lihat lokasi
                    </OutlineButton>
                </section>
            </Container>

            <PhotoLightbox photos={visible} index={lightbox.index} onClose={lightbox.close} onStep={lightbox.step} />
        </>
    );
}
