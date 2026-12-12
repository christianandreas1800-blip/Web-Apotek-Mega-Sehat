<?php
 
namespace App\Http\Requests\Inventory;
 
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
 
class DefectaNoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }
 
    public function rules(): array
    {
        return [
            'medicine_id' => ['nullable', 'exists:medicines,id'],
            'item_name' => ['required', 'string', 'max:150'],
            'qty' => ['required', 'integer', 'min:1'],
            'note' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::in(['pending', 'noted'])],
        ];
    }
 
    public function attributes(): array
    {
        return ['medicine_id' => 'Obat', 'item_name' => 'Nama barang', 'qty' => 'Jumlah', 'note' => 'Catatan', 'status' => 'Status'];
    }
}