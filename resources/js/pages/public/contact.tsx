import { Head, usePage } from '@inertiajs/react';
import Container from '@/components/container';
import Icon from '@/components/icon';
import type { IconName } from '@/components/icon';
import PageBanner from '@/components/page-banner';
import PrimaryButton from '@/components/primary-button';
import { whatsappLink } from '@/lib/format';

export default function Contact() {
    const { site } = usePage().props;

    const channels: { icon: IconName; label: string; value: string; href: string }[] = [
        { icon: 'whatsapp', label: 'WhatsApp & info pricelist', value: `+${site.whatsapp}`, href: whatsappLink(site.whatsapp, 'Halo Rumah Foto, saya ingin info pricelist.') },
        { icon: 'instagram', label: 'Instagram', value: '@rumahfoto', href: site.instagram },
        { icon: 'tiktok', label: 'TikTok', value: '@rumahfoto', href: site.tiktok },
    ];

    return (
        <>
            <Head title="Kontak & Lokasi" />
            <PageBanner title="Kontak & Lokasi" description="Kami senang membantu merencanakan sesi foto Anda." />

            <Container className="grid gap-10 py-[46px] lg:grid-cols-[minmax(0,1fr)_minmax(0,660px)] lg:gap-[57px]">
                <div>
                    <h2 className="text-[26px] leading-display font-bold lg:text-[35px]">Hubungi kami</h2>
                    <ul className="mt-6 space-y-3">
                        {channels.map((channel) => (
                            <li key={channel.icon}>
                                <a
                                    href={channel.href}
                                    target="_blank"
                                    rel="noreferrer"
                                    className="flex items-center gap-4 rounded-[10px] bg-brand px-5 py-4 text-white transition-colors hover:bg-brand-light"
                                >
                                    <Icon name={channel.icon} size={24} />
                                    <span className="flex-1">
                                        <span className="block text-sm font-medium text-brand-muted">{channel.label}</span>
                                        <span className="block font-bold">{channel.value}</span>
                                    </span>
                                    <Icon name="nextLight" size={22} />
                                </a>
                            </li>
                        ))}
                    </ul>

                    <h2 className="mt-10 text-[26px] leading-display font-bold lg:text-[35px]">Jam operasional</h2>
                    <dl className="mt-5 divide-y divide-brand/15 rounded-[10px] border border-brand">
                        {site.openingHours.map((row) => (
                            <div key={row.day} className="flex justify-between px-5 py-3 font-medium">
                                <dt>{row.day}</dt>
                                <dd className="font-bold">{row.time}</dd>
                            </div>
                        ))}
                    </dl>

                    <p className="mt-8 leading-[1.5] font-medium">
                        Kami juga menerima kolaborasi dan sponsor acara. Ceritakan rencana Anda lewat WhatsApp.
                    </p>
                </div>

                <div>
                    <div className="overflow-hidden rounded-[10px] border border-brand">
                        <iframe
                            title="Peta lokasi Rumah Foto"
                            src={`https://maps.google.com/maps?q=${encodeURIComponent(site.address)}&output=embed`}
                            loading="lazy"
                            referrerPolicy="no-referrer-when-downgrade"
                            className="aspect-[4/3] w-full"
                        />
                    </div>
                    <p className="mt-4 font-bold">Rumah Foto by Jay Tan Photography</p>
                    <p className="mt-1 leading-[1.5] font-medium">{site.address}</p>
                    <PrimaryButton href={site.mapsUrl} external className="mt-5">
                        Buka di Google Maps
                    </PrimaryButton>
                </div>
            </Container>
        </>
    );
}
