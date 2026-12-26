<?php

namespace App\Support;

class ItemSizes
{
    public const LEVELS = [
        'retail' => 'Retail price',
        'medium' => 'Medium price',
        'wholesale' => 'Wholesale price',
        'special' => 'Special price',
    ];

    public static function label(string $level): string
    {
        return __(self::LEVELS[$level] ?? self::LEVELS['retail']);
    }
}
