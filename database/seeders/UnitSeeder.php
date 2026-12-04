<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Unit;

class UnitSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['Pcs', 'Dz'] as $name) {
            Unit::firstOrCreate(['name' => $name]);
        }
    }
}
