<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\FaqRequest;
use App\Models\Faq;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class FaqController extends ResourceController
{
    protected string $model = Faq::class;

    protected string $request = FaqRequest::class;

    protected string $routeName = 'admin.faqs';

    protected string $title = 'FAQ';

    protected string $singular = 'Pertanyaan';

    protected array $searchable = ['question', 'answer'];

    protected string $defaultSort = 'sort_order';

    protected string $defaultDirection = 'asc';

    protected function columns(): array
    {
        return [
            ['key' => 'question', 'label' => 'Pertanyaan', 'sortable' => true],
            ['key' => 'answer', 'label' => 'Jawaban'],
            ['key' => 'is_published', 'label' => 'Tampil', 'type' => 'boolean', 'sortable' => true],
            ['key' => 'sort_order', 'label' => 'Urutan', 'type' => 'number', 'sortable' => true],
        ];
    }

    protected function row(Model $model): array
    {
        return [
            'question' => $model->question,
            'answer' => Str::limit($model->answer, 90),
            'is_published' => $model->is_published,
            'sort_order' => $model->sort_order,
        ];
    }

    protected function fields(): array
    {
        return [
            ['name' => 'question', 'label' => 'Pertanyaan', 'type' => 'text', 'required' => true],
            ['name' => 'answer', 'label' => 'Jawaban', 'type' => 'textarea', 'required' => true],
            ['name' => 'is_published', 'label' => 'Tampilkan', 'type' => 'toggle', 'default' => true],
            ['name' => 'sort_order', 'label' => 'Urutan', 'type' => 'number', 'default' => 0],
        ];
    }
}
