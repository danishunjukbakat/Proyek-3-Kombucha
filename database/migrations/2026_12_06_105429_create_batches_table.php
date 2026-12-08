<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('batches', function (Blueprint $table) {
            $table->id();
            $table->string('batch_no')->unique();          // B1, B2, ...
            $table->date('production_date');
            $table->string('variant');
            $table->decimal('target_liters', 10, 3);
            $table->string('status')->default('Draf');     // Draf, Diproses, Selesai, Dibatalkan
            $table->decimal('packed_liters', 10, 3)->nullable();
            $table->decimal('loss_tester_liters', 10, 3)->nullable();
            $table->decimal('end_liters', 10, 3)->nullable();
            $table->decimal('starter_liters', 10, 3)->nullable();
            $table->decimal('total_cost', 15, 2)->default(0);
            $table->string('cancel_reason')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void { Schema::dropIfExists('batches'); }
};