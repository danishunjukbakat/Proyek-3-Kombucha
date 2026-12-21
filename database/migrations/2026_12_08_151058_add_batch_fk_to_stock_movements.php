<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        if (!Schema::hasTable('batches')) {
            fwrite(STDERR, "[stock_movements] Tabel batches belum ada, FK batch_id dilewati. "
                . "Ganti nama migration add_batch_fk_to_stock_movements agar berjalan setelah migration batches.\n");

            return;
        }

        Schema::table('stock_movements', function (Blueprint $table) {
            $table->foreign('batch_id')->references('id')->on('batches')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite' || !Schema::hasTable('stock_movements')) {
            return;
        }

        try {
            Schema::table('stock_movements', function (Blueprint $table) {
                $table->dropForeign(['batch_id']);
            });
        } catch (Throwable $e) {
        }
    }
};
