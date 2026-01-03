<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExpenseGroup extends Model
{
    protected $fillable = [
        'name',
        'description',
    ];

    public function expenseDetails(): HasMany
    {
        return $this->hasMany(ExpenseDetail::class);
    }
}
