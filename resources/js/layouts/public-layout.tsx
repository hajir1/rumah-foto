import type { ReactNode } from 'react';
import SiteFooter from '@/components/site-footer';
import SiteHeader from '@/components/site-header';

export default function PublicLayout({ children }: { children: ReactNode }) {
    return (
        <div className="flex min-h-screen flex-col bg-white text-brand">
            <a
                href="#konten"
                className="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 focus:rounded focus:bg-white focus:px-3 focus:py-2"
            >
                Lewati ke konten
            </a>
            <SiteHeader />
            <main id="konten" className="flex-1">
                {children}
            </main>
            <SiteFooter />
        </div>
    );
}
