<?php

namespace App\Support;

use App\Models\Buyer;
use App\Models\Category;
use App\Models\Delivery;
use App\Models\ExpenseDetail;
use App\Models\ExpenseGroup;
use App\Models\Invoice;
use App\Models\Item;
use App\Models\ItemLog;
use App\Models\ItemPhoto;
use App\Models\ItemUnit;
use App\Models\ItemVariantPrice;
use App\Models\ItemVariant;
use App\Models\PaymentType;
use App\Models\Setting;
use App\Models\Shop;
use App\Models\Tenant;
use App\Models\Township;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Fills a shop account with items, customers and a year of sales and expenses.
 * Demo profiles override the catalog, suppliers and shop-specific defaults.
 */
class DemoShopData
{
    protected const PROFILE = 'clothing';

    protected const TITLE = 'Fashion & Clothing';

    protected const ALIASES = [];

    protected const REQUIRES_EMPTY_CATALOG = false;

    protected const SUPPLIERS = [
        ['အမရပူရ ယက်ကန်းစက်ရုံ', 'မန္တလေး'],
        ['ရွှေပိုး အထည်ကုန်သည်', 'ရန်ကုန်၊ ဗိုလ်ချုပ်ဈေး'],
        ['မြဝတီ Fashion လက်ကား', 'မြဝတီ'],
    ];

    protected const REFUND_REASONS = ['အရွယ်အစား မတော်ပါ', 'အရောင် မကြိုက်ပါ', 'ချုပ်ရိုး ပြဿနာရှိ', 'ပစ္စည်း မှားပို့မိ', 'ဝယ်သူ စိတ်ပြောင်း'];

    // Covers the dashboard chart, which shows the last 12 months including this one
    private const MONTHS = 11;

    protected const CATEGORIES = ['လုံချည်', 'ထမီ', 'ရှပ်အင်္ကျီ', 'အမျိုးသမီးအင်္ကျီ', 'ဂါဝန်', 'ကလေးဝတ်', 'ဆက်စပ်ပစ္စည်း'];

    // code, name, category, cost per piece, sell price per piece, starting stock
    protected const ITEMS = [
        ['LG-001', 'ပိုးထည် လုံချည် (ရိုးရိုး)', 'လုံချည်', 18000, 28000, 120],
        ['LG-002', 'ယောလုံချည်', 'လုံချည်', 9000, 15000, 160],
        ['LG-003', 'ချိတ်လုံချည်', 'လုံချည်', 32000, 48000, 60],
        ['LG-004', 'ချည်လုံချည် (နေ့စဉ်ဝတ်)', 'လုံချည်', 6000, 10000, 200],
        ['HT-001', 'ချိတ်ထမီ', 'ထမီ', 35000, 52000, 50],
        ['HT-002', 'ပိုးထမီ', 'ထမီ', 22000, 34000, 80],
        ['HT-003', 'ရခိုင်ထမီ', 'ထမီ', 15000, 24000, 90],
        ['HT-004', 'ချည်ထမီ (နေ့စဉ်ဝတ်)', 'ထမီ', 7000, 12000, 180],
        ['SH-001', 'ရှပ်အင်္ကျီ အဖြူ (လက်ရှည်)', 'ရှပ်အင်္ကျီ', 9000, 16000, 140],
        ['SH-002', 'ရှပ်အင်္ကျီ အကွက် (လက်တို)', 'ရှပ်အင်္ကျီ', 8000, 14000, 130],
        ['SH-003', 'တိုက်ပုံအင်္ကျီ', 'ရှပ်အင်္ကျီ', 20000, 32000, 45],
        ['SH-004', 'Polo Shirt', 'ရှပ်အင်္ကျီ', 7500, 13000, 150],
        ['WT-001', 'ရင်ဖုံးအင်္ကျီ', 'အမျိုးသမီးအင်္ကျီ', 12000, 20000, 90],
        ['WT-002', 'ရင်စေ့အင်္ကျီ', 'အမျိုးသမီးအင်္ကျီ', 11000, 18000, 100],
        ['WT-003', 'Blouse (ပိုးသား)', 'အမျိုးသမီးအင်္ကျီ', 14000, 23000, 70],
        ['DR-001', 'ဂါဝန်ရှည် (ပန်းပွင့်)', 'ဂါဝန်', 25000, 39000, 55],
        ['DR-002', 'ညနေပွဲတက် ဂါဝန်', 'ဂါဝန်', 45000, 68000, 25],
        ['DR-003', 'ဂါဝန်တို (ချည်သား)', 'ဂါဝန်', 15000, 25000, 75],
        ['KD-001', 'ကလေး လုံချည်', 'ကလေးဝတ်', 5000, 8500, 110],
        ['KD-002', 'ကလေး ဂါဝန်', 'ကလေးဝတ်', 9000, 15000, 80],
        ['KD-003', 'ကလေး ရှပ်အင်္ကျီ', 'ကလေးဝတ်', 6000, 10000, 95],
        ['AC-001', 'ပိုးပဝါ', 'ဆက်စပ်ပစ္စည်း', 6000, 11000, 120],
        ['AC-002', 'ခေါင်းပေါင်း', 'ဆက်စပ်ပစ္စည်း', 7000, 12000, 40],
        ['AC-003', 'လက်ကိုင်အိတ် (ယက်ကန်း)', 'ဆက်စပ်ပစ္စည်း', 10000, 18000, 60],
    ];

