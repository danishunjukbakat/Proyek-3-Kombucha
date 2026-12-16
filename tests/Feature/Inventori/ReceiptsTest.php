<?php

namespace Tests\Feature\Anggota3;

use App\Models\Expense;
use App\Models\PurchaseLot;
use App\Models\StockMovement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Inventori\Concerns\InventoriFixtures;
use Tests\TestCase;

class ReceiptTest extends TestCase
{
    use InventoriFixtures;
    use RefreshDatabase;

    /** AC-06: penerimaan Gula 1 kg total Rp17.500 setelah RM-SUG-002 -> RM-SUG-003. */
    public function test_penerimaan_membuat_kode_stok_dan_pengeluaran_otomatis(): void
    {
        $user = $this->makeUser('persediaan');
        $gula = $this->makeItem();
        $this->makeLot($gula, $user, ['purchase_code' => 'RM-SUG-002', 'qty_received' => 1, 'unit_price' => 17500]);

        $this->actingAs($user)->post(route('receipts.store'), [
            'item_id' => $gula->id,
            'received_date' => now()->toDateString(),
            'qty_received' => 1,
            'total_price' => 17500,
            'supplier' => 'Toko A',
        ])->assertRedirect();

        $lot = PurchaseLot::where('purchase_code', 'RM-SUG-003')->first();
        $this->assertNotNull($lot);
        $this->assertEquals(17500, $lot->unit_price);
        $this->assertEquals(17500, $lot->total_price);
        $this->assertEquals(2, PurchaseLot::where('item_id', $gula->id)->sum('qty_received'));

        $expense = Expense::where('purchase_lot_id', $lot->id)->first();
        $this->assertNotNull($expense);
        $this->assertSame('Persediaan', $expense->category);
        $this->assertSame('penerimaan', $expense->source->value);
        $this->assertEquals(17500, $expense->amount);

        $this->assertSame(1, StockMovement::where('purchase_lot_id', $lot->id)->where('type', 'in')->count());
    }

    public function test_kode_pertama_dimulai_dari_001_dan_memakai_kategori_item(): void
    {
        $user = $this->makeUser('persediaan');
        $botol = $this->makeItem(['code' => 'PET250', 'name' => 'Botol PET 250 mL', 'category' => 'PKG', 'unit' => 'pcs']);

        $this->actingAs($user)->post(route('receipts.store'), [
            'item_id' => $botol->id,
            'received_date' => now()->toDateString(),
            'qty_received' => 50,
            'total_price' => 50000,
        ])->assertRedirect();

        $this->assertDatabaseHas('purchase_lots', ['purchase_code' => 'PKG-PET250-001', 'item_id' => $botol->id]);
    }

    /** AC-07 (negatif, BR-04): jumlah tidak boleh di bawah yang sudah terpakai dan penerimaan terpakai tidak dapat dihapus. */
    public function test_penerimaan_yang_terpakai_tidak_dapat_dikurangi_atau_dihapus(): void
    {
        $user = $this->makeUser('persediaan');
        $lot = $this->makeLot($this->makeItem(), $user, [
            'purchase_code' => 'RM-SUG-002',
            'qty_received' => 1,
            'qty_used' => 0.5,
            'unit_price' => 17500,
        ]);

        $this->actingAs($user)->put(route('receipts.update', $lot), [
            'received_date' => now()->toDateString(),
            'qty_received' => 0.3,
            'total_price' => 5250,
        ])->assertSessionHasErrors('qty_received');

        $this->actingAs($user)->delete(route('receipts.destroy', $lot))->assertSessionHasErrors('delete');

        $lot->refresh();
        $this->assertEquals(1, $lot->qty_received);
        $this->assertDatabaseHas('purchase_lots', ['id' => $lot->id]);
    }

