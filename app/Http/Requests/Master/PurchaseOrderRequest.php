<?php

namespace App\Http\Requests\Master;

use Illuminate\Foundation\Http\FormRequest;

class PurchaseOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'ordered_at' => ['required', 'date'],
            'eta_date' => ['nullable', 'date', 'after_or_equal:ordered_at'],
            'payment_term' => ['nullable', 'string', 'max:40'],
            'note' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.medicine_id' => ['required', 'distinct', 'exists:medicines,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.unit_price' => ['required', 'integer', 'min:0'],
        ];
    }

    public function attributes(): array
    {
        return [
            'supplier_id' => 'Supplier',
            'ordered_at' => 'Tanggal pesan',
            'eta_date' => 'Estimasi kedatangan',
            'items' => 'Daftar obat',
            'items.*.medicine_id' => 'Obat',
            'items.*.quantity' => 'Jumlah',
            'items.*.unit_price' => 'Harga satuan',
        ];
    }

    public function messages(): array
    {
        return [
            'items.required' => 'Tambahkan minimal satu obat pada PO.',
            'items.*.medicine_id.distinct' => 'Obat yang sama tidak boleh dipilih dua kali.',
            'items.*.quantity.min' => 'Validasi: Jumlah pesanan setiap obat harus lebih dari 0.',
        ];
    }
}