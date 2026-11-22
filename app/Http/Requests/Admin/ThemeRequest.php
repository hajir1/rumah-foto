<?php

namespace App\Http\Requests\Admin;

use Illuminate\Validation\Rule;

class ThemeRequest extends AdminRequest
{
    public function rules(): array
    {
        return [
            'code' => ['required', 'alpha_dash', 'max:30', Rule::unique('themes', 'code')->ignore($this->recordId())],
            'name' => ['required', 'string', 'max:100'],
            'tagline' => ['nullable', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            ...$this->imagesRules('images', 8),
        ];
    }
}
