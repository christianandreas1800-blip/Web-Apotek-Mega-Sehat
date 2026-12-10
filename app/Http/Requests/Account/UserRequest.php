<?php

namespace App\Http\Requests\Account;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $user = $this->route('user');

        return [
            'name' => ['required', 'string', 'max:100'],

            // Username dibuat otomatis dari email jika tidak diisi.
            'username' => [
                'nullable',
                'alpha_dash',
                'max:40',
                Rule::unique('users', 'username')->ignore($user),
            ],

            'email' => [
                'required',
                'email',
                'max:150',
                Rule::unique('users', 'email')->ignore($user),
            ],

            'phone' => ['nullable', 'string', 'max:20'],

            'role' => ['required', Rule::in(['admin', 'apoteker', 'ttk'])],

            'status' => ['required', Rule::in(['pending', 'active', 'inactive'])],

            'password' => [
                $user ? 'nullable' : 'required',
                'string',
                'min:8',
                'confirmed',
            ],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'Nama lengkap',
            'username' => 'Username',
            'email' => 'Email',
            'phone' => 'Telepon',
            'role' => 'Peran',
            'status' => 'Status',
            'password' => 'Password awal',
        ];
    }
}