<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('variant', 50);
            $table->unsignedSmallInteger('size_ml');
            $table->foreignId('package_item_id')->constrained('items')->restrictOnDelete();
            $table->foreignId('label_item_id')->constrained('items')->restrictOnDelete();
            $table->decimal('selling_price', 14, 2)->default(0);
            $table->boolean('is_active')->default(true);

            $table->unique(['variant', 'size_ml']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