    // Categories whose items come in sizes: size => [share of the stock, extra on the price]
    protected const SIZES = [
        'ရှပ်အင်္ကျီ' => ['S' => [20, 0], 'M' => [30, 0], 'L' => [30, 0], 'XL' => [20, 1000]],
        'အမျိုးသမီးအင်္ကျီ' => ['S' => [25, 0], 'M' => [35, 0], 'L' => [25, 0], 'XL' => [15, 1000]],
        'ဂါဝန်' => ['S' => [25, 0], 'M' => [35, 0], 'L' => [25, 0], 'XL' => [15, 2000]],
        'ကလေးဝတ်' => ['2-4' => [35, 0], '4-6' => [35, 0], '6-8' => [30, 500]],
    ];

    /** Wholesale price for a retail price: about 15% less, rounded to 100. */
    private static function wholesale(int $retail): int
    {
        return (int) round($retail * 0.85, -2);
    }

    /** Medium price, between the two: about 8% less than retail. */
    private static function medium(int $retail): int
    {
        return (int) round($retail * 0.92, -2);
    }

    private const TOWNSHIPS = ['လှိုင်', 'ကမာရွတ်', 'မရမ်းကုန်း', 'ဗဟန်း', 'ရန်ကင်း', 'သာကေတ', 'တာမွေ', 'မင်္ဂလာဒုံ', 'ဒဂုံမြို့သစ်(မြောက်)', 'စမ်းချောင်း', 'အင်းစိန်', 'လှိုင်သာယာ'];

    private const DELIVERIES = ['ဆိုင်တွင် လာယူ', 'ဆိုင်ပိုင် Delivery', 'City Express', 'Fast Delivery'];

    private const BUYER_NAMES = [
        'မခင်သီတာ', 'ဒေါ်နီနီဝင်း', 'မဇင်မာအောင်', 'ကိုအောင်ကျော်မိုး', 'မသက်ထားဝေ', 'ဒေါ်မြင့်မြင့်ချို',
        'မနှင်းဝေဖြိုး', 'ကိုဇော်မင်းထွန်း', 'မယမင်းဦး', 'ဦးဘိုဘိုလွင်', 'မစုမြတ်နိုး', 'ဒေါ်ခင်မာလာ',
        'မအိချောပို', 'ကိုထက်နိုင်ဝင်း', 'မမေသူ', 'ဒေါ်သန်းသန်းဌေး', 'မဖူးပြည့်စုံ', 'ကိုမင်းခန့်',
        'မငြိမ်းချမ်းစု', 'ဒေါ်စန်းစန်းမြင့်', 'မရွှေစင်ဦး', 'ကိုပြည့်ဖြိုးအောင်', 'မနန္ဒာလှိုင်', 'ဒေါ်အေးအေးမာ',
        'မသဉ္ဇာဝင့်', 'ကိုရဲမင်းဇော်', 'မဝတ်ရည်မွန်', 'ဒေါ်ကြည်ကြည်ဝင်း', 'မမိုးမိုးခိုင်', 'ကိုနေလင်းအောင်',
    ];

