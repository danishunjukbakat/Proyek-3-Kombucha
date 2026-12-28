<?php

namespace App\Services;

use App\Enums\BatchStatus;
use App\Models\Batch;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BatchService
{
    public function __construct(
        private StockService $stock,
        private CostingService $costing,
    ) {}

    /** Buat batch Draf (FR-06, DEV-05). $items: [ ['item_id'=>, 'planned_qty'=>], ... ] */
    public function createDraft(array $data, array $items, int $userId): Batch
    {
        return DB::transaction(function () use ($data, $items, $userId) {
            $batch = Batch::create([
                'batch_no' => Batch::nextBatchNo(),
                'production_date' => $data['production_date'],
                'variant' => $data['variant'],
                'target_liters' => $data['target_liters'],
                'status' => BatchStatus::Draf,
                'created_by' => $userId,
            ]);
            foreach ($items as $row) {
                $batch->items()->create([
                    'item_id' => $row['item_id'],
                    'planned_qty' => $row['planned_qty'],
                ]);
            }
            return $batch;
        });
    }

    /** Ajukan batch: Draf -> Diproses, stok dicadangkan (FR-07, BR-01, DEV-06). */
    public function submit(Batch $batch, int $userId): Batch
    {
        return DB::transaction(function () use ($batch, $userId) {
            $batch = Batch::lockForUpdate()->findOrFail($batch->id);
            if (!$batch->status->canTransitionTo(BatchStatus::Diproses)) {
                throw ValidationException::withMessages(['status' => 'Batch harus berstatus Draf untuk diajukan.']);
            }
            $kurang = $this->stock->shortages($batch);
            if ($kurang) {
                $pesan = [];
                foreach ($batch->items as $bi) {
                    if (isset($kurang[$bi->item_id])) {
                        $pesan[] = "{$bi->item->name} kurang " . number_format($kurang[$bi->item_id], 3, ',', '.') . " {$bi->item->unit}";
                    }
                }
                // BR-01: satu item kurang, seluruh pengajuan ditolak, tidak ada cadangan sebagian.
                throw ValidationException::withMessages(['stok' => 'Pengajuan ditolak: ' . implode('; ', $pesan) . '.']);
            }
            $this->stock->reserve($batch, $userId);
            $batch->update(['status' => BatchStatus::Diproses]);
            return $batch;
        });
    }

    /** Batalkan batch Draf/Diproses dengan alasan wajib, cadangan dilepas (FR-07). */
    public function cancel(Batch $batch, string $reason, int $userId): Batch
    {
        return DB::transaction(function () use ($batch, $reason, $userId) {
            $batch = Batch::lockForUpdate()->findOrFail($batch->id);
            if (!$batch->status->canTransitionTo(BatchStatus::Dibatalkan)) {
                throw ValidationException::withMessages(['status' => 'Batch ini tidak dapat dibatalkan.']);
            }
            if ($batch->status === BatchStatus::Diproses) {
                $this->stock->release($batch, $userId);
            }
            $batch->update(['status' => BatchStatus::Dibatalkan, 'cancel_reason' => $reason]);
            return $batch;
        });
    }

    /**
     * Catat hasil dan selesaikan batch: Diproses -> Selesai (FR-08, FR-09, DEV-07).
     * $actuals: [item_id => qty], $outputs: [product_id => qty_units]
     */
    public function complete(Batch $batch, array $data, array $actuals, array $outputs, int $userId): Batch
    {
        return DB::transaction(function () use ($batch, $data, $actuals, $outputs, $userId) {
            $batch = Batch::lockForUpdate()->findOrFail($batch->id);
            if ($batch->status !== BatchStatus::Diproses) {
                // BR-03 + AC-14: batch Draf tidak bisa langsung diselesaikan.
                throw ValidationException::withMessages(['status' => 'Batch harus berstatus Diproses untuk diselesaikan.']);
            }
            $batch->loadMissing('items.item');

            // BR-06 bagian 1: pemakaian aktual tidak boleh melebihi cadangan + stok tersedia.
            foreach ($batch->items as $bi) {
                $aktual = (float) ($actuals[$bi->item_id] ?? 0);
                $maks = (float) $bi->planned_qty + $this->stock->availableForItem($bi->item_id);
                if ($aktual > $maks + 0.0005) {
                    throw ValidationException::withMessages([
                        'actuals' => "Pemakaian aktual {$bi->item->name} ({$aktual}) melebihi yang dicadangkan ditambah stok tersedia ({$maks}).",
                    ]);
                }
            }

            // BR-06 bagian 2 + AC-13: kemasan dan label terpakai harus sama dengan total botol dikemas.
            $products = Product::findMany(array_keys($outputs));
            $totalBotolPerItem = [];
            foreach ($products as $product) {
                foreach (['packaging_item_id', 'label_item_id'] as $kolom) {
                    if ($product->$kolom) {
                        $totalBotolPerItem[$product->$kolom] = ($totalBotolPerItem[$product->$kolom] ?? 0) + (int) ($outputs[$product->id] ?? 0);
                    }
                }
            }
            foreach ($totalBotolPerItem as $itemId => $totalBotol) {
                $terpakai = (float) ($actuals[$itemId] ?? 0);
                if ((int) $terpakai !== $totalBotol) {
                    $nama = $batch->items->firstWhere('item_id', $itemId)?->item->name ?? 'Item';
                    throw ValidationException::withMessages([
                        'outputs' => "Pemakaian {$nama} ({$terpakai}) harus sama dengan total botol dikemas ({$totalBotol}).",
                    ]);
                }
            }

            // Bukukan pemakaian aktual dengan FIFO, hitung biaya per item (BR-05).
            $totalCost = 0.0;
            foreach ($batch->items as $bi) {
                $aktual = (float) ($actuals[$bi->item_id] ?? 0);
                $cost = $aktual > 0 ? $this->stock->allocateFifo($batch, $bi->item_id, $aktual, $userId) : 0.0;
                $bi->update(['actual_qty' => $aktual, 'cost' => $cost]);
                $totalCost += $cost;
            }

            // Lepas sisa cadangan yang tidak terpakai (aktual < rencana).
            $this->stock->release($batch, $userId);

            // Simpan hasil produksi dan kode produksi per ukuran.
            $batch->outputs()->delete();
            foreach ($products as $product) {
                $qty = (int) ($outputs[$product->id] ?? 0);
                if ($qty <= 0) continue;
                $kodeVarian = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $product->variant) ?: 'VAR', 0, 3));
                $batch->outputs()->create([
                    'product_id' => $product->id,
                    'production_code' => "{$batch->batch_no}-{$product->size_ml}-{$kodeVarian}",
                    'qty_units' => $qty,
                    'selling_price_snapshot' => $product->selling_price,
                ]);
            }

            $batch->update([
                'packed_liters' => $data['packed_liters'] ?? null,
                'loss_tester_liters' => $data['loss_tester_liters'] ?? null,
                'end_liters' => $data['end_liters'] ?? null,
                'starter_liters' => $data['starter_liters'] ?? null,
                'total_cost' => round($totalCost, 2),
                'status' => BatchStatus::Selesai,
                'completed_at' => now(),
            ]);

            $this->costing->fillOutputsCost($batch->fresh());
            return $batch;
        });
    }
}