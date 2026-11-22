<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\TestimonialRequest;
use App\Models\Testimonial;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class TestimonialController extends ResourceController
{
    protected string $model = Testimonial::class;

    protected string $request = TestimonialRequest::class;

    protected string $routeName = 'admin.testimonials';

    protected string $title = 'Testimoni';

    protected string $singular = 'Testimoni';

    protected array $searchable = ['name', 'context', 'quote'];

    protected string $defaultSort = 'sort_order';

    protected string $defaultDirection = 'asc';

    protected function columns(): array
    {
        return [
            ['key' => 'name', 'label' => 'Nama', 'sortable' => true],
            ['key' => 'context', 'label' => 'Sesi', 'sortable' => true],
            ['key' => 'quote', 'label' => 'Testimoni'],
            ['key' => 'rating', 'label' => 'Rating', 'type' => 'number', 'sortable' => true],
            ['key' => 'is_published', 'label' => 'Tampil', 'type' => 'boolean', 'sortable' => true],
        ];
    }

    protected function row(Model $model): array
    {
        return [
            'name' => $model->name,
            'context' => $model->context,
            'quote' => Str::limit($model->quote, 80),
            'rating' => $model->rating,
            'is_published' => $model->is_published,
        ];
    }

    protected function fields(): array
    {
        return [
            ['name' => 'name', 'label' => 'Nama pelanggan', 'type' => 'text', 'required' => true],
            ['name' => 'context', 'label' => 'Jenis sesi', 'type' => 'text', 'help' => 'Contoh: Foto keluarga'],
            ['name' => 'quote', 'label' => 'Testimoni', 'type' => 'textarea', 'required' => true],
            ['name' => 'rating', 'label' => 'Rating', 'type' => 'select', 'options' => ['5' => '5 bintang', '4' => '4 bintang', '3' => '3 bintang', '2' => '2 bintang', '1' => '1 bintang'], 'default' => 5],
            ['name' => 'is_published', 'label' => 'Tampilkan', 'type' => 'toggle', 'default' => true],
            ['name' => 'sort_order', 'label' => 'Urutan', 'type' => 'number', 'default' => 0],
        ];
    }
}
