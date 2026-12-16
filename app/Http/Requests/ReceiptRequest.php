<?php

namespace App\Http\Requests;

use App\Support\Roles;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Validasi penerimaan item (FR-04). Tambah/ubah/hapus hanya untuk Bagian Persediaan. */
class ReceiptRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Roles::of($this->user()) === Roles::PERSEDIAAN;
    }

    public function rules(): array
    {
        // Penghapusan tidak membawa isian formulir; cukup lolos pemeriksaan role di authorize().
        if ($this->isMethod('DELETE')) {
            return [];
        }

        $rules = [
            'received_date' => ['required', 'date', 'before_or_equal:today'],
            'qty_received' => ['required', 'numeric', 'gt:0', 'max:99999999999'],
            'total_price' => ['required', 'numeric', 'min:0', 'max:999999999999'],
            'supplier' => ['nullable', 'string', 'max:100'],
        ];

        // Item hanya dipilih saat penerimaan baru; pada perubahan item tidak boleh diganti.
        if ($this->isMethod('POST')) {
            $rules['item_id'] = [
                'required',
                Rule::exists('items', 'id')->where('is_active', true),
            ];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'item_id.exists' => 'Item tidak ditemukan atau sudah nonaktif.',
            'received_date.before_or_equal' => 'Tanggal terima tidak boleh melewati hari ini.',
            'qty_received.gt' => 'Jumlah diterima harus lebih dari 0.',
        ];
    }

    public function attributes(): array
    {
        return [
            'item_id' => 'item',
            'received_date' => 'tanggal terima',
            'qty_received' => 'jumlah diterima',
            'total_price' => 'harga total',
            'supplier' => 'pemasok',
        ];
    }
}
