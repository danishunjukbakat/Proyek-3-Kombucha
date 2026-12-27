<?php

namespace Tests\Feature;

use App\Enums\BatchStatus;
use App\Models\Batch;
use App\Models\Item;
use App\Models\Product;
use App\Models\PurchaseLot;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Inventori\Concerns\InventoriFixtures;
use Tests\TestCase;

/**
 * Test proses utama batch (FR-06 s.d. FR-10, BR-01/02/05/06, AC-09 s.d. AC-17).
 * Bagian Nakata: draf, ajukan, batal, selesaikan, FIFO, COGS, sisa cadangan.
 */
class BatchTest extends TestCase
{
    use InventoriFixtures;
    use RefreshDatabase;

    private User $produksi;
    private Item $gula;
    private Item $botol;
    private Item $label;

    protected function setUp(): void
    {
        parent::setUp();

        $this->produksi = $this->makeUser('produksi');
        $this->gula = $this->makeItem(['code' => 'SUG', 'name' => 'Gula', 'category' => 'RM', 'unit' => 'kg']);
        $this->botol = $this->makeItem(['code' => 'BTL150', 'name' => 'Botol 150 mL', 'category' => 'PKG', 'unit' => 'pcs']);
        $this->label = $this->makeItem(['code' => 'LBL', 'name' => 'Label', 'category' => 'LBL', 'unit' => 'pcs']);
    }

    private function stok(Item $item, float $qty, float $harga, string $kode, string $tanggal = '2026-12-01'): PurchaseLot
    {
        return $this->makeLot($item, $this->produksi, [
            'purchase_code' => $kode,
            'received_date' => $tanggal,
            'qty_received' => $qty,
            'unit_price' => $harga,
        ]);
    }

    private function produk(array $overrides = []): Product
    {
        return Product::create(array_merge([
            'name' => 'Kombucha Original 150 mL',
            'variant' => 'Original',
            'size_ml' => 150,
            'selling_price' => 10000,
            'is_active' => true,
            'packaging_item_id' => $this->botol->id,
            'label_item_id' => $this->label->id,
        ], $overrides));
    }

    /** Buat draf lewat HTTP sebagai produksi. $rencana: [item_id => qty]. */
    private function buatDraf(array $rencana): Batch
    {
        $items = [];
        foreach ($rencana as $itemId => $qty) {
            $items[] = ['item_id' => $itemId, 'planned_qty' => $qty];
        }

        $this->actingAs($this->produksi)->post(route('batches.store'), [
            'production_date' => '2026-12-27',
            'variant' => 'Original',
            'target_liters' => 1.5,
            'items' => $items,
        ])->assertRedirect(route('batches.index'));

        return Batch::latest('id')->firstOrFail();
    }

    private function ajukan(Batch $batch): void
    {
        $this->actingAs($this->produksi)
            ->from(route('batches.show', $batch))
            ->post(route('batches.submit', $batch))
            ->assertSessionHasNoErrors();
    }

    /** FR-06/AC-09: produksi dapat membuat draf, stok belum berubah. */
    public function test_produksi_dapat_membuat_draf_batch(): void
    {
        $lot = $this->stok($this->gula, 10, 1000, 'RM-SUG-001');

        $batch = $this->buatDraf([$this->gula->id => 5]);

        $this->assertSame(BatchStatus::Draf, $batch->status);
        $this->assertSame('B1', $batch->batch_no);
        $this->assertSame(1, $batch->items()->count());
        $this->assertEquals(5, $batch->items()->first()->planned_qty);
        // Draf tidak mencadangkan stok.
        $this->assertEquals(0, $lot->fresh()->qty_reserved);
        $this->assertSame(0, StockMovement::where('batch_id', $batch->id)->count());
    }

