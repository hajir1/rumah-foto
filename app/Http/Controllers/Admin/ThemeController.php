<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\ThemeRequest;
use App\Models\Theme;
use App\Services\RecommendationService;
use App\Support\Media;
use Illuminate\Database\Eloquent\Model;

class ThemeController extends ResourceController
{
    protected string $model = Theme::class;

    protected string $request = ThemeRequest::class;

    protected string $routeName = 'admin.themes';

    protected string $title = 'Tema foto';

    protected string $singular = 'Tema';

    protected array $searchable = ['name', 'code', 'tagline'];

    protected string $defaultSort = 'sort_order';

    protected string $defaultDirection = 'asc';

    protected string $uploadFolder = 'themes';

    protected function columns(): array
    {
        return [
            ['key' => 'image', 'label' => '', 'type' => 'image'],
            ['key' => 'name', 'label' => 'Nama', 'sortable' => true],
            ['key' => 'code', 'label' => 'Kode', 'type' => 'badge', 'sortable' => true],
            ['key' => 'photos', 'label' => 'Foto contoh', 'type' => 'number'],
            ['key' => 'is_active', 'label' => 'Aktif', 'type' => 'boolean', 'sortable' => true],
            ['key' => 'sort_order', 'label' => 'Urutan', 'type' => 'number', 'sortable' => true],
        ];
    }

    protected function row(Model $model): array
    {
        return [
            'image' => Media::url($model->images[0] ?? null),
            'name' => $model->name,
            'code' => $model->code,
            'photos' => count($model->images ?? []),
            'is_active' => $model->is_active,
            'sort_order' => $model->sort_order,
        ];
    }

    protected function fields(): array
    {
        return [
            ['name' => 'name', 'label' => 'Nama tema', 'type' => 'text', 'required' => true],
            ['name' => 'code', 'label' => 'Kode', 'type' => 'text', 'required' => true, 'help' => 'Kode bawaan (classic, natural, fantasy, minimal) dipakai model rekomendasi, jangan diubah.'],
            ['name' => 'tagline', 'label' => 'Ringkasan', 'type' => 'text'],
            ['name' => 'description', 'label' => 'Deskripsi', 'type' => 'textarea'],
            ['name' => 'images', 'label' => 'Foto contoh (slider)', 'type' => 'images', 'help' => 'Tampil sebagai slider di kuis booking agar pelanggan paham hasil tiap tema.'],
            ['name' => 'is_active', 'label' => 'Aktif', 'type' => 'toggle', 'default' => true],
            ['name' => 'sort_order', 'label' => 'Urutan', 'type' => 'number', 'default' => 0],
        ];
    }

    protected function cannotDelete(Model $model): ?string
    {
        return in_array($model->code, RecommendationService::STYLES, true)
            ? 'Tema bawaan dipakai model rekomendasi. Nonaktifkan atau ganti fotonya saja.'
            : null;
    }
}
