<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\GalleryItemRequest;
use App\Models\GalleryItem;
use App\Support\Media;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class GalleryController extends ResourceController
{
    protected string $model = GalleryItem::class;

    protected string $request = GalleryItemRequest::class;

    protected string $routeName = 'admin.gallery';

    protected string $title = 'Galeri';

    protected string $singular = 'Foto galeri';

    protected array $searchable = ['title'];

    protected string $defaultSort = 'sort_order';

    protected string $defaultDirection = 'asc';

    protected string $uploadFolder = 'gallery';

    protected function columns(): array
    {
        return [
            ['key' => 'image', 'label' => '', 'type' => 'image'],
            ['key' => 'title', 'label' => 'Judul', 'sortable' => true],
            ['key' => 'category', 'label' => 'Kategori', 'type' => 'badge', 'sortable' => true],
            ['key' => 'is_published', 'label' => 'Tampil', 'type' => 'boolean', 'sortable' => true],
            ['key' => 'sort_order', 'label' => 'Urutan', 'type' => 'number', 'sortable' => true],
        ];
    }

    protected function filters(): array
    {
        return [
            'category' => [
                'label' => 'Semua kategori',
                'options' => GalleryItem::CATEGORIES,
                'apply' => fn (Builder $query, string $value) => $query->where('category', $value),
            ],
        ];
    }

    protected function row(Model $model): array
    {
        return [
            'image' => Media::url($model->image_path),
            'title' => $model->title,
            'category' => GalleryItem::CATEGORIES[$model->category] ?? $model->category,
            'is_published' => $model->is_published,
            'sort_order' => $model->sort_order,
        ];
    }

    protected function fields(): array
    {
        return [
            ['name' => 'title', 'label' => 'Judul', 'type' => 'text', 'required' => true],
            ['name' => 'category', 'label' => 'Kategori', 'type' => 'select', 'options' => GalleryItem::CATEGORIES, 'required' => true, 'help' => 'Juga dipakai sebagai contoh foto per layanan di halaman booking.'],
            ['name' => 'image_path', 'label' => 'Foto', 'type' => 'image', 'required' => true],
            ['name' => 'is_published', 'label' => 'Tampilkan', 'type' => 'toggle', 'default' => true],
            ['name' => 'sort_order', 'label' => 'Urutan', 'type' => 'number', 'default' => 0],
        ];
    }
}
