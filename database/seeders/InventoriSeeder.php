<?php

namespace Database\Seeders;

use App\Models\Item;
use App\Models\Product;
use App\Models\PurchaseLot;
use App\Models\User;
use App\Services\ReceiptService;
use App\Support\Roles;
use Illuminate\Database\Seeder;

class InventoriSeeder extends Seeder
{
    public function run(ReceiptService $receipts): void
    {
        $items = [
            ['SUG', 'Gula Pasir', 'RM', 'kg', 2],
            ['TEH', 'Teh Hitam', 'RM', 'kg', 1],
            ['SCB', 'Starter SCOBY', 'RM', 'pcs', 2],
            ['LMN', 'Lemon', 'RM', 'kg', 2],
            ['JHE', 'Jahe Merah', 'RM', 'kg', 2],
            ['PET250', 'Botol PET 250 mL', 'PKG', 'pcs', 50],
            ['TTP250', 'Tutup Botol 250 mL', 'PKG', 'pcs', 50],
            ['LBLLMN', 'Label Kombucha Lemon', 'LBL', 'pcs', 50],
            ['LBLJHE', 'Label Kombucha Jahe', 'LBL', 'pcs', 50],
        ];

        foreach ($items as [$code, $name, $cat, $unit, $min]) {
            Item::firstOrCreate(['code' => $code], [
                'name' => $name,
                'category' => $cat,
                'unit' => $unit,
                'min_stock' => $min,
                'is_active' => true,
            ]);
        }

        $id = fn(string $code) => Item::where('code', $code)->value('id');

        foreach ([['Lemon', 'LBLLMN', 15000], ['Jahe', 'LBLJHE', 15000]] as [$variant, $label, $price]) {
            Product::firstOrCreate(['variant' => $variant, 'size_ml' => 250], [
                'name' => 'Kombucha',
                'package_item_id' => $id('PET250'),
                'label_item_id' => $id($label),
                'selling_price' => $price,
                'is_active' => true,
            ]);
        }

        if (PurchaseLot::exists()) {
            $this->command?->info('Penerimaan sudah ada, penerimaan contoh dilewati.');

            return;
        }

        $user = User::all()->first(fn(User $u) => Roles::of($u) === Roles::PERSEDIAAN) ?? User::first();

        if (!$user) {
            $this->command?->warn('Belum ada user. Seeder user (Anggota 2) harus dijalankan lebih dulu; penerimaan contoh dilewati.');

            return;
        }

        $lots = [
            ['SUG', 5, 87500, 'Toko Sumber Rejeki'],
            ['TEH', 2, 90000, 'Toko Sumber Rejeki'],
            ['SCB', 4, 120000, 'Komunitas Kombucha'],
            ['LMN', 3, 54000, 'Pasar Induk'],
            ['JHE', 3, 60000, 'Pasar Induk'],
            ['PET250', 200, 300000, 'Toko Kemasan Jaya'],
            ['TTP250', 200, 100000, 'Toko Kemasan Jaya'],
            ['LBLLMN', 100, 80000, 'Percetakan Mandiri'],
            ['LBLJHE', 100, 80000, 'Percetakan Mandiri'],
        ];

        foreach ($lots as [$code, $qty, $total, $supplier]) {
            $receipts->receive([
                'item_id' => $id($code),
                'received_date' => now()->subDays(7)->toDateString(),
                'qty_received' => $qty,
                'total_price' => $total,
                'supplier' => $supplier,
            ], $user);
        }
    }
}