    /** Matriks 5.1: hanya produksi yang boleh membuat batch. */
    public function test_role_lain_tidak_dapat_membuat_batch(): void
    {
        foreach (['persediaan', 'pemilik'] as $role) {
            $user = $this->makeUser($role);

            $this->actingAs($user)->get(route('batches.create'))->assertForbidden();
            $this->actingAs($user)->post(route('batches.store'), [
                'production_date' => '2026-12-27',
                'variant' => 'Original',
                'target_liters' => 1.5,
                'items' => [['item_id' => $this->gula->id, 'planned_qty' => 1]],
            ])->assertForbidden();
        }

        $this->assertSame(0, Batch::count());
    }

    /** FR-07/AC-10: ajukan dengan stok cukup -> Diproses dan stok dicadangkan FIFO. */
    public function test_ajukan_batch_stok_cukup_mencadangkan_stok(): void
    {
        $lotTua = $this->stok($this->gula, 3, 1000, 'RM-SUG-001', '2026-12-01');
        $lotMuda = $this->stok($this->gula, 5, 2000, 'RM-SUG-002', '2026-12-10');
        $batch = $this->buatDraf([$this->gula->id => 4]);

        $this->ajukan($batch);

        $this->assertSame(BatchStatus::Diproses, $batch->fresh()->status);
        // Cadangan diambil dari lot tertua dulu: 3 dari lot tua, 1 dari lot muda.
        $this->assertEquals(3, $lotTua->fresh()->qty_reserved);
        $this->assertEquals(1, $lotMuda->fresh()->qty_reserved);
        $this->assertEquals(4, StockMovement::where('batch_id', $batch->id)
            ->where('type', StockMovement::TYPE_RESERVE)->sum('qty'));
    }

    /** BR-01/AC-11: satu item kurang, seluruh pengajuan ditolak, tidak ada cadangan sebagian. */
    public function test_ajukan_batch_stok_kurang_ditolak_tanpa_cadangan(): void
    {
        $lotGula = $this->stok($this->gula, 10, 1000, 'RM-SUG-001');
        $lotBotol = $this->stok($this->botol, 5, 1200, 'PKG-BTL150-001');
        // Gula cukup, botol kurang (rencana 10, stok 5).
        $batch = $this->buatDraf([$this->gula->id => 2, $this->botol->id => 10]);

        $this->actingAs($this->produksi)
            ->from(route('batches.show', $batch))
            ->post(route('batches.submit', $batch))
            ->assertSessionHasErrors('stok');

        $this->assertSame(BatchStatus::Draf, $batch->fresh()->status);
        $this->assertEquals(0, $lotGula->fresh()->qty_reserved);
        $this->assertEquals(0, $lotBotol->fresh()->qty_reserved);
        $this->assertSame(0, StockMovement::where('batch_id', $batch->id)->count());
    }

    /** FR-07/AC-12: batalkan batch Diproses melepas cadangan penuh, stok tersedia kembali. */
    public function test_batalkan_batch_diproses_melepas_cadangan(): void
    {
        $lot = $this->stok($this->gula, 10, 1000, 'RM-SUG-001');
        $batch = $this->buatDraf([$this->gula->id => 4]);
        $this->ajukan($batch);
        $this->assertEquals(4, $lot->fresh()->qty_reserved);

        $this->actingAs($this->produksi)
            ->from(route('batches.show', $batch))
            ->post(route('batches.cancel', $batch), ['cancel_reason' => 'Rencana berubah'])
            ->assertSessionHasNoErrors();

        $batch->refresh();
        $this->assertSame(BatchStatus::Dibatalkan, $batch->status);
        $this->assertSame('Rencana berubah', $batch->cancel_reason);
        $this->assertEquals(0, $lot->fresh()->qty_reserved);
        $this->assertEquals(10, $lot->fresh()->qtyAvailable());
        $this->assertEquals(4, StockMovement::where('batch_id', $batch->id)
            ->where('type', StockMovement::TYPE_RELEASE)->sum('qty'));
    }

