<?php

namespace App\Services;

use App\Enums\MovementType;
use App\Models\Item;
use App\Models\PurchaseLot;
use App\Models\StockMovement;
use App\Models\User;
use App\Support\Fmt;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Penerimaan item (FR-04) beserta aturan BR-04 dan BR-08.
 * Semua operasi berjalan dalam satu transaksi; pengeluaran Persediaan dibuat PurchaseLotObserver (BR-07).
 */
class ReceiptService
{
    public function __construct(private PurchaseCodeGenerator $codes)
    {
    }

    /** @param array{item_id:int,received_date:string,qty_received:numeric,total_price:numeric,supplier?:?string} $data */
    public function receive(array $data, User $user): PurchaseLot
    {
        return DB::transaction(function () use ($data, $user) {
            $item = Item::lockForUpdate()->findOrFail($data['item_id']);

            if (!$item->is_active) {
                throw ValidationException::withMessages([
                    'item_id' => "Item {$item->name} nonaktif sehingga tidak dapat dipilih pada penerimaan baru (BR-08).",
                ]);
            }

            $qty = round((float) $data['qty_received'], 3);
            $total = round((float) $data['total_price'], 2);

            $lot = PurchaseLot::create([
                'purchase_code' => $this->codes->next($item),
                'item_id' => $item->id,
                'received_date' => $data['received_date'],
                'qty_received' => $qty,
                'qty_reserved' => 0,
                'qty_used' => 0,
                'unit_price' => round($total / $qty, 4),
                'total_price' => $total,
                'supplier' => $data['supplier'] ?? null,
                'created_by' => $user->id,
            ]);

            StockMovement::create([
                'purchase_lot_id' => $lot->id,
                'batch_id' => null,
                'type' => MovementType::In,
                'qty' => $qty,
                'unit_cost' => $lot->unit_price,
                'moved_at' => Carbon::parse($data['received_date'])->setTimeFrom(now()),
                'created_by' => $user->id,
            ]);

            return $lot;
        });
    }

    /** @param array{received_date:string,qty_received:numeric,total_price:numeric,supplier?:?string} $data */
    public function update(PurchaseLot $lot, array $data, User $user): PurchaseLot
    {
        return DB::transaction(function () use ($lot, $data, $user) {
            $lot = PurchaseLot::with('item')->lockForUpdate()->findOrFail($lot->id);

            $qty = round((float) $data['qty_received'], 3);
            $total = round((float) $data['total_price'], 2);
            $unitPrice = round($total / $qty, 4);
            $unit = $lot->item->unit->value;

            // BR-04: jumlah tidak boleh lebih kecil dari yang sudah dicadangkan atau terpakai batch.
            if ($qty < $lot->qty_committed) {
                throw ValidationException::withMessages([
                    'qty_received' => 'Jumlah tidak boleh kurang dari yang sudah dicadangkan/terpakai oleh batch ('
                        . Fmt::qty($lot->qty_committed) . " {$unit}). Penerimaan yang sudah dipakai tidak dapat dihapus atau diubah menjadi lebih kecil (BR-04).",
                ]);
            }

            // Pengaman tambahan: biaya batch yang sudah dihitung bersumber dari harga lot ini.
            if ($lot->qty_used > 0 && abs($unitPrice - $lot->unit_price) > 0.00005) {
                throw ValidationException::withMessages([
                    'total_price' => 'Harga satuan tidak dapat diubah karena penerimaan sudah terpakai oleh batch dan biaya batch dihitung dari harga ini.',
                ]);
            }

            $delta = round($qty - $lot->qty_received, 3);

            $lot->update([
                'received_date' => $data['received_date'],
                'qty_received' => $qty,
                'total_price' => $total,
                'unit_price' => $unitPrice,
                'supplier' => $data['supplier'] ?? null,
            ]);

            if (abs($delta) > 0.0004) {
                StockMovement::create([
                    'purchase_lot_id' => $lot->id,
                    'batch_id' => null,
                    'type' => MovementType::Adjust,
                    'qty' => $delta, // bertanda: positif menambah, negatif mengurangi jumlah diterima
                    'unit_cost' => $unitPrice,
                    'moved_at' => now(),
                    'created_by' => $user->id,
                ]);
            }

            return $lot->refresh();
        });
    }

    public function delete(PurchaseLot $lot): void
    {
        DB::transaction(function () use ($lot) {
            $lot = PurchaseLot::lockForUpdate()->findOrFail($lot->id);

            // BR-04: penerimaan yang sudah dicadangkan atau terpakai tidak dapat dihapus.
            if ($lot->qty_reserved > 0 || $lot->qty_used > 0) {
                throw ValidationException::withMessages([
                    'delete' => "Penerimaan {$lot->purchase_code} sudah dicadangkan/terpakai oleh batch sehingga tidak dapat dihapus (BR-04).",
                ]);
            }

            $hasBatchHistory = $lot->movements()
                ->whereNotIn('type', [MovementType::In->value, MovementType::Adjust->value])
                ->exists();

            if ($hasBatchHistory) {
                throw ValidationException::withMessages([
                    'delete' => "Penerimaan {$lot->purchase_code} sudah memiliki riwayat pemakaian batch sehingga tidak dapat dihapus.",
                ]);
            }

            $lot->movements()->delete();
            $lot->delete(); // pengeluaran Persediaan ikut dihapus oleh observer
        });
    }
}
