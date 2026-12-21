<?php

namespace Tests\Feature\Inventori\Concerns;

use App\Enums\MovementType;
use App\Models\Item;
use App\Models\PurchaseLot;
use App\Models\StockMovement;
use App\Models\User;

trait InventoriFixtures
{
    protected function makeUser(string $role): User
    {
        return User::forceCreate([
            'name' => ucfirst($role),
            'email' => $role . '-' . uniqid() . '@example.test',
            'password' => bcrypt('password'),
            'role' => $role,
            'is_active' => true,
        ]);
    }

    protected function makeItem(array $overrides = []): Item
    {
        return Item::create(array_merge([
            'code' => 'SUG',
            'name' => 'Gula',
            'category' => 'RM',
            'unit' => 'kg',
            'min_stock' => 0,
            'is_active' => true,
        ], $overrides));
    }

    protected function makeLot(Item $item, User $user, array $overrides = []): PurchaseLot
    {
        $qty = $overrides['qty_received'] ?? 1;
        $unit = $overrides['unit_price'] ?? 1000;

        $lot = PurchaseLot::create(array_merge([
            'purchase_code' => $item->category->value . '-' . $item->code . '-001',
            'item_id' => $item->id,
            'received_date' => now()->toDateString(),
            'qty_received' => $qty,
            'qty_reserved' => 0,
            'qty_used' => 0,
            'unit_price' => $unit,
            'total_price' => $qty * $unit,
            'supplier' => 'Toko Uji',
            'created_by' => $user->id,
        ], $overrides));

        StockMovement::create([
            'purchase_lot_id' => $lot->id,
            'batch_id' => null,
            'type' => MovementType::In,
            'qty' => $lot->qty_received,
            'unit_cost' => $lot->unit_price,
            'moved_at' => $lot->received_date->copy()->setTime(8, 0),
            'created_by' => $user->id,
        ]);

        return $lot;
    }
}
