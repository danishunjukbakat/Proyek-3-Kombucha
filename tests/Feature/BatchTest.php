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
}
