<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('batch_outputs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('batch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('production_code');             // B5-250-ORI
            $table->unsignedInteger('qty_units');
            $table->decimal('rm_cost_per_ml', 12, 4)->default(0);
            $table->decimal('cogs_per_unit', 15, 2)->default(0);
            $table->decimal('selling_price_snapshot', 15, 2)->default(0);
            $table->decimal('margin_percent', 6, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void { Schema::dropIfExists('batch_outputs'); }
};
