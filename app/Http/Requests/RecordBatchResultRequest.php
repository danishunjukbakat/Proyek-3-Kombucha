<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RecordBatchResultRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isProduksi() ?? false;
    }

    public function rules(): array
    {
        return [
            'packed_liters' => ['nullable', 'numeric', 'min:0'],
            'loss_tester_liters' => ['nullable', 'numeric', 'min:0'],
            'end_liters' => ['nullable', 'numeric', 'min:0'],
            'starter_liters' => ['nullable', 'numeric', 'min:0'],
            'actuals' => ['required', 'array'],
            'actuals.*' => ['nullable', 'numeric', 'min:0'],
            'outputs' => ['required', 'array', 'min:1'],
            'outputs.*' => ['nullable', 'integer', 'min:0'],
        ];
    }
}