<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\CafePhotoRequest;
use App\Models\CafePhoto;
use App\Support\Media;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class CafePhotoController extends ResourceController
{
    protected string $model = CafePhoto::class;

    protected string $request = CafePhotoRequest::class;

    protected string $routeName = 'admin.cafe';

    protected string $title = 'Foto cafe Piyee';

    protected string $singular = 'Foto cafe';

    protected array $searchable = ['title'];

    protected string $defaultSort = 'sort_order';

    protected string $defaultDirection = 'asc';

    protected string $uploadFolder = 'cafe';

    protected function columns(): array
    {
        return [
            ['key' => 'image', 'label' => '', 'type' => 'image'],
            ['key' => 'title', 'label' => 'Judul', 'sortable' => true],
            ['key' => 'category', 'label' => 'Kategori', 'type' => 'badge', 'sortable' => true],
            ['key' => 'is_featured', 'label' => 'Promo beranda', 'type' => 'boolean', 'sortable' => true],
            ['key' => 'is_published', 'label' => 'Tampil', 'type' => 'boolean', 'sortable' => true],
            ['key' => 'sort_order', 'label' => 'Urutan', 'type' => 'number', 'sortable' => true],
        ];
    }

    protected function filters(): array
    {
        return [
            'category' => [
                'label' => 'Semua kategori',
                'options' => CafePhoto::CATEGORIES,
                'apply' => fn (Builder $query, string $value) => $query->where('category', $value),
            ],
        ];
    }

    protected function row(Model $model): array
    {
        return [
            'image' => Media::url($model->image_path),
            'title' => $model->title,
            'category' => CafePhoto::CATEGORIES[$model->category] ?? $model->category,
            'is_featured' => $model->is_featured,
            'is_published' => $model->is_published,
            'sort_order' => $model->sort_order,
        ];
    }

    protected function fields(): array
    {
        return [
            ['name' => 'title', 'label' => 'Judul / keterangan', 'type' => 'text', 'required' => true],
            ['name' => 'category', 'label' => 'Kategori', 'type' => 'select', 'options' => CafePhoto::CATEGORIES, 'required' => true],
            ['name' => 'image_path', 'label' => 'Foto', 'type' => 'image', 'required' => true],
            ['name' => 'is_featured', 'label' => 'Tampilkan di promo beranda', 'type' => 'toggle'],
            ['name' => 'is_published', 'label' => 'Tampilkan', 'type' => 'toggle', 'default' => true],
            ['name' => 'sort_order', 'label' => 'Urutan', 'type' => 'number', 'default' => 0],
        ];
    }
}
