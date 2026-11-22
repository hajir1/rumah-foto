import { Head } from '@inertiajs/react';
import Container from '@/components/container';
import OutlineButton from '@/components/outline-button';
import PageBanner from '@/components/page-banner';
import type { Testimonial } from '@/types';

function Stars({ rating }: { rating: number }) {
    return (
        <p className="flex gap-1" aria-label={`Rating ${rating} dari 5`}>
            {Array.from({ length: 5 }, (_, index) => (
                <svg key={index} width="20" height="20" viewBox="0 0 24 24" aria-hidden="true">
                    <path
                        d="M12 2.5l2.9 6 6.6.9-4.8 4.6 1.2 6.5L12 17.4l-5.9 3.1 1.2-6.5L2.5 9.4l6.6-.9L12 2.5z"
                        className={index < rating ? 'fill-brand' : 'fill-placeholder'}
                    />
                </svg>
            ))}
        </p>
    );
}

export default function Testimonials({ testimonials }: { testimonials: Testimonial[] }) {
    return (
        <>
            <Head title="Testimoni" />
            <PageBanner title="Testimoni" description="Cerita dari mereka yang sudah mengabadikan momen bersama kami." />

            <Container className="py-[46px]">
                <ul className="grid gap-5 sm:grid-cols-2 lg:grid-cols-3 lg:gap-[21px]">
                    {testimonials.map((item) => (
                        <li key={item.id} className="flex flex-col rounded-[10px] border border-brand bg-white p-6">
                            <Stars rating={item.rating} />
                            <blockquote className="mt-4 flex-1 text-lg leading-[1.45] font-medium">“{item.content}”</blockquote>
                            <p className="mt-5 font-bold">{item.name}</p>
                        </li>
                    ))}
                </ul>

                <div className="mt-12 flex flex-col items-center gap-4 rounded-[10px] bg-cream p-6 text-center">
                    <p className="text-lg font-bold">Sudah foto di Rumah Foto?</p>
                    <p className="max-w-[580px] font-medium">Formulir kirim testimoni akan tersedia di halaman ini.</p>
                    <OutlineButton href="/booking">Pesan Sesi Berikutnya</OutlineButton>
                </div>
            </Container>
        </>
    );
}
