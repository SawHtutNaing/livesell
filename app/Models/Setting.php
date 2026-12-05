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
        'invoice_number' => ['Invoice number', true],
        'date' => ['Date', true],
        'seller' => ['Seller', false],
        'customer' => ['Customer name', true],
        'customer_phone' => ['Customer phone', true],
        'customer_address' => ['Customer address', true],
        'delivery' => ['Delivery service', false],
        'item_unit' => ['Unit name on each item (e.g. 3ထည်)', false],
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
        'thank_you_text',
        'this_month_target',
        'receipt_fields',
        'label_settings',
        'sidebar_menu',
        'logo_print_mode',
        'logo_size',
        'role_permissions',
        'points_per_amount',
        'barcode_tools_enabled',
        'item_images_enabled',
    ];

    protected $casts = [
        'receipt_fields' => 'array',
        'label_settings' => 'array',
        'sidebar_menu' => 'array',
        'role_permissions' => 'array',
        'barcode_tools_enabled' => 'boolean',
        'item_images_enabled' => 'boolean',
    ];

    public static function barcodeToolsEnabled(): bool
    {
        return (bool) static::query()->value('barcode_tools_enabled');
    }

    public static function itemImagesEnabled(): bool
    {
        return (bool) static::query()->value('item_images_enabled');
    }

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
}