    /** Batal tanpa alasan ditolak, status tidak berubah. */
    public function test_batalkan_batch_tanpa_alasan_ditolak(): void
    {
        $this->stok($this->gula, 10, 1000, 'RM-SUG-001');
        $batch = $this->buatDraf([$this->gula->id => 4]);
        $this->ajukan($batch);

        $this->actingAs($this->produksi)
            ->from(route('batches.show', $batch))
            ->post(route('batches.cancel', $batch), [])
            ->assertSessionHasErrors('cancel_reason');

        $this->assertSame(BatchStatus::Diproses, $batch->fresh()->status);
    }

    private function selesaikan(Batch $batch, array $actuals, array $outputs)
    {
        return $this->actingAs($this->produksi)
            ->from(route('batches.show', $batch))
            ->post(route('batches.complete', $batch), [
                'packed_liters' => 1.5,
                'loss_tester_liters' => 0,
                'end_liters' => 0,
                'starter_liters' => 0,
                'actuals' => $actuals,
                'outputs' => $outputs,
            ]);
    }

    /**
     * FR-09/BR-05/AC-15: selesaikan batch memakai FIFO lot tertua dulu,
     * biaya per lot, kode produksi terbentuk, batch Selesai terkunci (BR-02).
     */
    public function test_selesaikan_batch_fifo_kode_produksi_dan_terkunci(): void
    {
        $lotTua = $this->stok($this->gula, 3, 1000, 'RM-SUG-001', '2026-12-01');
        $lotMuda = $this->stok($this->gula, 3, 2000, 'RM-SUG-002', '2026-12-10');
        $this->stok($this->botol, 20, 1200, 'PKG-BTL150-001');
        $this->stok($this->label, 20, 240, 'LBL-LBL-001');
        $produk = $this->produk();

        $batch = $this->buatDraf([$this->gula->id => 4, $this->botol->id => 10, $this->label->id => 10]);
        $this->ajukan($batch);

        $this->selesaikan($batch, [
            $this->gula->id => 4, $this->botol->id => 10, $this->label->id => 10,
        ], [$produk->id => 10])->assertSessionHasNoErrors();

        $batch->refresh();
        $this->assertSame(BatchStatus::Selesai, $batch->status);
        $this->assertNotNull($batch->completed_at);
        // FIFO: 3 kg dari lot tua @1000, 1 kg dari lot muda @2000.
        $this->assertEquals(3, $lotTua->fresh()->qty_used);
        $this->assertEquals(1, $lotMuda->fresh()->qty_used);
        $biayaGula = $batch->items()->where('item_id', $this->gula->id)->first()->cost;
        $this->assertEquals(5000, $biayaGula);
        // Total biaya = gula 5000 + botol 12000 + label 2400.
        $this->assertEquals(19400, $batch->total_cost);

        $output = $batch->outputs()->firstOrFail();
        $this->assertSame('B1-150-ORI', $output->production_code);
        $this->assertSame(10, $output->qty_units);

        // BR-02: batch Selesai terkunci, edit dan hapus ditolak.
        $this->actingAs($this->produksi)->get(route('batches.edit', $batch))->assertForbidden();
        $this->actingAs($this->produksi)->delete(route('batches.destroy', $batch))->assertForbidden();
        $this->assertDatabaseHas('batches', ['id' => $batch->id, 'status' => 'Selesai']);
    }

    /**
     * FR-10/AC-17: COGS per botol = biaya bahan per mL x ukuran + kemasan + label.
     * Contoh requirement: bahan Rp3,50/mL, botol 150 mL Rp1.200, label Rp240,
     * harga jual Rp10.000 -> COGS Rp1.965, margin 80,35%.
     */
    public function test_selesaikan_batch_cogs_dan_margin_sesuai_ac17(): void
    {
        // 10 botol x 150 mL = 1500 mL; biaya bahan harus 1500 x 3,50 = Rp5.250.
        $this->stok($this->gula, 10, 1000, 'RM-SUG-001');
        $this->stok($this->botol, 20, 1200, 'PKG-BTL150-001');
        $this->stok($this->label, 20, 240, 'LBL-LBL-001');
        $produk = $this->produk();

        $batch = $this->buatDraf([$this->gula->id => 5.25, $this->botol->id => 10, $this->label->id => 10]);
        $this->ajukan($batch);

        $this->selesaikan($batch, [
            $this->gula->id => 5.25, $this->botol->id => 10, $this->label->id => 10,
        ], [$produk->id => 10])->assertSessionHasNoErrors();

        $output = $batch->fresh()->outputs()->firstOrFail();
        $this->assertEqualsWithDelta(3.5, (float) $output->rm_cost_per_ml, 0.0001);
        $this->assertEquals(1965, $output->cogs_per_unit);
        $this->assertEquals(10000, $output->selling_price_snapshot);
        $this->assertEquals(80.35, $output->margin_percent);
    }