    private const STREETS = ['ဗိုလ်ချုပ်လမ်း', 'ပြည်လမ်း', 'အင်းယားလမ်း', 'ကမ်းနားလမ်း', 'မြေနီကုန်းလမ်း', 'သုခလမ်း', 'ဗဟိုလမ်း', 'ငုဝါလမ်း'];

    public static function seed(Tenant $tenant, User $admin): void
    {
        abort_unless((int) $admin->tenant_id === (int) $tenant->id, 403);
        Tenancy::runAs($tenant->id, function () use ($tenant, $admin) {
            DB::transaction(function () use ($tenant, $admin) {
                Tenant::whereKey($tenant->id)->lockForUpdate()->firstOrFail();
                if (static::REQUIRES_EMPTY_CATALOG && Item::exists()) {
                    throw ValidationException::withMessages(['demo' => __('Choose Change demo database to replace an existing catalog.')]);
                }
                (new static)->fill($tenant, $admin);
                $tenant->forceFill(['demo_profile' => static::PROFILE])->save();
            });
        });
    }

    public static function catalog(): array
    {
        return array_map(fn ($sample) => [
            'code' => $sample[0], 'name' => $sample[1], 'category' => $sample[2],
            'cost' => $sample[3], 'price' => $sample[4], 'stock' => $sample[5],
            'aliases' => static::ALIASES[$sample[0]] ?? [],
        ], static::ITEMS);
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

    private function fill(Tenant $tenant, User $admin): void
    {
        mt_srand($tenant->id * 7919);
        $start = now()->subMonths(self::MONTHS)->startOfMonth();

        $setting = Setting::firstOrCreate([]);
        $setting->update([
            'variant_size' => static::SIZES !== [],
            'variant_color' => false,
            'shop_name_title_one' => $setting->shop_name_title_one ?: $tenant->name,
            'shop_name_title_two' => static::TITLE,
            'currency' => 'Ks',
            'phone_number' => $setting->phone_number ?: '09-' . mt_rand(400000000, 799999999),
            'thank_you_text' => 'ဝယ်ယူအားပေးမှုအတွက် ကျေးဇူးတင်ပါသည်။',
            'this_month_target' => 450,
        ]);

        PaymentType::createDefaults();

        // The price levels: retail, medium and wholesale (units carry no count)
        $retail = Unit::create(['name' => ItemSizes::RETAIL]);
        $medium = Unit::create(['name' => ItemSizes::MEDIUM]);
        $wholesale = Unit::create(['name' => ItemSizes::WHOLESALE]);

        $categories = collect(static::CATEGORIES)->mapWithKeys(fn ($name) => [$name => Category::create(['name' => $name])->id]);

        $shops = collect([
            Shop::create([
                'name' => $tenant->name . ' (ပင်မဆိုင်)',
                'phone' => $setting->phone_number,
                'address' => 'အမှတ် ၁၂၊ ' . self::STREETS[0] . '၊ လှိုင်မြို့နယ်၊ ရန်ကုန်',
                'thankyou_text' => $setting->thank_you_text,
            ])->id,
            Shop::create([
                'name' => $tenant->name . ' (ဆိုင်ခွဲ)',
                'phone' => '09-' . mt_rand(400000000, 799999999),
                'address' => 'အမှတ် ၄၅၊ ' . self::STREETS[3] . '၊ သာကေတမြို့နယ်၊ ရန်ကုန်',
                'thankyou_text' => $setting->thank_you_text,
            ])->id,
        ]);

        $townships = collect(self::TOWNSHIPS)->map(fn ($name) => Township::create(['name' => $name])->id);
        $deliveries = collect(self::DELIVERIES)->map(fn ($name) => Delivery::create(['name' => $name])->id);

        $buyers = collect(self::BUYER_NAMES)->map(function ($name) {
            return Buyer::create([
                'name' => $name,
                'phone' => '09-' . mt_rand(250000000, 799999999),
                'address' => 'အမှတ် ' . mt_rand(1, 180) . '၊ ' . self::STREETS[array_rand(self::STREETS)],
            ]);
        });

        // Items with their retail / wholesale prices; clothes come in sizes, each with its own price and stock.
        // Every size (or the item itself, without sizes) is one "sku" for the year of sales below.
        $skus = collect();
        foreach (static::ITEMS as [$code, $name, $category, $cost, $price, $stock]) {
            $item = Item::create([
                'name' => $name,
                'code' => $code,
                'input_date' => $start->toDateString(),
                'quantity' => $stock,
                'category_id' => $categories[$category],
                'each_price' => $cost,
                'total_cost_price' => $cost * $stock,
                'left_stock' => $stock,
                'low_stock_alert' => $stock >= 60 ? 12 : 6,
            ]);
            ItemUnit::create(['item_id' => $item->id, 'unit_id' => $retail->id, 'price' => $price]);
            ItemUnit::create(['item_id' => $item->id, 'unit_id' => $medium->id, 'price' => self::medium($price)]);
            ItemUnit::create(['item_id' => $item->id, 'unit_id' => $wholesale->id, 'price' => self::wholesale($price)]);

            $item->replaceAliases(static::ALIASES[$code] ?? []);
            $sizes = static::SIZES[$category] ?? null;
            if (! $sizes) {
                ItemLog::create([
                    'item_id' => $item->id, 'user_id' => $admin->id, 'type' => 'in', 'quantity' => $stock,
                    'each_price' => $cost, 'total_cost_price' => $cost * $stock, 'note' => 'ကနဦး လက်ကျန်',
                ]);
                $skus->push(['item' => $item, 'variant' => null, 'retail' => $price, 'medium' => self::medium($price), 'wholesale' => self::wholesale($price), 'cost' => $cost, 'stock' => $stock, 'start' => $stock]);
                continue;
            }

            $item->forceFill(['has_variants' => true])->save();
            $item->defaultVariant()->update(['left_stock' => 0]);
            $position = 0;
            foreach ($sizes as $size => [$share, $extra]) {
                $qty = max(4, (int) round($stock * $share / 100));
                $variant = ItemVariant::create(['item_id' => $item->id, 'size' => $size, 'left_stock' => 0, 'position' => ++$position]);
                ItemVariantPrice::create(['item_variant_id' => $variant->id, 'unit_id' => $retail->id, 'price' => $price + $extra]);
                ItemVariantPrice::create(['item_variant_id' => $variant->id, 'unit_id' => $medium->id, 'price' => self::medium($price + $extra)]);
                ItemVariantPrice::create(['item_variant_id' => $variant->id, 'unit_id' => $wholesale->id, 'price' => self::wholesale($price + $extra)]);
                ItemLog::create([
                    'item_id' => $item->id, 'item_variant_id' => $variant->id, 'user_id' => $admin->id, 'type' => 'in', 'quantity' => $qty,
                    'each_price' => $cost, 'total_cost_price' => $cost * $qty, 'note' => 'ကနဦး လက်ကျန် — ' . $size,
                ]);
                $skus->push(['item' => $item, 'variant' => $variant, 'retail' => $price + $extra, 'medium' => self::medium($price + $extra), 'wholesale' => self::wholesale($price + $extra), 'cost' => $cost, 'stock' => $qty, 'start' => $qty]);
            }
        }

        $this->invoices($admin, $skus, $buyers, $shops, $townships, $deliveries, ['retail' => $retail, 'medium' => $medium, 'wholesale' => $wholesale], $start);
        $this->expenses($start);
        $this->refunds($admin);
        $this->purchases($skus, $start);
    }

    /**
     * Three suppliers and a restock from each every few weeks; the latest ones partly unpaid.
     */
    private function purchases($skus, Carbon $start): void
    {
        $paymentTypes = PaymentType::pluck('id', 'name');
        $suppliers = collect(static::SUPPLIERS)->map(fn ($s) => Supplier::create([
            'name' => $s[0],
            'phone' => '09-' . mt_rand(250000000, 799999999),
            'address' => $s[1],
        ]));

        for ($date = $start->copy()->addDays(10); $date->lt(now()); $date->addDays(mt_rand(18, 30))) {
            $supplier = $suppliers[mt_rand(0, $suppliers->count() - 1)];
            $lines = $skus->random(min(3, $skus->count()))->map(fn ($sku) => [
                'item_id' => $sku['item']->id,
                'item_variant_id' => $sku['variant']?->id,
                'quantity' => mt_rand(1, 4) * 6,
                'unit_cost' => (float) $sku['cost'],
            ])->values()->all();
            $total = collect($lines)->sum(fn ($l) => $l['quantity'] * $l['unit_cost']);

            // Older purchases are paid; the last month's are partly on credit
            $recent = $date->greaterThan(now()->subDays(35));
            $paid = $recent ? round($total * [0, 0.4, 0.6][mt_rand(0, 2)], -3) : $total;

            Purchasing::create([
                'supplier_id' => $supplier->id,
                'purchase_date' => $date->toDateString(),
                'due_date' => $paid < $total ? $date->copy()->addDays(30)->toDateString() : null,
                'note' => null,
            ], $lines, $paid, $paymentTypes['ငွေသား'] ?? null);
        }
    }

    private function invoices(User $admin, $skus, $buyers, $shops, $townships, $deliveries, array $levels, Carbon $start): void
    {
        $paymentTypes = PaymentType::pluck('id', 'name');
        $stock = $skus->map(fn ($sku) => $sku['stock'])->all();
        $days = (int) $start->diffInDays(now());

        for ($d = 0; $d <= $days; $d++) {
            $date = $start->copy()->addDays($d);

            // Restock what is running low, like a real shop buying new stock
            foreach ($skus as $k => $sku) {
                if ($stock[$k] < max(4, intdiv($sku['start'], 6)) && mt_rand(1, 3) === 1) {
                    $qty = (int) max(6, round($sku['start'] * 0.8));
                    $stock[$k] += $qty;

                    $log = ItemLog::create([
                        'item_id' => $sku['item']->id,
                        'item_variant_id' => $sku['variant']?->id,
                        'user_id' => $admin->id,
                        'type' => 'in',
                        'quantity' => $qty,
                        'each_price' => $sku['cost'],
                        'total_cost_price' => $sku['cost'] * $qty,
                        'note' => 'ကုန်ထပ်ဖြည့်' . ($sku['variant'] ? ' — ' . $sku['variant']->size : ''),
                    ]);
                    $log->forceFill(['created_at' => $date->copy()->setTime(8, 30), 'updated_at' => $date->copy()->setTime(8, 30)])->saveQuietly();
                }
            }
            // Sales grow over the months, with busier weekends
            $perDay = 1 + intdiv($d * 3, max($days, 1)) + ($date->isWeekend() ? 1 : 0);

            for ($n = 0; $n < mt_rand(max(1, $perDay - 1), $perDay + 1); $n++) {
                // Most sales are retail; about one in eight is medium (3-5 pieces) and one in ten wholesale (6-12)
                $roll = mt_rand(1, 40);
                $level = $roll <= 4 ? 'wholesale' : ($roll <= 9 ? 'medium' : 'retail');
                $lines = [];
                foreach ((array) array_rand($skus->all(), mt_rand(1, 3)) as $k) {
                    $sku = $skus[$k];
                    $qty = ['retail' => mt_rand(1, 3), 'medium' => mt_rand(3, 5), 'wholesale' => mt_rand(6, 12)][$level];
                    if ($stock[$k] - $qty < 2) {
                        continue;
                    }

                    $stock[$k] -= $qty;
                    $lines[] = [
                        'item_id' => $sku['item']->id,
                        'item_variant_id' => $sku['variant']?->id ?? $sku['item']->defaultVariant()->id,
                        'unit_id' => $levels[$level]->id,
                        'quantity' => $qty,
                        'each_price' => $sku[$level],
                        'unit_cost' => $sku['cost'],
                    ];
                }

                if ($lines === []) {
                    continue;
                }

                $buyer = $buyers[mt_rand(0, $buyers->count() - 1)];
                $isDelivery = mt_rand(1, 10) <= 6;
                // Delivery orders are paid by transfer (with a transaction ID) or COD; pickups pay cash
                $isPrepaid = mt_rand(1, 10) <= ($isDelivery ? 6 : 3);
                $paymentType = $isPrepaid ? 'ငွေကြိုလွှဲ' : ($isDelivery ? 'COD' : 'ငွေသား');
                $total = array_sum(array_map(fn ($l) => $l['quantity'] * $l['each_price'], $lines));
                $discount = mt_rand(1, 5) === 1 ? mt_rand(1, 4) * 500 : 0;
                $deliveryCost = $isDelivery ? [2000, 2500, 3000, 3500][mt_rand(0, 3)] : 0;
                $isRecent = $date->greaterThan(now()->subDays(3));
                $net = $total - $discount + $deliveryCost;
                // A few recent sales are on credit, so Receivables has something to show
                $onCredit = $date->greaterThan(now()->subDays(60)) && mt_rand(1, 100) <= 6;

                $invoice = Invoice::create([
                    'invoice_type' => 'sell',
                    'buyer_name' => $buyer->name,
                    'buyer_phone' => $buyer->phone,
                    'buyer_address' => $buyer->address,
                    'seller_id' => $admin->id,
                    'received_date' => $date->toDateString(),
                    'total_price' => $total,
                    'discount' => $discount,
                    'net_total' => $net,
                    'buyer_id' => $buyer->id,
                    'paid_amount' => $onCredit ? 0 : $net,
                    'due_date' => $onCredit ? $date->copy()->addDays(30)->toDateString() : null,
                    'delivery_id' => $isDelivery ? $deliveries[mt_rand(1, $deliveries->count() - 1)] : $deliveries[0],
                    'delivery_cost' => $deliveryCost,
                    'shop_id' => $shops[mt_rand(1, 10) <= 7 ? 0 : 1],
                    'order_status' => $isRecent && mt_rand(1, 2) === 1 ? 'pending' : 'completed',
                    'transition_id' => $isPrepaid ? (string) mt_rand(100000000, 999999999) . mt_rand(100, 999) : null,
                    'payment_type_id' => $paymentTypes[$paymentType] ?? null,
                    'township_id' => $townships[mt_rand(0, $townships->count() - 1)],
                ]);

                // Backdate the invoice; saveQuietly so the audit log only shows "created".
                $time = $date->copy()->setTime(mt_rand(9, 20), mt_rand(0, 59));
                $invoice->forceFill([
                    'invoice_number' => 'DD' . str_pad($invoice->id, 6, '0', STR_PAD_LEFT),
                    'created_at' => $time,
                    'updated_at' => $time,
                ])->saveQuietly();

                foreach ($lines as $line) {
                    $invoice->items()->create($line);
                }

                if ($onCredit && ($deposit = round($net * [0, 0.3, 0.5][mt_rand(0, 2)], -3)) > 0) {
                    Credit::addInvoicePayment($invoice, $deposit, $invoice->payment_type_id, $date->toDateString(), 'Deposit', $buyer->id);
                }
            }
        }

        // Stock left after the year: on each size, the item's is their total
        foreach ($skus as $k => $sku) {
            $sku['variant']
                ? $sku['variant']->update(['left_stock' => $stock[$k]])
                : $sku['item']->update(['left_stock' => $stock[$k]]);
        }
        foreach ($skus->pluck('item')->unique('id') as $item) {
            Stock::syncItem($item->fresh());
        }
    }

    /**
     * About 3% of completed sales get a refund: mostly one item back into stock.
     */
    private function refunds(User $admin): void
    {
        $reasons = static::REFUND_REASONS;
        $ids = Invoice::where('invoice_type', 'sell')->where('order_status', 'completed')->pluck('id')->all();

        foreach ($ids as $id) {
            if (mt_rand(1, 100) > 3) {
                continue;
            }

            $sale = Invoice::with('items')->find($id);
            $line = $sale->items[mt_rand(0, $sale->items->count() - 1)];
            $qty = 1;
            $value = (float) $line->each_price * $qty;
            $restock = mt_rand(1, 5) !== 1; // a few are damaged and not resold
            $date = $sale->received_date->copy()->addDays(mt_rand(1, 6));
            if ($date->isFuture()) {
                continue;
            }

            $refund = Invoice::create([
                'invoice_type' => 'return',
                'original_invoice_id' => $sale->id,
                'buyer_name' => $sale->buyer_name,
                'buyer_phone' => $sale->buyer_phone,
                'buyer_address' => $sale->buyer_address,
                'seller_id' => $sale->seller_id,
                'receiver_id' => $admin->id,
                'received_date' => $date->toDateString(),
                'remark' => $reasons[mt_rand(0, count($reasons) - 1)],
                'total_price' => $value,
                'discount' => 0,
                'lost_amount' => 0,
                'net_total' => min($value, (float) $sale->net_total),
                'shop_id' => $sale->shop_id,
                'township_id' => $sale->township_id,
                'payment_type_id' => $sale->payment_type_id,
                'order_status' => 'completed',
                'restocked' => $restock,
            ]);
            $refund->forceFill([
                'invoice_number' => 'RF' . str_pad($refund->id, 6, '0', STR_PAD_LEFT),
                'created_at' => $date->copy()->setTime(mt_rand(10, 19), mt_rand(0, 59)),
            ])->saveQuietly();

            $refund->items()->create([
                'item_id' => $line->item_id,
                'item_variant_id' => $line->item_variant_id,
                'unit_id' => $line->unit_id,
                'quantity' => $qty,
                'each_price' => $line->each_price,
                'unit_cost' => $line->unit_cost,
            ]);

            if ($restock) {
                Stock::move((int) $line->item_id, $line->item_variant_id ? (int) $line->item_variant_id : null, $qty);
            }
        }
    }

    private function expenses(Carbon $start): void
    {
        $groups = [
            ['ဆိုင်ခန်းငှားရမ်းခ', 'လစဉ် ဆိုင်ခန်းခ', [450000, 450000]],
            ['ဝန်ထမ်းလစာ', 'အရောင်းဝန်ထမ်း ၃ ဦး', [900000, 900000]],
            ['လျှပ်စစ်မီတာခ', 'ဆိုင်နှင့် ဂိုဒေါင်', [65000, 110000]],
            ['ထုပ်ပိုးပစ္စည်း', 'အိတ်၊ စက္ကူ၊ တိပ်', [30000, 60000]],
            ['ဖုန်းနှင့် အင်တာနက်', 'Wifi နှင့် ဖုန်းဘေလ်', [35000, 45000]],
        ];

        foreach ($groups as [$name, $description, [$min, $max]]) {
            $group = ExpenseGroup::create(['name' => $name, 'description' => $description]);

            for ($m = 0; $m <= self::MONTHS; $m++) {
                $date = $start->copy()->addMonths($m)->day(mt_rand(1, 5));
                if ($date->isFuture()) {
                    break;
                }

                ExpenseDetail::create([
                    'expense_group_id' => $group->id,
                    'name' => $name . ' — ' . $date->format('Y-m'),
                    'amount' => $min === $max ? $min : round(mt_rand($min, $max), -3),
                    'date' => $date->toDateString(),
                ]);
            }
        }
    }
}
