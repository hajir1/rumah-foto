import { useEffect, useRef, useState } from 'react';
import Icon from '@/components/icon';
import ImageSlider from '@/components/image-slider';
import MakeupArtistList from '@/components/makeup-artist-list';
import { Avatar } from '@/components/photographer-card';
import { formatRupiah } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { MakeupArtist, Photographer, QuizAnswers, QuizField, QuizQuestion, Recommendation, Service, Theme } from '@/types';

type QuizStepProps = {
    questions: QuizQuestion[];
    answers: QuizAnswers;
    onAnswer: (field: QuizField, value: string) => void;
    /** Receives the answers including the one just given (state updates are not visible yet). */
    onSubmit: (answers: QuizAnswers) => void;
    loading: boolean;
    recommendation: Recommendation | null;
    services: Service[];
    photographers: Photographer[];
    themes: Theme[];
    makeupArtists: MakeupArtist[];
    onUse: (packageSlug: string) => void;
    onSkip: () => void;
};

export default function QuizStep({
    questions,
    answers,
    onAnswer,
    onSubmit,
    loading,
    recommendation,
    services,
    photographers,
    themes,
    makeupArtists,
    onUse,
    onSkip,
}: QuizStepProps) {
    const [index, setIndex] = useState(0);
    // Outdoor occasions skip the theme question.
    const visible = questions.filter((item) => !item.skipFor?.includes(answers.occasion ?? ''));
    const question = visible[Math.min(index, visible.length - 1)];
    const answered = (field: QuizField) => answers[field] !== undefined && answers[field] !== '';
    const complete = visible.every((item) => answered(item.id));
    const last = index >= visible.length - 1;

    const findPackage = (slug: string) => {
        for (const service of services) {
            const pkg = service.packages.find((item) => item.slug === slug);
            if (pkg) return { service, pkg };
        }

        return null;
    };

    const next = () => (last ? onSubmit(answers) : setIndex(index + 1));

    // Picking an answer moves on by itself after a short pause, so the choice is visible first.
    const advanceTimer = useRef<number | undefined>(undefined);
    useEffect(() => () => window.clearTimeout(advanceTimer.current), []);

    const choose = (field: QuizField, value: string) => {
        onAnswer(field, value);
        const nextAnswers = { ...answers, [field]: value };
        // An outdoor occasion removes the theme question, so count with the answers as they will be.
        const upcoming = questions.filter((item) => !item.skipFor?.includes(nextAnswers.occasion ?? ''));
        const position = upcoming.findIndex((item) => item.id === field);
        const isLast = position >= upcoming.length - 1;
        const allAnswered = upcoming.every((item) => nextAnswers[item.id] !== undefined && nextAnswers[item.id] !== '');

        window.clearTimeout(advanceTimer.current);
        advanceTimer.current = window.setTimeout(() => {
            if (!isLast) {
                setIndex(position + 1);
            } else if (allAnswered) {
                onSubmit(nextAnswers);
            }
        }, 250);
    };

    if (recommendation && complete) {
        const primary = findPackage(recommendation.package);
        const theme = themes.find((item) => item.code === recommendation.config.theme);
        const photographer = photographers.find((item) => item.slug === recommendation.config.photographer);
        const location = recommendation.config.location === 'outdoor' ? 'Outdoor' : 'Indoor';

        return (
            <div className="grid gap-8 lg:grid-cols-[minmax(0,1fr)_minmax(0,420px)]">
                <div>
                    <p className="text-sm font-bold tracking-wide text-brand-light uppercase">Rekomendasi untuk Anda</p>
                    {primary && (
                        <article className="mt-3 overflow-hidden rounded-[10px] border border-brand bg-white">
                            <div className="relative aspect-[16/7]">
                                <img src={theme?.images[0] ?? primary.service.image ?? undefined} alt="" className="size-full object-cover" />
                                <div className="card-gradient absolute inset-0" />
                                <div className="absolute inset-x-0 bottom-0 p-5 text-white">
                                    <p className="text-sm font-medium text-brand-muted">
                                        {primary.service.name} · {location}
                                        {theme && ` · Tema ${theme.name}`}
                                    </p>
                                    <h3 className="text-[28px] leading-display font-bold lg:text-[35px]">{primary.pkg.name}</h3>
                                </div>
                                <span className="absolute top-4 right-4 rounded-full bg-white px-3 py-1 text-sm font-bold text-brand">
                                    {recommendation.match}% cocok
                                </span>
                            </div>
                            <div className="p-5">
                                <ul className="space-y-2">
                                    {recommendation.reasons.map((reason) => (
                                        <li key={reason} className="flex gap-2 font-medium">
                                            <span aria-hidden="true" className="text-brand-light">
                                                ✓
                                            </span>
                                            {reason}
                                        </li>
                                    ))}
                                </ul>
                                {photographer && (
                                    <div className="mt-4 flex items-center gap-3 rounded-[10px] bg-cream p-3">
                                        <Avatar photographer={photographer} className="size-10 text-sm" />
                                        <p className="text-sm font-medium">
                                            Fotografer disarankan: <strong>{photographer.name}</strong>
                                            <span className="block text-brand/70">Bisa diganti di langkah jadwal.</span>
                                        </p>
                                    </div>
                                )}
                                <div className="mt-5 flex flex-wrap items-center justify-between gap-4">
                                    <p>
                                        <span className="block text-sm font-medium text-brand/70">Estimasi total</span>
                                        <span className="text-[26px] font-bold">{formatRupiah(recommendation.total)}</span>
                                        <span className="block text-sm font-medium text-brand/70">DP sekarang {formatRupiah(recommendation.dp)}</span>
                                    </p>
                                    <button
                                        type="button"
                                        onClick={() => onUse(recommendation.package)}
                                        className="inline-flex h-[52px] items-center gap-2 rounded-[10px] bg-brand px-6 font-bold text-white hover:bg-brand-light"
                                    >
                                        Pakai & sesuaikan
                                        <Icon name="nextLight" size={22} />
                                    </button>
                                </div>
                            </div>
                        </article>
                    )}

                    {recommendation.alternatives.length > 0 && (
                        <div className="mt-6">
                            <p className="font-bold">Alternatif lain</p>
                            <div className="mt-3 grid gap-3 sm:grid-cols-2">
                                {recommendation.alternatives.map((alternative) => {
                                    const found = findPackage(alternative.package);
                                    if (!found) return null;

                                    return (
                                        <button
                                            key={alternative.package}
                                            type="button"
                                            onClick={() => onUse(alternative.package)}
                                            className="rounded-[10px] border border-brand/30 bg-white p-4 text-left transition-colors hover:border-brand"
                                        >
                                            <span className="block text-sm font-medium text-brand/70">{found.service.name}</span>
                                            <span className="block font-bold">{found.pkg.name}</span>
                                            <span className="mt-1 block text-sm font-medium">
                                                {formatRupiah(found.pkg.price)} · {alternative.match}% cocok
                                            </span>
                                        </button>
                                    );
                                })}
                            </div>
                        </div>
                    )}

                    <div className="mt-6 flex flex-wrap gap-4 text-sm font-bold">
                        <button type="button" className="underline underline-offset-4" onClick={() => setIndex(0)}>
                            Ubah jawaban
                        </button>
                        <button type="button" className="underline underline-offset-4" onClick={onSkip}>
                            Pilih paket sendiri
                        </button>
                    </div>
                    <p className="mt-6 text-xs font-medium text-brand/60">
                        Rekomendasi dari model {recommendation.model.name} (scikit-learn), akurasi validasi {recommendation.model.accuracy}%.
                    </p>
                </div>

                <aside aria-labelledby="faq-otomatis" className="rounded-[10px] bg-white p-5">
                    <h3 id="faq-otomatis" className="text-lg font-bold">
                        Jawaban untuk pilihan Anda
                    </h3>
                    <div className="mt-3 divide-y divide-brand/10">
                        {recommendation.faqs.map((faq) => (
                            <details key={faq.question} className="group py-3" open={faq === recommendation.faqs[0]}>
                                <summary className="flex cursor-pointer list-none items-start justify-between gap-3 font-bold [&::-webkit-details-marker]:hidden">
                                    {faq.question}
                                    <span aria-hidden="true" className="transition-transform group-open:rotate-45">
                                        +
                                    </span>
                                </summary>
                                <p className="mt-2 text-sm leading-[1.5] font-medium text-brand/80">{faq.answer}</p>
                            </details>
                        ))}
                    </div>
                </aside>
            </div>
        );
    }

    return (
        <div className={cn('mx-auto', question.id === 'style' ? 'max-w-[900px]' : 'max-w-[760px]')}>
            <div className="flex items-center justify-between text-sm font-bold text-brand/70">
                <span>
                    Pertanyaan {index + 1} dari {visible.length}
                </span>
                <button type="button" onClick={onSkip} className="underline underline-offset-4">
                    Lewati, pilih sendiri
                </button>
            </div>
            <h3 className="mt-3 text-[26px] leading-display font-bold lg:text-[35px]">{question.title}</h3>
            {question.hint && <p className="mt-2 font-medium text-brand/70">{question.hint}</p>}

            {question.type === 'choice' && question.options.some((option) => option.images?.length) ? (
                <div role="radiogroup" aria-label={question.title} className="mt-6 grid gap-4 sm:grid-cols-2">
                    {question.options.map((option) => {
                        const selected = answers[question.id] === option.value;

                        return (
                            <div
                                key={option.value}
                                className={cn(
                                    'overflow-hidden rounded-[10px] border-2 bg-white transition-colors',
                                    selected ? 'border-brand' : 'border-transparent ring-1 ring-brand/20',
                                )}
                            >
                                <div onClick={() => choose(question.id, option.value)} className="cursor-pointer">
                                    <ImageSlider images={option.images ?? []} alt={`Contoh tema ${option.label}`} aspect="aspect-[4/3]" rounded="rounded-none" />
                                </div>
                                <button
                                    type="button"
                                    role="radio"
                                    aria-checked={selected}
                                    onClick={() => choose(question.id, option.value)}
                                    className="flex w-full items-center justify-between gap-3 p-4 text-left"
                                >
                                    <span>
                                        <span className="block text-lg font-bold">{option.label}</span>
                                        {option.description && <span className="block text-sm font-medium text-brand/70">{option.description}</span>}
                                    </span>
                                    <span
                                        aria-hidden="true"
                                        className={cn(
                                            'grid size-7 shrink-0 place-items-center rounded-full border-2 text-sm font-bold',
                                            selected ? 'border-brand bg-brand text-white' : 'border-brand/30',
                                        )}
                                    >
                                        {selected ? '✓' : ''}
                                    </span>
                                </button>
                            </div>
                        );
                    })}
                </div>
            ) : question.type === 'choice' ? (
                <div role="radiogroup" aria-label={question.title} className="mt-6 grid gap-3 sm:grid-cols-2">
                    {question.options.map((option) => {
                        const selected = answers[question.id] === option.value;

                        return (
                            <button
                                key={option.value}
                                type="button"
                                role="radio"
                                aria-checked={selected}
                                onClick={() => choose(question.id, option.value)}
                                className={cn(
                                    'flex min-h-14 items-center rounded-[10px] border px-5 py-3 text-left font-bold transition-colors',
                                    selected ? 'border-brand bg-brand text-white' : 'border-brand/30 bg-white hover:border-brand',
                                )}
                            >
                                {option.label}
                            </button>
                        );
                    })}
                </div>
            ) : (
                <div className="mt-6 flex flex-wrap items-center gap-3">
                    {[1, 2, 4, 6, 10, 15, 25, 50, 100].map((value) => (
                        <button
                            key={value}
                            type="button"
                            onClick={() => choose(question.id, String(value))}
                            className={cn(
                                'h-12 min-w-12 rounded-full border px-4 font-bold',
                                answers[question.id] === String(value) ? 'border-brand bg-brand text-white' : 'border-brand/30 bg-white',
                            )}
                        >
                            {value}
                        </button>
                    ))}
                    <label className="flex items-center gap-2 font-medium">
                        atau
                        <input
                            type="number"
                            min={question.min}
                            max={question.max}
                            value={answers[question.id] ?? ''}
                            onChange={(event) => onAnswer(question.id, event.target.value)}
                            className="h-12 w-24 rounded-[10px] border border-brand/30 bg-white px-3 font-bold focus:border-brand focus:outline-none"
                            aria-label="Jumlah orang"
                        />
                        orang
                    </label>
                </div>
            )}

            {question.id === 'mua' && <MakeupArtistList artists={makeupArtists} className="mt-6" />}

            <div className="mt-8 flex items-center justify-between">
                <button
                    type="button"
                    onClick={() => setIndex(Math.max(0, index - 1))}
                    disabled={index === 0}
                    className="font-bold underline-offset-4 hover:underline disabled:opacity-30"
                >
                    Kembali
                </button>
                <button
                    type="button"
                    onClick={next}
                    disabled={!answered(question.id) || loading || (last && !complete)}
                    className="inline-flex h-[52px] items-center gap-2 rounded-[10px] bg-brand px-6 font-bold text-white hover:bg-brand-light disabled:opacity-40"
                >
                    {last ? (loading ? 'Menghitung…' : 'Lihat rekomendasi') : 'Lanjut'}
                    <Icon name="nextLight" size={22} />
                </button>
            </div>
        </div>
    );
}
