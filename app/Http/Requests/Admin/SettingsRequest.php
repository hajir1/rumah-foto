<?php

namespace App\Http\Requests\Admin;

class SettingsRequest extends AdminRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'capacity_people' => ['required', 'integer', 'min:1', 'max:500'],
            'slot_minutes' => ['required', 'integer', 'in:10,15,20,30,45,60'],
            'hours' => ['required', 'array', 'size:7'],
            'hours.*.day' => ['required', 'integer', 'between:1,7', 'distinct'],
            'hours.*.is_closed' => ['boolean'],
            'hours.*.open_time' => ['required_unless:hours.*.is_closed,true', 'nullable', 'date_format:H:i'],
            'hours.*.close_time' => ['required_unless:hours.*.is_closed,true', 'nullable', 'date_format:H:i', 'after:hours.*.open_time'],
        ];
    }

    public function messages(): array
    {
        return [
            'hours.*.close_time.after' => 'Jam tutup harus setelah jam buka.',
            'slot_minutes.in' => 'Durasi slot harus 10, 15, 20, 30, 45, atau 60 menit.',
        ];
    }
}
