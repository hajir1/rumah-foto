<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\ServiceRequest;
use App\Models\Booking;
use App\Models\Service;
use App\Support\Media;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ServiceController extends ResourceController
{
    protected string $model = Service::class;

    protected string $request = ServiceRequest::class;

    protected string $routeName = 'admin.services';

    protected string $title = 'Layanan';

    protected string $singular = 'Layanan';

    protected array $searchable = ['name', 'slug', 'description'];

    protected string $defaultSort = 'sort_order';

    protected string $defaultDirection = 'asc';

    protected string $uploadFolder = 'services';

    protected function query(): Builder
    {
        return Service::query()->withCount('packages');
    }

    protected function columns(): array
    {
        return [
            ['key' => 'image', 'label' => '', 'type' => 'image'],
            ['key' => 'name', 'label' => 'Nama', 'sortable' => true],
            ['key' => 'location_type', 'label' => 'Lokasi', 'type' => 'badge', 'sortable' => true],
            ['key' => 'outdoor_fee', 'label' => 'Transport outdoor', 'type' => 'money', 'sortable' => true],
            ['key' => 'packages_count', 'label' => 'Paket', 'type' => 'number', 'sortable' => true],
            ['key' => 'is_featured', 'label' => 'Tampil di beranda', 'type' => 'boolean', 'sortable' => true],
            ['key' => 'sort_order', 'label' => 'Urutan', 'type' => 'number', 'sortable' => true],
        ];
    }

    protected function row(Model $model): array
    {
        return [
            'image' => Media::url($model->image_path),
            'name' => $model->name,
            'location_type' => Service::LOCATIONS[$model->location_type] ?? $model->location_type,
            'outdoor_fee' => $model->location_type === 'indoor' ? null : $model->outdoor_fee,
            'packages_count' => $model->packages_count,
            'is_featured' => $model->is_featured,
            'sort_order' => $model->sort_order,
        ];
    }

    protected function fields(): array
    {
        return [
            ['name' => 'name', 'label' => 'Nama layanan', 'type' => 'text', 'required' => true],
            ['name' => 'slug', 'label' => 'Slug URL', 'type' => 'text', 'help' => 'Kosongkan agar dibuat otomatis dari nama.'],
            ['name' => 'description', 'label' => 'Deskripsi', 'type' => 'textarea'],
            ['name' => 'location_type', 'label' => 'Lokasi sesi', 'type' => 'select', 'options' => Service::LOCATIONS, 'default' => 'indoor', 'required' => true, 'help' => 'Outdoor: dilakukan di lokasi pelanggan (lamaran, event, dokumenter).'],
            ['name' => 'outdoor_fee', 'label' => 'Biaya transport outdoor', 'type' => 'money', 'default' => 0],
            ['name' => 'image_path', 'label' => 'Gambar', 'type' => 'image'],
            ['name' => 'is_featured', 'label' => 'Tampilkan di beranda', 'type' => 'toggle'],
            ['name' => 'sort_order', 'label' => 'Urutan', 'type' => 'number', 'default' => 0],
        ];
    }

    protected function cannotDelete(Model $model): ?string
    {
        return Booking::query()->whereIn('package_id', $model->packages()->withTrashed()->pluck('id'))->exists()
            ? 'Layanan ini sudah punya booking. Nonaktifkan paketnya saja.'
            : null;
    }
}
