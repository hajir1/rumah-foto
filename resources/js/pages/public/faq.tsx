import { Head, usePage } from '@inertiajs/react';
import Container from '@/components/container';
import PageBanner from '@/components/page-banner';
import PrimaryButton from '@/components/primary-button';
import { whatsappLink } from '@/lib/format';
import type { Faq as FaqItem } from '@/types';

export default function Faq({ faqs }: { faqs: FaqItem[] }) {
    const { site } = usePage().props;

    return (
        <>
            <Head title="FAQ" />
            <PageBanner title="FAQ" description="Pertanyaan yang sering ditanyakan seputar sesi foto di Rumah Foto." />

            <Container className="max-w-[977px] py-[46px]">
                <div className="space-y-3">
                    {faqs.map((faq) => (
                        <details key={faq.id} className="group rounded-[10px] border border-brand bg-white">
                            <summary className="flex cursor-pointer list-none items-center justify-between gap-4 px-5 py-4 text-lg font-bold [&::-webkit-details-marker]:hidden">
                                {faq.question}
                                <span
                                    aria-hidden="true"
                                    className="flex size-8 shrink-0 items-center justify-center rounded-full bg-brand text-white transition-transform group-open:rotate-45"
                                >
                                    +
                                </span>
                            </summary>
                            <p className="px-5 pb-5 leading-[1.5] font-medium text-brand/85">{faq.answer}</p>
                        </details>
                    ))}
                </div>

                <div className="mt-12 rounded-[10px] bg-cream p-6 text-center">
                    <p className="text-lg font-bold">Masih punya pertanyaan?</p>
                    <PrimaryButton href={whatsappLink(site.whatsapp)} external className="mt-4">
                        Tanya Admin
                    </PrimaryButton>
                </div>
            </Container>
        </>
    );
}
