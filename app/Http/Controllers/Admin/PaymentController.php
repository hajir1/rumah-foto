<?php

namespace App\Http\Controllers\Admin;

use App\Models\Booking;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Read-only ledger of DP (Midtrans) and balance (at the studio) payments. */
class PaymentController extends ResourceController
{
    protected string $model = Payment::class;

    protected string $request = '';

    protected string $routeName = 'admin.payments';

    protected string $title = 'Pembayaran';

    protected string $singular = 'Pembayaran';

    protected array $searchable = ['gateway_ref', 'gateway_transaction_id', 'booking.code', 'note'];

    protected string $defaultSort = 'created_at';

    protected bool $canCreate = false;

    protected bool $canEdit = false;

    protected bool $canDelete = false;

    protected function query(): Builder
    {
        return Payment::query()->with(['booking:id,code,customer_id', 'booking.customer:id,name', 'recorder:id,name']);
    }

    protected function columns(): array
    {
        return [
            ['key' => 'created_at', 'label' => 'Waktu', 'type' => 'datetime', 'sortable' => true],
            ['key' => 'booking', 'label' => 'Kode booking', 'type' => 'link'],
            ['key' => 'customer', 'label' => 'Pelanggan'],
            ['key' => 'type', 'label' => 'Jenis', 'type' => 'badge', 'sortable' => true],
            ['key' => 'method', 'label' => 'Metode', 'sortable' => true],
            ['key' => 'amount', 'label' => 'Nominal', 'type' => 'money', 'sortable' => true],
            ['key' => 'status', 'label' => 'Status', 'type' => 'badge', 'sortable' => true],
            ['key' => 'recorded_by', 'label' => 'Dicatat oleh'],
        ];
    }

    protected function filters(): array
    {
        return [
            'type' => [
                'label' => 'Semua jenis',
                'options' => [Payment::TYPE_DP => 'DP', Payment::TYPE_BALANCE => 'Pelunasan'],
                'apply' => fn (Builder $query, string $value) => $query->where('type', $value),
            ],
            'status' => [
                'label' => 'Semua status',
                'options' => [Payment::STATUS_PAID => 'Lunas', Payment::STATUS_PENDING => 'Menunggu', Payment::STATUS_FAILED => 'Gagal'],
                'apply' => fn (Builder $query, string $value) => $query->where('status', $value),
            ],
            'method' => [
                'label' => 'Semua metode',
                'options' => Payment::METHODS,
                'apply' => fn (Builder $query, string $value) => $query->where('method', $value),
            ],
        ];
    }

    protected function row(Model $model): array
    {
        /** @var Booking|null $booking */
        $booking = $model->booking;

        return [
            'created_at' => $model->created_at?->toIso8601String(),
            'booking' => $booking ? ['label' => $booking->code, 'href' => route('admin.bookings.show', $booking->code, false)] : null,
            'customer' => $booking?->customer?->name,
            'type' => $model->type === Payment::TYPE_DP ? 'DP' : 'Pelunasan',
            'method' => Payment::METHODS[$model->method] ?? $model->method,
            'amount' => $model->amount,
            'status' => ['paid' => 'Lunas', 'pending' => 'Menunggu', 'failed' => 'Gagal'][$model->status] ?? $model->status,
            'recorded_by' => $model->recorder?->name ?? ($model->method === 'midtrans' ? 'Midtrans' : null),
        ];
    }
}
