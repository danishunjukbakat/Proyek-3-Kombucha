<?php

namespace App\Services;

use App\Reports\ReportTable;
use App\Support\BatchSchema;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class CogsReportService
{
    /**
     * @param  array{batch_no?:?string,size_ml?:?int,variant?:?string}  $f
     * @return Collection<int, object>
     */
    public function rows(Carbon $from, Carbon $to, array $f = []): Collection
    {
        if (BatchSchema::missing() !== []) {
            return collect();
        }

        $b = BatchSchema::table();
        $id = BatchSchema::col('id');
        $code = BatchSchema::col('code');
        $date = BatchSchema::col('date');
        $status = BatchSchema::col('status');

        $rows = DB::table('batch_outputs as o')
            ->join("{$b} as b", "b.{$id}", '=', 'o.batch_id')
            ->join('products as p', 'p.id', '=', 'o.product_id')
            ->whereRaw("LOWER(b.{$status}) = ?", [strtolower((string) config('inventori.batches.done_status', 'selesai'))])
            ->whereDate("b.{$date}", '>=', $from->toDateString())
            ->whereDate("b.{$date}", '<=', $to->toDateString())
            ->when(!empty($f['batch_no']), fn($q) => $q->where("b.{$code}", 'like', '%' . trim($f['batch_no']) . '%'))
            ->when(!empty($f['size_ml']), fn($q) => $q->where('p.size_ml', (int) $f['size_ml']))
            ->when(!empty($f['variant']), fn($q) => $q->where('p.variant', 'like', '%' . trim($f['variant']) . '%'))
            ->orderBy("b.{$date}")->orderBy("b.{$code}")->orderBy('o.production_code')
            ->selectRaw("o.batch_id, b.{$code} AS batch_no, b.{$date} AS batch_date")
            ->selectRaw('o.production_code, o.qty_units, o.rm_cost_per_ml, o.cogs_per_unit, o.selling_price_snapshot, o.margin_percent')
            ->selectRaw('p.name AS product_name, p.variant, p.size_ml, p.packaging_item_id, p.label_item_id')
            ->get();

        $batchTotals = $this->batchTotalCosts($rows->pluck('batch_id')->unique()->all());
        $itemCosts = $this->itemCosts($rows->pluck('batch_id')->unique()->all());

        // Jumlah botol per (batch, item kemasan) dan (batch, item label) untuk membagi biaya batch_items.
        $unitsByPackage = [];
        $unitsByLabel = [];
        foreach ($rows as $r) {
            $unitsByPackage[$r->batch_id][$r->package_item_id] = ($unitsByPackage[$r->batch_id][$r->package_item_id] ?? 0) + (int) $r->qty_units;
            $unitsByLabel[$r->batch_id][$r->label_item_id] = ($unitsByLabel[$r->batch_id][$r->label_item_id] ?? 0) + (int) $r->qty_units;
        }

        return $rows->map(function ($r) use ($itemCosts, $unitsByPackage, $unitsByLabel, $batchTotals) {
            $qty = (int) $r->qty_units;
            $cogs = round((float) $r->cogs_per_unit, 2);
            $price = round((float) $r->selling_price_snapshot, 2);

            $perBottle = function (array $costs, array $units, ?int $itemId) use ($r) {
                $cost = $costs[$r->batch_id][$itemId] ?? null;
                $n = $units[$r->batch_id][$itemId] ?? 0;

                return ($cost !== null && $n > 0) ? round($cost / $n, 2) : null;
            };

            $r->qty_units = $qty;
            $r->product_label = "{$r->product_name} {$r->variant} {$r->size_ml} mL";
            $r->package_per_bottle = $perBottle($itemCosts, $unitsByPackage, $r->package_item_id);
            $r->label_per_bottle = $perBottle($itemCosts, $unitsByLabel, $r->label_item_id);
            $r->rm_cost_per_ml = round((float) $r->rm_cost_per_ml, 4);
            $r->cogs_per_unit = $cogs;
            $r->selling_price = $price;
            $r->margin_per_unit = round($price - $cogs, 2);
            $r->margin_pct = $r->margin_percent !== null
                ? round((float) $r->margin_percent, 2)
                : ($price > 0 ? round(($price - $cogs) / $price * 100, 2) : null);
            $r->cogs_total = round($cogs * $qty, 2);
            $r->batch_total_cost = $batchTotals[$r->batch_id] ?? null;

            return $r;
        });
    }

    /**
     * @return array{qty:int,cogs_total:float,batch_cost:float,avg_cogs:float,avg_price:float,avg_margin_pct:?float}
     */
    public function totals(Collection $rows): array
    {
        $qty = (int) $rows->sum('qty_units');
        $cogsTotal = round((float) $rows->sum('cogs_total'), 2);
        $revenue = (float) $rows->sum(fn($r) => $r->selling_price * $r->qty_units);
        $avgCogs = $qty > 0 ? round($cogsTotal / $qty, 2) : 0.0;
        $avgPrice = $qty > 0 ? round($revenue / $qty, 2) : 0.0;

        // Total biaya batch dijumlah sekali per batch (satu batch bisa punya beberapa output).
        $batchCost = (float) $rows->unique('batch_id')->sum(fn($r) => (float) ($r->batch_total_cost ?? 0));

        return [
            'qty' => $qty,
            'cogs_total' => $cogsTotal,
            'batch_cost' => round($batchCost, 2),
            'avg_cogs' => $avgCogs,
            'avg_price' => $avgPrice,
            'avg_margin_pct' => $avgPrice > 0 ? round(($avgPrice - $avgCogs) / $avgPrice * 100, 2) : null,
        ];
    }

    /** @return list<ReportTable> */
    public function tables(Collection $rows): array
    {
        $t = $this->totals($rows);

        return [
            new ReportTable(
                'Biaya Produksi (COGS) per Batch',
                ['Batch', 'Kode Produksi', 'Tanggal', 'Produk', 'Dikemas (botol)', 'Bahan/mL', 'Kemasan/botol', 'Label/botol', 'COGS/botol', 'Harga Jual', 'Margin/botol', 'Margin %', 'COGS Total'],
                $rows->map(fn($r) => [
                    $r->batch_no,
                    $r->production_code,
                    Carbon::parse($r->batch_date)->toDateString(),
                    $r->product_label,
                    $r->qty_units,
                    $r->rm_cost_per_ml,
                    $r->package_per_bottle,
                    $r->label_per_bottle,
                    $r->cogs_per_unit,
                    $r->selling_price,
                    $r->margin_per_unit,
                    $r->margin_pct,
                    $r->cogs_total,
                ])->all(),
                ['text', 'text', 'date', 'text', 'qty', 'money', 'money', 'money', 'money', 'money', 'money', 'percent', 'money'],
                [
                    ['Total', null, null, null, $t['qty'], null, null, null, null, null, null, null, $t['cogs_total']],
                    ['Rata-rata', null, null, null, null, null, null, null, $t['avg_cogs'], $t['avg_price'], round($t['avg_price'] - $t['avg_cogs'], 2), $t['avg_margin_pct'], null],
                ],
            )
        ];
    }

    /** @return array<int,float> batch_id => total_cost (kolom batches.total_cost bila ada) */
    private function batchTotalCosts(array $batchIds): array
    {
        if ($batchIds === [] || !\Illuminate\Support\Facades\Schema::hasColumn(BatchSchema::table(), 'total_cost')) {
            return [];
        }

        return DB::table(BatchSchema::table())
            ->whereIn(BatchSchema::col('id'), $batchIds)
            ->pluck('total_cost', BatchSchema::col('id'))
            ->map(fn($v) => (float) $v)->all();
    }

    /** @return array<int,array<int,float>> batch_id => item_id => jumlah cost */
    private function itemCosts(array $batchIds): array
    {
        if ($batchIds === [] || !BatchSchema::hasBatchItemCosts()) {
            return [];
        }

        $out = [];
        $rows = DB::table('batch_items')->whereIn('batch_id', $batchIds)
            ->selectRaw('batch_id, item_id, SUM(cost) AS cost')->groupBy('batch_id', 'item_id')->get();

        foreach ($rows as $r) {
            $out[$r->batch_id][$r->item_id] = (float) $r->cost;
        }

        return $out;
    }
}