    /** BR-06/AC-13: kemasan dan label terpakai harus sama dengan total botol dikemas. */
    public function test_selesaikan_batch_kemasan_tidak_sama_botol_ditolak(): void
    {
        $this->stok($this->gula, 10, 1000, 'RM-SUG-001');
        $this->stok($this->botol, 20, 1200, 'PKG-BTL150-001');
        $this->stok($this->label, 20, 240, 'LBL-LBL-001');
        $produk = $this->produk();

        $batch = $this->buatDraf([$this->gula->id => 2, $this->botol->id => 10, $this->label->id => 10]);
        $this->ajukan($batch);

        // Botol dikemas 10, tapi kemasan terpakai dicatat 9.
        $this->selesaikan($batch, [
            $this->gula->id => 2, $this->botol->id => 9, $this->label->id => 10,
        ], [$produk->id => 10])->assertSessionHasErrors('outputs');

        $this->assertSame(BatchStatus::Diproses, $batch->fresh()->status);
        $this->assertSame(0, $batch->outputs()->count());
    }

    /** AC-14: batch Draf yang belum diajukan tidak bisa langsung diselesaikan. */
    public function test_selesaikan_draf_yang_belum_diajukan_ditolak(): void
    {
        $this->stok($this->gula, 10, 1000, 'RM-SUG-001');
        $produk = $this->produk(['packaging_item_id' => null, 'label_item_id' => null]);
        $batch = $this->buatDraf([$this->gula->id => 2]);

        // Policy complete hanya untuk Diproses, jadi ditolak 403 sebelum masuk service.
        $this->selesaikan($batch, [$this->gula->id => 2], [$produk->id => 10])
            ->assertForbidden();

        $this->assertSame(BatchStatus::Draf, $batch->fresh()->status);
    }

    /**
     * Regresi bug sisa cadangan (diperbaiki 399e97e): pemakaian aktual lebih kecil
     * dari rencana, sisa cadangan harus dilepas, bukan menggantung di lot.
     */
    public function test_sisa_cadangan_dilepas_kalau_aktual_lebih_kecil_dari_rencana(): void
    {
        $lot = $this->stok($this->gula, 10, 1000, 'RM-SUG-001');
        $this->stok($this->botol, 20, 1200, 'PKG-BTL150-001');
        $this->stok($this->label, 20, 240, 'LBL-LBL-001');
        $produk = $this->produk();

        // Rencana gula 6 kg, aktual hanya 4 kg, sisa cadangan 2 kg harus lepas.
        $batch = $this->buatDraf([$this->gula->id => 6, $this->botol->id => 10, $this->label->id => 10]);
        $this->ajukan($batch);
        $this->assertEquals(6, $lot->fresh()->qty_reserved);

        $this->selesaikan($batch, [
            $this->gula->id => 4, $this->botol->id => 10, $this->label->id => 10,
        ], [$produk->id => 10])->assertSessionHasNoErrors();

        $lot->refresh();
        $this->assertSame(BatchStatus::Selesai, $batch->fresh()->status);
        $this->assertEquals(4, $lot->qty_used);
        $this->assertEquals(0, $lot->qty_reserved);
        $this->assertEquals(6, $lot->qtyAvailable());
        $this->assertEquals(2, StockMovement::where('batch_id', $batch->id)
            ->where('purchase_lot_id', $lot->id)
            ->where('type', StockMovement::TYPE_RELEASE)->sum('qty'));
    }
}
