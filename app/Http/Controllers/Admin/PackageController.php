<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\PackageRequest;
use App\Models\Package;
use App\Models\Service;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class PackageController extends ResourceController
{
    protected string $model = Package::class;

    protected string $request = PackageRequest::class;

    protected string $routeName = 'admin.packages';

    protected string $title = 'Paket';

    protected string $singular = 'Paket';

    protected array $searchable = ['name', 'slug', 'service.name'];

    protected string $defaultSort = 'service';

    protected string $defaultDirection = 'asc';

    protected function query(): Builder
    {
        return Package::query()->with('service:id,name');
    }

    protected function columns(): array
    {
        return [
            ['key' => 'name', 'label' => 'Paket', 'sortable' => true],
            ['key' => 'service', 'label' => 'Layanan', 'sortable' => true],
            ['key' => 'price', 'label' => 'Harga', 'type' => 'money', 'sortable' => true],
            ['key' => 'duration', 'label' => 'Durasi', 'sortable' => true],
            ['key' => 'included_people', 'label' => 'Kuota orang', 'type' => 'number', 'sortable' => true],
            ['key' => 'is_active', 'label' => 'Aktif', 'type' => 'boolean', 'sortable' => true],
        ];
    }

    protected function sorts(): array
    {
        return [
            'service' => fn (Builder $query, string $direction) => $query
                ->orderBy(Service::select('sort_order')->whereColumn('services.id', 'packages.service_id'), $direction)
                ->orderBy('price'),
            'duration' => 'slot_count',
        ];
    }

    protected function filters(): array
    {
        return [
            'service' => [
                'label' => 'Semua layanan',
                'options' => Service::query()->ordered()->pluck('name', 'id')->mapWithKeys(fn ($name, $id) => [(string) $id => $name])->all(),
                'apply' => fn (Builder $query, string $value) => $query->where('service_id', $value),
            ],
        ];
    }

    protected function row(Model $model): array
    {
        $minutes = $model->slot_count * 20;

        return [
            'name' => $model->name,
            'service' => $model->service?->name,
            'price' => $model->price,
            'duration' => "{$model->slot_count} slot (".($minutes >= 60 ? round($minutes / 60, 1).' jam' : "{$minutes} menit").')',
            'included_people' => $model->included_people,
            'is_active' => $model->is_active,
        ];
    }

    protected function fields(): array
    {
        return [
            ['name' => 'service_id', 'label' => 'Layanan', 'type' => 'select', 'options' => Service::query()->ordered()->pluck('name', 'id')->all(), 'required' => true],
            ['name' => 'name', 'label' => 'Nama paket', 'type' => 'text', 'required' => true],
            ['name' => 'slug', 'label' => 'Kode paket', 'type' => 'text', 'help' => 'Dipakai model rekomendasi. Jangan ubah kode paket bawaan.'],
            ['name' => 'price', 'label' => 'Harga', 'type' => 'money', 'required' => true],
            ['name' => 'slot_count', 'label' => 'Durasi (jumlah slot)', 'type' => 'number', 'default' => 1, 'help' => '1 slot = durasi slot studio (default 20 menit).'],
            ['name' => 'max_extra_slots', 'label' => 'Maks. tambahan slot', 'type' => 'number', 'default' => 3],
            ['name' => 'extra_slot_price', 'label' => 'Harga per tambahan slot', 'type' => 'money', 'default' => 100000],
            ['name' => 'included_people', 'label' => 'Kuota orang', 'type' => 'number', 'default' => 1],
            ['name' => 'included_prints', 'label' => 'Cetak termasuk', 'type' => 'number', 'default' => 0],
            ['name' => 'included_mua', 'label' => 'MUA termasuk (orang)', 'type' => 'number', 'default' => 0],
            ['name' => 'facilities', 'label' => 'Fasilitas', 'type' => 'lines', 'help' => 'Satu fasilitas per baris.'],
            ['name' => 'is_active', 'label' => 'Aktif', 'type' => 'toggle', 'default' => true],
        ];
    }
}
