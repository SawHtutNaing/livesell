<?php

namespace App\Support;

use App\Models\Category;
use App\Models\Item;
use App\Models\ItemAlias;
use App\Models\ItemLog;
use App\Models\ItemPhoto;
use App\Models\ItemUnit;
use App\Models\PaymentType;
use App\Models\Setting;
use App\Models\Shop;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class HouseholdDemoData
{
    public static function catalog(): array
    {
        return json_decode(file_get_contents(resource_path('demo/household.json')), true, 512, JSON_THROW_ON_ERROR);
    }

    public static function seed(Tenant $tenant, User $admin): void
    {
        abort_unless((int) $admin->tenant_id === (int) $tenant->id, 403);
        Tenancy::runAs($tenant->id, function () use ($tenant, $admin) {
            DB::transaction(function () use ($tenant, $admin) {
                Tenant::whereKey($tenant->id)->lockForUpdate()->firstOrFail();
                if (Item::exists()) {
                    throw ValidationException::withMessages(['demo' => __('Choose Change demo database to replace an existing catalog.')]);
                }
                $setting = Setting::firstOrCreate([]);
                $setting->update([
                    'shop_name_title_one' => $setting->shop_name_title_one ?: $tenant->name,
                    'shop_name_title_two' => 'Household demo', 'currency' => 'Ks',
                    'variant_size' => false, 'variant_color' => false,
                ]);
                PaymentType::createDefaults();
                Shop::firstOrCreate(['name' => $tenant->name]);
                $units = collect(ItemSizes::LEVELS)->map(fn ($name) => Unit::firstOrCreate(['name' => $name]));
                foreach (static::catalog() as $sample) {
                    $item = Item::create([
                        'name' => $sample['name'], 'code' => $sample['code'], 'input_date' => now()->toDateString(),
                        'category_id' => Category::firstOrCreate(['name' => $sample['category']])->id,
                        'quantity' => $sample['stock'], 'left_stock' => $sample['stock'],
                        'each_price' => $sample['cost'], 'total_cost_price' => $sample['cost'] * $sample['stock'],
                        'has_variants' => false, 'low_stock_alert' => 3,
                    ]);
                    foreach (['retail' => 1, 'medium' => 0.92, 'wholesale' => 0.85] as $level => $factor) {
                        ItemUnit::create(['item_id' => $item->id, 'unit_id' => $units[$level]->id,
                            'price' => round($sample['price'] * $factor, -2)]);
                    }
                    foreach ($sample['aliases'] as $alias) {
                        ItemAlias::create(['item_id' => $item->id, 'alias' => $alias]);
                    }
                    ItemLog::create(['item_id' => $item->id, 'item_variant_id' => $item->defaultVariant()->id,
                        'user_id' => $admin->id, 'type' => 'in', 'quantity' => $sample['stock'],
                        'each_price' => $sample['cost'], 'total_cost_price' => $sample['cost'] * $sample['stock'],
                        'note' => 'အိမ်သုံးပစ္စည်း demo ကနဦးလက်ကျန်']);
                }
                $tenant->forceFill(['demo_profile' => 'household'])->save();
            });
        });
    }

    public static function replace(Tenant $tenant, User $admin): void
    {
        abort_unless((int) $admin->tenant_id === (int) $tenant->id, 403);
        Tenancy::runAs($tenant->id, function () use ($tenant, $admin) {
            DB::transaction(function () use ($tenant, $admin) {
                Tenant::whereKey($tenant->id)->lockForUpdate()->firstOrFail();
                $public = Item::whereNotNull('image')->pluck('image')->all();
                $private = ItemPhoto::pluck('path')->all();
                foreach ([
                    'logs', 'buyer_point_logs', 'invoice_payments', 'invoice_items', 'invoices',
                    'supplier_payments', 'purchase_items', 'purchases', 'suppliers',
                    'item_logs', 'item_variant_prices', 'item_variants', 'item_unit', 'item_aliases',
                    'item_photos', 'items', 'expense_details', 'expense_groups', 'buyers', 'deliveries',
                    'townships', 'shops', 'categories', 'units',
                ] as $table) {
                    DB::table($table)->where('tenant_id', $tenant->id)->delete();
                }
                static::seed($tenant, $admin);
                DB::afterCommit(function () use ($public, $private) {
                    Storage::disk('public')->delete($public);
                    Storage::disk('local')->delete($private);
                });
            });
        });
    }
}
