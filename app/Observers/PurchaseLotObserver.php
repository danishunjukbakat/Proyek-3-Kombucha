<?php

namespace App\Observers;

use App\Enums\ExpenseSource;
use App\Models\Expense;
use App\Models\PurchaseLot;

/**
 * BR-07: setiap penerimaan otomatis tercatat sebagai pengeluaran kategori Persediaan.
 * Observer berjalan di dalam transaksi pemanggilnya (ReceiptService), jadi gagal satu berarti gagal semua.
 */
class PurchaseLotObserver
{
    public function created(PurchaseLot $lot): void
    {
        $lot->loadMissing('item');

        Expense::create([
            'expense_date' => $lot->received_date,
            'category' => Expense::CATEGORY_PERSEDIAAN,
            'description' => 'Pembelian ' . $lot->purchase_code . ' - ' . ($lot->item->name ?? ''),
            'amount' => $lot->total_price,
            'source' => ExpenseSource::Penerimaan,
            'purchase_lot_id' => $lot->id,
            'created_by' => $lot->created_by,
        ]);
    }

    public function updated(PurchaseLot $lot): void
    {
        if ($lot->wasChanged(['total_price', 'received_date'])) {
            Expense::where('purchase_lot_id', $lot->id)->update([
                'expense_date' => $lot->received_date->toDateString(),
                'amount' => $lot->total_price,
            ]);
        }
    }

    // public function deleting(PurchaseLot $lot): void
    // {
    //     // FK expenses.purchase_lot_id bersifat RESTRICT, jadi pengeluaran dihapus lebih dulu.
    //     Expense::where('purchase_lot_id', $lot->id)->delete();
    // }
}
