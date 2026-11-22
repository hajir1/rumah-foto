<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Http\Requests\Admin\PhotographerRequest;
use App\Models\Photographer;
use App\Models\Service;
use App\Support\Media;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class PhotographerController extends ResourceController
{
    protected string $model = Photographer::class;

    protected string $request = PhotographerRequest::class;

    protected string $routeName = 'admin.photographers';

    protected string $title = 'Fotografer (Owner & tim)';

    protected string $singular = 'Fotografer';

    protected array $searchable = ['name', 'title', 'bio'];

    protected string $defaultSort = 'sort_order';

    protected string $defaultDirection = 'asc';

    protected string $uploadFolder = 'photographers';

    protected function query(): Builder
    {
        return Photographer::query()->withCount(['bookings as upcoming_count' => fn ($query) => $query
            ->where('booking_date', '>=', today()->toDateString())
            ->whereIn('status', [BookingStatus::DpPaid, BookingStatus::Paid, BookingStatus::PendingPayment])]);
    }

    protected function columns(): array
    {
        return [
            ['key' => 'photo', 'label' => '', 'type' => 'image'],
            ['key' => 'name', 'label' => 'Nama', 'sortable' => true],
            ['key' => 'title', 'label' => 'Keterangan', 'sortable' => true],
            ['key' => 'session_fee', 'label' => 'Biaya per sesi', 'type' => 'money', 'sortable' => true],
            ['key' => 'experience_years', 'label' => 'Pengalaman (th)', 'type' => 'number', 'sortable' => true],
            ['key' => 'upcoming_count', 'label' => 'Jadwal mendatang', 'type' => 'number', 'sortable' => true],
            ['key' => 'is_active', 'label' => 'Aktif', 'type' => 'boolean', 'sortable' => true],
        ];
    }

    protected function row(Model $model): array
    {
        return [
            'photo' => Media::url($model->photo_path) ?? Media::url($model->portfolio[0] ?? null),
            'name' => $model->name,
            'title' => $model->title,
            'session_fee' => $model->session_fee,
            'experience_years' => $model->experience_years,
            'upcoming_count' => $model->upcoming_count,
            'is_active' => $model->is_active,
        ];
    }

    protected function fields(): array
    {
        return [
            ['name' => 'name', 'label' => 'Label', 'type' => 'text', 'required' => true, 'help' => 'Tampil ke pelanggan. Gunakan Owner atau Tim 1, Tim 2, dst. (tanpa nama orang).'],
            ['name' => 'title', 'label' => 'Keterangan', 'type' => 'text', 'help' => 'Contoh: Tim event & dokumenter'],
            ['name' => 'bio', 'label' => 'Profil singkat', 'type' => 'textarea'],
            ['name' => 'photo_path', 'label' => 'Foto profil', 'type' => 'image'],
            ['name' => 'session_fee', 'label' => 'Biaya fotografer per sesi', 'type' => 'money', 'default' => 0, 'help' => 'Ditambahkan ke harga paket saat pelanggan memilih fotografer ini.'],
            ['name' => 'experience_years', 'label' => 'Pengalaman (tahun)', 'type' => 'number', 'default' => 0],
            ['name' => 'service_slugs', 'label' => 'Layanan yang ditangani', 'type' => 'checkboxes', 'options' => Service::query()->ordered()->pluck('name', 'slug')->all(), 'help' => 'Kosongkan bila menangani semua layanan.'],
            ['name' => 'portfolio', 'label' => 'Portofolio (contoh hasil foto)', 'type' => 'images'],
            ['name' => 'is_active', 'label' => 'Aktif menerima booking', 'type' => 'toggle', 'default' => true],
            ['name' => 'sort_order', 'label' => 'Urutan', 'type' => 'number', 'default' => 0],
        ];
    }

    protected function cannotDelete(Model $model): ?string
    {
        return $model->upcoming_count > 0
            ? 'Fotografer ini masih punya jadwal mendatang. Pindahkan jadwalnya atau nonaktifkan saja.'
            : null;
    }
}
