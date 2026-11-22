<?php

namespace App\Http\Requests\Admin;

class AddonRequest extends AdminRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
            'unit_label' => ['required', 'string', 'max:20'],
            'price' => ['required', 'integer', 'min:0'],
            'minutes_per_unit' => ['required', 'integer', 'min:0', 'max:240'],
            'max_quantity' => ['required', 'integer', 'min:0', 'max:100'],
            'is_active' => ['boolean'],
        ];
    }
}
