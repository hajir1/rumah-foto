import { cn } from '@/lib/utils';
import type { CalendarData } from '@/types';

type BookingCalendarProps = {
    calendar: CalendarData | null;
    month: string; // YYYY-MM
    selectedDate: string | null;
    loading: boolean;
    onMonthChange: (month: string) => void;
    onSelect: (date: string) => void;
};

const WEEKDAYS = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
const monthName = new Intl.DateTimeFormat('id-ID', { month: 'long', year: 'numeric' });

function shiftMonth(month: string, delta: number): string {
    const [year, m] = month.split('-').map(Number);
    const date = new Date(year, m - 1 + delta, 1);

    return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}`;
}

export default function BookingCalendar({ calendar, month, selectedDate, loading, onMonthChange, onSelect }: BookingCalendarProps) {
    const [year, m] = month.split('-').map(Number);
    const first = new Date(year, m - 1, 1);
    const offset = first.getDay(); // Sunday first, like the reference
    const today = new Date();
    const currentMonth = `${today.getFullYear()}-${String(today.getMonth() + 1).padStart(2, '0')}`;
    const todayIso = `${currentMonth}-${String(today.getDate()).padStart(2, '0')}`;
    const days = calendar?.month === month ? calendar.days : [];

    return (
        <div className={cn('rounded-[10px] bg-white p-4 shadow-sm ring-1 ring-brand/10 transition-opacity sm:p-5', loading && 'opacity-60')}>
            <div className="flex items-center justify-between">
                <button
                    type="button"
                    onClick={() => onMonthChange(shiftMonth(month, -1))}
                    disabled={month <= currentMonth}
                    className="flex size-9 items-center justify-center rounded-full hover:bg-cream disabled:opacity-25"
                    aria-label="Bulan sebelumnya"
                >
                    ‹
                </button>
                <p className="font-bold capitalize">{monthName.format(first)}</p>
                <button
                    type="button"
                    onClick={() => onMonthChange(shiftMonth(month, 1))}
                    className="flex size-9 items-center justify-center rounded-full hover:bg-cream"
                    aria-label="Bulan berikutnya"
                >
                    ›
                </button>
            </div>
            <div className="mt-3 grid grid-cols-7 gap-1 text-center text-xs font-bold text-brand/60">
                {WEEKDAYS.map((day) => (
                    <span key={day} className="py-1">
                        {day}
                    </span>
                ))}
            </div>
            <div className="grid grid-cols-7 gap-1">
                {Array.from({ length: offset }, (_, index) => (
                    <span key={`blank-${index}`} />
                ))}
                {days.map((day) => {
                    const number = Number(day.date.slice(-2));
                    const selected = day.date === selectedDate;

                    return (
                        <button
                            key={day.date}
                            type="button"
                            disabled={!day.available}
                            onClick={() => onSelect(day.date)}
                            title={day.reason ?? 'Tersedia'}
                            aria-pressed={selected}
                            aria-label={`${number}${day.reason ? `, ${day.reason}` : ''}`}
                            className={cn(
                                'flex aspect-square items-center justify-center rounded-md text-sm font-bold transition-colors',
                                selected && 'bg-brand text-white',
                                !selected && day.available && 'hover:bg-cream',
                                !day.available && 'cursor-not-allowed text-brand/25',
                                day.date === todayIso && !selected && 'ring-1 ring-brand/30',
                            )}
                        >
                            {number}
                        </button>
                    );
                })}
            </div>
            {!calendar && <p className="mt-3 text-center text-sm font-medium">Memuat kalender…</p>}
        </div>
    );
}
