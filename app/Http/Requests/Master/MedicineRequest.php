<?php

namespace App\Http\Requests\Master;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MedicineRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:20', Rule::unique('medicines', 'code')->ignore($this->route('medicine'))],
            'name' => ['required', 'string', 'max:150'],
            'category_id' => ['required', 'exists:categories,id'],
            'class' => ['required', Rule::in(['Bebas', 'Bebas Terbatas', 'Keras', 'Psikotropika', 'Narkotika'])],
            'form' => ['required', 'string', 'max:40'],
            'unit' => ['required', 'string', 'max:30'],
            'buy_price' => ['required', 'integer', 'min:0'],
            'sell_price' => ['required', 'integer', 'min:0', 'gte:buy_price'],
            'min_stock' => ['required', 'integer', 'min:0'],
            'description' => ['nullable', 'string', 'max:500'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ];
    }

    public function attributes(): array
    {
        return [
            'code' => 'Kode obat',
            'name' => 'Nama obat',
            'category_id' => 'Kategori',
            'class' => 'Golongan',
            'form' => 'Sediaan',
            'unit' => 'Satuan',
            'buy_price' => 'Harga beli',
            'sell_price' => 'Harga jual',
            'min_stock' => 'Stok minimum',
            'description' => 'Deskripsi',
            'status' => 'Status',
        ];
    }

    public function messages(): array
    {
        return [
            'sell_price.gte' => 'Harga jual tidak boleh lebih rendah dari harga beli.',
        ];
    }
}