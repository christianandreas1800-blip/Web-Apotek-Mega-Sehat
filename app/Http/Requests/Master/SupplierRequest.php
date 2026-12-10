<?php

namespace App\Http\Requests\Master;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SupplierRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:20', Rule::unique('suppliers', 'code')->ignore($this->route('supplier'))],
            'company_name' => ['required', 'string', 'max:150'],
            'contact_name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['required', 'email', 'max:150'],
            'city' => ['required', 'string', 'max:80'],
            'address' => ['nullable', 'string', 'max:500'],
            'payment_term' => ['nullable', Rule::in(['Tunai', '7 hari', '14 hari', '30 hari', '45 hari'])],
            'delivery_estimate' => ['nullable', 'string', 'max:40'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ];
    }

    public function attributes(): array
    {
        return [
            'code' => 'Kode supplier',
            'company_name' => 'Nama perusahaan',
            'contact_name' => 'Nama kontak',
            'phone' => 'Telepon',
            'email' => 'Email',
            'city' => 'Kota',
            'address' => 'Alamat',
            'status' => 'Status pemasok',
            'payment_term' => 'Termin pembayaran',
            'delivery_estimate' => 'Estimasi pengiriman',
        ];
    }
}