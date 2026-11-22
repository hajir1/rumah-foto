import { Link, usePage } from '@inertiajs/react';
import { useEffect, useRef } from 'react';
import Container from '@/components/container';
import Icon from '@/components/icon';
import { queryParam } from '@/lib/query';
import { cn } from '@/lib/utils';

type Section = 'studio' | 'frame' | 'cafe';

type SubLink = { href: string; label: string; active: boolean };

export const sections: { key: Section; href: string; label: string }[] = [
    { key: 'studio', href: '/', label: 'Studio' },
    { key: 'frame', href: '/frame', label: 'Frame' },
    { key: 'cafe', href: '/cafe', label: 'Cafe' },
];

export const studioLinks = [
    { href: '/', label: 'Beranda' },
    { href: '/layanan', label: 'Layanan' },
    { href: '/galeri', label: 'Galeri' },
    { href: '/booking', label: 'Booking' },
    { href: '/testimoni', label: 'Testimoni' },
    { href: '/faq', label: 'FAQ' },
    { href: '/tentang', label: 'Tentang Kami' },
    { href: '/kontak', label: 'Kontak' },
];

function sectionOf(path: string): Section {
    if (path.startsWith('/frame')) return 'frame';
    if (path.startsWith('/cafe')) return 'cafe';

    return 'studio';
}

/**
 * Two-level navigation: the main bar switches between the three businesses
 * (Studio, Frame, Cafe) and the bar below lists the pages of the active one.
 *
 * The main bar scrolls away with the page, while the sub menu stays stuck
 * to the top of the viewport. The sub menu is a sibling of <header> (not a
 * child), because `sticky` only works within its parent's box.
 */
export default function SiteHeader() {
    const { url, props } = usePage();
    const path = url.split('?')[0];
    const section = sectionOf(path);
    const category = queryParam(url, 'kategori');
    const subnav = useRef<HTMLUListElement>(null);

    const subLinks: SubLink[] =
        section === 'studio'
            ? studioLinks.map((item) => ({
                  ...item,
                  active: item.href === '/' ? path === '/' : path.startsWith(item.href),
              }))
            : [
                  { href: `/${section}`, label: section === 'frame' ? 'Semua frame' : 'Semua foto', active: !category },
                  ...(props.nav?.[section] ?? []).map((item) => ({
                      href: `/${section}?kategori=${item.slug}`,
                      label: item.name,
                      active: category === item.slug,
                  })),
              ];

    // Keep the active sub-link visible when the bar scrolls sideways on phones.
    useEffect(() => {
        subnav.current?.querySelector('[aria-current="page"]')?.scrollIntoView({ block: 'nearest', inline: 'center' });
    }, [url]);

    return (
        <>
            <header>
                <div className="bg-brand text-white">
                    <Container className="flex h-[64px] items-center gap-4 lg:h-[88px]">
                        <Link href="/" className="shrink-0" aria-label="Rumah Foto, ke beranda">
                            <img src="/images/logo.webp" alt="Rumah Foto" width={83} height={65} className="h-[42px] w-auto lg:h-[60px]" />
                        </Link>

                        <nav aria-label="Menu utama" className="ml-auto">
                            <ul className="flex items-center gap-1 sm:gap-2 lg:gap-4">
                                {sections.map((item) => {
                                    const active = item.key === section;

                                    return (
                                        <li key={item.key}>
                                            <Link
                                                href={item.href}
                                                aria-current={active ? 'true' : undefined}
                                                className={cn(
                                                    'relative inline-flex h-10 items-center rounded-full px-3 text-[15px] transition-colors sm:px-4 lg:h-11 lg:px-6 lg:text-[19px]',
                                                    active ? 'bg-white font-bold text-brand' : 'font-medium text-brand-muted hover:text-white',
                                                )}
                                            >
                                                {item.label}
                                            </Link>
                                        </li>
                                    );
                                })}
                            </ul>
                        </nav>

                        {/* <Link
                            href="/booking"
                            className="-mr-1 hidden size-10 shrink-0 items-center justify-center rounded-full transition-opacity hover:opacity-80 sm:inline-flex lg:ml-6"
                            aria-label="Booking sesi foto"
                        >
                            <Icon name="profile" size={30} className="p-[3.75px]" />
                        </Link> */}
                    </Container>
                </div>
            </header>

            <nav
                aria-label={`Menu ${sections.find((item) => item.key === section)?.label}`}
                className="sticky top-0 z-40 border-b border-brand/10 bg-cream text-brand"
            >
                <Container>
                    <ul
                        ref={subnav}
                        className="-mx-2 flex h-[48px] items-center gap-1 overflow-x-auto [scrollbar-width:none] lg:h-[52px] lg:gap-2 [&::-webkit-scrollbar]:hidden"
                    >
                        {subLinks.map((item) => (
                            <li key={item.href} className="shrink-0">
                                <Link
                                    href={item.href}
                                    preserveScroll={section !== 'studio'}
                                    aria-current={item.active ? 'page' : undefined}
                                    className={cn(
                                        'relative inline-flex h-[48px] items-center px-2 text-[14px] whitespace-nowrap transition-colors lg:h-[52px] lg:px-3 lg:text-[15px]',
                                        item.active
                                            ? 'font-bold after:absolute after:inset-x-2 after:bottom-0 after:h-[3px] after:rounded-full after:bg-brand'
                                            : 'font-medium text-brand/75 hover:text-brand',
                                    )}
                                >
                                    {item.label}
                                </Link>
                            </li>
                        ))}
                        {section === 'studio' && (
                            <li className="ml-auto hidden shrink-0 pl-4 lg:block">
                                <Link href="/booking" className="inline-flex h-9 items-center rounded-[10px] bg-brand px-4 text-sm font-bold text-white hover:bg-brand-light">
                                    Pesan sesi foto
                                </Link>
                            </li>
                        )}
                    </ul>
                </Container>
            </nav>
        </>
    );
}
