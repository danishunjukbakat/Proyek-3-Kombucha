<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_lots', function (Blueprint $table) {
            $table->id();
            $table->string('purchase_code', 40)->unique();
            $table->foreignId('item_id')->constrained('items')->restrictOnDelete();
            $table->date('received_date');
            $table->decimal('qty_received', 12, 3);
            $table->decimal('qty_reserved', 12, 3)->default(0);
            $table->decimal('qty_used', 12, 3)->default(0);
            $table->decimal('unit_price', 14, 4);
            $table->decimal('total_price', 14, 2);
            $table->string('supplier', 120)->nullable();
            $table->text('note')->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();

            $table->index(['item_id', 'received_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_lots');
    }
};