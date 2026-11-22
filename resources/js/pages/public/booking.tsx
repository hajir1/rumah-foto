import { Head, router, useForm } from '@inertiajs/react';
import { useEffect, useMemo, useRef, useState } from 'react';
import BookingCalendar from '@/components/booking/booking-calendar';
import ContactStep from '@/components/booking/contact-step';
import type { ContactForm } from '@/components/booking/contact-step';
import CustomizeStep from '@/components/booking/customize-step';
import PriceSummary from '@/components/booking/price-summary';
import QuizStep from '@/components/booking/quiz-step';
import SlotGrid from '@/components/booking/slot-grid';
import StepIndicator from '@/components/booking/step-indicator';
import Container from '@/components/container';
import Icon from '@/components/icon';
import PageBanner from '@/components/page-banner';
import PhotographerCard from '@/components/photographer-card';
import { calculateQuote, formatDate } from '@/lib/pricing';
import type {
    Addon,
    BookingConfig,
    CalendarData,
    MakeupArtist,
    QuizAnswers,
    QuizField,
    QuizQuestion,
    Recommendation,
    Photographer,
    Service,
    SlotsData,
    Theme,
} from '@/types';

type BookingProps = {
    services: Service[];
    photographers: Photographer[];
    themes: Theme[];
    addons: Addon[];
    questions: QuizQuestion[];
    makeupArtists: MakeupArtist[];
    holdMinutes: number;
    slotMinutes: number;
    studioCapacity: number;
    dpPercent: number;
    query: { layanan?: string; tema?: string; fotografer?: string; month?: string; date?: string };
    recommendation?: Recommendation | null;
    calendar: CalendarData | null;
    slots: SlotsData | null;
};

const STEPS = ['Kebutuhan', 'Racik paket', 'Fotografer & jadwal', 'Data & DP'];

function thisMonth(): string {
    const now = new Date();

    return `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}`;
}

const handles = (photographer: Photographer, service: Service) => photographer.services.length === 0 || photographer.services.includes(service.slug);

function initialConfig(services: Service[], themes: Theme[], query: BookingProps['query']): BookingConfig {
    const service = services.find((item) => item.slug === query.layanan) ?? services[0];
    const pkg = service.packages[0];

    return {
        service: service.slug,
        package: pkg.slug,
        location: service.locations[0],
        location_address: '',
        theme: (themes.find((item) => item.code === query.tema) ?? themes[0])?.code ?? null,
        photographer: query.fotografer ?? null,
        extra_slots: 0,
        people_count: Math.min(pkg.includedPeople, 4),
        print_count: pkg.includedPrints,
        mua_count: pkg.includedMua,
        costume_count: 0,
    };
}

