<?php

namespace App\Http\Requests\Master;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class GoodsReceiptRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $allowed = $this->route('purchaseOrder')->items->pluck('medicine_id')->all();

        return [
            'note' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.medicine_id' => ['required', Rule::in($allowed)],
            'items.*.received_qty' => ['required', 'integer', 'min:0'],
            'items.*.damaged_qty' => ['required', 'integer', 'min:0'],
            'items.*.batch_number' => ['required', 'string', 'max:40'],
            'items.*.expiry_date' => ['required', 'date', 'after:today'],
            'items.*.diff_reason' => ['nullable', 'string', 'max:200'],
        ];
    }

    public function messages(): array
    {
        return [
            'items.*.expiry_date.after' => 'Tanggal kedaluwarsa harus setelah hari ini.',
            'items.*.batch_number.required' => 'Nomor batch wajib diisi.',
            'items.*.expiry_date.required' => 'Tanggal kedaluwarsa wajib diisi.',
        ];
    }

    /**
     * Aturan tambahan: obat rusak tidak boleh melebihi yang diterima,
     * dan setiap selisih wajib ada alasannya.
     */
    public function after(): array
    {
        return [function (Validator $validator) {
            $ordered = $this->route('purchaseOrder')->items->pluck('quantity', 'medicine_id');

            foreach ($this->input('items', []) as $i => $row) {
                $received = (int) ($row['received_qty'] ?? 0);
                $damaged = (int) ($row['damaged_qty'] ?? 0);

                if ($damaged > $received) {
                    $validator->errors()->add(
                        "items.$i.damaged_qty",
                        'Jumlah rusak tidak boleh melebihi jumlah diterima.'
                    );
                }

                $different = $received !== (int) ($ordered[$row['medicine_id'] ?? 0] ?? 0) || $damaged > 0;

                if ($different && blank($row['diff_reason'] ?? null)) {
                    $validator->errors()->add(
                        "items.$i.diff_reason",
                        'Isi alasan jika ada selisih atau barang rusak.'
                    );
                }
            }
        }];
    }
}