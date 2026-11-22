import { Link, usePage } from '@inertiajs/react';
import Container from '@/components/container';
import Icon from '@/components/icon';
import type { IconName } from '@/components/icon';
import { whatsappLink } from '@/lib/format';

const columns = [
    {
        title: 'Tentang Rumah Foto',
        links: [
            { href: '/tentang', label: 'Tentang Kami' },
            { href: '/galeri', label: 'Galeri' },
            { href: '/layanan', label: 'Layanan' },
            { href: '/frame', label: 'Katalog Frame' },
            { href: '/cafe', label: 'Piyee Cafe' },
            { href: '/kontak', label: 'Lokasi Kami' },
        ],
    },
    {
        title: 'Bantuan',
        links: [
            { href: '/booking', label: 'Booking' },
            { href: '/kontak', label: 'Kontak' },
            { href: '/faq', label: 'FAQ' },
            { href: '/testimoni', label: 'Testimoni' },
        ],
    },
];

export default function SiteFooter() {
    const { site } = usePage().props;

    const socials: { name: IconName; label: string; href: string }[] = [
        { name: 'instagram', label: 'Instagram', href: site.instagram },
        { name: 'tiktok', label: 'TikTok', href: site.tiktok },
        { name: 'whatsapp', label: 'WhatsApp', href: whatsappLink(site.whatsapp) },
        { name: 'linkedin', label: 'LinkedIn', href: site.linkedin },
    ];

    return (
        <footer className="bg-brand text-white">
            <Container className="grid gap-10 pt-11 pb-9 lg:grid-cols-[1fr_auto] lg:gap-x-[34px] lg:gap-y-[22px] lg:pt-[46px] lg:pb-[27px]">
                <div className="flex justify-center lg:justify-start lg:pl-[133px] lg:pt-[26px]">
                    <img
                        src="/images/logo.webp"
                        alt="Rumah Foto"
                        width={177}
                        height={141}
                        loading="lazy"
                        className="h-[110px] w-auto lg:h-[141px]"
                    />
                </div>

                <div className="grid grid-cols-2 gap-6 text-base lg:flex lg:gap-[34px] lg:pr-8 lg:text-[20px]">
                    {columns.map((column) => (
                        <div key={column.title} className="lg:w-[222px] lg:last:w-[160px]">
                            <h2 className="leading-display font-bold">{column.title}</h2>
                            <ul className="mt-4 leading-[1.25] font-medium lg:mt-5">
                                {column.links.map((link) => (
                                    <li key={link.label}>
                                        <Link href={link.href} className="hover:underline">
                                            {link.label}
                                        </Link>
                                    </li>
                                ))}
                            </ul>
                        </div>
                    ))}
                </div>

                <div className="flex flex-col-reverse items-center gap-5 lg:col-span-2 lg:flex-row lg:justify-between lg:pl-[29px] lg:pr-[31px]">
                    <p className="flex items-center gap-1 text-sm font-medium leading-display lg:text-[20px]">
                        <Icon name="copyright" size={24} className="size-5 lg:size-6" />
                        <span className='text-base'>{new Date().getFullYear()} Rumah Foto. Hak cipta dilindungi.</span>
                    </p>
                    <ul className="flex items-center gap-[13px]">
                        {socials.map((social) => (
                            <li key={social.name}>
                                <a
                                    href={social.href}
                                    target="_blank"
                                    rel="noreferrer"
                                    aria-label={social.label}
                                    className="block transition-opacity hover:opacity-80"
                                >
                                    <Icon name={social.name} size={24} />
                                </a>
                            </li>
                        ))}
                    </ul>
                </div>
            </Container>
        </footer>
    );
}
