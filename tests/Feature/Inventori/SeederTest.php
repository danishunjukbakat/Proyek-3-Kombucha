<?php

namespace Tests\Feature\Inventori;

use App\Models\Item;
use App\Models\Product;
use App\Models\PurchaseLot;
use Database\Seeders\InventoriSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Inventori\Concerns\InventoriFixtures;
use Tests\TestCase;

class SeederTest extends TestCase
{
    use InventoriFixtures;
    use RefreshDatabase;

    public function test_seeder_membuat_data_contoh_dan_aman_dijalankan_ulang(): void
    {
        $this->makeUser('persediaan');

        $this->seed(InventoriSeeder::class);
        $this->seed(InventoriSeeder::class);

        $this->assertSame(9, Item::count());
        $this->assertSame(2, Product::count());
        $this->assertSame(9, PurchaseLot::count());
        $this->assertDatabaseHas('purchase_lots', ['purchase_code' => 'RM-SUG-001']);
        $this->assertSame(9, \DB::table('expenses')->where('category', 'Persediaan')->count());
    }
}
