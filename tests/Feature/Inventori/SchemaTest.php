<?php

namespace Tests\Feature\Inventori;

use App\Models\Expense;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\Feature\Inventori\Concerns\InventoriFixtures;
use Tests\TestCase;

class SchemaTest extends TestCase
{
    use InventoriFixtures;
    use RefreshDatabase;

    public function test_tabel_dan_kolom_sesuai_kamus_data(): void
    {
        $expected = [
            'items' => ['code', 'name', 'category', 'unit', 'min_stock', 'is_active'],
            'products' => ['name', 'variant', 'size_ml', 'package_item_id', 'label_item_id', 'selling_price', 'is_active'],
            'purchase_lots' => ['purchase_code', 'item_id', 'received_date', 'qty_received', 'qty_reserved', 'qty_used', 'unit_price', 'total_price', 'supplier', 'created_by'],
            'stock_movements' => ['purchase_lot_id', 'batch_id', 'type', 'qty', 'unit_cost', 'moved_at', 'created_by'],
            'expenses' => ['expense_date', 'category', 'description', 'amount', 'source', 'purchase_lot_id', 'created_by'],
            'sales' => ['sale_date', 'product_id', 'qty', 'unit_price', 'total', 'note', 'created_by'],
        ];

        foreach ($expected as $table => $columns) {
            $this->assertTrue(Schema::hasTable($table), "Tabel {$table} tidak ada");
            $this->assertTrue(Schema::hasColumns($table, $columns), "Kolom tabel {$table} tidak lengkap");
        }
    }

    public function test_penerimaan_otomatis_membuat_pengeluaran_persediaan_br07(): void
    {
        $user = $this->makeUser('persediaan');
        $lot = $this->makeLot($this->makeItem(), $user, ['qty_received' => 2, 'unit_price' => 17500]);

        $expense = Expense::where('purchase_lot_id', $lot->id)->first();

        $this->assertNotNull($expense);
        $this->assertSame('Persediaan', $expense->category);
        $this->assertSame('penerimaan', $expense->source->value);
        $this->assertEquals(35000, $expense->amount);
    }
}
