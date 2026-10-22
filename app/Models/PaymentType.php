<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class PaymentType extends Model
{
    use BelongsToTenant;

    /**
     * Created for every new shop; the shop can rename, add or delete them.
     */
    public const DEFAULTS = ['COD', 'ငွေကြိုလွှဲ', 'ငွေသား'];

    protected $fillable = ['name'];

    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }

    /**
     * Add the default payment types to the current shop (skips names it already has).
     */
    public static function createDefaults(): void
    {
        foreach (self::DEFAULTS as $name) {
            static::firstOrCreate(['name' => $name]);
        }
    }
}
