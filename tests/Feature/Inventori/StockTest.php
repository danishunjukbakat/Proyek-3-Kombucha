<?php

namespace Tests\Feature\Inventori;

use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Inventori\Concerns\InventoriFixtures;
use Tests\TestCase;

class StockTest extends TestCase
{
    use InventoriFixtures;
    use RefreshDatabase;

    /** AC-08: total stok = jumlah sisa seluruh kode pembelian; status mengikuti batas minimum. */
    public function test_ringkasan_stok_menjumlah_semua_kode_pembelian(): void
    {
        $user = $this->makeUser('persediaan');
        $gula = $this->makeItem(['min_stock' => 2]);

        $this->makeLot($gula, $user, ['purchase_code' => 'RM-SUG-001', 'qty_received' => 1, 'qty_reserved' => 0.5]);
        $this->makeLot($gula, $user, ['purchase_code' => 'RM-SUG-002', 'qty_received' => 1, 'qty_used' => 0.25]);

        $row = app(StockService::class)->summary()->firstWhere('id', $gula->id);

        $this->assertEquals(2, $row->stock_received);
        $this->assertEquals(0.5, $row->stock_reserved);
        $this->assertEquals(0.25, $row->stock_used);
        $this->assertEquals(1.25, $row->stock_available);
        $this->assertSame('menipis', $row->stock_status);
    }

    public function test_item_tanpa_penerimaan_berstatus_habis(): void
    {
        $this->makeItem(['min_stock' => 1]);

        $this->assertSame('habis', app(StockService::class)->summary()->first()->stock_status);
    }

    public function test_fifo_mengurutkan_tanggal_terima_terlama_dan_melewati_lot_kosong(): void
    {
        $user = $this->makeUser('persediaan');
        $gula = $this->makeItem();

        $baru = $this->makeLot($gula, $user, ['purchase_code' => 'RM-SUG-003', 'received_date' => '2026-12-03']);
        $kosong = $this->makeLot($gula, $user, ['purchase_code' => 'RM-SUG-001', 'received_date' => '2026-12-01', 'qty_received' => 1, 'qty_used' => 1]);
        $lama = $this->makeLot($gula, $user, ['purchase_code' => 'RM-SUG-002', 'received_date' => '2026-12-02']);

        $codes = app(StockService::class)->fifoLots($gula)->pluck('purchase_code')->all();

        $this->assertSame(['RM-SUG-002', 'RM-SUG-003'], $codes);
    }

    public function test_semua_role_dapat_melihat_stok(): void
    {
        $persediaan = $this->makeUser('persediaan');
        $item = $this->makeItem();
        $this->makeLot($item, $persediaan);

        foreach (['persediaan', 'produksi', 'pemilik'] as $role) {
            $user = $role === 'persediaan' ? $persediaan : $this->makeUser($role);
            $this->actingAs($user)->get(route('stock.index'))->assertOk()->assertSee('Gula');
            $this->actingAs($user)->get(route('stock.show', $item))->assertOk()->assertSee('RM-SUG-001');
        }
    }

    public function test_filter_status_menampilkan_item_menipis_saja(): void
    {
        $user = $this->makeUser('persediaan');
        $aman = $this->makeItem(['code' => 'TEH', 'name' => 'Teh Hitam', 'min_stock' => 1]);
        $tipis = $this->makeItem(['code' => 'SUG', 'name' => 'Gula', 'min_stock' => 5]);
        $this->makeLot($aman, $user, ['qty_received' => 10]);
        $this->makeLot($tipis, $user, ['qty_received' => 2]);

        $this->actingAs($user)->get(route('stock.index', ['status' => 'menipis']))
            ->assertOk()->assertSee('Gula')->assertDontSee('Teh Hitam');
    }
}
