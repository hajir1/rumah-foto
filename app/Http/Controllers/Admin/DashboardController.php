<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Payment;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        $today = CarbonImmutable::today();
        $monthStart = $today->startOfMonth();
        $active = [BookingStatus::DpPaid, BookingStatus::Paid, BookingStatus::Completed];

        $paidThisMonth = Payment::query()
            ->where('status', Payment::STATUS_PAID)
            ->where('paid_at', '>=', $monthStart)
            ->select('type', DB::raw('SUM(amount) as total'))
            ->groupBy('type')
            ->pluck('total', 'type');

        $outstanding = Booking::query()->where('status', BookingStatus::DpPaid)
            ->selectRaw('COALESCE(SUM(total_price - paid_amount), 0) as due, COUNT(*) as count')->first();

        $perDay = Booking::query()
            ->whereIn('status', $active)
            ->whereBetween('booking_date', [$today->toDateString(), $today->addDays(13)->toDateString().' 23:59:59'])
            ->select('booking_date', DB::raw('COUNT(*) as total'))
            ->groupBy('booking_date')
            ->pluck('total', 'booking_date')
            ->mapWithKeys(fn ($total, $date) => [substr($date, 0, 10) => (int) $total]);

        return Inertia::render('admin/dashboard', [
            'stats' => [
                'todaySessions' => Booking::query()->whereIn('status', $active)->whereDate('booking_date', $today)->count(),
                'weekSessions' => Booking::query()->whereIn('status', $active)->whereBetween('booking_date', [$today->toDateString(), $today->addDays(6)->toDateString().' 23:59:59'])->count(),
                'dpThisMonth' => (int) ($paidThisMonth[Payment::TYPE_DP] ?? 0),
                'balanceThisMonth' => (int) ($paidThisMonth[Payment::TYPE_BALANCE] ?? 0),
                'outstanding' => (int) $outstanding->due,
                'outstandingCount' => (int) $outstanding->count,
                'pendingDp' => Booking::query()->where('status', BookingStatus::PendingPayment)->where('expires_at', '>', now())->count(),
            ],
            'nextDays' => collect(range(0, 13))->map(fn (int $offset) => [
                'date' => $today->addDays($offset)->toDateString(),
                'total' => $perDay[$today->addDays($offset)->toDateString()] ?? 0,
            ]),
            'today' => Booking::query()
                ->with(['customer:id,name,phone', 'package:id,name,service_id', 'package.service:id,name', 'photographer:id,name'])
                ->whereIn('status', [...$active, BookingStatus::PendingPayment])
                ->whereDate('booking_date', $today)
                ->orderBy('start_time')
                ->get()
                ->map(fn (Booking $booking) => [
                    'code' => $booking->code,
                    'time' => substr($booking->start_time, 0, 5).'–'.substr($booking->end_time, 0, 5),
                    'customer' => $booking->customer->name,
                    'phone' => $booking->customer->phone,
                    'service' => $booking->package->service->name.' · '.$booking->package->name,
                    'photographer' => $booking->photographer?->name,
                    'location' => $booking->location_type,
                    'status' => $booking->status->value,
                    'statusLabel' => $booking->status->label(),
                    'balance' => $booking->balanceDue(),
                ]),
            'recentPayments' => Payment::query()->with('booking:id,code')
                ->where('status', Payment::STATUS_PAID)->latest('paid_at')->limit(6)->get()
                ->map(fn (Payment $payment) => [
                    'id' => $payment->id,
                    'code' => $payment->booking?->code,
                    'type' => $payment->type === Payment::TYPE_DP ? 'DP' : 'Pelunasan',
                    'method' => Payment::METHODS[$payment->method] ?? $payment->method,
                    'amount' => $payment->amount,
                    'paidAt' => $payment->paid_at?->toIso8601String(),
                ]),
        ]);
    }
}
