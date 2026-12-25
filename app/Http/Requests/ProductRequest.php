<?php

namespace App\Http\Requests;

use App\Http\Controllers\ProductController;
use App\Models\Product;
use App\Support\Roles;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array(Roles::of($this->user()), ProductController::MANAGERS, true);
    }

    public function rules(): array
    {
        /** @var Product|null $product */
        $product = $this->route('product');
        $itemRule = fn(string $category, string $column) => [
            'required',
            Rule::exists('items', 'id')->where(function ($q) use ($category, $product, $column) {
                $q->where('category', $category)->where(function ($w) use ($product, $column) {
                    $w->where('is_active', true);
                    if ($product) {
                        $w->orWhere('id', $product->{$column});
                    }
                });
            }),
        ];

        return [
            'name' => ['required', 'string', 'max:100'],
            'variant' => [
                'required',
                'string',
                'max:50',
                Rule::unique('products', 'variant')
                    ->where('size_ml', $this->input('size_ml'))
                    ->ignore($product?->id),
            ],
            'size_ml' => ['required', 'integer', 'min:1', 'max:5000'],
            'package_item_id' => $itemRule('PKG', 'package_item_id'),
            'label_item_id' => $itemRule('LBL', 'label_item_id'),
            'selling_price' => ['required', 'numeric', 'min:0', 'max:999999999999'],
        ];
    }

    public function messages(): array
    {
        return [
            'variant.unique' => 'Kombinasi varian dan ukuran ini sudah ada.',
            'package_item_id.exists' => 'Kemasan harus berupa item kategori PKG yang aktif.',
            'label_item_id.exists' => 'Label harus berupa item kategori LBL yang aktif.',
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nama produk',
            'variant' => 'varian',
            'size_ml' => 'ukuran (mL)',
            'package_item_id' => 'kemasan',
            'label_item_id' => 'label',
            'selling_price' => 'harga jual',
        ];
    }
}
