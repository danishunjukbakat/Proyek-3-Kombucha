<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BatchItem extends Model
{
    protected $fillable = ['batch_id', 'item_id', 'planned_qty', 'actual_qty', 'cost'];

    protected $casts = [
        'planned_qty' => 'decimal:3', 'actual_qty' => 'decimal:3', 'cost' => 'decimal:2',
    ];

    public function batch(): BelongsTo { return $this->belongsTo(Batch::class); }
    public function item(): BelongsTo { return $this->belongsTo(Item::class); }
}