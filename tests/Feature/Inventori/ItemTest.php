<?php

namespace Tests\Feature\Inventori;

use App\Models\Item;
use App\Models\PurchaseLot;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Inventori\Concerns\InventoriFixtures;
use Tests\TestCase;

class ItemTest extends TestCase
{
    use InventoriFixtures;
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'code' => 'PET250',
            'name' => 'Botol PET 250 mL',
            'category' => 'PKG',
            'unit' => 'pcs',
            'min_stock' => 20,
        ], $overrides);
    }

    /** AC-05 (positif): item baru tersimpan dengan stok 0. */
    public function test_persediaan_dapat_menambah_item_dengan_stok_nol(): void
    {
        $user = $this->makeUser('persediaan');

        $this->actingAs($user)->post(route('items.store'), $this->payload())
            ->assertRedirect(route('items.index'));

        $item = Item::where('code', 'PET250')->first();
        $this->assertNotNull($item);
        $this->assertSame('Botol PET 250 mL', $item->name);
        $this->assertTrue($item->is_active);
        $this->assertEquals(20, $item->min_stock);
        $this->assertSame(0, PurchaseLot::where('item_id', $item->id)->count());

        $this->actingAs($user)->get(route('items.index'))
            ->assertOk()
            ->assertSee('Botol PET 250 mL');
    }

    /** AC-05 (negatif): item yang sudah punya penerimaan tidak dapat dihapus, hanya dinonaktifkan (BR-08). */
    public function test_item_yang_sudah_punya_penerimaan_tidak_dapat_dihapus(): void
    {
        $user = $this->makeUser('persediaan');
        $gula = $this->makeItem();
        $this->makeLot($gula, $user);

        $this->actingAs($user)->delete(route('items.destroy', $gula))
            ->assertSessionHasErrors('delete');

        $this->assertDatabaseHas('items', ['id' => $gula->id]);

        $this->actingAs($user)->patch(route('items.deactivate', $gula))->assertSessionHas('success');
        $this->assertFalse($gula->fresh()->is_active);

        $this->actingAs($user)->patch(route('items.activate', $gula))->assertSessionHas('success');
        $this->assertTrue($gula->fresh()->is_active);
    }

    public function test_item_tanpa_pemakaian_dapat_dihapus(): void
    {
        $user = $this->makeUser('persediaan');
        $item = $this->makeItem(['code' => 'TMP', 'name' => 'Item Uji']);

        $this->actingAs($user)->delete(route('items.destroy', $item))->assertRedirect(route('items.index'));

        $this->assertDatabaseMissing('items', ['id' => $item->id]);
    }

    public function test_kode_item_harus_unik_dan_berformat_benar(): void
    {
        $user = $this->makeUser('persediaan');
        $this->makeItem(['code' => 'SUG']);

        $this->actingAs($user)->post(route('items.store'), $this->payload(['code' => 'SUG']))
            ->assertSessionHasErrors('code');

        $this->actingAs($user)->post(route('items.store'), $this->payload(['code' => 'bad code!']))
            ->assertSessionHasErrors('code');

        $this->assertSame(1, Item::count());
    }

    public function test_kode_kategori_satuan_dikunci_setelah_item_dipakai(): void
    {
        $user = $this->makeUser('persediaan');
        $gula = $this->makeItem();
        $this->makeLot($gula, $user);

        $this->actingAs($user)->put(route('items.update', $gula), [
            'code' => 'XXX',
            'name' => 'Gula Pasir',
            'category' => 'PKG',
            'unit' => 'pcs',
            'min_stock' => 5,
        ])->assertRedirect(route('items.index'));

        $gula->refresh();
        $this->assertSame('SUG', $gula->code);
        $this->assertSame('RM', $gula->category->value);
        $this->assertSame('kg', $gula->unit->value);
        $this->assertSame('Gula Pasir', $gula->name);
        $this->assertEquals(5, $gula->min_stock);
    }

    /** Matriks 5.1: Produksi dan Pemilik hanya boleh melihat data master item. */
    public function test_role_lain_hanya_dapat_melihat(): void
    {
        foreach (['produksi', 'pemilik'] as $role) {
            $user = $this->makeUser($role);

            $this->actingAs($user)->get(route('items.index'))->assertOk();
            $this->actingAs($user)->get(route('items.create'))->assertForbidden();
            $this->actingAs($user)->post(route('items.store'), $this->payload())->assertForbidden();
        }

        $this->assertSame(0, Item::count());
    }
}
