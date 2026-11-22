<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\CafeMenuItemRequest;
use App\Models\CafeMenuItem;
use App\Support\Media;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class CafeMenuController extends ResourceController
{
    protected string $model = CafeMenuItem::class;

    protected string $request = CafeMenuItemRequest::class;

    protected string $routeName = 'admin.cafe';

    protected string $title = 'Menu cafe';

    protected string $singular = 'Menu';

    protected array $searchable = ['name', 'description'];

    protected string $defaultSort = 'sort_order';

    protected string $defaultDirection = 'asc';

    protected string $uploadFolder = 'cafe';

    protected function columns(): array
    {
        return [
            ['key' => 'image', 'label' => '', 'type' => 'image'],
            ['key' => 'name', 'label' => 'Nama', 'sortable' => true],
            ['key' => 'category', 'label' => 'Kategori', 'type' => 'badge', 'sortable' => true],
            ['key' => 'price', 'label' => 'Harga', 'type' => 'money', 'sortable' => true],
            ['key' => 'is_featured', 'label' => 'Promo beranda', 'type' => 'boolean', 'sortable' => true],
            ['key' => 'is_available', 'label' => 'Tersedia', 'type' => 'boolean', 'sortable' => true],
        ];
    }

    protected function filters(): array
    {
        return [
            'category' => [
                'label' => 'Semua kategori',
                'options' => CafeMenuItem::CATEGORIES,
                'apply' => fn (Builder $query, string $value) => $query->where('category', $value),
            ],
            'available' => [
                'label' => 'Semua status',
                'options' => ['1' => 'Tersedia', '0' => 'Habis'],
                'apply' => fn (Builder $query, string $value) => $query->where('is_available', $value === '1'),
            ],
        ];
    }

    protected function row(Model $model): array
    {
        return [
            'image' => Media::url($model->image_path),
            'name' => $model->name,
            'category' => CafeMenuItem::CATEGORIES[$model->category] ?? $model->category,
            'price' => $model->price,
            'is_featured' => $model->is_featured,
            'is_available' => $model->is_available,
        ];
    }

    protected function fields(): array
    {
        return [
            ['name' => 'name', 'label' => 'Nama menu', 'type' => 'text', 'required' => true],
            ['name' => 'category', 'label' => 'Kategori', 'type' => 'select', 'options' => CafeMenuItem::CATEGORIES, 'required' => true],
            ['name' => 'price', 'label' => 'Harga', 'type' => 'money', 'required' => true],
            ['name' => 'description', 'label' => 'Deskripsi singkat', 'type' => 'text'],
            ['name' => 'image_path', 'label' => 'Foto menu', 'type' => 'image'],
            ['name' => 'is_featured', 'label' => 'Tampilkan di promo beranda', 'type' => 'toggle'],
            ['name' => 'is_available', 'label' => 'Tersedia', 'type' => 'toggle', 'default' => true],
            ['name' => 'sort_order', 'label' => 'Urutan', 'type' => 'number', 'default' => 0],
        ];
    }
}
