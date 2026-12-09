<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'pharmacy_name' => ['required', 'string', 'max:150'],
            'sia_number' => ['required', 'string', 'max:60'],
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'regex:/^[0-9+\\-\s]{8,20}$/'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'city' => ['required', 'string', 'max:80'],
            'address' => ['required', 'string', 'max:500'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'agree' => ['accepted'],
        ];
    }

    public function attributes(): array
    {
        return [
            'pharmacy_name' => 'Nama apotek',
            'sia_number' => 'Nomor SIA',
            'name' => 'Nama penanggung jawab',
            'phone' => 'Nomor telepon',
            'email' => 'Email',
            'city' => 'Kota / kabupaten',
            'address' => 'Alamat apotek',
            'password' => 'Password',
            'agree' => 'Persetujuan',
        ];
    }

    public function messages(): array
    {
        return [
            'sia_number.required' => 'Nomor SIA wajib diisi.',
            'email.email' => 'Format email tidak valid. Contoh: nama@apotek.co.id',
            'password.confirmed' => 'Password tidak sama dengan di atas.',
            'phone.regex' => 'Nomor telepon hanya boleh berisi angka, spasi, + atau -.',
            'agree.accepted' => 'Centang persetujuan Syarat & Ketentuan terlebih dahulu.',
        ];
    }
}