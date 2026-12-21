<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_lot_id')->constrained('purchase_lots')->cascadeOnDelete();
            $table->unsignedBigInteger('batch_id')->nullable()->index();
            $table->enum('type', ['in', 'reserve', 'release', 'out', 'adjust']);
            $table->decimal('qty', 12, 3);
            $table->decimal('unit_cost', 14, 4);
            $table->timestamp('moved_at');
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};