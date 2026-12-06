<?php

namespace App\Models;

use App\Enums\BatchStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Batch extends Model
{
    protected $fillable = [
        'batch_no', 'production_date', 'variant', 'target_liters', 'status',
        'packed_liters', 'loss_tester_liters', 'end_liters', 'starter_liters',
        'total_cost', 'cancel_reason', 'completed_at', 'created_by',
    ];

    protected $casts = [
        'status' => BatchStatus::class,
        'production_date' => 'date',
        'completed_at' => 'datetime',
        'target_liters' => 'decimal:3', 'packed_liters' => 'decimal:3',
        'loss_tester_liters' => 'decimal:3', 'end_liters' => 'decimal:3', 'starter_liters' => 'decimal:3',
        'total_cost' => 'decimal:2',
    ];

    public function items(): HasMany { return $this->hasMany(BatchItem::class); }
    public function outputs(): HasMany { return $this->hasMany(BatchOutput::class); }
    public function stockMovements(): HasMany { return $this->hasMany(StockMovement::class); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }

    public function scopeCompleted($query) { return $query->where('status', BatchStatus::Selesai); }

    /** Nomor batch berikutnya, format B1, B2, B3, ... */
    public static function nextBatchNo(): string
    {
        return 'B' . ((int) static::max('id') + 1);
    }
}