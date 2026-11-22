<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\PhotographerTimeOffRequest;
use App\Models\Photographer;
use App\Models\PhotographerTimeOff;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class PhotographerTimeOffController extends ResourceController
{
    protected string $model = PhotographerTimeOff::class;

    protected string $request = PhotographerTimeOffRequest::class;

    protected string $routeName = 'admin.time-off';

    protected string $title = 'Libur fotografer';

    protected string $singular = 'Jadwal libur';

    protected array $searchable = ['reason', 'photographer.name'];

    protected string $defaultSort = 'date';

    protected function query(): Builder
    {
        return PhotographerTimeOff::query()->with('photographer:id,name');
    }

    protected function columns(): array
    {
        return [
            ['key' => 'date', 'label' => 'Tanggal', 'type' => 'date', 'sortable' => true],
            ['key' => 'photographer', 'label' => 'Fotografer', 'sortable' => true],
            ['key' => 'reason', 'label' => 'Keterangan'],
        ];
    }

    protected function sorts(): array
    {
        return ['photographer' => fn (Builder $query, string $direction) => $query->orderBy(
            Photographer::select('name')->whereColumn('photographers.id', 'photographer_time_off.photographer_id'), $direction,
        )];
    }

    protected function filters(): array
    {
        return [
            'photographer' => [
                'label' => 'Semua fotografer',
                'options' => Photographer::query()->ordered()->pluck('name', 'id')->mapWithKeys(fn ($name, $id) => [(string) $id => $name])->all(),
                'apply' => fn (Builder $query, string $value) => $query->where('photographer_id', $value),
            ],
            'period' => [
                'label' => 'Semua tanggal',
                'options' => ['upcoming' => 'Mendatang', 'past' => 'Sudah lewat'],
                'apply' => fn (Builder $query, string $value) => $query->where('date', $value === 'upcoming' ? '>=' : '<', today()->toDateString()),
            ],
        ];
    }

    protected function row(Model $model): array
    {
        return ['date' => $model->date->toDateString(), 'photographer' => $model->photographer?->name, 'reason' => $model->reason];
    }

    protected function fields(): array
    {
        return [
            ['name' => 'photographer_id', 'label' => 'Fotografer', 'type' => 'select', 'options' => Photographer::query()->ordered()->pluck('name', 'id')->all(), 'required' => true],
            ['name' => 'date', 'label' => 'Tanggal', 'type' => 'date', 'required' => true, 'help' => 'Jadwal fotografer pada tanggal ini otomatis tertutup untuk booking.'],
            ['name' => 'reason', 'label' => 'Keterangan', 'type' => 'text'],
        ];
    }

    protected function recordTitle(Model $model): string
    {
        return "{$model->photographer?->name}, {$model->date->toDateString()}";
    }
}
