<?php

namespace App\Http\Requests\Admin;

use App\Models\CafeMenuItem;
use Illuminate\Validation\Rule;

class CafeMenuItemRequest extends AdminRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'category' => ['required', Rule::in(array_keys(CafeMenuItem::CATEGORIES))],
            'price' => ['required', 'integer', 'min:0'],
            'description' => ['nullable', 'string', 'max:255'],
            'is_available' => ['boolean'],
            'is_featured' => ['boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            ...$this->imageRules('image_path'),
        ];
    }
}
