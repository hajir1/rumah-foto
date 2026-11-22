<?php

namespace App\Http\Requests\Admin;

use Illuminate\Validation\Rule;

class ServiceRequest extends AdminRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'slug' => ['nullable', 'alpha_dash', 'max:100', Rule::unique('services', 'slug')->ignore($this->recordId())],
            'description' => ['nullable', 'string', 'max:1000'],
            'location_type' => ['required', Rule::in(['indoor', 'outdoor', 'both'])],
            'outdoor_fee' => ['required', 'integer', 'min:0'],
            'is_featured' => ['boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            ...$this->imageRules('image_path'),
        ];
    }
}
