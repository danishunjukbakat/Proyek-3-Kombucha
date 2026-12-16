<?php

namespace App\Services;

use App\Models\Item;
use App\Models\PurchaseLot;
use Illuminate\Support\Str;

/**
 * Membuat kode pembelian otomatis: {KATEGORI}-{KODE ITEM}-{URUTAN 3 DIGIT}
 * Contoh: RM-SUG-009, PKG-PET250-004 (FR-04).
 *
 * Harus dipanggil di dalam DB::transaction dengan baris item sudah di-lock (lockForUpdate),
 * supaya dua penerimaan bersamaan tidak mendapat nomor urut yang sama.
 */
class PurchaseCodeGenerator
{
    public function next(Item $item): string
    {
        $prefix = $item->category->value . '-' . $item->code . '-';

        $last = PurchaseLot::query()
            ->where('item_id', $item->id)
            ->pluck('purchase_code')
            ->map(fn(string $code) => (int) Str::afterLast($code, '-'))
            ->max() ?? 0;

        return $prefix . str_pad((string) ($last + 1), 3, '0', STR_PAD_LEFT);
    }
}
