<?php

namespace App\Services;

use App\Models\Batch;

/**
 * Hitung biaya batch, COGS per botol, dan margin (FR-10, dasar DEV-08).
 * Rumus AC-17: COGS per botol = (biaya bahan per mL x ukuran mL) + biaya kemasan + biaya label.
 */
class CostingService
{
    public function fillOutputsCost(Batch $batch): void
    {
        $batch->loadMissing(['items.item', 'outputs.product']);

        // Biaya bahan baku (RM) saja, untuk biaya per mL.
        $rmCost = (float) $batch->items->filter(fn ($bi) => $bi->item && $bi->item->isRawMaterial())->sum('cost');
        $packedMl = (int) $batch->outputs->sum(fn ($o) => $o->qty_units * ($o->product->size_ml ?? 0));
        $rmPerMl = $packedMl > 0 ? $rmCost / $packedMl : 0.0;

        // Biaya satuan kemasan / label dari pemakaian aktual batch ini.
        $unitCostOf = function (?int $itemId) use ($batch): float {
            if (!$itemId) return 0.0;
            $bi = $batch->items->firstWhere('item_id', $itemId);
            if (!$bi || !$bi->actual_qty) return 0.0;
            return (float) $bi->cost / (float) $bi->actual_qty;
        };

        foreach ($batch->outputs as $output) {
            $product = $output->product;
            $cogs = ($rmPerMl * $product->size_ml)
                + $unitCostOf($product->packaging_item_id)
                + $unitCostOf($product->label_item_id);
            $harga = (float) $product->selling_price;

            $output->update([
                'rm_cost_per_ml' => round($rmPerMl, 4),
                'cogs_per_unit' => round($cogs, 2),
                'selling_price_snapshot' => $harga,
                'margin_percent' => $harga > 0 ? round((($harga - $cogs) / $harga) * 100, 2) : 0,
            ]);
        }
    }
}