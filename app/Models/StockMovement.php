<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovement extends Model
{
    public const TYPE_IN = 'in';
    public const TYPE_RESERVE = 'reserve';
    public const TYPE_RELEASE = 'release';
    public const TYPE_OUT = 'out';
    public const TYPE_ADJUST = 'adjust';

    protected $fillable = [
        'purchase_lot_id', 'batch_id', 'type', 'qty', 'unit_cost', 'moved_at', 'created_by',
    ];

    protected $casts = ['qty' => 'decimal:3', 'unit_cost' => 'decimal:2', 'moved_at' => 'datetime'];

    public function purchaseLot(): BelongsTo { return $this->belongsTo(PurchaseLot::class); }
    public function batch(): BelongsTo { return $this->belongsTo(Batch::class); }
}