<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Unit;

class UnitSeeder extends Seeder
{
    public function run(): void
    {
        Unit::insert([
            ['name' => 'Piece', 'count' => 1],
            ['name' => 'Box', 'count' => 12],
            ['name' => 'Carton', 'count' => 48],
        ]);
    }
}
