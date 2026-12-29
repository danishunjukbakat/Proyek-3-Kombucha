<?php

namespace App\Services;

use App\Models\Batch;
use App\Models\Item;
use App\Models\PurchaseLot;
use App\Models\StockMovement;
use Illuminate\Support\Collection;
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

    /**
     * Lepas sisa cadangan batch yang belum terpakai.
     * Dipakai saat batch dibatalkan dan di akhir complete(), supaya cadangan
     * yang tidak jadi dipakai (aktual < rencana) tidak menggantung.
     */
    public function release(Batch $batch, ?int $userId = null): void
    {
        $reserves = StockMovement::where('batch_id', $batch->id)
            ->where('type', StockMovement::TYPE_RESERVE)
            ->lockForUpdate()->get()
            ->groupBy('purchase_lot_id');

        foreach ($reserves as $lotId => $moves) {
            $sudahKeluar = (float) StockMovement::where('batch_id', $batch->id)
                ->where('purchase_lot_id', $lotId)
                ->whereIn('type', [StockMovement::TYPE_RELEASE, StockMovement::TYPE_OUT])
                ->sum('qty');
            $sisa = (float) $moves->sum('qty') - $sudahKeluar;
            if ($sisa <= 0.0005) continue;

            $lot = PurchaseLot::lockForUpdate()->find($lotId);
            if (!$lot) continue;
            $lepas = min($sisa, (float) $lot->qty_reserved);
            if ($lepas <= 0) continue;
            $lot->decrement('qty_reserved', $lepas);
            StockMovement::create([
                'purchase_lot_id' => $lot->id,
                'batch_id' => $batch->id,
                'type' => StockMovement::TYPE_RELEASE,
                'qty' => $lepas,
                'unit_cost' => $moves->first()->unit_cost,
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

    public const EPS = 0.0004;

    public static function status(float $available, float $minStock): string
    {
        if ($available <= self::EPS) {
            return 'habis';
        }

        return $available <= $minStock + self::EPS ? 'menipis' : 'aman';
    }

    /**
     * Ringkasan stok seluruh item. Setiap item diberi atribut:
     * stock_received, stock_reserved, stock_used, stock_available, stock_status.
     *
     * @param  array{q?:?string,category?:?string,status?:?string,active?:?string}  $filters
     * @return Collection<int, Item>
     */
    public function summary(array $filters = []): Collection
    {
        $search = trim((string) ($filters['q'] ?? ''));

        $items = Item::query()
            ->withSum('lots as sum_received', 'qty_received')
            ->withSum('lots as sum_reserved', 'qty_reserved')
            ->withSum('lots as sum_used', 'qty_used')
            ->when($search !== '', fn($q) => $q->where(function ($w) use ($search) {
                $w->where('name', 'like', '%' . $search . '%')->orWhere('code', 'like', '%' . $search . '%');
            }))
            ->when(!empty($filters['category']), fn($q) => $q->where('category', $filters['category']))
            ->when(($filters['active'] ?? null) === 'aktif', fn($q) => $q->where('is_active', true))
            ->when(($filters['active'] ?? null) === 'nonaktif', fn($q) => $q->where('is_active', false))
            ->orderBy('category')
            ->orderBy('code')
            ->get();

        $items->each(function (Item $item) {
            $item->stock_received = round((float) $item->sum_received, 3);
            $item->stock_reserved = round((float) $item->sum_reserved, 3);
            $item->stock_used = round((float) $item->sum_used, 3);
            $item->stock_available = round($item->stock_received - $item->stock_reserved - $item->stock_used, 3);
            $item->stock_status = self::status($item->stock_available, (float) $item->min_stock);
        });

        if (!empty($filters['status'])) {
            $items = $items->filter(fn(Item $i) => $i->stock_status === $filters['status'])->values();
        }

        return $items;
    }

    /**
     * Kode pembelian yang masih punya sisa, urut FIFO (tanggal terima terlama dahulu, lalu id).
     * Dipakai Anggota 1 sebagai acuan urutan pencadangan bahan untuk batch.
     *
     * @return Collection<int, PurchaseLot>
     */
    public function fifoLots(Item $item): Collection
    {
        return PurchaseLot::query()
            ->where('item_id', $item->id)
            ->whereRaw('(qty_received - qty_reserved - qty_used) > ?', [self::EPS])
            ->orderBy('received_date')
            ->orderBy('id')
            ->get();
    }
}
