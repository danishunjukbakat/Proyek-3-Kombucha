<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ChecksRole;
use App\Models\Item;
use App\Models\PurchaseLot;
use App\Models\StockMovement;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Stok per item dan per kode pembelian (FR-05). Dapat dilihat semua role. */
class StockController extends Controller
{
    use ChecksRole;

    public function __construct(private StockService $stock)
    {
    }

    public function index(Request $request): View
    {
        $this->allowAnyRole();

        $items = $this->stock->summary([
            'q' => $request->query('q'),
            'category' => $request->query('category'),
            'status' => $request->query('status'),
            'active' => $request->query('active', 'aktif'),
        ]);

        return view('stock.index', [
            'items' => $items,
            'counts' => [
                'habis' => $items->where('stock_status', 'habis')->count(),
                'menipis' => $items->where('stock_status', 'menipis')->count(),
            ],
        ]);
    }

    public function show(Item $item): View
    {
        $this->allowAnyRole();

        $lots = PurchaseLot::query()
            ->where('item_id', $item->id)
            ->orderBy('received_date')
            ->orderBy('id')
            ->get();

        $fifoNext = $this->stock->fifoLots($item)->first();
        $summary = $this->stock->summary(['q' => $item->code, 'active' => null])->firstWhere('id', $item->id);

        $movements = StockMovement::query()
            ->with(['lot', 'creator'])
            ->whereIn('purchase_lot_id', $lots->pluck('id'))
            ->orderByDesc('moved_at')
            ->orderByDesc('id')
            ->limit(20)
            ->get();

        return view('stock.show', compact('item', 'lots', 'fifoNext', 'summary', 'movements'));
    }
}
