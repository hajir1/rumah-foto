<?php

namespace App\Http\Requests\Admin;

use Illuminate\Validation\Rule;

class PackageRequest extends AdminRequest
{
    public function rules(): array
    {
        return [
            'service_id' => ['required', 'exists:services,id'],
            'name' => ['required', 'string', 'max:100'],
            'slug' => ['nullable', 'alpha_dash', 'max:100', Rule::unique('packages', 'slug')->ignore($this->recordId())],
            'price' => ['required', 'integer', 'min:0'],
            'slot_count' => ['required', 'integer', 'min:1', 'max:36'],
            'max_extra_slots' => ['required', 'integer', 'min:0', 'max:12'],
            'extra_slot_price' => ['required', 'integer', 'min:0'],
            'included_people' => ['required', 'integer', 'min:1', 'max:500'],
            'included_prints' => ['required', 'integer', 'min:0', 'max:50'],
            'included_mua' => ['required', 'integer', 'min:0', 'max:10'],
            'facilities' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['boolean'],
        ];
    }
}
