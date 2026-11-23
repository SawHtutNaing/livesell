<?php
namespace App\Support;

class ItemSizes
{
    public const LEVELS = ['retail' => 'လက်လီ', 'medium' => 'လက်လတ်', 'wholesale' => 'လက်ကား'];

    public static function label(string $level): string
    {
        return match ($level) {
            'medium' => __('Medium price'), 'wholesale' => __('Wholesale price'), default => __('Retail price'),
        };
    }
}
