<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // Isian yang mengandung @ dianggap email, jadi formatnya diperiksa (Figma 1.3).
            'login' => ['required', 'string', function ($attribute, $value, $fail) {
                if (str_contains((string) $value, '@') && ! filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    $fail('Format email tidak valid');
                }
            }],
            'password' => ['required', 'string', 'min:8'],
        ];
    }

    public function messages(): array
    {
        return ['password.min' => 'Password minimal 8 karakter'];
    }

    public function attributes(): array
    {
        return ['login' => 'Username atau email'];
    }
}