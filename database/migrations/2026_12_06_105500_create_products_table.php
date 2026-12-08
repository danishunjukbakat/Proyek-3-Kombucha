<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('variant');                     // Original, Rosella, ...
            $table->unsignedInteger('size_ml');            // 150, 250
            $table->decimal('selling_price', 15, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->foreignId('packaging_item_id')->nullable()->constrained('items')->nullOnDelete();
            $table->foreignId('label_item_id')->nullable()->constrained('items')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void { Schema::dropIfExists('products'); }
};