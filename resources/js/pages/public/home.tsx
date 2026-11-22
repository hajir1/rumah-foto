import { Head, Link } from '@inertiajs/react';
import Container from '@/components/container';
import GalleryMosaic from '@/components/gallery-mosaic';
import Icon from '@/components/icon';
import OutlineButton from '@/components/outline-button';
import SectionHeading from '@/components/section-heading';
import ServiceCard from '@/components/service-card';
import { formatRupiah } from '@/lib/format';
import type { CafePhoto, Frame, GalleryItem, Service } from '@/types';

type HomeProps = {
    services: Service[];
    gallery: GalleryItem[];
    promos: { frames: Frame[]; cafe: CafePhoto[] };
};

export default function Home({ services, gallery, promos }: HomeProps) {
    const cheapestFrame = promos.frames.length ? Math.min(...promos.frames.map((frame) => frame.price)) : null;

    return (
        <>
            <Head title="Studio Foto di Malang">
                <meta
                    name="description"
                    content="Rumah Foto, studio dan fotografer di Malang untuk sweet seventeen, keluarga, wedding, lamaran, event, dan dokumenter. Ada katalog frame dan cafe. Pesan online, cukup DP 30%."
                />
            </Head>

            {/* Hero */}
            <section className="relative overflow-hidden">
                <img
                    src="/images/bg-hero.webp"
                    alt=""
                    aria-hidden="true"
                    className="pointer-events-none absolute inset-0 size-full object-cover opacity-15 mix-blend-luminosity"
                />
                <Container className="relative grid items-center gap-10 py-10 lg:min-h-[675px] lg:grid-cols-[minmax(0,580px)_minmax(0,660px)] lg:justify-between lg:gap-[clamp(40px,6.2vw,89px)] lg:py-[46px]">
                    <div className="leading-display font-bold">
                        <h1>
                            <span className="block text-[clamp(34px,4.5vw,65px)]">Capture every</span>
                            <span className="block text-[clamp(68px,9vw,130px)]">Moment</span>
                            <span className="mt-[0.22em] block text-[clamp(24px,3.125vw,45px)]">in a Single Frame</span>
                        </h1>
                        <p className="mt-6 max-w-[580px] text-base leading-[1.25] font-medium sm:text-lg lg:mt-[28px] lg:text-[20px]">
                            Simpan hangatnya momen terbaik Anda dan biarkan setiap detik berharga diukir menjadi kenangan
                            abadi yang tak pernah pudar, diabadikan sempurna bersama Rumah Foto.
                        </p>
                        <div className="mt-7 flex flex-wrap gap-4 sm:gap-[35px] lg:mt-[28px]">
                            <OutlineButton href="/layanan">Layanan Kami</OutlineButton>
                            <OutlineButton href="/booking">Pesan Sekarang</OutlineButton>
                        </div>
                    </div>

                    <div className="relative mx-auto w-full max-w-[660px] lg:mx-0">
                        <img
                            src="/images/hero.webp"
                            alt="Potret perempuan bergaun memegang bola kaca bercahaya di tengah hutan"
                            width={660}
                            height={583}
                            fetchPriority="high"
                            className="aspect-[660/583] w-full rounded-[10px] object-cover"
                        />
                        <Icon
                            name="heroBadge"
                            size={49}
                            className="absolute top-[5%] right-[5%] size-[34px] rotate-180 sm:size-[49px]"
                        />
                    </div>
                </Container>
            </section>

            {/* Services: photography is chosen by service, indoor or outdoor */}
            <section className="relative overflow-hidden py-[46px]">
                <img
                    src="/images/bg-services.webp"
                    alt=""
                    aria-hidden="true"
                    loading="lazy"
                    className="pointer-events-none absolute inset-0 size-full object-cover object-bottom opacity-15 mix-blend-luminosity"
                />
                <Container className="relative">
                    <SectionHeading
                        title="Our Services"
                        description="Pilih layanan sesuai momen Anda: di studio dengan beragam tema, atau fotografer kami datang ke lokasi."
                    />
                    <div className="-mx-5 mt-[35px] flex snap-x snap-mandatory scroll-px-5 gap-4 overflow-x-auto px-5 pb-2 sm:mx-auto sm:grid sm:max-w-[1233px] sm:grid-cols-2 sm:overflow-visible sm:px-0 sm:pb-0 lg:grid-cols-3 lg:gap-[21px]">
                        {services.map((service) => (
                            <div key={service.slug} className="w-[78%] shrink-0 snap-start sm:w-auto">
                                <ServiceCard service={service} />
                            </div>
                        ))}
                    </div>
                    <div className="mt-8 flex justify-center">
                        <OutlineButton href="/layanan">Semua layanan</OutlineButton>
                    </div>
                </Container>
            </section>

            {/* Frame & cafe promotion */}
            <section className="py-[46px]">
                <Container>
                    <SectionHeading
                        title="More at Rumah Foto"
                        description="Bukan hanya studio. Bingkai hasil foto Anda, lalu bersantai di Piyee, cafe kami."
                    />
                    <div className="mt-[35px] grid gap-5 lg:grid-cols-2 lg:gap-[28px]">
                        <Link href="/frame" className="group relative block overflow-hidden rounded-[10px] bg-[#e9dfd2] aspect-[4/5] sm:aspect-[16/10]">
                            <div className="absolute inset-x-0 top-0 grid h-[62%] grid-cols-3 grid-rows-2 gap-1.5 p-1.5 sm:h-full">
                                {promos.frames.slice(0, 4).map((frame, index) => (
                                    <img
                                        key={frame.id}
                                        src={frame.image ?? undefined}
                                        alt=""
                                        loading="lazy"
                                        className={`size-full rounded-[8px] object-cover transition-transform duration-500 group-hover:scale-[1.03] ${index === 0 ? 'col-span-2 row-span-2' : ''} ${index === 3 ? 'hidden' : ''}`}
                                    />
                                ))}
                            </div>
                            <div className="absolute inset-x-0 bottom-0 h-[72%] bg-gradient-to-t from-brand via-brand/85 to-transparent" />
                            <div className="absolute inset-x-0 bottom-0 p-5 text-white sm:p-7">
                                <p className="text-sm font-bold tracking-wide text-brand-muted uppercase">Frame & cetak</p>
                                <h3 className="mt-1 text-[28px] leading-display font-bold sm:text-[40px]">Bingkai momen Anda</h3>
                                <p className="mt-2 max-w-[460px] font-medium text-white/90">
                                    Minimalis, kayu jati, klasik emas, hingga kanvas galeri
                                    {cheapestFrame !== null && `, mulai ${formatRupiah(cheapestFrame)}`}.
                                </p>
                                <span className="mt-4 inline-flex h-11 items-center gap-1 rounded-[25px] bg-white pr-2 pl-4 font-bold text-brand">
                                    Lihat katalog frame
                                    <Icon name="next" size={26} />
                                </span>
                            </div>
                        </Link>

                        <Link href="/cafe" className="group relative block overflow-hidden rounded-[10px] bg-brand aspect-[4/5] sm:aspect-[16/10]">
                            <div className="absolute inset-x-0 top-0 grid h-[62%] grid-cols-2 grid-rows-2 gap-1.5 p-1.5 sm:h-full sm:grid-cols-4 sm:grid-rows-1">
                                {promos.cafe.slice(0, 4).map((item) => (
                                    <img
                                        key={item.id}
                                        src={item.image ?? undefined}
                                        alt=""
                                        loading="lazy"
                                        className="size-full rounded-[8px] object-cover transition-transform duration-500 group-hover:scale-[1.03]"
                                    />
                                ))}
                            </div>
                            <div className="absolute inset-x-0 bottom-0 h-[72%] bg-gradient-to-t from-brand via-brand/85 to-transparent" />
                            <div className="absolute inset-x-0 bottom-0 p-5 text-white sm:p-7">
                                <p className="text-sm font-bold tracking-wide text-brand-muted uppercase">Cafe di Rumah Foto</p>
                                <h3 className="mt-1 text-[28px] leading-display font-bold sm:text-[40px]">Piyee</h3>
                                <p className="mt-2 max-w-[460px] font-medium text-white/90">
                                    Tempat ngopi dan bersantai sebelum atau sesudah sesi foto. Intip suasana dan menunya.
                                </p>
                                <span className="mt-4 inline-flex h-11 items-center gap-1 rounded-[25px] bg-white pr-2 pl-4 font-bold text-brand">
                                    Lihat foto Piyee
                                    <Icon name="next" size={26} />
                                </span>
                            </div>
                        </Link>
                    </div>
                </Container>
            </section>

            {/* Gallery */}
            <section className="pb-[46px]">
                <Container>
                    <SectionHeading
                        title="Gallery"
                        description="Setiap foto memiliki cerita. Intip deretan momen berharga yang pernah tercipta di sini."
                    />
                    <div className="mt-[35px]">
                        <GalleryMosaic items={gallery} />
                    </div>
                </Container>
            </section>
        </>
    );
}
