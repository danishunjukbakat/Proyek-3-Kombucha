<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ChecksRole;
use App\Http\Requests\ItemRequest;
use App\Models\Item;
use App\Support\Roles;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\View\View;

/**
 * Data master item (FR-03). Lihat: semua role. Tambah/ubah/nonaktifkan/hapus: Bagian Persediaan.
 * BR-08: item yang sudah punya penerimaan atau dipakai batch tidak dapat dihapus, hanya dinonaktifkan.
 */
class ItemController extends Controller
{
    use ChecksRole;

    public function index(Request $request): View
    {
        $this->allowAnyRole();

        $search = trim((string) $request->query('q'));

        $items = Item::query()
            ->withExists('lots')
            ->withSum('lots as received_sum', 'qty_received')
            ->withSum('lots as reserved_sum', 'qty_reserved')
            ->withSum('lots as used_sum', 'qty_used')
            ->when($search !== '', fn($q) => $q->where(function ($w) use ($search) {
                $w->where('name', 'like', '%' . $search . '%')->orWhere('code', 'like', '%' . $search . '%');
            }))
            ->when($request->filled('category'), fn($q) => $q->where('category', $request->query('category')))
            ->when($request->query('status') === 'aktif', fn($q) => $q->where('is_active', true))
            ->when($request->query('status') === 'nonaktif', fn($q) => $q->where('is_active', false))
            ->orderBy('category')
            ->orderBy('code')
            ->paginate(15)
            ->withQueryString();

        return view('items.index', ['items' => $items]);
    }

    public function create(): View
    {
        $this->allow(Roles::PERSEDIAAN);

        return view('items.create', ['item' => new Item(['min_stock' => 0])]);
    }

    public function store(ItemRequest $request): RedirectResponse
    {
        $item = Item::create($request->validated() + ['is_active' => true]);

        return redirect()->route('items.index')
            ->with('success', "Item {$item->name} ({$item->code}) berhasil ditambahkan dengan stok awal 0.");
    }

    public function edit(Item $item): View
    {
        $this->allow(Roles::PERSEDIAAN);

        return view('items.edit', ['item' => $item, 'locked' => $item->isUsed()]);
    }

    public function update(ItemRequest $request, Item $item): RedirectResponse
    {
        $data = $request->validated();

        // Kode, kategori, dan satuan dikunci setelah item dipakai: kode dipakai pada kode pembelian
        // dan mengubah satuan akan merusak makna semua jumlah stok yang sudah tercatat.
        if ($item->isUsed()) {
            $data = Arr::except($data, ['code', 'category', 'unit']);
        }

        $item->update($data);

        return redirect()->route('items.index')->with('success', "Item {$item->name} berhasil diperbarui.");
    }

    public function deactivate(Item $item): RedirectResponse
    {
        $this->allow(Roles::PERSEDIAAN);

        $item->update(['is_active' => false]);

        return back()->with('success', "Item {$item->name} dinonaktifkan. Item nonaktif tidak dapat dipilih pada penerimaan atau batch baru.");
    }

    public function activate(Item $item): RedirectResponse
    {
        $this->allow(Roles::PERSEDIAAN);

        $item->update(['is_active' => true]);

        return back()->with('success', "Item {$item->name} diaktifkan kembali.");
    }

    public function destroy(Item $item): RedirectResponse
    {
        $this->allow(Roles::PERSEDIAAN);

        if ($item->isUsed()) {
            return back()->withErrors([
                'delete' => "Item {$item->name} sudah memiliki penerimaan atau dipakai pada produk/batch sehingga tidak dapat dihapus. Gunakan opsi Nonaktifkan (BR-08).",
            ]);
        }

        $item->delete();

        return redirect()->route('items.index')->with('success', "Item {$item->name} berhasil dihapus.");
    }
}
