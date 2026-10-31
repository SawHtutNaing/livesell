<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Buyer extends Model
{
    use BelongsToTenant;

    use HasFactory;

    protected $fillable = [
        'name',
        'address',
        'phone',
        'points',
    ];

    protected $casts = [
        'points' => 'integer',
    ];

    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }

    public function payments()
    {
        return $this->hasMany(InvoicePayment::class);
    }

    public function pointLogs()
    {
        return $this->hasMany(BuyerPointLog::class);
    }
}
