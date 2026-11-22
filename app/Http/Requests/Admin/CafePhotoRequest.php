<?php

namespace App\Http\Requests\Admin;

use App\Models\CafePhoto;
use Illuminate\Validation\Rule;

class CafePhotoRequest extends AdminRequest
{
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:100'],
            'category' => ['required', Rule::in(array_keys(CafePhoto::CATEGORIES))],
            'is_featured' => ['boolean'],
            'is_published' => ['boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            // A new cafe photo needs an image.
            'image_path' => [$this->recordId() ? 'nullable' : 'required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }
}