export default function Booking(props: BookingProps) {
    const { services, photographers, themes, addons, questions, makeupArtists, holdMinutes, slotMinutes, studioCapacity, dpPercent, query } = props;
    const { recommendation = null, calendar, slots } = props;
    const [step, setStep] = useState(query.layanan || query.tema || query.fotografer ? 1 : 0);
    const [reachable, setReachable] = useState(step);
    const [answers, setAnswers] = useState<QuizAnswers>({});
    const [config, setConfig] = useState<BookingConfig>(() => initialConfig(services, themes, query));
    const [month, setMonth] = useState(query.month ?? thisMonth());
    const [date, setDate] = useState<string | null>(null);
    const [startTime, setStartTime] = useState<string | null>(null);
    const [loading, setLoading] = useState<string | null>(null);
    const topRef = useRef<HTMLDivElement>(null);

    const service = services.find((item) => item.slug === config.service) ?? services[0];
    const pkg = service.packages.find((item) => item.slug === config.package) ?? service.packages[0];
    const eligible = useMemo(() => photographers.filter((item) => handles(item, service)), [photographers, service]);
    const photographer = eligible.find((item) => item.slug === config.photographer) ?? null;
    const quote = useMemo(
        () => calculateQuote(service, pkg, photographer, addons, config, slotMinutes, dpPercent),
        [service, pkg, photographer, addons, config, slotMinutes, dpPercent],
    );

    const form = useForm<ContactForm>({ name: '', email: '', phone: '', notes: '', terms: false, consent_social: false });
    const errors = form.errors as Partial<Record<string, string>>;

    const goTo = (index: number) => {
        setStep(index);
        setReachable((value) => Math.max(value, index));
        topRef.current?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    };

    /** Partial reload: only the requested props are recomputed by the server. */
    const reload = (only: string[], params: Record<string, string | number>, key: string) => {
        setLoading(key);
        router.get('/booking', params, {
            only,
            preserveState: true,
            preserveScroll: true,
            replace: true,
            onFinish: () => setLoading(null),
        });
    };

    const scheduleParams = (overrides: Record<string, string | null> = {}) => {
        const params: Record<string, string> = { photographer: config.photographer ?? '', month };
        const merged = { ...params, ...(date ? { date } : {}), ...overrides };

        return Object.fromEntries(Object.entries(merged).filter(([, value]) => value)) as Record<string, string>;
    };

    // The schedule belongs to the photographer: pick one that takes this service.
    useEffect(() => {
        if (step === 2 && !photographer && eligible[0]) {
            setConfig((current) => ({ ...current, photographer: eligible[0].slug }));
        }
    }, [step, photographer, eligible]);

    // Load the calendar when the customer reaches the schedule step or switches photographer.
    useEffect(() => {
        if (step === 2 && photographer && (calendar?.photographer !== photographer.slug || calendar?.month !== month)) {
            reload(['calendar', 'slots'], scheduleParams(), 'calendar');
        }
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [step, photographer?.slug, month]);

    // A different studio or duration may invalidate the chosen start time.
    useEffect(() => {
        if (!startTime || !slots || slots.date !== date) return;

        const index = slots.slots.findIndex((slot) => slot.start === startTime);
        const fits =
            index >= 0 &&
            slots.slots.slice(index, index + quote.slotsNeeded).length === quote.slotsNeeded &&
            slots.slots.slice(index, index + quote.slotsNeeded).every((slot) => slot.status === 'available');

        if (!fits) setStartTime(null);
    }, [quote.slotsNeeded, slots, startTime, date]);

    const updateConfig = (patch: Partial<BookingConfig>) => {
        setConfig((current) => {
            const next = { ...current, ...patch };

            if (next.location === 'indoor' && next.people_count > studioCapacity) {
                next.people_count = studioCapacity;
            }

            // Another photographer has another schedule.
            if (patch.photographer && patch.photographer !== current.photographer) {
                setDate(null);
                setStartTime(null);
            }

            return next;
        });
    };

    const askRecommendation = (values: QuizAnswers) => {
        reload(['recommendation'], { ...(values as Record<string, string>) }, 'recommendation');
    };

    const useRecommendation = (packageSlug: string) => {
        if (!recommendation) return;

        const owner = services.find((item) => item.packages.some((candidate) => candidate.slug === packageSlug));
        const chosen = owner?.packages.find((candidate) => candidate.slug === packageSlug);
        const base = recommendation.config;

        setConfig({
            ...base,
            location_address: config.location_address,
            service: owner?.slug ?? base.service,
            package: packageSlug,
            print_count: Math.max(base.print_count, chosen?.includedPrints ?? 0),
            mua_count: Math.max(base.mua_count, chosen?.includedMua ?? 0),
        });
        goTo(1);
    };

    const chooseDate = (value: string) => {
        setDate(value);
        setStartTime(null);
        reload(['slots'], scheduleParams({ date: value }), 'slots');
    };

    const submit = () => {
        form.transform((data) => ({
            ...data,
            ...config,
            date,
            start_time: startTime,
            quiz_answers: Object.keys(answers).length ? answers : null,
        }));
        form.post('/booking', {
            preserveScroll: true,
            onError: (errors) => {
                if (errors.start_time && date) {
                    setStartTime(null);
                    goTo(2);
                    reload(['slots'], scheduleParams({ date }), 'slots');
                }
            },
        });
    };

    return (
        <>
            <Head title="Booking" />
            <PageBanner
                title="Booking Sesi Foto"
                description={`Jawab beberapa pertanyaan, racik paket, pilih fotografer dan jadwal, lalu bayar DP ${dpPercent}% saja.`}
            />

            <Container className="py-[46px]">
                <div ref={topRef} className="scroll-mt-32 lg:scroll-mt-40">
                    <StepIndicator steps={STEPS} current={step} reachable={reachable} onSelect={goTo} />
                </div>

                <div className="mt-8 rounded-[10px] bg-cream p-4 sm:p-6 lg:p-[46px]">
                    {step === 0 && (
                        <QuizStep
                            photographers={photographers}
                            themes={themes}
                            makeupArtists={makeupArtists}
                            questions={questions}
                            answers={answers}
                            onAnswer={(field: QuizField, value: string) => setAnswers((current) => ({ ...current, [field]: value }))}
                            onSubmit={askRecommendation}
                            loading={loading === 'recommendation'}
                            recommendation={recommendation}
                            services={services}
                            onUse={useRecommendation}
                            onSkip={() => goTo(1)}
                        />
                    )}

                    {step === 1 && (
                        <CustomizeStep
                            services={services}
                            themes={themes}
                            makeupArtists={makeupArtists}
                            addons={addons}
                            config={config}
                            onChange={updateConfig}
                            service={service}
                            pkg={pkg}
                            quote={quote}
                            slotMinutes={slotMinutes}
                            studioCapacity={studioCapacity}
                            onNext={() => goTo(2)}
                        />
                    )}

                    {step === 2 && (
                        <div className="space-y-8">
                        <section aria-labelledby="pilih-fotografer">
                            <h3 id="pilih-fotografer" className="text-[20px] leading-display font-bold lg:text-[22px]">
                                1. Pilih Owner atau tim fotografer
                            </h3>
                            <p className="mt-1 font-medium text-brand/70">
                                Lihat contoh hasil fotonya. Tanggal dan jam yang tersedia di bawah mengikuti jadwal Owner atau tim yang dipilih.
                            </p>
                            <div className="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                                {eligible.map((item) => (
                                    <PhotographerCard
                                        key={item.slug}
                                        photographer={item}
                                        selected={item.slug === photographer?.slug}
                                        onSelect={() => updateConfig({ photographer: item.slug })}
                                    />
                                ))}
                            </div>
                        </section>
                        <div className="grid gap-8 lg:grid-cols-[minmax(0,380px)_minmax(0,1fr)]">
                            <div className="space-y-4">
                                <h3 className="text-[20px] leading-display font-bold lg:text-[22px]">
                                    2. Pilih tanggal{photographer && ` · ${photographer.name}`}
                                </h3>
                                <BookingCalendar
                                    calendar={calendar}
                                    month={month}
                                    selectedDate={date}
                                    loading={loading === 'calendar'}
                                    onMonthChange={setMonth}
                                    onSelect={chooseDate}
                                />
                                <PriceSummary quote={quote} />
                            </div>
                            <div>
                                <h3 className="text-[20px] leading-display font-bold lg:text-[22px]">
                                    {date ? `3. Jam tersedia · ${formatDate(date)}` : '3. Jam tersedia'}
                                </h3>
                                <div className="mt-4">
                                    <SlotGrid
                                        data={slots && slots.photographer === photographer?.slug && slots.date === date ? slots : null}
                                        slotsNeeded={quote.slotsNeeded}
                                        slotMinutes={slotMinutes}
                                        startTime={startTime}
                                        loading={loading === 'slots'}
                                        onSelect={setStartTime}
                                    />
                                </div>
                                {errors.start_time && (
                                    <p role="alert" className="mt-3 rounded-md bg-red-50 p-3 text-sm font-medium text-red-700">
                                        {errors.start_time}
                                    </p>
                                )}
                                <div className="mt-6 flex justify-between gap-4">
                                    <button type="button" onClick={() => goTo(1)} className="font-bold underline-offset-4 hover:underline">
                                        Ubah paket
                                    </button>
                                    <button
                                        type="button"
                                        disabled={!date || !startTime}
                                        onClick={() => goTo(3)}
                                        className="inline-flex h-[52px] items-center gap-2 rounded-[10px] bg-brand px-6 font-bold text-white hover:bg-brand-light disabled:opacity-40"
                                    >
                                        Lanjut isi data
                                        <Icon name="nextLight" size={22} />
                                    </button>
                                </div>
                            </div>
                        </div>
                        </div>
                    )}

                    {step === 3 && date && startTime && photographer && (
                        <ContactStep
                            data={form.data}
                            errors={errors}
                            processing={form.processing}
                            setData={(key, value) => form.setData(key, value as never)}
                            onSubmit={submit}
                            service={service}
                            pkg={pkg}
                            config={config}
                            photographer={photographer}
                            theme={themes.find((item) => item.code === config.theme) ?? null}
                            quote={quote}
                            date={date}
                            startTime={startTime}
                            holdMinutes={holdMinutes}
                        />
                    )}
                </div>
            </Container>
        </>
    );
}
