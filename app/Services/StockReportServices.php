<?php

namespace App\Services;

use App\Enums\MovementType;
use App\Models\PurchaseLot;
use App\Reports\ReportTable;
use App\Support\Fmt;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * RPT-03 Laporan Stok & Mutasi (FR-16).
 * Filter: kategori item, rentang tanggal (mutasi), kode pembelian, stok menipis (sisa <= batas minimum, termasuk habis).
 *
 * Konvensi qty pada stock_movements: in/reserve/release/out bernilai positif; adjust bertanda.
 * Saldo fisik berubah oleh: in (+), adjust (+/-), out (-). Reserve/release hanya mengikat stok untuk batch.
 */
class StockReportService
{
    public function __construct(private StockService $stock)
    {
    }

    /** @return array{from:Carbon,to:Carbon} */
    public function period(?string $from, ?string $to): array
    {
        $start = $from ? Carbon::parse($from)->startOfDay() : now()->startOfMonth();
        $end = $to ? Carbon::parse($to)->endOfDay() : now()->endOfDay();

        if ($end->lt($start)) {
            [$start, $end] = [$end->copy()->startOfDay(), $start->copy()->endOfDay()];
        }

        return ['from' => $start, 'to' => $end];
    }

    /**
     * Item yang masuk laporan setelah filter kategori, item, dan stok menipis.
     * Setiap item membawa stock_available dan stock_status dari StockService.
     *
     * @param  array{category?:?string,item_id?:?int,low?:bool}  $f
     */
    public function items(array $f): Collection
    {
        $items = $this->stock->summary(['category' => $f['category'] ?? null]);

        if (!empty($f['item_id'])) {
            $items = $items->where('id', (int) $f['item_id']);
        }

        if (!empty($f['low'])) {
            $items = $items->filter(fn($i) => in_array($i->stock_status, ['menipis', 'habis'], true));
        }

        return $items->values();
    }

    /**
     * Stok per item dan per kode pembelian: diterima, dicadangkan, terpakai, sisa.
     *
     * @return Collection<int, object>
     */
    public function lots(Collection $items, ?string $purchaseCode = null): Collection
    {
        $byId = $items->keyBy('id');

        return PurchaseLot::query()
            ->whereIn('item_id', $byId->keys())
            ->when($purchaseCode, fn($q) => $q->where('purchase_code', 'like', '%' . trim($purchaseCode) . '%'))
            ->orderBy('item_id')->orderBy('received_date')->orderBy('id')
            ->get()
            ->map(function (PurchaseLot $lot) use ($byId) {
                $item = $byId[$lot->item_id];

                return (object) [
                    'item_code' => $item->code,
                    'item_name' => $item->name,
                    'unit' => $item->unit->value,
                    'purchase_code' => $lot->purchase_code,
                    'received_date' => $lot->received_date,
                    'received' => $lot->qty_received,
                    'reserved' => $lot->qty_reserved,
                    'used' => $lot->qty_used,
                    'available' => $lot->qty_available,
                    'item_status' => $item->stock_status,
                ];
            });
    }

    /**
     * Ringkasan mutasi per item: saldo awal, masuk, keluar, penyesuaian, saldo akhir.
     *
     * @param  list<int>  $itemIds
     * @return Collection<int, object>
     */
    public function summary(Carbon $from, Carbon $to, array $itemIds = []): Collection
    {
        $delta = "CASE WHEN m.type IN ('in','adjust') THEN m.qty WHEN m.type = 'out' THEN -m.qty ELSE 0 END";

        $rows = DB::table('items as i')
            ->leftJoin('purchase_lots as l', 'l.item_id', '=', 'i.id')
            ->leftJoin('stock_movements as m', 'm.purchase_lot_id', '=', 'l.id')
            ->when($itemIds !== [], fn($q) => $q->whereIn('i.id', $itemIds))
            ->groupBy('i.id', 'i.code', 'i.name', 'i.unit')
            ->orderBy('i.code')
            ->selectRaw(
                "i.id, i.code, i.name, i.unit,
                COALESCE(SUM(CASE WHEN m.moved_at < ? THEN {$delta} ELSE 0 END), 0) AS opening,
                COALESCE(SUM(CASE WHEN m.type = 'in' AND m.moved_at BETWEEN ? AND ? THEN m.qty ELSE 0 END), 0) AS qty_in,
                COALESCE(SUM(CASE WHEN m.type = 'out' AND m.moved_at BETWEEN ? AND ? THEN m.qty ELSE 0 END), 0) AS qty_out,
                COALESCE(SUM(CASE WHEN m.type = 'adjust' AND m.moved_at BETWEEN ? AND ? THEN m.qty ELSE 0 END), 0) AS qty_adjust",
                [$from, $from, $to, $from, $to, $from, $to]
            )
            ->get();

        return $rows->map(function ($r) {
            $r->opening = round((float) $r->opening, 3);
            $r->qty_in = round((float) $r->qty_in, 3);
            $r->qty_out = round((float) $r->qty_out, 3);
            $r->qty_adjust = round((float) $r->qty_adjust, 3);
            $r->closing = round($r->opening + $r->qty_in - $r->qty_out + $r->qty_adjust, 3);

            return $r;
        });
    }
    public function movementsQuery(Carbon $from, Carbon $to, array $itemIds = [], ?string $purchaseCode = null, ?string $type = null)
    {
        $codeCol = $this->batchCodeColumn();
        $b = config('inventori.batches');

        $q = DB::table('stock_movements as m')
            ->join('purchase_lots as l', 'l.id', '=', 'm.purchase_lot_id')
            ->join('items as i', 'i.id', '=', 'l.item_id')
            ->leftJoin('users as u', 'u.id', '=', 'm.created_by')
            ->whereBetween('m.moved_at', [$from, $to])
            ->when($itemIds !== [], fn($w) => $w->whereIn('i.id', $itemIds))
            ->when($purchaseCode, fn($w) => $w->where('l.purchase_code', 'like', '%' . trim($purchaseCode) . '%'))
            ->when($type && MovementType::tryFrom($type), fn($w) => $w->where('m.type', $type))
            ->orderByDesc('m.moved_at')
            ->orderByDesc('m.id');

        if ($codeCol !== null) {
            $q->leftJoin("{$b['table']} as b", "b.{$b['id']}", '=', 'm.batch_id')
                ->selectRaw("b.{$codeCol} as batch_code");
        } else {
            $q->selectRaw('NULL as batch_code');
        }

        return $q->addSelect(
            'm.id',
            'm.moved_at',
            'm.type',
            'm.qty',
            'm.unit_cost',
            'm.batch_id',
            'l.purchase_code',
            'i.code as item_code',
            'i.name as item_name',
            'i.unit',
            'u.name as user_name'
        );
    }

