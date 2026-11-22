<?php

namespace App\Http\Requests\Admin;

class MakeupArtistRequest extends AdminRequest
{
    protected function prepareForValidation(): void
    {
        // Accept "@lisamua", "lisamua" or a pasted profile link.
        $handle = (string) $this->input('instagram', '');
        $handle = preg_replace('~^(https?://)?(www\.)?instagram\.com/~i', '', trim($handle));

        $this->merge(['instagram' => trim((string) $handle, "@/ \t")]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'instagram' => ['required', 'string', 'max:60', 'regex:/^[A-Za-z0-9._]+$/'],
            'specialty' => ['nullable', 'string', 'max:120'],
            'is_active' => ['boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            ...$this->imageRules('photo_path'),
        ];
    }

    public function messages(): array
    {
        return ['instagram.regex' => 'Username Instagram hanya boleh huruf, angka, titik, dan garis bawah.'];
    }
}
