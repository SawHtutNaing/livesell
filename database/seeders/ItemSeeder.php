<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Item;
use App\Models\Unit;

class ItemSeeder extends Seeder
{
    public function run(): void
    {
        $piece = Unit::where('name', 'Piece')->first();

        Item::create([
            'name' => 'Sample Item A',
            'code' => 'ITEM-001',
            'input_date' => now()->subDays(3),
            'quantity' => 100,
            'unit_id' => $piece->id,
            'each_price' => 5.00,
            'total_cost_price' => 500.00,
            'sell_price' => 7.50,
            'left_stock' => 100,
        ]);

        Item::create([
            'name' => 'Sample Item B',
            'code' => 'ITEM-002',
            'input_date' => now(),
            'quantity' => 50,
            'unit_id' => $piece->id,
            'each_price' => 10.00,
            'total_cost_price' => 500.00,
            'sell_price' => 15.00,
            'left_stock' => 50,
        ]);
    }
}
