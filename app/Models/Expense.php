<?php

namespace App\Models;

use App\Enums\ExpenseSource;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Expense extends Model
{
    public const CATEGORY_PERSEDIAAN = 'Persediaan';

    /** Kategori pengeluaran manual (FR-11). Kategori Persediaan sengaja tidak ada (BR-07). */
    public const MANUAL_CATEGORIES = [
        'Peralatan',
        'Booth/Event',
        'Transportasi',
        'Marketing',
        'Upah',
        'R&D',
        'Lainnya',
    ];

    //public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'expense_date' => 'date',
        'amount' => 'float',
        'source' => ExpenseSource::class,
    ];

    public function lot(): BelongsTo
    {
        return $this->belongsTo(PurchaseLot::class, 'purchase_lot_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
