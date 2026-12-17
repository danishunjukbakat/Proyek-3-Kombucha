<?php

namespace App\Services;

use App\Models\Item;
use App\Models\PurchaseLot;
use Illuminate\Support\Collection;

/**
 * Perhitungan stok per item (FR-05). Stok tersedia = diterima - dicadangkan - terpakai (dijumlah dari semua kode pembelian).
 * Status: habis (<= 0), menipis (<= batas minimum), aman (selebihnya).
 */
class StockService
{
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
