<?php

namespace App\Support;

use Illuminate\Support\Facades\Schema;

final class BatchSchema
{
    public static function table(): string
    {
        return config('inventori.batches.table', 'batches');
    }

    public static function col(string $key): string
    {
        return config("inventori.batches.{$key}");
    }

    /** Daftar tabel/kolom wajib yang belum ada (kosong = laporan siap dijalankan). */
    public static function missing(): array
    {
        $need = [
            self::table() => [self::col('id'), self::col('code'), self::col('date'), self::col('status')],
            'batch_outputs' => ['batch_id', 'product_id', 'production_code', 'qty_units', 'rm_cost_per_ml', 'cogs_per_unit', 'selling_price_snapshot', 'margin_percent'],
        ];

        $missing = [];
        foreach ($need as $table => $cols) {
            if (!Schema::hasTable($table)) {
                $missing[] = "tabel {$table}";

                continue;
            }
            foreach ($cols as $c) {
                if (!Schema::hasColumn($table, $c)) {
                    $missing[] = "{$table}.{$c}";
                }
            }
        }

        return $missing;
    }

    /** Biaya kemasan/label per botol hanya bisa dihitung bila batch_items.cost tersedia. */
    public static function hasBatchItemCosts(): bool
    {
        return Schema::hasTable('batch_items')
            && Schema::hasColumn('batch_items', 'batch_id')
            && Schema::hasColumn('batch_items', 'item_id')
            && Schema::hasColumn('batch_items', 'cost');
    }
}
