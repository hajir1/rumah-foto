import { Head, usePage } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import Container from '@/components/container';
import PageBanner from '@/components/page-banner';
import { formatRupiah, whatsappLink } from '@/lib/format';
import { queryParam } from '@/lib/query';
import type { Category, Frame } from '@/types';

type FramesProps = {
    frames: Frame[];
    categories: Category[];
};

const SORTS = {
    recommended: 'Rekomendasi',
    cheapest: 'Harga terendah',
    priciest: 'Harga tertinggi',
} as const;

export default function Frames({ frames, categories }: FramesProps) {
    const { site } = usePage().props;
    const { url } = usePage();
    const [sort, setSort] = useState<keyof typeof SORTS>('recommended');

    const used = new Set(frames.map((frame) => frame.category));
    const filters = [{ slug: 'semua', name: 'Semua' }, ...categories.filter((category) => used.has(category.slug))];
    // The category lives in the URL (?kategori=kayu) so the sub-navigation can link to it.
    const requested = queryParam(url, 'kategori');
    const active = filters.some((filter) => filter.slug === requested) ? (requested as string) : 'semua';

    const visible = useMemo(() => {
        const list = active === 'semua' ? frames : frames.filter((frame) => frame.category === active);

        if (sort === 'cheapest') return [...list].sort((a, b) => a.price - b.price);
        if (sort === 'priciest') return [...list].sort((a, b) => b.price - a.price);

        return list;
    }, [frames, active, sort]);

    return (
        <>
            <Head title="Katalog Frame">
                <meta name="description" content="Katalog frame dan cetak foto Rumah Foto Malang: minimalis, kayu jati, klasik, dan kanvas galeri." />
            </Head>
            <PageBanner title="Frame Catalog" description="Bingkai hasil foto Anda di Rumah Foto. Semua frame bisa dipesan bersama sesi foto atau untuk foto Anda sendiri." />

            <Container className="py-[46px]">
                <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <h2 className="text-[22px] leading-display font-bold">
                        {active === 'semua' ? 'Semua frame' : `Frame ${filters.find((filter) => filter.slug === active)?.name}`}
                        <span className="ml-2 text-base font-medium text-brand/70">{visible.length} pilihan</span>
                    </h2>
                    <label className="flex items-center gap-2 text-sm font-bold">
                        Urutkan
                        <select
                            value={sort}
                            onChange={(event) => setSort(event.target.value as keyof typeof SORTS)}
                            className="h-10 rounded-[10px] border border-brand/30 bg-white px-3 font-medium"
                        >
                            {Object.entries(SORTS).map(([value, label]) => (
                                <option key={value} value={value}>
                                    {label}
                                </option>
                            ))}
                        </select>
                    </label>
                </div>

                <ul className="mt-[35px] grid gap-5 sm:grid-cols-2 lg:grid-cols-4 lg:gap-[28px]">
                    {visible.map((frame) => (
                        <li key={frame.id} className="flex flex-col overflow-hidden rounded-[10px] border border-brand bg-white">
                            <div className="aspect-square overflow-hidden bg-cream">
                                <img src={frame.image ?? undefined} alt={`Frame ${frame.name}`} loading="lazy" className="size-full object-cover" />
                            </div>
                            <div className="flex flex-1 flex-col p-4">
                                <p className="text-xs font-bold tracking-wide text-brand-light uppercase">
                                    {categories.find((category) => category.slug === frame.category)?.name ?? frame.category}
                                </p>
                                <h2 className="mt-1 text-xl leading-display font-bold">{frame.name}</h2>
                                <p className="mt-1 text-sm font-medium text-brand/70">
                                    {[frame.size, frame.material].filter(Boolean).join(' · ')}
                                </p>
                                {frame.description && <p className="mt-2 text-sm leading-[1.5] font-medium">{frame.description}</p>}
                                <div className="mt-auto flex items-center justify-between gap-3 pt-4">
                                    <span className="text-xl font-bold">{formatRupiah(frame.price)}</span>
                                    <a
                                        href={whatsappLink(site.whatsapp, `Halo Rumah Foto, saya ingin memesan frame ${frame.name} (${frame.size ?? ''}).`)}
                                        target="_blank"
                                        rel="noreferrer"
                                        className="inline-flex h-10 items-center rounded-[10px] bg-brand px-4 text-sm font-bold text-white hover:bg-brand-light"
                                    >
                                        Pesan
                                    </a>
                                </div>
                            </div>
                        </li>
                    ))}
                </ul>

                {visible.length === 0 && <p className="mt-10 text-center font-medium">Belum ada frame untuk kategori ini.</p>}

                <p className="mt-10 rounded-[10px] bg-cream p-5 text-center font-medium">
                    Ingin cetak dan bingkai foto dari sesi Anda? Sebutkan kode booking saat memesan agar kami siapkan bersama hasil foto.
                </p>
            </Container>
        </>
    );
}
