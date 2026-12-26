<?php

namespace Tests\Feature\Inventori;

use App\Enums\MovementType;
use App\Models\StockMovement;
use App\Services\StockReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Inventori\Concerns\InventoriFixtures;
use Tests\TestCase;

class StockReportTest extends TestCase
{
    use InventoriFixtures;
    use RefreshDatabase;

    private function move($lot, $user, MovementType $type, float $qty, string $at): void
    {
        StockMovement::create([
            'purchase_lot_id' => $lot->id,
            'batch_id' => null,
            'type' => $type,
            'qty' => $qty,
            'unit_cost' => $lot->unit_price,
            'moved_at' => $at,
            'created_by' => $user->id,
        ]);
    }

    public function test_ringkasan_saldo_awal_masuk_keluar_dan_akhir(): void
    {
        $user = $this->makeUser('persediaan');
        $gula = $this->makeItem();

        $lot = $this->makeLot($gula, $user, ['received_date' => '2026-11-10', 'qty_received' => 10]);
        $this->move($lot, $user, MovementType::In, 5, '2026-12-02 09:00:00');
        $this->move($lot, $user, MovementType::Out, 3, '2026-12-03 09:00:00');
        $this->move($lot, $user, MovementType::Adjust, -1, '2026-12-04 09:00:00');
        $this->move($lot, $user, MovementType::Reserve, 2, '2026-12-04 10:00:00');

        $svc = app(StockReportService::class);
        $p = $svc->period('2026-12-01', '2026-12-31');
        $row = $svc->summary($p['from'], $p['to'])->firstWhere('id', $gula->id);

        $this->assertEquals(10, $row->opening);
        $this->assertEquals(5, $row->qty_in);
        $this->assertEquals(3, $row->qty_out);
        $this->assertEquals(-1, $row->qty_adjust);
        $this->assertEquals(11, $row->closing);
    }

    /** AC-24: filter "stok menipis" hanya menampilkan item dengan sisa <= batas minimum beserta mutasinya. */
    public function test_filter_stok_menipis_hanya_menampilkan_item_menipis(): void
    {
        $user = $this->makeUser('persediaan');
        $aman = $this->makeItem(['code' => 'TEH', 'name' => 'Teh Hitam', 'min_stock' => 1]);
        $tipis = $this->makeItem(['code' => 'SUG', 'name' => 'Gula', 'min_stock' => 5]);
        $this->makeLot($aman, $user, ['purchase_code' => 'RM-TEH-001', 'qty_received' => 10]);
        $this->makeLot($tipis, $user, ['purchase_code' => 'RM-SUG-001', 'qty_received' => 2]);

        $this->actingAs($user)->get(route('reports.stock.index', ['low' => 1]))
            ->assertOk()
            ->assertSee('RM-SUG-001')
            ->assertDontSee('RM-TEH-001');

        $this->actingAs($user)->get(route('reports.stock.index'))
            ->assertOk()->assertSee('RM-SUG-001')->assertSee('RM-TEH-001');
    }

    public function test_filter_kategori_dan_kode_pembelian(): void
    {
        $user = $this->makeUser('persediaan');
        $gula = $this->makeItem();
        $botol = $this->makeItem(['code' => 'PET250', 'name' => 'Botol', 'category' => 'PKG', 'unit' => 'pcs']);
        $this->makeLot($gula, $user, ['purchase_code' => 'RM-SUG-001']);
        $this->makeLot($botol, $user, ['purchase_code' => 'PKG-PET250-001']);

        $this->actingAs($user)->get(route('reports.stock.index', ['category' => 'PKG']))
            ->assertOk()->assertSee('PKG-PET250-001')->assertDontSee('RM-SUG-001');

        $this->actingAs($user)->get(route('reports.stock.index', ['purchase_code' => 'RM-SUG']))
            ->assertOk()->assertSee('RM-SUG-001')->assertDontSee('PKG-PET250-001');
    }

    public function test_tabel_stok_per_kode_pembelian_memuat_diterima_dicadangkan_terpakai_sisa(): void
    {
        $user = $this->makeUser('persediaan');
        $item = $this->makeItem();
        $this->makeLot($item, $user, ['qty_received' => 1, 'qty_reserved' => 0.25, 'qty_used' => 0.25]);

        $svc = app(StockReportService::class);
        $items = $svc->items([]);
        $row = $svc->lots($items)->first();

        $this->assertEquals(1, $row->received);
        $this->assertEquals(0.25, $row->reserved);
        $this->assertEquals(0.25, $row->used);
        $this->assertEquals(0.5, $row->available);
    }

    public function test_halaman_laporan_dapat_dibuka_semua_role_dan_memfilter_jenis(): void
    {
        $persediaan = $this->makeUser('persediaan');
        $lot = $this->makeLot($this->makeItem(), $persediaan, ['received_date' => now()->toDateString()]);
        $this->move($lot, $persediaan, MovementType::Out, 0.2, now()->toDateTimeString());

        foreach (['persediaan', 'produksi', 'pemilik'] as $role) {
            $user = $role === 'persediaan' ? $persediaan : $this->makeUser($role);
            $this->actingAs($user)->get(route('reports.stock.index'))->assertOk()->assertSee('RM-SUG-001');
        }

        $this->actingAs($persediaan)->get(route('reports.stock.index', ['type' => 'out']))
            ->assertOk()->assertSee('Keluar (terpakai)');
    }

    public function test_ekspor_pdf_dan_excel_dengan_rentang_tanggal_pada_nama_berkas(): void
    {
        $user = $this->makeUser('pemilik');
        $this->makeLot($this->makeItem(), $user);
        $q = ['date_from' => '2026-08-01', 'date_to' => '2026-10-31'];

        $pdf = $this->actingAs($user)->get(route('reports.stock.export', ['format' => 'pdf'] + $q));
        $pdf->assertOk();
        $this->assertStringContainsString('application/pdf', $pdf->headers->get('content-type'));
        $this->assertStringContainsString('laporan-stok-mutasi-20260801-20261031.pdf', $pdf->headers->get('content-disposition'));

        $xlsx = $this->actingAs($user)->get(route('reports.stock.export', ['format' => 'xlsx'] + $q));
        $xlsx->assertOk();
        $this->assertStringContainsString('laporan-stok-mutasi-20260801-20261031.xlsx', $xlsx->headers->get('content-disposition'));
    }

    public function test_format_ekspor_tidak_dikenal_404(): void
    {
        $user = $this->makeUser('pemilik');

        $this->actingAs($user)->get('/laporan/stok-mutasi/ekspor/docx')->assertNotFound();
    }
}
