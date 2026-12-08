<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $fillable = [
        'name', 'variant', 'size_ml', 'selling_price', 'is_active',
        'packaging_item_id', 'label_item_id',
    ];

    protected $casts = ['is_active' => 'boolean', 'selling_price' => 'decimal:2'];

    public function packagingItem(): BelongsTo { return $this->belongsTo(Item::class, 'packaging_item_id'); }
    public function labelItem(): BelongsTo { return $this->belongsTo(Item::class, 'label_item_id'); }
    public function batchOutputs(): HasMany { return $this->hasMany(BatchOutput::class); }
}