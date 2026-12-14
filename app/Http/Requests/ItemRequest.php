<?php

namespace App\Http\Requests;

use App\Enums\ItemCategory;
use App\Enums\ItemUnit;
use App\Support\Roles;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Validasi tambah/ubah item (FR-03). Hanya Bagian Persediaan yang boleh mengubah data master item. */
class ItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Roles::of($this->user()) === Roles::PERSEDIAAN;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'code' => strtoupper(trim((string) $this->input('code'))),
            'name' => trim((string) $this->input('name')),
            'min_stock' => $this->filled('min_stock') ? $this->input('min_stock') : 0,
        ]);
    }

    public function rules(): array
    {
        $item = $this->route('item');

        return [
            'code' => [
                'required',
                'string',
                'max:30',
                'regex:/^[A-Z0-9]+$/',
                Rule::unique('items', 'code')->ignore($item?->id),
            ],
            'name' => ['required', 'string', 'max:100'],
            'category' => ['required', Rule::enum(ItemCategory::class)],
            'unit' => ['required', Rule::enum(ItemUnit::class)],
            'min_stock' => ['required', 'numeric', 'min:0', 'max:99999999999'],
        ];
    }

    public function messages(): array
    {
        return [
            'code.regex' => 'Kode item hanya boleh huruf besar dan angka tanpa spasi (contoh: SUG, PET250).',
            'code.unique' => 'Kode item sudah dipakai item lain.',
        ];
    }

    public function attributes(): array
    {
        return [
            'code' => 'kode item',
            'name' => 'nama item',
            'category' => 'kategori',
            'unit' => 'satuan',
            'min_stock' => 'batas stok minimum',
        ];
    }
}
