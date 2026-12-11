<?php

namespace App\Models;

use App\Enums\ItemCategory;
use App\Enums\ItemUnit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Item extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'category' => ItemCategory::class,
        'unit' => ItemUnit::class,
        'min_stock' => 'float',
        'is_active' => 'boolean',
    ];

    public function lots(): HasMany
    {
        return $this->hasMany(PurchaseLot::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }


    public function isUsed(): bool
    {
        if ($this->lots()->exists()) {
            return true;
        }

        $usedByProduct = Product::query()
            ->where(fn($q) => $q->where('packaging_item_id', $this->id)->orWhere('label_item_id', $this->id))
            ->exists();

        if ($usedByProduct) {
            return true;
        }

        return Schema::hasTable('batch_items')
            && DB::table('batch_items')->where('item_id', $this->id)->exists();
    }
}
