<?php

namespace App\Http\Requests\Admin;

use App\Models\Studio;
use Illuminate\Validation\Rule;

class StudioClosureRequest extends AdminRequest
{
    public function rules(): array
    {
        return [
            'date' => ['required', 'date_format:Y-m-d', Rule::unique('blocked_dates')->where('studio_id', Studio::main()->id)->ignore($this->recordId())],
            'reason' => ['nullable', 'string', 'max:150'],
        ];
    }

    public function messages(): array
    {
        return ['date.unique' => 'Tanggal ini sudah tercatat sebagai hari libur.'];
    }
}
