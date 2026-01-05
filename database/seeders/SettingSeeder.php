<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Setting;

class SettingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Setting::create([
            'shop_name_title_one' => 'LiveSell',
            'shop_name_title_two' => 'Your Description Here',
            'currency' => 'MMK',
            'logo' => null,
            'phone_number' => '123-456-7890',
            'thank_you_text' => 'Thank you for your purchase!',
        ]);
    }
}
