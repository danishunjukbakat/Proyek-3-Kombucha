<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BatchOutput extends Model
{
    protected $fillable = [
        'batch_id', 'product_id', 'production_code', 'qty_units',
        'rm_cost_per_ml', 'cogs_per_unit', 'selling_price_snapshot', 'margin_percent',
    ];

    protected $casts = [
        'rm_cost_per_ml' => 'decimal:4', 'cogs_per_unit' => 'decimal:2',
        'selling_price_snapshot' => 'decimal:2', 'margin_percent' => 'decimal:2',
    ];

    public function batch(): BelongsTo { return $this->belongsTo(Batch::class); }
    public function product(): BelongsTo { return $this->belongsTo(Product::class); }
}