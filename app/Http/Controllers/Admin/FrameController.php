<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\FrameRequest;
use App\Models\Frame;
use App\Support\Media;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class FrameController extends ResourceController
{
    protected string $model = Frame::class;

    protected string $request = FrameRequest::class;

    protected string $routeName = 'admin.frames';

    protected string $title = 'Katalog frame';

    protected string $singular = 'Frame';

    protected array $searchable = ['name', 'size', 'material'];

    protected string $defaultSort = 'sort_order';

    protected string $defaultDirection = 'asc';

    protected string $uploadFolder = 'frames';

    protected function columns(): array
    {
        return [
            ['key' => 'image', 'label' => '', 'type' => 'image'],
            ['key' => 'name', 'label' => 'Nama', 'sortable' => true],
            ['key' => 'category', 'label' => 'Kategori', 'type' => 'badge', 'sortable' => true],
            ['key' => 'size', 'label' => 'Ukuran', 'sortable' => true],
            ['key' => 'price', 'label' => 'Harga', 'type' => 'money', 'sortable' => true],
            ['key' => 'is_featured', 'label' => 'Promo beranda', 'type' => 'boolean', 'sortable' => true],
            ['key' => 'is_active', 'label' => 'Tampil', 'type' => 'boolean', 'sortable' => true],
        ];
    }

    protected function filters(): array
    {
        return [
            'category' => [
                'label' => 'Semua kategori',
                'options' => Frame::CATEGORIES,
                'apply' => fn (Builder $query, string $value) => $query->where('category', $value),
            ],
        ];
    }

    protected function row(Model $model): array
    {
        return [
            'image' => Media::url($model->image_path),
            'name' => $model->name,
            'category' => Frame::CATEGORIES[$model->category] ?? $model->category,
            'size' => $model->size,
            'price' => $model->price,
            'is_featured' => $model->is_featured,
            'is_active' => $model->is_active,
        ];
    }

    protected function fields(): array
    {
        return [
            ['name' => 'name', 'label' => 'Nama', 'type' => 'text', 'required' => true],
            ['name' => 'slug', 'label' => 'Slug', 'type' => 'text', 'help' => 'Kosongkan agar dibuat otomatis.'],
            ['name' => 'category', 'label' => 'Kategori', 'type' => 'select', 'options' => Frame::CATEGORIES, 'required' => true],
            ['name' => 'size', 'label' => 'Ukuran', 'type' => 'text', 'help' => 'Contoh: 12R (30 x 40 cm)'],
            ['name' => 'material', 'label' => 'Bahan', 'type' => 'text'],
            ['name' => 'price', 'label' => 'Harga', 'type' => 'money', 'required' => true],
            ['name' => 'description', 'label' => 'Deskripsi', 'type' => 'textarea'],
            ['name' => 'image_path', 'label' => 'Foto produk', 'type' => 'image'],
            ['name' => 'is_featured', 'label' => 'Tampilkan di promo beranda', 'type' => 'toggle'],
            ['name' => 'is_active', 'label' => 'Tampil di katalog', 'type' => 'toggle', 'default' => true],
            ['name' => 'sort_order', 'label' => 'Urutan', 'type' => 'number', 'default' => 0],
        ];
    }
}