    public function test_penerimaan_terpakai_tidak_boleh_diubah_harganya_tetapi_jumlah_boleh_naik(): void
    {
        $user = $this->makeUser('persediaan');
        $lot = $this->makeLot($this->makeItem(), $user, ['qty_received' => 1, 'qty_used' => 0.5, 'unit_price' => 17500]);

        $this->actingAs($user)->put(route('receipts.update', $lot), [
            'received_date' => now()->toDateString(),
            'qty_received' => 1,
            'total_price' => 20000,
        ])->assertSessionHasErrors('total_price');

        // Jumlah naik dengan harga satuan tetap diperbolehkan.
        $this->actingAs($user)->put(route('receipts.update', $lot), [
            'received_date' => now()->toDateString(),
            'qty_received' => 2,
            'total_price' => 35000,
        ])->assertSessionHasNoErrors();

        $this->assertEquals(2, $lot->fresh()->qty_received);
        $this->assertSame(1, StockMovement::where('purchase_lot_id', $lot->id)->where('type', 'adjust')->count());
    }

    public function test_ubah_penerimaan_belum_terpakai_menyinkronkan_pengeluaran(): void
    {
        $user = $this->makeUser('persediaan');
        $lot = $this->makeLot($this->makeItem(), $user, ['qty_received' => 1, 'unit_price' => 17500]);

        $this->actingAs($user)->put(route('receipts.update', $lot), [
            'received_date' => now()->toDateString(),
            'qty_received' => 2,
            'total_price' => 36000,
            'supplier' => 'Toko B',
        ])->assertSessionHasNoErrors();

        $lot->refresh();
        $this->assertEquals(18000, $lot->unit_price);
        $this->assertEquals(36000, Expense::where('purchase_lot_id', $lot->id)->value('amount'));
    }

    public function test_hapus_penerimaan_belum_terpakai_menghapus_mutasi_dan_pengeluaran(): void
    {
        $user = $this->makeUser('persediaan');
        $lot = $this->makeLot($this->makeItem(), $user);

        $this->actingAs($user)->delete(route('receipts.destroy', $lot))->assertRedirect(route('receipts.index'));

        $this->assertDatabaseMissing('purchase_lots', ['id' => $lot->id]);
        $this->assertSame(0, StockMovement::count());
        $this->assertSame(0, Expense::count());
    }

    public function test_item_nonaktif_tidak_dapat_diterima_br08(): void
    {
        $user = $this->makeUser('persediaan');
        $gula = $this->makeItem(['is_active' => false]);

        $this->actingAs($user)->post(route('receipts.store'), [
            'item_id' => $gula->id,
            'received_date' => now()->toDateString(),
            'qty_received' => 1,
            'total_price' => 1000,
        ])->assertSessionHasErrors('item_id');

        $this->assertSame(0, PurchaseLot::count());
    }

    public function test_validasi_jumlah_dan_tanggal(): void
    {
        $user = $this->makeUser('persediaan');
        $gula = $this->makeItem();

        $this->actingAs($user)->post(route('receipts.store'), [
            'item_id' => $gula->id,
            'received_date' => now()->addDay()->toDateString(),
            'qty_received' => 0,
            'total_price' => -1,
        ])->assertSessionHasErrors(['received_date', 'qty_received', 'total_price']);
    }

    /** Matriks 5.1: Produksi dan Pemilik hanya Lihat pada penerimaan item. */
    public function test_role_lain_hanya_dapat_melihat_penerimaan(): void
    {
        $persediaan = $this->makeUser('persediaan');
        $lot = $this->makeLot($this->makeItem(), $persediaan);

        foreach (['produksi', 'pemilik'] as $role) {
            $user = $this->makeUser($role);

            $this->actingAs($user)->get(route('receipts.index'))->assertOk();
            $this->actingAs($user)->get(route('receipts.show', $lot))->assertOk();
            $this->actingAs($user)->get(route('receipts.create'))->assertForbidden();
            $this->actingAs($user)->post(route('receipts.store'), [
                'item_id' => $lot->item_id,
                'received_date' => now()->toDateString(),
                'qty_received' => 1,
                'total_price' => 1000,
            ])->assertForbidden();
            $this->actingAs($user)->delete(route('receipts.destroy', $lot))->assertForbidden();
        }

        $this->assertSame(1, PurchaseLot::count());
    }
}
