<?php

namespace Tests\Feature\Inventori;

use App\Models\Expense;
use App\Services\CashReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Inventori\Concerns\InventoriFixtures;
use Tests\TestCase;

class CashReportTest extends TestCase
{
    use InventoriFixtures;
    use RefreshDatabase;

    private function sale(int $productId, int $userId, string $date, float $total): void
    {
        DB::table('sales')->insert([
            'sale_date' => $date,
            'product_id' => $productId,
            'qty' => 1,
            'unit_price' => $total,
            'total' => $total,
            'created_by' => $userId,
        ]);
    }

    private function expense(int $userId, string $date, string $category, float $amount): void
    {
        Expense::create([
            'expense_date' => $date,
            'category' => $category,
            'amount' => $amount,
            'source' => 'manual',
            'created_by' => $userId,
        ]);
    }

    public function test_rekap_pendapatan_pengeluaran_per_bulan_dan_kategori(): void
    {
        $user = $this->makeUser('pemilik');
        $pkg = $this->makeItem(['code' => 'P', 'category' => 'PKG', 'unit' => 'pcs']);
        $lbl = $this->makeItem(['code' => 'L', 'category' => 'LBL', 'unit' => 'pcs']);
        $pid = DB::table('products')->insertGetId([
            'name' => 'K',
            'variant' => 'V',
            'size_ml' => 250,
            'package_item_id' => $pkg->id,
            'label_item_id' => $lbl->id,
            'selling_price' => 1000,
            'is_active' => 1,
        ]);

        $this->sale($pid, $user->id, '2026-11-05', 100000);
        $this->sale($pid, $user->id, '2026-12-02', 250000);
        $this->expense($user->id, '2026-11-10', 'Transportasi', 20000);
        $this->expense($user->id, '2026-12-03', 'Transportasi', 30000);
        $this->expense($user->id, '2026-12-04', 'Marketing', 50000);
        $this->expense($user->id, '2026-10-01', 'Marketing', 999999); // di luar periode

        $svc = app(CashReportService::class);
        $p = $svc->period('2026-11-01', '2026-12-31');
        $d = $svc->build($p['from'], $p['to']);

        $this->assertEquals(350000, $d['income']);
        $this->assertEquals(100000, $d['expense']);
        $this->assertEquals(250000, $d['net']);
        $this->assertCount(2, $d['months']);
        $this->assertEquals(250000, $d['months'][1]['income']);
        $this->assertEquals(80000, $d['months'][1]['expense']);
        $this->assertSame('Transportasi', $d['categories'][0]['category']);
        $this->assertEquals(50.0, $d['categories'][0]['share']);
    }

    public function test_hanya_pemilik_dapat_membuka_dan_mengekspor(): void
    {
        foreach (['persediaan', 'produksi'] as $role) {
            $u = $this->makeUser($role);
            $this->actingAs($u)->get(route('reports.cash.index'))->assertForbidden();
            $this->actingAs($u)->get(route('reports.cash.export', 'pdf'))->assertForbidden();
        }

        $owner = $this->makeUser('pemilik');
        $this->actingAs($owner)->get(route('reports.cash.index'))->assertOk()->assertSee('Rekap Kas');
        $this->actingAs($owner)->get(route('reports.cash.export', 'pdf'))->assertOk();
        $this->actingAs($owner)->get(route('reports.cash.export', 'xlsx'))->assertOk();
    }

    public function test_periode_terbalik_ditukar_otomatis(): void
    {
        $p = app(CashReportService::class)->period('2026-12-31', '2026-12-01');

        $this->assertSame('2026-12-01', $p['from']->toDateString());
        $this->assertSame('2026-12-31', $p['to']->toDateString());
    }
}
