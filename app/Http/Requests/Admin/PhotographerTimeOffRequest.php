<?php

namespace App\Http\Requests\Admin;

use Illuminate\Validation\Rule;

class PhotographerTimeOffRequest extends AdminRequest
{
    public function rules(): array
    {
        return [
            'photographer_id' => ['required', 'exists:photographers,id'],
            'date' => ['required', 'date_format:Y-m-d', Rule::unique('photographer_time_off')->where('photographer_id', $this->input('photographer_id'))->ignore($this->recordId())],
            'reason' => ['nullable', 'string', 'max:150'],
        ];
    }

    public function messages(): array
    {
        return ['date.unique' => 'Fotografer ini sudah tercatat libur pada tanggal tersebut.'];
    }
}
