<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ChecksRole;
use App\Http\Requests\ProductRequest;
use App\Models\Item;
use App\Models\Product;
use App\Support\Roles;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProductController extends Controller
{
    use ChecksRole;

    public const MANAGERS = [Roles::PRODUKSI, Roles::PEMILIK];

    public function index(Request $request): View
    {
        $this->allow(...self::MANAGERS);

        $search = trim((string) $request->query('q'));

        $products = Product::query()
            ->with(['packageItem', 'labelItem'])
            ->when($search !== '', fn($q) => $q->where(function ($w) use ($search) {
                $w->where('name', 'like', '%' . $search . '%')->orWhere('variant', 'like', '%' . $search . '%');
            }))
            ->when($request->query('status') === 'aktif', fn($q) => $q->where('is_active', true))
            ->when($request->query('status') === 'nonaktif', fn($q) => $q->where('is_active', false))
            ->orderBy('name')->orderBy('variant')->orderBy('size_ml')
            ->paginate(15)
            ->withQueryString();

        return view('products.index', ['products' => $products]);
    }

    public function create(): View
    {
        $this->allow(...self::MANAGERS);

        return view('products.create', ['product' => new Product(['selling_price' => 0]), ...$this->itemOptions()]);
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        $product = Product::create($request->validated() + ['is_active' => true]);

        return redirect()->route('products.index')
            ->with('success', "Produk {$product->name} {$product->variant} {$product->size_ml} mL berhasil ditambahkan.");
    }

    public function edit(Product $product): View
    {
        $this->allow(...self::MANAGERS);

        return view('products.edit', ['product' => $product, ...$this->itemOptions($product)]);
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $product->update($request->validated());

        return redirect()->route('products.index')->with('success', "Produk {$product->name} berhasil diperbarui.");
    }

    public function deactivate(Product $product): RedirectResponse
    {
        $this->allow(...self::MANAGERS);
        $product->update(['is_active' => false]);

        return back()->with('success', "Produk {$product->name} dinonaktifkan.");
    }

    public function activate(Product $product): RedirectResponse
    {
        $this->allow(...self::MANAGERS);
        $product->update(['is_active' => true]);

        return back()->with('success', "Produk {$product->name} diaktifkan kembali.");
    }

    public function destroy(Product $product): RedirectResponse
    {
        $this->allow(...self::MANAGERS);

        if ($this->isUsed($product)) {
            throw ValidationException::withMessages([
                'delete' => "Produk {$product->name} sudah dipakai batch atau penjualan sehingga tidak dapat dihapus. Nonaktifkan saja (BR-08).",
            ]);
        }

        $product->delete();

        return redirect()->route('products.index')->with('success', "Produk {$product->name} berhasil dihapus.");
    }
    private function isUsed(Product $product): bool
    {
        if (Schema::hasTable('sales') && DB::table('sales')->where('product_id', $product->id)->exists()) {
            return true;
        }

        return Schema::hasTable('batches')
            && Schema::hasColumn('batches', 'product_id')
            && DB::table('batches')->where('product_id', $product->id)->exists();
    }

    private function itemOptions(?Product $product = null): array
    {
        $options = fn(string $category, ?int $keepId) => Item::query()
            ->where('category', $category)
            ->where(fn($q) => $q->where('is_active', true)->when($keepId, fn($w) => $w->orWhere('id', $keepId)))
            ->orderBy('code')->get();

        return [
            'packages' => $options('PKG', $product?->package_item_id),
            'labels' => $options('LBL', $product?->label_item_id),
        ];
    }
}
