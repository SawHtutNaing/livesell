<?php

namespace App\Support;

use App\Models\Item;
use App\Models\ItemVariant;

/**
 * Barcodes the shop makes itself, for items that came without one.
 *
 * EAN-13 starting with 2 (the range kept for in-store use, so it never clashes with a
 * real product barcode): 2 + 11 digits + check digit, unique within the shop.
 */
class Barcodes
{
    /** EAN-13 check digit for 12 digits. */
    public static function checkDigit(string $twelve): int
    {
        $sum = 0;
        foreach (str_split($twelve) as $i => $digit) {
            $sum += (int) $digit * ($i % 2 === 0 ? 1 : 3);
        }

        return (10 - $sum % 10) % 10;
    }

    public static function isEan13(?string $code): bool
    {
        return is_string($code)
            && preg_match('/^\d{13}$/', $code) === 1
            && static::checkDigit(substr($code, 0, 12)) === (int) $code[12];
    }

    /**
     * A new barcode no other item of this shop has. Based on the item id when there is one,
     * so the same item tends to get the same number.
     */
    public static function generate(?Item $item = null, ?ItemVariant $variant = null): string
    {
        $candidates = [];
        if ($variant?->id) {
            $candidates[] = '21' . str_pad((string) $variant->id, 10, '0', STR_PAD_LEFT);
        } elseif ($item?->id) {
            $candidates[] = '2' . str_pad((string) $item->id, 11, '0', STR_PAD_LEFT);
        }

        for ($try = 0; $try < 50; $try++) {
            $twelve = $candidates[$try] ?? ('2' . str_pad((string) random_int(0, 99_999_999_999), 11, '0', STR_PAD_LEFT));
            $code = $twelve . static::checkDigit($twelve);

            if (! static::taken($code, $variant ? null : $item?->id, $variant?->id)) {
                return $code;
            }
        }

        throw new \RuntimeException('Could not find a free barcode.');
    }

    /**
     * Give every item without a barcode one. Returns how many were given.
     */
    public static function fillMissing(): int
    {
        $count = 0;
        Item::query()
            ->where(fn ($q) => $q->whereNull('barcode')->orWhere('barcode', ''))
            ->orderBy('id')
            ->each(function (Item $item) use (&$count) {
                $item->update(['barcode' => static::generate($item)]);
                $count++;
            });

        return $count;
    }

    /** Is this code already an item's barcode or code, or a size/colour's barcode, in this shop? */
    public static function taken(string $code, ?int $ignoreItemId = null, ?int $ignoreVariantId = null): bool
    {
        return Item::query()
            ->where(fn ($q) => $q->where('barcode', $code)->orWhere('code', $code))
            ->when($ignoreItemId, fn ($q) => $q->whereKeyNot($ignoreItemId))
            ->exists()
            || ItemVariant::query()
                ->where('barcode', $code)
                ->when($ignoreVariantId, fn ($q) => $q->whereKeyNot($ignoreVariantId))
                ->exists();
    }
}
