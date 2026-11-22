<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\StudioClosureRequest;
use App\Models\BlockedDate;
use App\Models\Studio;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;

/** Dates the whole studio is closed (holidays, renovation): no photographer can be booked. */
class StudioClosureController extends ResourceController
{
    protected string $model = BlockedDate::class;

    protected string $request = StudioClosureRequest::class;

    protected string $routeName = 'admin.closures';

    protected string $title = 'Hari libur studio';

    protected string $singular = 'Hari libur';

    protected array $searchable = ['reason'];

    protected string $defaultSort = 'date';

    protected function query(): Builder
    {
        return BlockedDate::query()->where('studio_id', Studio::main()->id);
    }

    protected function columns(): array
    {
        return [
            ['key' => 'date', 'label' => 'Tanggal', 'type' => 'date', 'sortable' => true],
            ['key' => 'reason', 'label' => 'Keterangan', 'sortable' => true],
        ];
    }

    protected function filters(): array
    {
        return [
            'period' => [
                'label' => 'Semua tanggal',
                'options' => ['upcoming' => 'Mendatang', 'past' => 'Sudah lewat'],
                'apply' => fn (Builder $query, string $value) => $query->where('date', $value === 'upcoming' ? '>=' : '<', today()->toDateString()),
            ],
        ];
    }

    protected function row(Model $model): array
    {
        return ['date' => $model->date->toDateString(), 'reason' => $model->reason];
    }

    protected function fields(): array
    {
        return [
            ['name' => 'date', 'label' => 'Tanggal', 'type' => 'date', 'required' => true],
            ['name' => 'reason', 'label' => 'Keterangan', 'type' => 'text', 'help' => 'Tampil ke pelanggan di kalender, contoh: Libur Idul Fitri.'],
        ];
    }

    protected function persist(Model $model, FormRequest $request): Model
    {
        $model->studio_id = Studio::main()->id;

        return parent::persist($model, $request);
    }

    protected function recordTitle(Model $model): string
    {
        return $model->date->toDateString();
    }
}
