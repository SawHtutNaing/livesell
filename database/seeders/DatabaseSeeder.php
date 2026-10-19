<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
   public function run(): void
{

        DB::statement('SET FOREIGN_KEY_CHECKS=0');

    $this->call([
        RoleSeeder::class,
        UserSeeder::class,
        // UnitSeeder::class,
        // SettingSeeder::class,
    ]);
        $now = Carbon::now();
  DB::table('owners')->insert([
            ['name' => 'U Kyaw Thu', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Daw Su Su',  'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Ko Myo Win', 'created_at' => $now, 'updated_at' => $now],
        ]);

                DB::table('shops')->insert([
            [
                'name'         => 'Shwe Mandalar Trading',
                'phone'        => '09-4500-11111',
                'address'      => 'No.45, Merchant Street, Botahtaung, Yangon',
                'thankyou_text'=> 'ဝယ်ယူအားပေးမှုအတွက် ကျေးဇူးတင်ပါသည်။',
                'description'  => 'Wholesale grocery and consumer goods',
                'created_at'   => $now,
                'updated_at'   => $now,
            ],
            [
                'name'         => 'Mya Nandar Store',
                'phone'        => '09-7800-22222',
                'address'      => 'No.12, Market Road, Insein, Yangon',
                'thankyou_text'=> 'ကျေးဇူးတင်ပါသည်၊ နောက်တစ်ကြိမ်လည်း ဆက်လက်ဝယ်ယူပေးပါ။',
                'description'  => 'Retail and wholesale daily necessities',
                'created_at'   => $now,
                'updated_at'   => $now,
            ],
        ]);
        // shop IDs: 1,2

        // -------------------------------------------------------
        // SETTINGS
        // -------------------------------------------------------
        DB::table('settings')->insert([
            [
                'shop_name_title_one'  => 'Shwe Mandalar',
                'shop_name_title_two'  => 'Trading Co., Ltd.',
                'currency'             => 'MMK',
                'logo'                 => null,
                'phone_number'         => '09-4500-11111',
                'thank_you_text'       => 'ဝယ်ယူအားပေးမှုအတွက် ကျေးဇူးတင်ပါသည်။',
                'this_month_target'    => 50000000,
                'created_at'           => $now,
                'updated_at'           => $now,
            ],
        ]);

        // -------------------------------------------------------
        // TOWNSHIPS (Yangon)
        // -------------------------------------------------------
        $townships = [
            'Botahtaung', 'Pabedan', 'Kyauktada', 'Lanmadaw', 'Latha',
            'Pazundaung', 'Insein', 'Hlaing', 'Kamayut', 'Mayangone',
            'Bahan', 'Tamwe', 'Thingangyun', 'Dawbon', 'Sanchaung',
        ];
        foreach ($townships as $township) {
            DB::table('townships')->insert([
                'name'       => $township,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
        // township IDs: 1–15

        // -------------------------------------------------------
        // DELIVERIES
        // -------------------------------------------------------
        DB::table('deliveries')->insert([
            ['name' => 'Flash Express',   'created_at' => $now, 'updated_at' => $now],
            ['name' => 'J&T Express',     'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Own Delivery Van', 'created_at' => $now, 'updated_at' => $now],
        ]);
        // delivery IDs: 1,2,3

        // -------------------------------------------------------
        // UNITS
        // -------------------------------------------------------
        DB::table('units')->insert([
            ['name' => 'Box (ဘောက်စ်)',     'count' => 12,  'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Carton (ကတုန်း)',   'count' => 24,  'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Dozen (တစ်ဒါဇင်)',  'count' => 12,  'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Piece (ခု)',         'count' => 1,   'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Bag (အိတ်)',         'count' => 1,   'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Tin (တောင်း)',       'count' => 1,   'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Bundle (တွဲ)',       'count' => 10,  'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Pack (ထုပ်)',        'count' => 6,   'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Sack (အိတ်ကြီး)',   'count' => 1,   'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Bottle (ပုလင်း)',    'count' => 1,   'created_at' => $now, 'updated_at' => $now],
        ]);
        // unit IDs: 1–10

        // -------------------------------------------------------
        // ITEMS  (Myanmar consumer goods / grocery wholesale)
        // each_price = cost price per unit, sell_price = selling price
        // -------------------------------------------------------
        $items = [
            // [name, code, input_date, qty, unit_id, each_price, sell_price, owner_id]
            // Rice & Staples
            ['Jasmine Rice 50kg (ဆန်ဖြူ)', 'ITM-001', '2026-06-01', 200, 9, 85000.00,  90000.00,  1],
            ['Broken Rice 50kg (ကြမ်းဆန်)', 'ITM-002', '2026-06-01', 150, 9, 65000.00,  70000.00,  1],
            ['Glutinous Rice 25kg (ကောက်ညှင်းဆန်)', 'ITM-003', '2026-06-02', 80, 9, 55000.00, 60000.00, 1],

            // Cooking Oil
            ['Sunflower Oil 1L (နေကြာဆီ)', 'ITM-004', '2026-06-01', 500, 10, 3200.00,  3800.00,  2],
            ['Groundnut Oil 1L (မြေပဲဆီ)', 'ITM-005', '2026-06-01', 300, 10, 4000.00,  4700.00,  2],
            ['Palm Oil 5L (ဆီကုလားပဲ)', 'ITM-006', '2026-06-02', 200, 10, 14000.00, 16500.00, 2],

            // Condiments & Sauces
            ['Ngapi Fish Paste 500g (ငါးပိ)', 'ITM-007', '2026-06-02', 240, 1, 2800.00,  3500.00,  1],
            ['Fish Sauce 700ml (ငါးငံပြာရည်)', 'ITM-008', '2026-06-02', 300, 10, 1800.00, 2200.00, 1],
            ['Soy Sauce 700ml (ပဲငံပြာရည်)', 'ITM-009', '2026-06-03', 300, 10, 1500.00, 1900.00, 2],
            ['Oyster Sauce 300ml (ကမာငံပြာရည်)', 'ITM-010', '2026-06-03', 200, 10, 2500.00, 3000.00, 2],
            ['Shrimp Paste 250g (ပုဇွန်ငပိ)', 'ITM-011', '2026-06-03', 180, 4, 1200.00, 1600.00, 1],

            // Noodles & Pasta
            ['Shan Noodles Dry 400g (ရှမ်းခေါက်ဆွဲ)', 'ITM-012', '2026-06-03', 360, 1, 1800.00, 2300.00, 3],
            ['Instant Noodles (မြန်မာမုန့်ဆိုင်)', 'ITM-013', '2026-06-04', 720, 1, 600.00,  800.00,  3],
            ['Glass Noodles 200g (ကြာဆံ)', 'ITM-014', '2026-06-04', 480, 8, 900.00,  1200.00, 3],

            // Canned & Packaged Food
            ['Canned Fish (ငါးဘူး)', 'ITM-015', '2026-06-04', 480, 2, 1500.00, 1900.00, 2],
            ['Condensed Milk 397g (နွားနို့ဘူး)', 'ITM-016', '2026-06-05', 288, 2, 2200.00, 2700.00, 2],
            ['Evaporated Milk 380g (နွားနို့ဘူးပြာ)', 'ITM-017', '2026-06-05', 240, 2, 2000.00, 2500.00, 2],

            // Sugar & Salt
            ['White Sugar 50kg (သကြားဖြူ)', 'ITM-018', '2026-06-05', 100, 9, 95000.00, 102000.00, 1],
            ['Salt 1kg (ဆား)', 'ITM-019', '2026-06-05', 600, 5, 450.00,   600.00,   1],

            // Spices
            ['Turmeric Powder 200g (နဂါးရွှေဖြူ)', 'ITM-020', '2026-06-06', 360, 8, 900.00,  1200.00, 3],
            ['Chilli Powder 200g (င်ရုပ်ဆီ)', 'ITM-021', '2026-06-06', 300, 8, 1200.00, 1600.00, 3],
            ['Coriander Powder 100g (နံနံပင်မှုန့်)', 'ITM-022', '2026-06-06', 240, 8, 800.00,  1100.00, 3],

            // Beverages
            ['Green Tea 100 bags (လက်ဖက်ရည်အိတ်)', 'ITM-023', '2026-06-07', 240, 1, 2500.00, 3200.00, 2],
            ['Coffee Mix 30 sachets (ကော်ဖီ)', 'ITM-024', '2026-06-07', 360, 1, 2800.00, 3500.00, 2],
            ['Energy Drink 250ml (ဆာကာဘူး)', 'ITM-025', '2026-06-07', 600, 2, 700.00,  900.00,  2],

            // Soap & Household
            ['Bathing Soap bar (ရေချိုးဆပ်ပြာ)', 'ITM-026', '2026-06-08', 720, 3, 400.00,  550.00,  3],
            ['Laundry Detergent 1kg (အဝတ်လျှော်ဆပ်ပြာ)', 'ITM-027', '2026-06-08', 300, 5, 2200.00, 2800.00, 3],
            ['Dish Wash Liquid 500ml (ဖန်ခွက်သန့်ဆပ်ပြာ)', 'ITM-028', '2026-06-08', 360, 10, 1500.00, 1900.00, 3],
            ['Shampoo 200ml (ဆံပင်ရှမ်ပူး)', 'ITM-029', '2026-06-09', 300, 10, 2800.00, 3500.00, 2],
            ['Toothpaste 150g (သွားတိုက်ဆေး)', 'ITM-030', '2026-06-09', 360, 4, 1800.00, 2300.00, 2],
        ];

        foreach ($items as $item) {
            $totalCost = $item[3] * $item[5]; // qty * each_price
            DB::table('items')->insert([
                'name'             => $item[0],
                'code'             => $item[1],
                'input_date'       => $item[2],
                'quantity'         => $item[3],
                'unit_id'          => $item[4],
                'each_price'       => $item[5],
                'total_cost_price' => $totalCost,
                'sell_price'       => $item[6],
                'left_stock'       => $item[3], // starts full
                'owner_id'         => $item[7],
                'created_at'       => $now,
                'updated_at'       => $now,
            ]);
        }
        // item IDs: 1–30

        // -------------------------------------------------------
        // BUYERS
        // -------------------------------------------------------
        $buyers = [
            ['Aung Family Store',      'No.5, Bogyoke Rd, Botahtaung',  '09-4500-33111'],
            ['Win Theingi Trading',    'No.22, Merchant St, Pabedan',   '09-7800-44222'],
            ['Ko Zin Mini Mart',       'No.11, University Ave, Bahan',  '09-9600-55333'],
            ['Ma Mya General Shop',    'No.8, Pyay Rd, Kamayut',        '09-2500-66444'],
            ['Lucky Star Wholesale',   'No.55, Insein Rd, Insein',      '09-7100-77555'],
            ['Daw Khin Store',         'No.3, Tarmwe Bazaar, Tamwe',    '09-4300-88666'],
            ['Shwe Pyi Grocery',       'No.18, Hlaing St, Hlaing',      '09-9500-99777'],
            ['Yadanar Trading',        'No.7, Sanchaung Rd, Sanchaung', '09-7700-10888'],
            ['Min Zaw Wholesale',      'No.44, Mayangone Rd, Mayangone','09-6600-21999'],
            ['Kyaw Family Store',      'No.9, Lanmadaw Rd, Lanmadaw',   '09-4400-32100'],
            ['Htet Wai General Goods', 'No.30, Pazundaung Rd',          '09-9900-43211'],
            ['Thu Zar Mini Mart',      'No.6, Kyauktada Main Rd',       '09-5500-54322'],
            ['Phyo Trading Co.',       'No.14, Latha St',               '09-8800-65433'],
            ['Nway Oo Wholesale',      'No.21, Dawbon Rd',              '09-3300-76544'],
            ['Mg Mg Store',            'No.2, Thingangyun Market',      '09-6100-87655'],
        ];

        foreach ($buyers as $b) {
            DB::table('buyers')->insert([
                'name'       => $b[0],
                'address'    => $b[1],
                'phone'      => $b[2],
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
        // buyer IDs: 1–15

        // -------------------------------------------------------
        // EXPENSE GROUPS
        // -------------------------------------------------------
        DB::table('expense_groups')->insert([
            ['name' => 'Procurement',       'description' => 'Goods purchasing and restocking costs',       'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Transport',         'description' => 'Delivery and vehicle fuel costs',             'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Utility Bills',     'description' => 'Electricity, water and internet bills',       'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Staff Salaries',    'description' => 'Monthly salaries for all staff',             'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Warehouse Rent',    'description' => 'Monthly warehouse and shop rental',          'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Marketing',         'description' => 'Advertising and promotional expenses',        'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Maintenance',       'description' => 'Equipment and facility maintenance',          'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Packaging',         'description' => 'Boxes, bags and packaging materials',         'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Miscellaneous',     'description' => 'Other general operating expenses',            'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Tax & Licence',     'description' => 'Government tax and business licence fees',    'created_at' => $now, 'updated_at' => $now],
        ]);
        // group IDs: 1–10

        // -------------------------------------------------------
        // EXPENSE DETAILS
        // -------------------------------------------------------
        DB::table('expense_details')->insert([
            ['expense_group_id' => 1, 'name' => 'Rice bulk purchase – June batch',        'amount' => 25500000.00, 'date' => '2026-06-01', 'description' => '300 sacks jasmine rice from supplier', 'created_at' => $now, 'updated_at' => $now],
            ['expense_group_id' => 1, 'name' => 'Cooking oil restock',                   'amount' => 5200000.00,  'date' => '2026-06-02', 'description' => '500 x 5L palm oil and sunflower oil',   'created_at' => $now, 'updated_at' => $now],
            ['expense_group_id' => 1, 'name' => 'Condiments & sauces restock',           'amount' => 2800000.00,  'date' => '2026-06-03', 'description' => 'Ngapi, fish sauce, soy sauce order',      'created_at' => $now, 'updated_at' => $now],
            ['expense_group_id' => 2, 'name' => 'Delivery truck fuel – June week 1',     'amount' => 380000.00,   'date' => '2026-06-07', 'description' => null,                                        'created_at' => $now, 'updated_at' => $now],
            ['expense_group_id' => 2, 'name' => 'Flash Express delivery fees',           'amount' => 210000.00,   'date' => '2026-06-09', 'description' => '42 parcels @ 5,000 MMK each',              'created_at' => $now, 'updated_at' => $now],
            ['expense_group_id' => 3, 'name' => 'Electricity bill – May 2026',           'amount' => 750000.00,   'date' => '2026-06-01', 'description' => 'Warehouse + shop electricity',             'created_at' => $now, 'updated_at' => $now],
            ['expense_group_id' => 3, 'name' => 'Internet & phone bill – May 2026',      'amount' => 120000.00,   'date' => '2026-06-02', 'description' => null,                                        'created_at' => $now, 'updated_at' => $now],
            ['expense_group_id' => 4, 'name' => 'Staff salaries – June 2026',            'amount' => 3200000.00,  'date' => '2026-06-01', 'description' => '5 staff × avg 640,000 MMK',               'created_at' => $now, 'updated_at' => $now],
            ['expense_group_id' => 5, 'name' => 'Warehouse rent – June 2026',            'amount' => 1500000.00,  'date' => '2026-06-01', 'description' => 'Merchant St warehouse monthly rent',       'created_at' => $now, 'updated_at' => $now],
            ['expense_group_id' => 5, 'name' => 'Shop rent – June 2026',                 'amount' => 800000.00,   'date' => '2026-06-01', 'description' => 'Mya Nandar Store monthly rent',            'created_at' => $now, 'updated_at' => $now],
            ['expense_group_id' => 6, 'name' => 'Facebook page promotion',               'amount' => 150000.00,   'date' => '2026-06-05', 'description' => 'Boosted ads for June',                     'created_at' => $now, 'updated_at' => $now],
            ['expense_group_id' => 7, 'name' => 'Forklift servicing',                    'amount' => 280000.00,   'date' => '2026-06-06', 'description' => null,                                        'created_at' => $now, 'updated_at' => $now],
            ['expense_group_id' => 8, 'name' => 'Cardboard boxes & packing tape',        'amount' => 220000.00,   'date' => '2026-06-04', 'description' => '500 boxes + 20 rolls tape',                'created_at' => $now, 'updated_at' => $now],
            ['expense_group_id' => 9, 'name' => 'Stationery & office supplies',          'amount' => 85000.00,    'date' => '2026-06-03', 'description' => null,                                        'created_at' => $now, 'updated_at' => $now],
            ['expense_group_id' => 10,'name' => 'Annual trade licence renewal',          'amount' => 500000.00,   'date' => '2026-06-01', 'description' => 'YCDC business licence',                    'created_at' => $now, 'updated_at' => $now],
        ]);

        // -------------------------------------------------------
        // INVOICES & INVOICE ITEMS (sample sell + 1 return)
        // -------------------------------------------------------

        // Helper: [item_id, unit_id, qty, each_price]
        $invoiceScenarios = [
            [
                'invoice_number' => 'INV-2026-0001',
                'type'           => 'sell',
                'buyer_name'     => 'Win Theingi Trading',
                'buyer_phone'    => '09-7800-44222',
                'buyer_address'  => 'No.22, Merchant St, Pabedan',
                'seller_id'      => 2,
                'receiver_id'    => 4,
                'received_date'  => '2026-06-10',
                'delivery_id'    => 3,
                'delivery_cost'  => 10000.00,
                'shop_id'        => 1,
                'township_id'    => 1,
                'order_status'   => 'completed',
                'discount'       => 50000.00,
                'remark'         => 'Regular monthly order',
                'date'           => '2026-06-10 09:30:00',
                'items'          => [
                    [1,  9, 5,  90000.00],
                    [4,  10, 20, 3800.00],
                    [7,  1,  10, 3500.00],
                    [23, 1,  10, 3200.00],
                ],
            ],
            [
                'invoice_number' => 'INV-2026-0002',
                'type'           => 'sell',
                'buyer_name'     => 'Lucky Star Wholesale',
                'buyer_phone'    => '09-7100-77555',
                'buyer_address'  => 'No.55, Insein Rd, Insein',
                'seller_id'      => 2,
                'receiver_id'    => 4,
                'received_date'  => '2026-06-11',
                'delivery_id'    => 1,
                'delivery_cost'  => 8000.00,
                'shop_id'        => 1,
                'township_id'    => 7,
                'order_status'   => 'completed',
                'discount'       => 30000.00,
                'remark'         => null,
                'date'           => '2026-06-11 10:15:00',
                'items'          => [
                    [2,  9,  3,  70000.00],
                    [6,  10, 10, 16500.00],
                    [8,  10, 15, 2200.00],
                    [15, 2,  10, 1900.00],
                    [18, 9,  2,  102000.00],
                ],
            ],
            [
                'invoice_number' => 'INV-2026-0003',
                'type'           => 'sell',
                'buyer_name'     => 'Ko Zin Mini Mart',
                'buyer_phone'    => '09-9600-55333',
                'buyer_address'  => 'No.11, University Ave, Bahan',
                'seller_id'      => 3,
                'receiver_id'    => 5,
                'received_date'  => '2026-06-12',
                'delivery_id'    => 2,
                'delivery_cost'  => 5000.00,
                'shop_id'        => 2,
                'township_id'    => 11,
                'order_status'   => 'completed',
                'discount'       => 0.00,
                'remark'         => 'First order from new buyer',
                'date'           => '2026-06-12 11:00:00',
                'items'          => [
                    [12, 1, 20, 2300.00],
                    [13, 1, 30, 800.00],
                    [24, 1, 15, 3500.00],
                    [26, 3, 10, 550.00],
                    [29, 10, 10, 3500.00],
                ],
            ],
            [
                'invoice_number' => 'INV-2026-0004',
                'type'           => 'sell',
                'buyer_name'     => 'Daw Khin Store',
                'buyer_phone'    => '09-4300-88666',
                'buyer_address'  => 'No.3, Tarmwe Bazaar, Tamwe',
                'seller_id'      => 3,
                'receiver_id'    => 4,
                'received_date'  => '2026-06-13',
                'delivery_id'    => 3,
                'delivery_cost'  => 10000.00,
                'shop_id'        => 1,
                'township_id'    => 12,
                'order_status'   => 'completed',
                'discount'       => 20000.00,
                'remark'         => null,
                'date'           => '2026-06-13 09:00:00',
                'items'          => [
                    [5,  10, 10, 4700.00],
                    [9,  10, 20, 1900.00],
                    [10, 10, 15, 3000.00],
                    [16, 2,  10, 2700.00],
                    [20, 8,  20, 1200.00],
                    [21, 8,  20, 1600.00],
                ],
            ],
            [
                'invoice_number' => 'INV-2026-0005',
                'type'           => 'sell',
                'buyer_name'     => 'Yadanar Trading',
                'buyer_phone'    => '09-7700-10888',
                'buyer_address'  => 'No.7, Sanchaung Rd, Sanchaung',
                'seller_id'      => 2,
                'receiver_id'    => 5,
                'received_date'  => '2026-06-14',
                'delivery_id'    => 1,
                'delivery_cost'  => 8000.00,
                'shop_id'        => 2,
                'township_id'    => 15,
                'order_status'   => 'completed',
                'discount'       => 15000.00,
                'remark'         => 'Repeat customer discount applied',
                'date'           => '2026-06-14 14:00:00',
                'items'          => [
                    [3,  9,  2,  60000.00],
                    [11, 4,  30, 1600.00],
                    [14, 8,  25, 1200.00],
                    [19, 5,  50, 600.00],
                    [22, 8,  20, 1100.00],
                    [25, 2,  30, 900.00],
                ],
            ],
            [
                'invoice_number' => 'INV-2026-0006',
                'type'           => 'sell',
                'buyer_name'     => 'Shwe Pyi Grocery',
                'buyer_phone'    => '09-9500-99777',
                'buyer_address'  => 'No.18, Hlaing St, Hlaing',
                'seller_id'      => 3,
                'receiver_id'    => 4,
                'received_date'  => '2026-06-15',
                'delivery_id'    => 2,
                'delivery_cost'  => 6000.00,
                'shop_id'        => 1,
                'township_id'    => 8,
                'order_status'   => 'pending',
                'discount'       => 0.00,
                'remark'         => 'Awaiting pickup',
                'date'           => '2026-06-15 10:30:00',
                'items'          => [
                    [27, 5,  20, 2800.00],
                    [28, 10, 20, 1900.00],
                    [30, 4,  30, 2300.00],
                ],
            ],
            // Return invoice (references INV-2026-0001 as id=1)
            [
                'invoice_number'      => 'RTN-2026-0001',
                'type'                => 'return',
                'buyer_name'          => 'Win Theingi Trading',
                'buyer_phone'         => '09-7800-44222',
                'buyer_address'       => 'No.22, Merchant St, Pabedan',
                'seller_id'           => 2,
                'receiver_id'         => 4,
                'received_date'       => '2026-06-12',
                'delivery_id'         => null,
                'delivery_cost'       => null,
                'shop_id'             => 1,
                'township_id'         => 1,
                'order_status'        => 'completed',
                'discount'            => 0.00,
                'original_invoice_id' => 1,
                'lost_amount'         => 3800.00,
                'remark'              => '1 bottle sunflower oil received damaged',
                'date'                => '2026-06-12 14:00:00',
                'items'               => [
                    [4, 10, 1, 3800.00],
                ],
            ],
        ];

        foreach ($invoiceScenarios as $idx => $scenario) {
            // Calculate total from items
            $total = collect($scenario['items'])->sum(fn($i) => $i[2] * $i[3]);
            $netTotal = $total - $scenario['discount'] + ($scenario['delivery_cost'] ?? 0);

            $invoiceData = [
                'invoice_number'      => $scenario['invoice_number'],
                'invoice_type'        => $scenario['type'],
                'buyer_name'          => $scenario['buyer_name'],
                'buyer_phone'         => $scenario['buyer_phone'],
                'buyer_address'       => $scenario['buyer_address'],
                'seller_id'           => $scenario['seller_id'],
                'receiver_id'         => $scenario['receiver_id'],
                'received_date'       => $scenario['received_date'],
                'delivery_id'         => $scenario['delivery_id'],
                'delivery_cost'       => $scenario['delivery_cost'],
                'shop_id'             => $scenario['shop_id'],
                'township_id'         => $scenario['township_id'],
                'order_status'        => $scenario['order_status'],
                'discount'            => $scenario['discount'],
                'total_price'         => $total,
                'net_total'           => $netTotal,
                'remark'              => $scenario['remark'] ?? null,
                'original_invoice_id' => $scenario['original_invoice_id'] ?? null,
                'lost_amount'         => $scenario['lost_amount'] ?? null,
                'transition_id'       => null,
                'created_at'          => $scenario['date'],
                'updated_at'          => $scenario['date'],
            ];

            $invoiceId = DB::table('invoices')->insertGetId($invoiceData);

            foreach ($scenario['items'] as $item) {
                DB::table('invoice_items')->insert([
                    'invoice_id' => $invoiceId,
                    'item_id'    => $item[0],
                    'unit_id'    => $item[1],
                    'quantity'   => $item[2],
                    'each_price' => $item[3],
                    'created_at' => $scenario['date'],
                    'updated_at' => $scenario['date'],
                ]);
            }
        }

        // The demo data above is inserted without a tenant; give it to the demo shop.
        $tenantId = DB::table('tenants')->where('name', 'Demo Shop')->value('id');
        foreach ([
            'units', 'categories', 'owners', 'shops', 'townships', 'deliveries', 'buyers', 'settings',
            'items', 'item_unit', 'item_logs', 'invoices', 'invoice_items', 'expense_groups', 'expense_details', 'logs',
        ] as $table) {
            DB::table($table)->whereNull('tenant_id')->update(['tenant_id' => $tenantId]);
        }
    }
}


