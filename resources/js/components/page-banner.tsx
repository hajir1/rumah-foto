import type { ReactNode } from 'react';
import Container from '@/components/container';
import SectionHeading from '@/components/section-heading';

type PageBannerProps = {
    title: string;
    description?: string;
    children?: ReactNode;
};

/** Top banner for inner pages, reusing the hero texture and section title style from the home design. */
export default function PageBanner({ title, description, children }: PageBannerProps) {
    return (
        <section className="relative overflow-hidden border-b border-brand/10">
            <img
                src="/images/bg-hero.webp"
                alt=""
                aria-hidden="true"
                className="pointer-events-none absolute inset-0 size-full object-cover opacity-15 mix-blend-luminosity"
            />
            <Container className="relative py-12 lg:py-[72px]">
                <SectionHeading as="h1" title={title} description={description} />
                {children}
            </Container>
        </section>
    );
}
