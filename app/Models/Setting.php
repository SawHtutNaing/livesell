<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    use BelongsToTenant;

    use HasFactory;

    /**
     * Lines the shop can show or hide on the printed receipt: key => [label, shown by default].
     */
    public const RECEIPT_FIELDS = [
        'logo' => ['Logo', true],
        'shop_name' => ['Shop name', true],
        'shop_description' => ['Shop description', true],
        'shop_address' => ['Shop address', true],
        'shop_phone' => ['Shop phone', true],
        'invoice_number' => ['Sale number', true],
        'date' => ['Date', true],
        'seller' => ['Seller', false],
        'customer' => ['Customer name', true],
        'customer_phone' => ['Customer phone', true],
        'customer_address' => ['Customer address', true],
        'delivery' => ['Delivery service', false],
        'township' => ['Township', false],
        'item_unit' => ['Unit name on each item (e.g. 3 pcs)', false],
        'subtotal' => ['Subtotal', true],
        'discount' => ['Discount', true],
        'delivery_cost' => ['Delivery cost', true],
        'balance' => ['Paid and balance (credit sales)', true],
        'payment' => ['Payment method', true],
        'points' => ['Loyalty points (earned, used, balance)', true],
        'remark' => ['Remark', true],
        'thank_you' => ['Thank-you message', true],
    ];

    /**
     * Barcode sticker sizes: key => [label, label width mm, label height mm, columns, rows] (columns 0 = thermal roll).
     */
    public const LABEL_FORMATS = [
        'thermal_40x30' => ['Thermal label 40 × 30 mm', 40, 30, 0, 0],
        'thermal_50x30' => ['Thermal label 50 × 30 mm', 50, 30, 0, 0],
        'a4_24' => ['A4 sticker sheet, 24 per page (70 × 37 mm)', 70, 37, 3, 8],
        'a4_40' => ['A4 sticker sheet, 40 per page (52.5 × 29.7 mm)', 52.5, 29.7, 4, 10],
    ];

    /**
     * What a sticker shows: key => [label, shown by default].
     */
    public const LABEL_FIELDS = [
        'shop_name' => ['Shop name', true],
        'item_name' => ['Item name', true],
        'barcode_number' => ['Number under the barcode', true],
        'code' => ['Item code', true],
        'price' => ['Price', true],
    ];

    /** Ready-made sizes and colours a new shop starts with (each shop can change its lists). */
    public const DEFAULT_SIZES = ['S', 'M', 'L', 'XL', 'XXL', 'Free'];
    public const DEFAULT_COLORS = ['အနက်', 'အဖြူ', 'အနီ', 'အပြာ', 'အစိမ်း', 'အဝါ', 'ပန်းရောင်', 'မီးခိုး'];

    public const LOGO_PRINT_MODES = [
        'bold' => 'Bold lines (recommended for thin line logos)',
        'line' => 'Sharp lines',
        'photo' => 'Photo (dotted shading)',
    ];

    public const LOGO_SIZES = [
        'small' => 'Small',
        'medium' => 'Medium',
        'large' => 'Large',
    ];

    protected $fillable = [
        'shop_name_title_one',
        'shop_name_title_two',
        'currency',
        'logo',
        'phone_number',
        'shop_address',
        'thank_you_text',
        'this_month_target',
        'receipt_fields',
        'label_settings',
        'sidebar_menu',
        'variant_size',
        'variant_color',
        'variant_sizes',
        'variant_colors',
        'logo_print_mode',
        'logo_size',
        'role_permissions',
        'points_per_amount',
        'loyalty_points_enabled',
    ];

    protected $casts = [
        'loyalty_points_enabled' => 'boolean',
        'receipt_fields' => 'array',
        'label_settings' => 'array',
        'sidebar_menu' => 'array',
        'variant_size' => 'boolean',
        'variant_color' => 'boolean',
        'variant_sizes' => 'array',
        'variant_colors' => 'array',
        'role_permissions' => 'array',
    ];

    /**
     * Every receipt field with true/false, saved choices over the defaults.
     *
     * @return array<string, bool>
     */
    public function receiptFields(): array
    {
        $saved = is_array($this->receipt_fields) ? $this->receipt_fields : [];
        $fields = [];
        foreach (self::RECEIPT_FIELDS as $key => [, $default]) {
            $fields[$key] = array_key_exists($key, $saved) ? (bool) $saved[$key] : $default;
        }

        if (! ($this->loyalty_points_enabled ?? false)) {
            $fields['points'] = false;
        }

        return $fields;
    }

    /**
     * Sticker settings with defaults filled in.
     *
     * @return array{format: string, fields: array<string, bool>, offset_top: float, offset_left: float}
     */
    public function labelSettings(): array
    {
        $saved = is_array($this->label_settings) ? $this->label_settings : [];
        $fields = [];
        foreach (self::LABEL_FIELDS as $key => [, $default]) {
            $fields[$key] = array_key_exists($key, $saved['fields'] ?? []) ? (bool) $saved['fields'][$key] : $default;
        }

        return [
            'format' => array_key_exists($saved['format'] ?? '', self::LABEL_FORMATS) ? $saved['format'] : 'thermal_40x30',
            'fields' => $fields,
            'offset_top' => max(-10, min(10, (float) ($saved['offset_top'] ?? 0))),
            'offset_left' => max(-10, min(10, (float) ($saved['offset_left'] ?? 0))),
        ];
    }

    /**
     * Which variant options this shop uses (size, colour, both or none) and its lists.
     *
     * @return array{size: bool, color: bool, sizes: array<int, string>, colors: array<int, string>}
     */
    public function variantOptions(): array
    {
        return [
            'size' => (bool) $this->variant_size,
            'color' => (bool) $this->variant_color,
            'sizes' => is_array($this->variant_sizes) ? array_values($this->variant_sizes) : self::DEFAULT_SIZES,
            'colors' => is_array($this->variant_colors) ? array_values($this->variant_colors) : self::DEFAULT_COLORS,
        ];
    }

    /** "S, M , L,,M" → ["S", "M", "L"] */
    public static function parseList(?string $text): array
    {
        $seen = [];
        foreach (preg_split('/[,\n၊]+/u', (string) $text) as $value) {
            $value = trim($value);
            if ($value !== '' && mb_strlen($value) <= 50 && ! in_array(mb_strtolower($value), array_map('mb_strtolower', $seen), true)) {
                $seen[] = $value;
            }
        }

        return array_slice($seen, 0, 60);
    }
}
