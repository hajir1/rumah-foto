<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Http\Requests\Admin\RecordBalanceRequest;
use App\Models\Booking;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Photographer;
use App\Models\Service;
use App\Services\BookingService;
use App\Services\PaymentService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Booking list (generic table) and the booking detail page where staff
 * record the 70% balance paid at the studio, matched by booking code.
 */
class BookingController extends ResourceController
{
    protected string $model = Booking::class;

    protected string $request = '';

    protected string $routeName = 'admin.bookings';

    protected string $title = 'Booking';

    protected string $singular = 'Booking';

    protected array $searchable = ['code', 'customer.name', 'customer.phone', 'customer.email'];

    protected string $defaultSort = 'booking_date';

    protected bool $canCreate = false;

    protected bool $canEdit = false;

    protected bool $canDelete = false;

    protected function query(): Builder
    {
        return Booking::query()->with(['customer:id,name,phone', 'package:id,name,service_id', 'package.service:id,name', 'photographer:id,name']);
    }

    protected function columns(): array
    {
        return [
            ['key' => 'code', 'label' => 'Kode', 'type' => 'link', 'sortable' => true],
            ['key' => 'booking_date', 'label' => 'Jadwal', 'type' => 'date', 'sortable' => true],
            ['key' => 'time', 'label' => 'Jam'],
            ['key' => 'customer', 'label' => 'Pelanggan', 'sortable' => true],
            ['key' => 'service', 'label' => 'Layanan'],
            ['key' => 'photographer', 'label' => 'Fotografer', 'sortable' => true],
            ['key' => 'total_price', 'label' => 'Total', 'type' => 'money', 'sortable' => true],
            ['key' => 'balance', 'label' => 'Sisa bayar', 'type' => 'money'],
            ['key' => 'status', 'label' => 'Status', 'type' => 'status', 'sortable' => true],
        ];
    }

    protected function sorts(): array
    {
        return [
            'booking_date' => fn (Builder $query, string $direction) => $query->orderBy('booking_date', $direction)->orderBy('start_time', $direction),
            'customer' => fn (Builder $query, string $direction) => $query->orderBy(
                Customer::select('name')->whereColumn('customers.id', 'bookings.customer_id'), $direction,
            ),
            'photographer' => fn (Builder $query, string $direction) => $query->orderBy(
                Photographer::select('name')->whereColumn('photographers.id', 'bookings.photographer_id'), $direction,
            ),
        ];
    }

    protected function filters(): array
    {
        return [
            'period' => [
                'label' => 'Semua tanggal',
                'options' => ['today' => 'Hari ini', 'tomorrow' => 'Besok', 'week' => '7 hari ke depan', 'upcoming' => 'Mendatang', 'past' => 'Sudah lewat'],
                'apply' => fn (Builder $query, string $value) => match ($value) {
                    'today' => $query->whereDate('booking_date', today()),
                    'tomorrow' => $query->whereDate('booking_date', today()->addDay()),
                    'week' => $query->whereBetween('booking_date', [today()->toDateString(), today()->addDays(7)->toDateString().' 23:59:59']),
                    'upcoming' => $query->where('booking_date', '>=', today()->toDateString()),
                    'past' => $query->where('booking_date', '<', today()->toDateString()),
                },
            ],
            'status' => [
                'label' => 'Semua status',
                'options' => collect(BookingStatus::cases())->mapWithKeys(fn (BookingStatus $status) => [$status->value => $status->label()])->all(),
                'apply' => fn (Builder $query, string $value) => $query->where('status', $value),
            ],
            'photographer' => [
                'label' => 'Semua fotografer',
                'options' => Photographer::withTrashed()->orderBy('name')->pluck('name', 'id')->mapWithKeys(fn ($name, $id) => [(string) $id => $name])->all(),
                'apply' => fn (Builder $query, string $value) => $query->where('photographer_id', $value),
            ],
            'service' => [
                'label' => 'Semua layanan',
                'options' => Service::query()->ordered()->pluck('name', 'id')->mapWithKeys(fn ($name, $id) => [(string) $id => $name])->all(),
                'apply' => fn (Builder $query, string $value) => $query->whereHas('package', fn ($package) => $package->withTrashed()->where('service_id', $value)),
            ],
        ];
    }

