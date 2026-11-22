<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\MakeupArtistRequest;
use App\Models\MakeupArtist;
use App\Support\Media;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class MakeupArtistController extends ResourceController
{
    protected string $model = MakeupArtist::class;

    protected string $request = MakeupArtistRequest::class;

    protected string $routeName = 'admin.mua';

    protected string $title = 'Makeup artist (MUA)';

    protected string $singular = 'MUA';

    protected array $searchable = ['name', 'instagram', 'specialty'];

    protected string $defaultSort = 'sort_order';

    protected string $defaultDirection = 'asc';

    protected string $uploadFolder = 'mua';

    protected function columns(): array
    {
        return [
            ['key' => 'image', 'label' => '', 'type' => 'image'],
            ['key' => 'name', 'label' => 'Nama', 'sortable' => true],
            ['key' => 'instagram', 'label' => 'Instagram', 'sortable' => true],
            ['key' => 'specialty', 'label' => 'Keahlian'],
            ['key' => 'is_active', 'label' => 'Tampil', 'type' => 'boolean', 'sortable' => true],
            ['key' => 'sort_order', 'label' => 'Urutan', 'type' => 'number', 'sortable' => true],
        ];
    }

    protected function filters(): array
    {
        return [
            'active' => [
                'label' => 'Semua status',
                'options' => ['1' => 'Tampil', '0' => 'Disembunyikan'],
                'apply' => fn (Builder $query, string $value) => $query->where('is_active', $value === '1'),
            ],
        ];
    }

    protected function row(Model $model): array
    {
        return [
            'image' => Media::url($model->photo_path),
            'name' => $model->name,
            'instagram' => '@'.$model->instagram,
            'specialty' => $model->specialty,
            'is_active' => $model->is_active,
            'sort_order' => $model->sort_order,
        ];
    }

    protected function fields(): array
    {
        return [
            ['name' => 'name', 'label' => 'Nama MUA', 'type' => 'text', 'required' => true],
            ['name' => 'instagram', 'label' => 'Username Instagram', 'type' => 'text', 'required' => true, 'help' => 'Contoh: lisamua (tanpa @). Link instagram.com/lisamua muncul di pertanyaan makeup saat booking.'],
            ['name' => 'specialty', 'label' => 'Keahlian', 'type' => 'text', 'help' => 'Contoh: Wedding & lamaran, hijab, makeup natural.'],
            ['name' => 'photo_path', 'label' => 'Foto profil / hasil rias', 'type' => 'image'],
            ['name' => 'is_active', 'label' => 'Tampilkan', 'type' => 'toggle', 'default' => true],
            ['name' => 'sort_order', 'label' => 'Urutan', 'type' => 'number', 'default' => 0],
        ];
    }
}
