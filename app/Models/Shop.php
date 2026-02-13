<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Shop extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'phone',
        'address',
        'logo',
        'thankyou_text',
        'description',
    ];

    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }
}