    protected function row(Model $model): array
    {
        return [
            'code' => ['label' => $model->code, 'href' => route('admin.bookings.show', $model->code, false)],
            'booking_date' => $model->booking_date->toDateString(),
            'time' => substr($model->start_time, 0, 5).'–'.substr($model->end_time, 0, 5),
            'customer' => $model->customer?->name,
            'service' => $model->package?->service?->name.' · '.$model->package?->name.($model->location_type === 'outdoor' ? ' (outdoor)' : ''),
            'photographer' => $model->photographer?->name,
            'total_price' => $model->total_price,
            'balance' => in_array($model->status, [BookingStatus::DpPaid, BookingStatus::Paid], true) ? $model->balanceDue() : null,
            'status' => ['value' => $model->status->value, 'label' => $model->status->label()],
        ];
    }

    public function show(string $code): Response
    {
        $booking = Booking::query()
            ->with(['customer', 'package.service', 'photographer', 'theme', 'addons.addon', 'payments.recorder'])
            ->where('code', $code)->firstOrFail();

        return Inertia::render('admin/bookings/show', [
            'booking' => [
                'code' => $booking->code,
                'status' => $booking->status->value,
                'statusLabel' => $booking->status->label(),
                'createdAt' => $booking->created_at->toIso8601String(),
                'expiresAt' => $booking->expires_at?->toIso8601String(),
                'date' => $booking->booking_date->toDateString(),
                'startTime' => substr($booking->start_time, 0, 5),
                'endTime' => substr($booking->end_time, 0, 5),
                'prepMinutes' => $booking->price_breakdown['prep_minutes'] ?? 0,
                'service' => $booking->package->service->name,
                'package' => $booking->package->name,
                'photographer' => $booking->photographer?->name,
                'theme' => $booking->theme?->name,
                'location' => $booking->location_type,
                'locationAddress' => $booking->location_address,
                'peopleCount' => $booking->people_count,
                'printCount' => $booking->print_count,
                'notes' => $booking->notes,
                'consentSocial' => $booking->consent_social,
                'lines' => $booking->price_breakdown['lines'] ?? [],
                'total' => $booking->total_price,
                'dp' => $booking->dp_amount,
                'paid' => $booking->paid_amount,
                'balance' => $booking->balanceDue(),
                'customer' => $booking->customer->only(['name', 'email', 'phone']),
                'payments' => $booking->payments->sortBy('created_at')->values()->map(fn (Payment $payment) => [
                    'id' => $payment->id,
                    'type' => $payment->type === Payment::TYPE_DP ? 'DP' : 'Pelunasan',
                    'method' => Payment::METHODS[$payment->method] ?? $payment->method,
                    'amount' => $payment->amount,
                    'status' => $payment->status,
                    'reference' => $payment->gateway_ref,
                    'note' => $payment->note,
                    'recordedBy' => $payment->recorder?->name,
                    'paidAt' => $payment->paid_at?->toIso8601String(),
                    'createdAt' => $payment->created_at->toIso8601String(),
                ]),
            ],
            'methods' => collect(Payment::METHODS)->except('midtrans')->map(fn ($label, $value) => ['value' => $value, 'label' => $label])->values(),
            'canRecordBalance' => $booking->status === BookingStatus::DpPaid && $booking->balanceDue() > 0,
            'canComplete' => $booking->status === BookingStatus::Paid,
            'canCancel' => in_array($booking->status, [BookingStatus::PendingPayment, BookingStatus::DpPaid], true),
        ]);
    }

    public function recordBalance(RecordBalanceRequest $request, string $code, PaymentService $payments): RedirectResponse
    {
        $booking = Booking::query()->where('code', $code)->firstOrFail();
        $data = $request->validated();

        $payments->recordBalance($booking, $data['method'], (int) $data['amount'], $request->user(), $data['note'] ?? null);

        return back()->with('success', 'Pelunasan dicatat untuk booking '.$booking->code.'.');
    }

    public function complete(string $code): RedirectResponse
    {
        $booking = Booking::query()->where('code', $code)->firstOrFail();
        abort_unless($booking->status === BookingStatus::Paid, 422, 'Booking belum lunas.');

        $booking->update(['status' => BookingStatus::Completed]);

        return back()->with('success', 'Booking ditandai selesai.');
    }

    public function cancel(Request $request, string $code, BookingService $bookings): RedirectResponse
    {
        $booking = Booking::query()->where('code', $code)->firstOrFail();
        abort_unless(in_array($booking->status, [BookingStatus::PendingPayment, BookingStatus::DpPaid], true), 422);

        $bookings->cancel($booking);

        return back()->with('success', 'Booking dibatalkan dan jadwal fotografer dibuka kembali.');
    }
}
