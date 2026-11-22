<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserRequest extends AdminRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($this->recordId())],
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
            'password' => [$this->recordId() ? 'nullable' : 'required', 'string', Password::min(8)],
        ];
    }
}
