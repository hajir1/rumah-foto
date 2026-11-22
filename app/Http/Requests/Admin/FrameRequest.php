<?php

namespace App\Http\Requests\Admin;

use App\Models\Frame;
use Illuminate\Validation\Rule;

class FrameRequest extends AdminRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'slug' => ['nullable', 'alpha_dash', 'max:100', Rule::unique('frames', 'slug')->ignore($this->recordId())],
            'category' => ['required', Rule::in(array_keys(Frame::CATEGORIES))],
            'size' => ['nullable', 'string', 'max:30'],
            'material' => ['nullable', 'string', 'max:150'],
            'price' => ['required', 'integer', 'min:0'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['boolean'],
            'is_featured' => ['boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            ...$this->imageRules('image_path'),
        ];
    }
}
