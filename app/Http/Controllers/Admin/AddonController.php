<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\AddonRequest;
use App\Models\Addon;
use Illuminate\Database\Eloquent\Model;

/** Add-ons are tied to the price calculator, so they can be edited but not created or deleted. */
class AddonController extends ResourceController
{
    protected string $model = Addon::class;

    protected string $request = AddonRequest::class;

    protected string $routeName = 'admin.addons';

    protected string $title = 'Add-on';

    protected string $singular = 'Add-on';

    protected array $searchable = ['name', 'code'];

    protected string $defaultSort = 'id';

    protected string $defaultDirection = 'asc';

    protected bool $canCreate = false;

    protected bool $canDelete = false;

    protected function columns(): array
    {
        return [
            ['key' => 'name', 'label' => 'Nama', 'sortable' => true],
            ['key' => 'price', 'label' => 'Harga', 'type' => 'money', 'sortable' => true],
            ['key' => 'unit_label', 'label' => 'Satuan'],
            ['key' => 'minutes_per_unit', 'label' => 'Menit/satuan', 'type' => 'number', 'sortable' => true],
            ['key' => 'max_quantity', 'label' => 'Maks.', 'type' => 'number', 'sortable' => true],
            ['key' => 'is_active', 'label' => 'Aktif', 'type' => 'boolean', 'sortable' => true],
        ];
    }

    protected function row(Model $model): array
    {
        return $model->only(['name', 'price', 'unit_label', 'minutes_per_unit', 'max_quantity', 'is_active']);
    }

    protected function fields(): array
    {
        return [
            ['name' => 'name', 'label' => 'Nama', 'type' => 'text', 'required' => true],
            ['name' => 'description', 'label' => 'Deskripsi', 'type' => 'text'],
            ['name' => 'unit_label', 'label' => 'Satuan', 'type' => 'text', 'required' => true],
            ['name' => 'price', 'label' => 'Harga per satuan', 'type' => 'money', 'required' => true],
            ['name' => 'minutes_per_unit', 'label' => 'Tambahan menit per satuan', 'type' => 'number', 'help' => 'MUA: waktu rias sebelum sesi. Kostum: menambah durasi sesi.'],
            ['name' => 'max_quantity', 'label' => 'Jumlah maksimal', 'type' => 'number'],
            ['name' => 'is_active', 'label' => 'Aktif', 'type' => 'toggle'],
        ];
    }
}
