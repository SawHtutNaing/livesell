<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    use BelongsToTenant;

    use HasFactory;

    protected $fillable = [
        'shop_name_title_one',
        'shop_name_title_two',
        'currency',
        'logo',
        'phone_number',
        'thank_you_text',
        'this_month_target',
    ];
}
