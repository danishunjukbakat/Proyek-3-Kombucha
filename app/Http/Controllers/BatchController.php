<?php

namespace App\Http\Controllers;

use App\Http\Requests\RecordBatchResultRequest;
use App\Http\Requests\StoreBatchRequest;
use App\Models\Batch;
use App\Models\Item;
use App\Models\Product;
use App\Services\BatchService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class BatchController extends Controller
{
    public function __construct(private BatchService $batches) {}

    public function index(Request $request)
    {
        Gate::authorize('viewAny', Batch::class);
        $batches = Batch::with('creator')->latest('production_date')
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->paginate(15);
        return view('batches.index', compact('batches'));
    }

    public function create()
    {
        Gate::authorize('create', Batch::class);
        $items = Item::where('is_active', true)->orderBy('code')->get();
        return view('batches.create', compact('items'));
    }

    public function store(StoreBatchRequest $request)
    {
        $data = $request->validated();
        $this->batches->createDraft($data, $data['items'], $request->user()->id);
        return redirect()->route('batches.index')->with('success', 'Batch Draf tersimpan, stok belum berubah.');
    }

    public function show(Batch $batch)
    {
        Gate::authorize('view', $batch);
        $batch->load(['items.item', 'outputs.product', 'stockMovements.purchaseLot', 'creator']);
        $products = Product::where('is_active', true)->orderBy('size_ml')->get();
        return view('batches.show', compact('batch', 'products'));
    }

    public function edit(Batch $batch)
    {
        Gate::authorize('update', $batch);
        $items = Item::where('is_active', true)->orderBy('code')->get();
        $batch->load('items');
        return view('batches.edit', compact('batch', 'items'));
    }

    public function update(StoreBatchRequest $request, Batch $batch)
    {
        Gate::authorize('update', $batch);
        $data = $request->validated();
        $batch->update([
            'production_date' => $data['production_date'],
            'variant' => $data['variant'],
            'target_liters' => $data['target_liters'],
        ]);
        $batch->items()->delete();
        foreach ($data['items'] as $row) {
            $batch->items()->create(['item_id' => $row['item_id'], 'planned_qty' => $row['planned_qty']]);
        }
        return redirect()->route('batches.show', $batch)->with('success', 'Rencana batch diperbarui.');
    }

    public function destroy(Batch $batch)
    {
        Gate::authorize('delete', $batch);
        $batch->delete();
        return redirect()->route('batches.index')->with('success', 'Batch Draf dihapus.');
    }

    public function submit(Request $request, Batch $batch)
    {
        Gate::authorize('submit', $batch);
        $this->batches->submit($batch, $request->user()->id);
        return back()->with('success', 'Batch diajukan, stok dicadangkan, status Diproses.');
    }

    public function cancel(Request $request, Batch $batch)
    {
        Gate::authorize('cancel', $batch);
        $data = $request->validate(['cancel_reason' => ['required', 'string', 'max:255']]);
        $this->batches->cancel($batch, $data['cancel_reason'], $request->user()->id);
        return back()->with('success', 'Batch dibatalkan, cadangan stok dilepas.');
    }

    public function complete(RecordBatchResultRequest $request, Batch $batch)
    {
        Gate::authorize('complete', $batch);
        $data = $request->validated();
        $this->batches->complete(
            $batch,
            $data,
            collect($data['actuals'] ?? [])->map(fn ($v) => (float) ($v ?? 0))->all(),
            collect($data['outputs'] ?? [])->map(fn ($v) => (int) ($v ?? 0))->all(),
            $request->user()->id,
        );
        return back()->with('success', 'Batch selesai, stok terpotong FIFO, COGS terhitung, batch terkunci.');
    }
}