export type QuizOption = { value: string; label: string; description?: string | null; images?: string[] };

type QuestionBase = { id: QuizField; title: string; hint?: string; skipFor?: string[] };

export type QuizQuestion =
    | (QuestionBase & { type: 'choice'; options: QuizOption[] })
    | (QuestionBase & { type: 'number'; min: number; max: number });

export type QuizField = 'occasion' | 'people' | 'style' | 'budget' | 'mua' | 'prints';

export type QuizAnswers = Partial<Record<QuizField, string>>;

/** What the customer composes in the calculator (snake_case: posted as-is to the server). */
export type BookingConfig = {
    service: string;
    package: string;
    location: 'indoor' | 'outdoor';
    location_address: string;
    theme: string | null;
    photographer: string | null;
    extra_slots: number;
    people_count: number;
    print_count: number;
    mua_count: number;
    costume_count: number;
};

export type Recommendation = {
    package: string;
    match: number;
    reasons: string[];
    alternatives: { package: string; match: number }[];
    config: Omit<BookingConfig, 'location_address'>;
    total: number;
    dp: number;
    faqs: { question: string; answer: string }[];
    model: { name: string; accuracy: number; trained_at: string };
};

export type QuoteLine = {
    key: string;
    label: string;
    quantity: number;
    unitPrice: number;
    amount: number;
};

export type Quote = {
    lines: QuoteLine[];
    total: number;
    dp: number;
    balance: number;
    dpPercent: number;
    sessionMinutes: number;
    costumeMinutes: number;
    studioMinutes: number;
    slotsNeeded: number;
    prepMinutes: number;
    totalMinutes: number;
};

export type CalendarDay = { date: string; available: boolean; reason: string | null };

export type CalendarData = { photographer: string; month: string; days: CalendarDay[] };

export type Slot = { start: string; end: string; status: 'available' | 'booked' | 'past' };

export type SlotsData = { photographer: string; date: string; reason: string | null; slots: Slot[] };
