<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PurchaseLot extends Model
{
    protected $fillable = [
        'item_id', 'purchase_code', 'received_date',
        'qty_received', 'qty_reserved', 'qty_used',
        'unit_price', 'total_price', 'supplier', 'note', 'created_by',
    ];

    protected $casts = [
        'received_date' => 'date',
        'qty_received' => 'decimal:3', 'qty_reserved' => 'decimal:3', 'qty_used' => 'decimal:3',
        'unit_price' => 'decimal:4', 'total_price' => 'decimal:2',
    ];

    public function item(): BelongsTo { return $this->belongsTo(Item::class); }
    public function stockMovements(): HasMany { return $this->hasMany(StockMovement::class); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }

    /** Sisa yang masih bisa dipakai batch baru (belum dicadangkan, belum terpakai). */
    public function qtyAvailable(): float
    {
        return (float) $this->qty_received - (float) $this->qty_reserved - (float) $this->qty_used;
    }

    /** Sisa fisik di gudang (termasuk yang lagi dicadangkan). */
    public function qtyRemaining(): float
    {
        return (float) $this->qty_received - (float) $this->qty_used;
    }
}