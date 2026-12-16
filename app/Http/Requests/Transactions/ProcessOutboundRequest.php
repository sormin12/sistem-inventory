<?php

namespace App\Http\Requests\Transactions;

use Illuminate\Foundation\Http\FormRequest;

class ProcessOutboundRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('outbound.process') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1'],
            'items.*.location_id' => ['nullable', 'integer', 'exists:locations,id'],
            'items.*.issue_qty' => ['nullable', 'numeric', 'min:0', 'max:999999999999.99'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'items.required' => 'Rincian pengeluaran barang wajib diisi.',
            'items.*.location_id.exists' => 'Lokasi rak pengambilan yang dipilih tidak valid.',
            'items.*.issue_qty.numeric' => 'Jumlah barang dikeluarkan harus berupa angka.',
            'items.*.issue_qty.min' => 'Jumlah barang dikeluarkan tidak boleh bernilai negatif.',
        ];
    }
}
