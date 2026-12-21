<?php

namespace App\Services;

use App\Models\Batch;
use App\Models\PurchaseLot;
use App\Models\StockMovement;
use Illuminate\Validation\ValidationException;

class StockService
{
    /** Total stok tersedia (belum dicadangkan, belum terpakai) untuk satu item. */
    public function availableForItem(int $itemId): float
    {
        return (float) PurchaseLot::where('item_id', $itemId)
            ->selectRaw('COALESCE(SUM(qty_received - qty_reserved - qty_used), 0) as avail')
            ->value('avail');
    }

    /**
     * Cek kecukupan semua item rencana batch (BR-01).
     * Mengembalikan daftar kekurangan: [item_id => kurang_sebanyak].
     */
    public function shortages(Batch $batch): array
    {
        $kurang = [];
        foreach ($batch->items as $batchItem) {
            $tersedia = $this->availableForItem($batchItem->item_id);
            if ($tersedia < (float) $batchItem->planned_qty) {
                $kurang[$batchItem->item_id] = (float) $batchItem->planned_qty - $tersedia;
            }
        }
        return $kurang;
    }

    /**
     * Cadangkan stok rencana batch, FIFO dari lot tertua (dipakai saat submit, DEV-06).
     * Wajib dipanggil di dalam DB::transaction oleh pemanggil.
     */
    public function reserve(Batch $batch, ?int $userId = null): void
    {
        foreach ($batch->items as $batchItem) {
            $sisa = (float) $batchItem->planned_qty;
            $lots = PurchaseLot::where('item_id', $batchItem->item_id)
                ->orderBy('received_date')->orderBy('id')
                ->lockForUpdate()->get();

            foreach ($lots as $lot) {
                if ($sisa <= 0) break;
                $ambil = min($sisa, $lot->qtyAvailable());
                if ($ambil <= 0) continue;

                $lot->increment('qty_reserved', $ambil);
                StockMovement::create([
                    'purchase_lot_id' => $lot->id,
                    'batch_id' => $batch->id,
                    'type' => StockMovement::TYPE_RESERVE,
                    'qty' => $ambil,
                    'unit_cost' => $lot->unit_price,
                    'moved_at' => now(),
                    'created_by' => $userId,
                ]);
                $sisa -= $ambil;
            }

            if ($sisa > 0) {
                throw ValidationException::withMessages([
                    'stok' => "Stok {$batchItem->item->name} tidak cukup, kurang " . rtrim(rtrim(number_format($sisa, 3, ',', ''), '0'), ',') . " {$batchItem->item->unit}.",
                ]);
            }
        }
    }

    /** Lepas semua cadangan batch (dipakai saat batch dibatalkan / dikembalikan ke Draf). */
    public function release(Batch $batch, ?int $userId = null): void
    {
        $reserves = StockMovement::where('batch_id', $batch->id)
            ->where('type', StockMovement::TYPE_RESERVE)
            ->lockForUpdate()->get();

        foreach ($reserves as $move) {
            $lot = PurchaseLot::lockForUpdate()->find($move->purchase_lot_id);
            if (!$lot) continue;
            $lot->decrement('qty_reserved', min((float) $move->qty, (float) $lot->qty_reserved));
            StockMovement::create([
                'purchase_lot_id' => $lot->id,
                'batch_id' => $batch->id,
                'type' => StockMovement::TYPE_RELEASE,
                'qty' => $move->qty,
                'unit_cost' => $move->unit_cost,
                'moved_at' => now(),
                'created_by' => $userId,
            ]);
        }
    }

    /**
     * Alokasi FIFO pemakaian aktual satu item saat batch diselesaikan (BR-05, DEV-07).
     * Mengembalikan total biaya dari lot-lot yang terpakai.
     * Prioritas: lot yang dicadangkan untuk batch ini dulu, baru lot lain yang tersedia.
     */
    public function allocateFifo(Batch $batch, int $itemId, float $qty, ?int $userId = null): float
    {
        $sisa = $qty;
        $totalCost = 0.0;

        $reservedLotIds = StockMovement::where('batch_id', $batch->id)
            ->where('type', StockMovement::TYPE_RESERVE)
            ->join('purchase_lots', 'purchase_lots.id', '=', 'stock_movements.purchase_lot_id')
            ->where('purchase_lots.item_id', $itemId)
            ->pluck('purchase_lots.id')->unique()->all();

        $lots = PurchaseLot::where('item_id', $itemId)
            ->orderBy('received_date')->orderBy('id')
            ->lockForUpdate()->get()
            ->sortBy(fn ($lot) => in_array($lot->id, $reservedLotIds, true) ? 0 : 1)
            ->values();

        foreach ($lots as $lot) {
            if ($sisa <= 0) break;
            $cadanganBatchIni = in_array($lot->id, $reservedLotIds, true)
                ? (float) StockMovement::where('batch_id', $batch->id)
                    ->where('purchase_lot_id', $lot->id)
                    ->where('type', StockMovement::TYPE_RESERVE)->sum('qty')
                  - (float) StockMovement::where('batch_id', $batch->id)
                    ->where('purchase_lot_id', $lot->id)
                    ->whereIn('type', [StockMovement::TYPE_RELEASE, StockMovement::TYPE_OUT])->sum('qty')
                : 0.0;
            $bolehDiambil = $lot->qtyAvailable() + max(0.0, $cadanganBatchIni);
            $ambil = min($sisa, $bolehDiambil, $lot->qtyRemaining());
            if ($ambil <= 0) continue;

            $lepasCadangan = min((float) $lot->qty_reserved, max(0.0, $cadanganBatchIni), $ambil);
            if ($lepasCadangan > 0) $lot->decrement('qty_reserved', $lepasCadangan);
            $lot->increment('qty_used', $ambil);

            StockMovement::create([
                'purchase_lot_id' => $lot->id,
                'batch_id' => $batch->id,
                'type' => StockMovement::TYPE_OUT,
                'qty' => $ambil,
                'unit_cost' => $lot->unit_price,
                'moved_at' => now(),
                'created_by' => $userId,
            ]);
            $totalCost += $ambil * (float) $lot->unit_price;
            $sisa -= $ambil;
        }

        if ($sisa > 0.0005) {
            throw ValidationException::withMessages([
                'stok' => 'Stok tidak cukup untuk menyelesaikan batch, kekurangan ' . number_format($sisa, 3) . '.',
            ]);
        }

        return round($totalCost, 2);
    }
}