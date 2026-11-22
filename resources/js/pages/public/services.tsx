import { Head } from '@inertiajs/react';
import Container from '@/components/container';
import PageBanner from '@/components/page-banner';
import PrimaryButton from '@/components/primary-button';
import SectionHeading from '@/components/section-heading';
import ThemeCard from '@/components/theme-card';
import { formatRupiah } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { Service, Theme } from '@/types';

type ServicesProps = {
    services: Service[];
    themes: Theme[];
};

export default function Services({ services, themes }: ServicesProps) {
    return (
        <>
            <Head title="Layanan & Harga" />
            <PageBanner
                title="Our Services"
                description="Ragam layanan fotografi profesional untuk mengabadikan setiap momen berharga Anda."
            />

            <Container className="flex flex-col gap-16 py-[46px] lg:gap-[72px]">
                {services.map((service, index) => (
                    <section
                        key={service.slug}
                        id={service.slug}
                        className={cn(
                            'grid scroll-mt-32 lg:scroll-mt-40 items-start gap-8 lg:gap-[57px]',
                            index % 2 === 1
                                ? 'lg:grid-cols-[minmax(0,1fr)_minmax(0,397px)]'
                                : 'lg:grid-cols-[minmax(0,397px)_minmax(0,1fr)]',
                        )}
                    >
                        <div
                            className={cn(
                                'relative aspect-[397/300] overflow-hidden rounded-[10px] lg:aspect-[397/506]',
                                index % 2 === 1 && 'lg:order-last',
                            )}
                        >
                            <img src={service.image ?? undefined} alt="" loading="lazy" className="size-full object-cover" />
                            <div className="card-gradient absolute inset-x-0 bottom-0 h-1/2" />
                        </div>

                        <div>
                            <p className="text-sm font-bold tracking-wide text-brand-light uppercase">
                                {service.locations.length > 1
                                    ? 'Indoor atau outdoor'
                                    : service.locations[0] === 'outdoor'
                                      ? 'Outdoor · di lokasi Anda'
                                      : 'Indoor · di studio'}
                                {service.locations.includes('outdoor') && service.outdoorFee > 0 && ` · transport ${formatRupiah(service.outdoorFee)}`}
                            </p>
                            <h2 className="mt-1 text-[30px] leading-display font-bold lg:text-[45px]">{service.name}</h2>
                            <p className="mt-3 max-w-[580px] text-base leading-[1.25] font-medium lg:text-[20px]">
                                {service.description}
                            </p>

                            <ul className="mt-7 grid gap-4 sm:grid-cols-3">
                                {service.packages.map((item) => (
                                    <li
                                        key={item.name}
                                        className="flex flex-col rounded-[10px] border border-brand bg-white p-5"
                                    >
                                        <h3 className="text-lg leading-display font-bold">{item.name}</h3>
                                        <p className="mt-1 text-sm font-medium text-brand/75">{item.duration}</p>
                                        <p className="mt-4 text-[22px] leading-display font-bold">
                                            {formatRupiah(item.price)}
                                        </p>
                                        <ul className="mt-4 flex-1 space-y-1.5 text-sm font-medium">
                                            {item.facilities.map((facility) => (
                                                <li key={facility} className="flex gap-2">
                                                    <span aria-hidden="true">•</span>
                                                    {facility}
                                                </li>
                                            ))}
                                        </ul>
                                    </li>
                                ))}
                            </ul>

                            <PrimaryButton href={`/booking?layanan=${service.slug}`} className="mt-7">
                                Pesan {service.name}
                            </PrimaryButton>
                        </div>
                    </section>
                ))}
            </Container>

            <section className="bg-cream py-[46px]">
                <Container>
                    <SectionHeading
                        title="Tema Studio"
                        description="Untuk sesi indoor, pilih tema set studio. Geser foto untuk melihat contoh hasilnya."
                    />
                    <div className="mt-[35px] grid grid-cols-2 gap-4 lg:grid-cols-4 lg:gap-[28px]">
                        {themes.map((theme) => (
                            <ThemeCard key={theme.code} theme={theme} />
                        ))}
                    </div>
                </Container>
            </section>
        </>
    );
}
