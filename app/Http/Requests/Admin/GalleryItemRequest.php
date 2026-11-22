<?php

namespace App\Http\Requests\Admin;

use App\Models\GalleryItem;
use Illuminate\Validation\Rule;

class GalleryItemRequest extends AdminRequest
{
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:100'],
            'category' => ['required', Rule::in(array_keys(GalleryItem::CATEGORIES))],
            'is_published' => ['boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            // A new gallery item needs a photo.
            'image_path' => [$this->recordId() ? 'nullable' : 'required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }
}
