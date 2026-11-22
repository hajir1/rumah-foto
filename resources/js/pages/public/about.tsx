import { Head } from '@inertiajs/react';
import Container from '@/components/container';
import OutlineButton from '@/components/outline-button';
import PageBanner from '@/components/page-banner';
import SectionHeading from '@/components/section-heading';
import PhotographerCard from '@/components/photographer-card';
import type { Photographer } from '@/types';

const highlights = [
    { value: '2000', label: 'Berdiri sebagai Jay Tan Photography' },
    { value: '2014', label: 'Berganti nama menjadi Rumah Foto' },
    { value: '4', label: 'Tema studio indoor' },
];

export default function About({ photographers }: { photographers: Photographer[] }) {
    return (
        <>
            <Head title="Tentang Kami" />
            <PageBanner title="Tentang Kami" description="House of photography di Kota Malang sejak tahun 2000." />

            <Container className="grid items-center gap-10 py-[46px] lg:grid-cols-[minmax(0,580px)_minmax(0,660px)] lg:justify-between">
                <div className="space-y-5 text-base leading-[1.5] font-medium lg:text-[18px]">
                    <h2 className="text-[30px] leading-display font-bold lg:text-[45px]">Cerita Rumah Foto</h2>
                    <p>
                        Rumah Foto awalnya bernama Jay Tan Photography, didirikan pada tahun 2000 oleh Jay Tan yang juga
                        menjadi fotografer utama di studio ini. Pada tahun 2014 namanya berganti menjadi Rumah Foto, agar
                        bukan hanya satu orang yang menjadi fotografer, tetapi siapa pun yang mampu memotret bisa berkarya
                        di studio ini.
                    </p>
                    <p>
                        Kami melayani berbagai jenis foto: keluarga, pas foto, wedding, pre-sweet seventeen, ulang tahun,
                        maternity, personal, hingga foto outdoor dan acara. Kami juga menyediakan pembuatan album, cetak
                        foto, serta jual beli bingkai.
                    </p>
                    <div className="flex flex-wrap gap-4 pt-2">
                        <OutlineButton href="/galeri">Lihat Galeri</OutlineButton>
                        <OutlineButton href="/kontak">Lokasi Kami</OutlineButton>
                    </div>
                </div>
                <img
                    src="/images/gallery/family-vintage.webp"
                    alt="Foto keluarga dengan properti kamera vintage di studio Rumah Foto"
                    loading="lazy"
                    className="aspect-[660/500] w-full rounded-[10px] object-cover"
                />
            </Container>

            <section className="bg-brand py-[46px] text-white">
                <Container>
                    <dl className="grid gap-8 text-center sm:grid-cols-3">
                        {highlights.map((item) => (
                            <div key={item.label}>
                                <dt className="sr-only">{item.label}</dt>
                                <dd className="text-[48px] leading-display font-bold lg:text-[65px]">{item.value}</dd>
                                <dd className="mt-2 font-medium text-brand-muted">{item.label}</dd>
                            </div>
                        ))}
                    </dl>
                </Container>
            </section>

            <section className="py-[46px]">
                <Container>
                    <SectionHeading
                        title="Owner & Team"
                        description="Sesi foto ditangani langsung oleh Owner atau salah satu tim fotografer kami. Lihat contoh hasilnya dan pilih sendiri saat booking."
                    />
                    <div className="mt-[35px] grid gap-4 sm:grid-cols-2 lg:grid-cols-4 lg:gap-[28px]">
                        {photographers.map((photographer) => (
                            <PhotographerCard key={photographer.slug} photographer={photographer} />
                        ))}
                    </div>
                </Container>
            </section>
        </>
    );
}
