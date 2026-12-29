<?php

namespace Tests\Feature\Inventori;

use App\Models\Item;
use App\Models\PurchaseLot;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Inventori\Concerns\InventoriFixtures;
use Tests\TestCase;

class ImportSheetsTest extends TestCase
{
    use InventoriFixtures;
    use RefreshDatabase;

    private function csv(string $content): string
    {
        $path = tempnam(sys_get_temp_dir(), 'imp') . '.csv';
        file_put_contents($path, $content);

        return $path;
    }

    public function test_impor_item_berhasil(): void
    {
        $path = $this->csv("kode,nama,kategori,satuan,batas_minimum\nsug,Gula,RM,kg,2\nPET250,Botol,PKG,pcs,\n");

        $this->artisan('inventori:import-sheets', ['type' => 'items', 'file' => $path])->assertExitCode(0);

        $this->assertDatabaseHas('items', ['code' => 'SUG', 'category' => 'RM', 'min_stock' => 2]);
        $this->assertDatabaseHas('items', ['code' => 'PET250', 'min_stock' => 0]);
    }

    public function test_satu_baris_salah_membatalkan_seluruh_impor(): void
    {
        $path = $this->csv("kode,nama,kategori,satuan,batas_minimum\nSUG,Gula,RM,kg,2\nTEH,Teh,XX,kg,1\n");

        $this->artisan('inventori:import-sheets', ['type' => 'items', 'file' => $path])->assertExitCode(1);

        $this->assertSame(0, Item::count());
    }

    public function test_dry_run_tidak_menyimpan(): void
    {
        $path = $this->csv("kode,nama,kategori,satuan,batas_minimum\nSUG,Gula,RM,kg,2\n");

        $this->artisan('inventori:import-sheets', ['type' => 'items', 'file' => $path, '--dry-run' => true])->assertExitCode(0);

        $this->assertSame(0, Item::count());
    }

    public function test_impor_penerimaan_membuat_kode_dan_pengeluaran(): void
    {
        $this->makeUser('persediaan');
        $this->makeItem();
        $path = $this->csv("item_kode,tanggal,jumlah,harga_total,pemasok\nSUG,02/12/2026,\"0,5\",\"8.750\",Toko A\n");

        $this->artisan('inventori:import-sheets', ['type' => 'lots', 'file' => $path])->assertExitCode(0);

        $lot = PurchaseLot::first();
        $this->assertSame('RM-SUG-001', $lot->purchase_code);
        $this->assertEquals(0.5, $lot->qty_received);
        $this->assertEquals(17500, $lot->unit_price);
        $this->assertDatabaseHas('expenses', ['purchase_lot_id' => $lot->id, 'category' => 'Persediaan', 'amount' => 8750]);
    }

    public function test_impor_produk_memvalidasi_kemasan_dan_label(): void
    {
        $this->makeItem(['code' => 'PET250', 'category' => 'PKG', 'unit' => 'pcs']);
        $this->makeItem(['code' => 'LBL1', 'category' => 'LBL', 'unit' => 'pcs']);

        $ok = $this->csv("nama,varian,ukuran_ml,kemasan_kode,label_kode,harga_jual\nKombucha,Lemon,250,PET250,LBL1,\"15.000\"\n");
        $this->artisan('inventori:import-sheets', ['type' => 'products', 'file' => $ok])->assertExitCode(0);
        $this->assertDatabaseHas('products', ['variant' => 'Lemon', 'selling_price' => 15000]);

        $bad = $this->csv("nama,varian,ukuran_ml,kemasan_kode,label_kode,harga_jual\nKombucha,Jahe,250,LBL1,PET250,15000\n");
        $this->artisan('inventori:import-sheets', ['type' => 'products', 'file' => $bad])->assertExitCode(1);
        $this->assertDatabaseMissing('products', ['variant' => 'Jahe']);
    }

    public function test_berkas_tidak_ada_atau_jenis_salah(): void
    {
        $this->artisan('inventori:import-sheets', ['type' => 'items', 'file' => '/tidak/ada.csv'])->assertExitCode(1);
        $this->artisan('inventori:import-sheets', ['type' => 'foo', 'file' => '/tidak/ada.csv'])->assertExitCode(2);
    }
}