    public function movementsPage(Carbon $from, Carbon $to, array $itemIds, ?string $purchaseCode, ?string $type, int $perPage = 25): LengthAwarePaginator
    {
        return $this->movementsQuery($from, $to, $itemIds, $purchaseCode, $type)->paginate($perPage)->withQueryString();
    }

    /** @return list<ReportTable> */
    public function tables(Carbon $from, Carbon $to, Collection $items, ?string $purchaseCode = null, ?string $type = null): array
    {
        $ids = $items->pluck('id')->all();
        $labelOf = fn(string $s) => Fmt::stockLabel($s);

        $lotRows = $this->lots($items, $purchaseCode)->map(fn($l) => [
            $l->item_code,
            $l->item_name,
            $l->purchase_code,
            $l->received_date->toDateString(),
            $l->received,
            $l->reserved,
            $l->used,
            $l->available,
            $l->unit,
            $labelOf($l->item_status),
        ])->all();

        $summaryRows = $this->summary($from, $to, $ids)->map(fn($r) => [
            $r->code,
            $r->name,
            $r->unit,
            $r->opening,
            $r->qty_in,
            $r->qty_out,
            $r->qty_adjust,
            $r->closing,
        ])->all();

        $movementRows = $this->movementsQuery($from, $to, $ids, $purchaseCode, $type)->get()->map(fn($m) => [
            Carbon::parse($m->moved_at)->format('d/m/Y H:i'),
            $m->purchase_code,
            $m->item_name,
            MovementType::from($m->type)->label(),
            (float) $m->qty,
            $m->unit,
            (float) $m->unit_cost,
            $m->batch_code ?: ($m->batch_id ? '#' . $m->batch_id : '-'),
            $m->user_name ?? '-',
        ])->all();

        return [
            new ReportTable(
                'Stok per Kode Pembelian',
                ['Kode Item', 'Item', 'Kode Pembelian', 'Tgl Terima', 'Diterima', 'Dicadangkan', 'Terpakai', 'Sisa', 'Satuan', 'Status Item'],
                $lotRows,
                ['text', 'text', 'text', 'date', 'qty', 'qty', 'qty', 'qty', 'text', 'text'],
            ),
            new ReportTable(
                'Ringkasan Mutasi per Item',
                ['Kode', 'Item', 'Satuan', 'Saldo Awal', 'Masuk', 'Keluar', 'Penyesuaian', 'Saldo Akhir'],
                $summaryRows,
                ['text', 'text', 'text', 'qty', 'qty', 'qty', 'qty', 'qty'],
            ),
            new ReportTable(
                'Detail Mutasi',
                ['Waktu', 'Kode Pembelian', 'Item', 'Jenis', 'Jumlah', 'Satuan', 'Harga Satuan', 'Batch', 'Dicatat Oleh'],
                $movementRows,
                ['text', 'text', 'text', 'text', 'qty', 'text', 'money', 'text', 'text'],
            ),
        ];
    }
    private function batchCodeColumn(): ?string
    {
        $b = config('inventori.batches');

        if (!Schema::hasTable($b['table'])) {
            return null;
        }

        foreach (array_merge([$b['code']], $b['fallback_code'] ?? []) as $col) {
            if (Schema::hasColumn($b['table'], $col)) {
                return $col;
            }
        }

        return null;
    }
}
