<?php

namespace Tests\Feature\Inventori;

use App\Models\Product;
use App\Services\CogsReportService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Feature\Inventori\Concerns\InventoriFixtures;
use Tests\TestCase;


class CogsReportTest extends TestCase
{
    use InventoriFixtures;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        if (!Schema::hasTable('batches')) {
            Schema::create('batches', function (Blueprint $t) {
                $t->id();
                $t->string('batch_no');
                $t->string('variant')->nullable();
                $t->date('production_date');
                $t->string('status');
                $t->decimal('total_cost', 14, 2)->default(0);
            });
        }
        if (!Schema::hasTable('batch_items')) {
            Schema::create('batch_items', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('batch_id');
                $t->unsignedBigInteger('item_id');
                $t->decimal('cost', 14, 2)->default(0);
            });
        }
        if (!Schema::hasTable('batch_outputs')) {
            Schema::create('batch_outputs', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('batch_id');
                $t->unsignedBigInteger('product_id');
                $t->string('production_code');
                $t->unsignedInteger('qty_units');
                $t->decimal('rm_cost_per_ml', 14, 4);
                $t->decimal('cogs_per_unit', 14, 2);
                $t->decimal('selling_price_snapshot', 14, 2);
                $t->decimal('margin_percent', 6, 2);
            });
        }
    }

    private function makeProduct(int $size = 150, string $variant = 'Original', float $price = 10000): Product
    {
        $pkg = $this->makeItem(['code' => 'PET' . $size, 'name' => "Botol {$size}", 'category' => 'PKG', 'unit' => 'pcs']);
        $lbl = $this->makeItem(['code' => 'LBL' . $size, 'name' => "Label {$size}", 'category' => 'LBL', 'unit' => 'pcs']);

        return Product::create([
            'name' => 'Kombucha',
            'variant' => $variant,
            'size_ml' => $size,
            'package_item_id' => $pkg->id,
            'label_item_id' => $lbl->id,
            'selling_price' => $price,
            'is_active' => true,
        ]);
    }

    /** Membuat batch beserta satu hasil (batch_output) dan biaya kemasan/label di batch_items. */
    private function makeBatch(Product $p, string $date, string $status = 'selesai', int $qty = 150, float $cogs = 1965.0, ?string $no = null): int
    {
        $no ??= 'B-' . uniqid();
        $id = DB::table('batches')->insertGetId([
            'batch_no' => $no,
            'variant' => $p->variant,
            'production_date' => $date,
            'status' => $status,
            'total_cost' => $cogs * $qty,
        ]);

        DB::table('batch_outputs')->insert([
            'batch_id' => $id,
            'product_id' => $p->id,
            'production_code' => $no . '-' . $p->size_ml . '-ORI',
            'qty_units' => $qty,
            'rm_cost_per_ml' => 3.5,
            'cogs_per_unit' => $cogs,
            'selling_price_snapshot' => $p->selling_price,
            'margin_percent' => round(($p->selling_price - $cogs) / $p->selling_price * 100, 2),
        ]);

        DB::table('batch_items')->insert([
            ['batch_id' => $id, 'item_id' => $p->package_item_id, 'cost' => 1200 * $qty],
            ['batch_id' => $id, 'item_id' => $p->label_item_id, 'cost' => 240 * $qty],
        ]);

        return $id;
    }

    private function period(): array
    {
        return [now()->setDate(2026, 8, 1)->startOfDay(), now()->setDate(2026, 10, 31)->endOfDay()];
    }

    /** AC-17: COGS B1-150-ORI = 150 x 3,50 + 1.200 + 240 = Rp1.965, margin 80,35% (harga jual Rp10.000). */
    public function test_baris_laporan_memakai_nilai_batch_output_dan_kemasan_label_per_botol(): void
    {
        $this->makeUser('pemilik');
        $p = $this->makeProduct(150, 'Original', 10000);
        $this->makeBatch($p, '2026-08-10', 'selesai', 150, 1965.0, 'B1');

        [$from, $to] = $this->period();
        $r = app(CogsReportService::class)->rows($from, $to)->first();

        $this->assertSame('B1', $r->batch_no);
        $this->assertSame('B1-150-ORI', $r->production_code);
        $this->assertEquals(150, $r->qty_units);
        $this->assertEquals(1965, $r->cogs_per_unit);
        $this->assertEquals(1200, $r->package_per_bottle);
        $this->assertEquals(240, $r->label_per_bottle);
        $this->assertEquals(8035, $r->margin_per_unit);
        $this->assertEquals(80.35, $r->margin_pct);
        $this->assertEquals(294750, $r->cogs_total);
    }

    /** AC-21: hanya batch Selesai dalam rentang dan ukuran yang diminta yang tampil, dengan baris total. */
    public function test_filter_rentang_ukuran_dan_status_selesai(): void
    {
        $this->makeUser('pemilik');
        $p150 = $this->makeProduct(150, 'Original', 10000);
        $p250 = $this->makeProduct(250, 'Original', 15000);

        $this->makeBatch($p250, '2026-09-01', 'selesai', 100, 3000.0, 'B2');   // tampil
        $this->makeBatch($p250, '2026-09-05', 'diproses', 100, 3000.0, 'B3');  // belum selesai
        $this->makeBatch($p250, '2026-11-05', 'selesai', 100, 3000.0, 'B4');   // di luar rentang
        $this->makeBatch($p150, '2026-09-02', 'selesai', 100, 2000.0, 'B5');   // ukuran lain

        [$from, $to] = $this->period();
        $svc = app(CogsReportService::class);
        $rows = $svc->rows($from, $to, ['size_ml' => 250]);

        $this->assertSame(['B2'], $rows->pluck('batch_no')->all());

        $t = $svc->totals($rows);
        $this->assertSame(100, $t['qty']);
        $this->assertEquals(300000, $t['cogs_total']);
        $this->assertEquals(3000, $t['avg_cogs']);
        $this->assertEquals(80.0, $t['avg_margin_pct']);
    }

    public function test_status_selesai_tidak_peduli_huruf_besar_kecil(): void
    {
        $this->makeUser('pemilik');
        $p = $this->makeProduct();
        $this->makeBatch($p, '2026-09-01', 'Selesai', 10, 1000.0, 'B6');

        [$from, $to] = $this->period();

        $this->assertCount(1, app(CogsReportService::class)->rows($from, $to));
    }

    public function test_akses_role_dan_ekspor(): void
    {
        $persediaan = $this->makeUser('persediaan');
        $produksi = $this->makeUser('produksi');
        $pemilik = $this->makeUser('pemilik');
        $q = ['date_from' => '2026-08-01', 'date_to' => '2026-10-31', 'size_ml' => 250];

        $this->actingAs($persediaan)->get(route('reports.cogs.index'))->assertForbidden();
        $this->actingAs($persediaan)->get(route('reports.cogs.export', ['format' => 'pdf'] + $q))->assertForbidden();
        $this->actingAs($produksi)->get(route('reports.cogs.index', $q))->assertOk();
        $this->actingAs($pemilik)->get(route('reports.cogs.index', $q))->assertOk();

        $pdf = $this->actingAs($pemilik)->get(route('reports.cogs.export', ['format' => 'pdf'] + $q));
        $pdf->assertOk();
        $this->assertStringContainsString('laporan-cogs-20260801-20261031.pdf', $pdf->headers->get('content-disposition'));

        $this->actingAs($pemilik)->get(route('reports.cogs.export', ['format' => 'xlsx'] + $q))->assertOk();
    }
}
