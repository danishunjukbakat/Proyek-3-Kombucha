<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ChecksRole;
use App\Http\Requests\ReceiptRequest;
use App\Models\Item;
use App\Models\PurchaseLot;
use App\Services\ReceiptService;
use App\Support\Roles;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Penerimaan item (FR-04). Lihat: semua role. Tambah/ubah/hapus: Bagian Persediaan (ubah/hapus mengikuti BR-04).
 */
class ReceiptController extends Controller
{
    use ChecksRole;

    public function __construct(private ReceiptService $receipts)
    {
    }

    public function index(Request $request): View
    {
        $this->allowAnyRole();

        $lots = PurchaseLot::query()
            ->with('item')
            ->when($request->filled('item_id'), fn($q) => $q->where('item_id', $request->query('item_id')))
            ->when($request->filled('date_from'), fn($q) => $q->whereDate('received_date', '>=', $request->query('date_from')))
            ->when($request->filled('date_to'), fn($q) => $q->whereDate('received_date', '<=', $request->query('date_to')))
            ->when($request->filled('q'), fn($q) => $q->where('purchase_code', 'like', '%' . trim((string) $request->query('q')) . '%'))
            ->orderByDesc('received_date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('receipts.index', [
            'lots' => $lots,
            'items' => Item::orderBy('category')->orderBy('code')->get(),
        ]);
    }

    public function create(): View
    {
        $this->allow(Roles::PERSEDIAAN);

        return view('receipts.create', [
            'items' => Item::active()->orderBy('category')->orderBy('code')->get(),
        ]);
    }

    public function store(ReceiptRequest $request): RedirectResponse
    {
        $lot = $this->receipts->receive($request->validated(), $request->user());

        return redirect()->route('receipts.show', $lot)->with(
            'success',
            "Penerimaan tersimpan dengan kode pembelian {$lot->purchase_code}. Stok bertambah dan pengeluaran Persediaan tercatat otomatis."
        );
    }

    public function show(PurchaseLot $receipt): View
    {
        $this->allowAnyRole();

        $receipt->load(['item', 'creator', 'expense']);

        return view('receipts.show', [
            'lot' => $receipt,
            'movements' => $receipt->movements()->with('creator')->orderBy('moved_at')->orderBy('id')->get(),
        ]);
    }

    public function edit(PurchaseLot $receipt): View
    {
        $this->allow(Roles::PERSEDIAAN);

        return view('receipts.edit', ['lot' => $receipt->load('item')]);
    }

    public function update(ReceiptRequest $request, PurchaseLot $receipt): RedirectResponse
    {
        $lot = $this->receipts->update($receipt, $request->validated(), $request->user());

        return redirect()->route('receipts.show', $lot)->with('success', "Penerimaan {$lot->purchase_code} berhasil diperbarui.");
    }

    public function destroy(ReceiptRequest $request, PurchaseLot $receipt): RedirectResponse
    {
        $code = $receipt->purchase_code;

        $this->receipts->delete($receipt);

        return redirect()->route('receipts.index')->with('success', "Penerimaan {$code} berhasil dihapus beserta pengeluaran dan mutasinya.");
    }
}
