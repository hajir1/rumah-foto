<?php

namespace App\Http\Requests\Admin;

use Illuminate\Validation\Rule;

class PhotographerRequest extends AdminRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'slug' => ['nullable', 'alpha_dash', 'max:100', Rule::unique('photographers', 'slug')->ignore($this->recordId())],
            'title' => ['nullable', 'string', 'max:100'],
            'bio' => ['nullable', 'string', 'max:1000'],
            'session_fee' => ['required', 'integer', 'min:0'],
            'experience_years' => ['required', 'integer', 'min:0', 'max:60'],
            'service_slugs' => ['nullable', 'array'],
            'service_slugs.*' => ['string', 'exists:services,slug'],
            'is_active' => ['boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            ...$this->imageRules('photo_path'),
            ...$this->imagesRules('portfolio'),
        ];
    }
}
