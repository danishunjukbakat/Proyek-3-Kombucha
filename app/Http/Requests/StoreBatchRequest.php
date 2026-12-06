<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreBatchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isProduksi() ?? false;
    }

    protected function prepareForValidation(): void
    {
        // Buang baris item yang jumlah rencananya kosong / 0, supaya form boleh
        // menampilkan semua item tapi hanya yang diisi yang tersimpan.
        $items = collect($this->input('items', []))
            ->filter(fn ($row) => isset($row['planned_qty']) && $row['planned_qty'] !== '' && (float) $row['planned_qty'] > 0)
            ->values()->all();
        $this->merge(['items' => $items]);
    }

    public function rules(): array
    {
        return [
            'production_date' => ['required', 'date'],
            'variant' => ['required', 'string', 'max:100'],
            'target_liters' => ['required', 'numeric', 'min:0.1'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_id' => ['required', 'exists:items,id', 'distinct'],
            'items.*.planned_qty' => ['required', 'numeric', 'min:0.001'],
        ];
    }
}