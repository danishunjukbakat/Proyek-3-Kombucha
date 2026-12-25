<?php

namespace Tests\Feature\Anggota3;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Inventori\Concerns\InventoriFixtures;
use Tests\TestCase;

class ProductTest extends TestCase
{
    use InventoriFixtures;
    use RefreshDatabase;

    private function payload(array $override = []): array
    {
        $pkg = $this->makeItem(['code' => 'PET250', 'name' => 'Botol PET 250 mL', 'category' => 'PKG', 'unit' => 'pcs']);
        $lbl = $this->makeItem(['code' => 'LBLLMN', 'name' => 'Label Lemon', 'category' => 'LBL', 'unit' => 'pcs']);

        return array_merge([
            'name' => 'Kombucha',
            'variant' => 'Lemon',
            'size_ml' => 250,
            'package_item_id' => $pkg->id,
            'label_item_id' => $lbl->id,
            'selling_price' => 15000,
        ], $override);
    }

    public function test_produksi_dapat_menambah_produk_dengan_kemasan_dan_label_valid(): void
    {
        $user = $this->makeUser('produksi');

        $this->actingAs($user)->post(route('products.store'), $this->payload())->assertRedirect(route('products.index'));

        $this->assertDatabaseHas('products', ['variant' => 'Lemon', 'size_ml' => 250, 'selling_price' => 15000, 'is_active' => true]);
    }

    public function test_kemasan_harus_kategori_pkg_dan_label_kategori_lbl(): void
    {
        $user = $this->makeUser('pemilik');
        $data = $this->payload();
        $gula = $this->makeItem();

        $this->actingAs($user)->post(route('products.store'), array_merge($data, [
            'package_item_id' => $gula->id,
            'label_item_id' => $gula->id,
        ]))->assertSessionHasErrors(['package_item_id', 'label_item_id']);

        $this->assertSame(0, Product::count());
    }

    public function test_kombinasi_varian_dan_ukuran_harus_unik(): void
    {
        $user = $this->makeUser('produksi');
        $data = $this->payload();

        $this->actingAs($user)->post(route('products.store'), $data)->assertSessionHasNoErrors();
        $this->actingAs($user)->post(route('products.store'), $data)->assertSessionHasErrors('variant');

        // Ukuran berbeda boleh.
        $this->actingAs($user)->post(route('products.store'), array_merge($data, ['size_ml' => 500]))->assertSessionHasNoErrors();
        $this->assertSame(2, Product::count());
    }

    public function test_harga_tidak_boleh_negatif(): void
    {
        $user = $this->makeUser('pemilik');

        $this->actingAs($user)->post(route('products.store'), $this->payload(['selling_price' => -1]))
            ->assertSessionHasErrors('selling_price');
    }

    public function test_ubah_harga_jual_dan_nonaktifkan(): void
    {
        $user = $this->makeUser('pemilik');
        $this->actingAs($user)->post(route('products.store'), $this->payload());
        $product = Product::first();

        $this->actingAs($user)->put(route('products.update', $product), [
            'name' => 'Kombucha',
            'variant' => 'Lemon',
            'size_ml' => 250,
            'package_item_id' => $product->package_item_id,
            'label_item_id' => $product->label_item_id,
            'selling_price' => 18000,
        ])->assertSessionHasNoErrors();

        $this->assertEquals(18000, $product->fresh()->selling_price);

        $this->actingAs($user)->patch(route('products.deactivate', $product))->assertRedirect();
        $this->assertFalse($product->fresh()->is_active);
    }

    public function test_produk_yang_dipakai_penjualan_tidak_dapat_dihapus(): void
    {
        $user = $this->makeUser('pemilik');
        $this->actingAs($user)->post(route('products.store'), $this->payload());
        $product = Product::first();

        \DB::table('sales')->insert([
            'sale_date' => now()->toDateString(),
            'product_id' => $product->id,
            'qty' => 2,
            'unit_price' => 15000,
            'total' => 30000,
            'created_by' => $user->id,
        ]);

        $this->actingAs($user)->delete(route('products.destroy', $product))->assertSessionHasErrors('delete');
        $this->assertDatabaseHas('products', ['id' => $product->id]);
    }

    public function test_produk_tidak_terpakai_dapat_dihapus(): void
    {
        $user = $this->makeUser('produksi');
        $this->actingAs($user)->post(route('products.store'), $this->payload());
        $product = Product::first();

        $this->actingAs($user)->delete(route('products.destroy', $product))->assertRedirect(route('products.index'));
        $this->assertDatabaseMissing('products', ['id' => $product->id]);
    }

    public function test_bagian_persediaan_tidak_berhak_403(): void
    {
        $user = $this->makeUser('persediaan');

        $this->actingAs($user)->get(route('products.index'))->assertForbidden();
        $this->actingAs($user)->post(route('products.store'), $this->payload())->assertForbidden();
        $this->assertSame(0, Product::count());
    }
}
