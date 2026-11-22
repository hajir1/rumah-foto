<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\CustomerRequest;
use App\Models\Customer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Customers are created by bookings; admins can correct their details. */
class CustomerController extends ResourceController
{
    protected string $model = Customer::class;

    protected string $request = CustomerRequest::class;

    protected string $routeName = 'admin.customers';

    protected string $title = 'Pelanggan';

    protected string $singular = 'Pelanggan';

    protected array $searchable = ['name', 'email', 'phone'];

    protected string $defaultSort = 'created_at';

    protected bool $canCreate = false;

    protected function query(): Builder
    {
        return Customer::query()->withCount('bookings')->withMax('bookings', 'booking_date');
    }

    protected function columns(): array
    {
        return [
            ['key' => 'name', 'label' => 'Nama', 'sortable' => true],
            ['key' => 'email', 'label' => 'Email', 'sortable' => true],
            ['key' => 'phone', 'label' => 'WhatsApp'],
            ['key' => 'bookings_count', 'label' => 'Booking', 'type' => 'number', 'sortable' => true],
            ['key' => 'last_booking', 'label' => 'Sesi terakhir', 'type' => 'date', 'sortable' => true],
            ['key' => 'created_at', 'label' => 'Terdaftar', 'type' => 'date', 'sortable' => true],
        ];
    }

    protected function sorts(): array
    {
        return ['last_booking' => 'bookings_max_booking_date'];
    }

    protected function row(Model $model): array
    {
        return [
            'name' => $model->name,
            'email' => $model->email,
            'phone' => $model->phone,
            'bookings_count' => $model->bookings_count,
            'last_booking' => $model->bookings_max_booking_date ? substr($model->bookings_max_booking_date, 0, 10) : null,
            'created_at' => $model->created_at?->toDateString(),
        ];
    }

    protected function fields(): array
    {
        return [
            ['name' => 'name', 'label' => 'Nama', 'type' => 'text', 'required' => true],
            ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'required' => true],
            ['name' => 'phone', 'label' => 'Nomor WhatsApp', 'type' => 'text', 'required' => true],
        ];
    }

    protected function cannotDelete(Model $model): ?string
    {
        return $model->bookings_count > 0 ? 'Pelanggan ini punya riwayat booking dan tidak bisa dihapus.' : null;
    }
}
