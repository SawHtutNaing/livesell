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
        'township' => ['Township', false],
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
        'logo_print_mode',
        'logo_size',
        'role_permissions',
        'points_per_amount',
    ];

    protected $casts = [
        'receipt_fields' => 'array',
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

        return $fields;
    }
}
