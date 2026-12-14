<?php
 
namespace App\Http\Requests\Insight;
 
use Illuminate\Foundation\Http\FormRequest;
 
class PromotionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }
 
    public function rules(): array
    {
        return [
            'medicine_id' => ['required', 'exists:medicines,id'],
            'name' => ['nullable', 'string', 'max:150'],
            'discount_percent' => ['required', 'integer', 'between:5,50'],
            // Promosi baru tidak boleh dimulai di masa lalu; saat edit, tanggal mulai lama boleh dipertahankan.
            'start_date' => array_filter(['required', 'date', $this->isMethod('POST') ? 'after_or_equal:today' : null]),
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'reason' => ['nullable', 'string', 'max:200'],
        ];
    }
 
    public function attributes(): array
    {
        return [
            'medicine_id' => 'Obat', 'name' => 'Nama promosi', 'discount_percent' => 'Diskon',
            'start_date' => 'Tanggal mulai', 'end_date' => 'Tanggal selesai', 'reason' => 'Alasan',
        ];
    }
 
    public function messages(): array
    {
        return [
            'discount_percent.between' => 'Diskon harus antara 5% dan 50%.',
            'start_date.after_or_equal' => 'Tanggal mulai tidak boleh sebelum hari ini.',
            'end_date.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
        ];
    }
}
