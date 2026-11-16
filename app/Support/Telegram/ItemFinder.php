<?php

namespace App\Support\Telegram;

use App\Models\Item;
use Illuminate\Support\Collection;

/**
 * Finds the shop's items in a customer's message, by code only (no AI):
 * exact code / name → name contains the words → close spelling.
 */
class ItemFinder
{
    /** Burmese question phrases: taken out wherever they are ("polo ရှိလား", "ပိုလိုရှိလား"). */
    private const PHRASES = [
        'ရှိပါသေးလား', 'ရှိသေးလား', 'ရှိပါသလား', 'ရှိသလား', 'ရှိလား', 'ရနိုင်မလား', 'ရမလား',
        'ဈေးဘယ်လောက်လဲ', 'စျေးဘယ်လောက်လဲ', 'ဘယ်လောက်ပါလဲ', 'ဘယ်လောက်လည်း', 'ဘယ်လောက်လဲ', 'ဘယ်လောက်',
        'ဈေးနှုန်း', 'စျေးနှုန်း', 'ခင်ဗျာ', 'ခင်ဗျ',
        'how much is', 'how much', 'price of', 'do you have', 'have you got', 'in stock', 'is there', 'are there',
    ];

    /** Fillers taken out only as whole words (so "leather" or "ပိုးထည်" stay as they are). */
    private const WORDS = [
        'ဈေး', 'စျေး', 'ပါသလား', 'ပါလား', 'သလား', 'လား', 'လဲ', 'လည်း', 'ရှင့်', 'ရှင်', 'ဗျ', 'နော်', 'ကော', 'ရော', 'ပါ',
        'ထည်', 'ခု', 'စုံ', 'ရလား',
        'price', 'available', 'stock', 'any', 'the', 'a', 'please', 'pls', 'have', 'you', 'is', 'are', 'do',
    ];

    /** Question endings taken off the end of the last word ("ပိုလိုလား" → "ပိုလို"). */
    private const ENDINGS = ['ပါသလား', 'ပါလား', 'သလား', 'လား', 'လဲ', 'နော်'];

    /**
     * @return array{query: string, matches: Collection<int, Item>, suggestions: Collection<int, Item>}
     */
    public static function search(string $text, int $limit = 5): array
    {
        $raw = trim($text);
        $tries = array_unique(array_filter([MyanmarText::normalize($raw), MyanmarText::normalize(\Rabbit::zg2uni($raw))]));

        $result = ['query' => static::clean($tries[0] ?? ''), 'matches' => collect(), 'suggestions' => collect()];
        foreach ($tries as $try) {
            $found = static::find(static::clean($try), $limit);
            if ($found['matches']->isNotEmpty()) {
                return $found;
            }
            if ($result['suggestions']->isEmpty()) {
                $result['suggestions'] = $found['suggestions'];
            }
        }

        return $result;
    }

    /** The words left once question words, punctuation and numbers are taken out. */
    public static function clean(string $text): string
    {
        $q = mb_strtolower($text);
        $q = preg_replace('/[?!။၊,.:;"“”\'()]+/u', ' ', $q);
        $q = str_replace(self::PHRASES, ' ', $q);

        $words = array_values(array_filter(preg_split('/\s+/u', trim($q)), fn ($w) => $w !== ''
            && ! in_array($w, self::WORDS, true) && ! preg_match('/^\d+$/', $w)));
        if ($words) {
            $last = array_key_last($words);
            foreach (self::ENDINGS as $end) {
                if (mb_strlen($words[$last]) > mb_strlen($end) + 1 && str_ends_with($words[$last], $end)) {
                    $words[$last] = mb_substr($words[$last], 0, -mb_strlen($end));
                    break;
                }
            }
        }

        return implode(' ', $words);
    }

    private static function find(string $q, int $limit): array
    {
        $found = static::rank($q, $limit);

        // Ranked on id / name / code only; the answer needs the whole item (stock, sizes)
        foreach (['matches', 'suggestions'] as $key) {
            $ids = $found[$key]->pluck('id');
            $full = Item::whereIn('id', $ids)->get()->keyBy('id');
            $found[$key] = $ids->map(fn ($id) => $full[$id] ?? null)->filter()->values();
        }

        return $found;
    }

    private static function rank(string $q, int $limit): array
    {
        $none = ['query' => $q, 'matches' => collect(), 'suggestions' => collect()];
        if (mb_strlen($q) < 2) {
            return $none;
        }

        $items = Item::query()->get(['id', 'name', 'code']);

        // 1. exact code or name
        $exact = $items->filter(fn ($i) => mb_strtolower((string) $i->code) === $q || mb_strtolower($i->name) === $q);
        if ($exact->isNotEmpty()) {
            return ['query' => $q, 'matches' => $exact->take($limit)->values(), 'suggestions' => collect()];
        }

        // 2. the name contains every word typed (or the whole text)
        $words = array_values(array_filter(explode(' ', $q), fn ($w) => mb_strlen($w) >= 2));
        $contains = $items->filter(function ($i) use ($q, $words) {
            $name = mb_strtolower($i->name . ' ' . $i->code);
            if (str_contains($name, $q)) {
                return true;
            }

            return $words && collect($words)->every(fn ($w) => str_contains($name, $w));
        });
        if ($contains->isNotEmpty()) {
            return ['query' => $q, 'matches' => $contains->sortBy(fn ($i) => mb_strlen($i->name))->take($limit)->values(), 'suggestions' => collect()];
        }

        // 3. close spelling: one clear winner is a match, otherwise suggestions
        $scored = $items->map(function ($i) use ($q) {
            similar_text($q, mb_strtolower($i->name), $percent);

            return ['item' => $i, 'score' => $percent];
        })->sortByDesc('score')->values();

        $best = $scored->first();
        if ($best && $best['score'] >= 80 && ($scored[1]['score'] ?? 0) < $best['score'] - 10) {
            return ['query' => $q, 'matches' => collect([$best['item']]), 'suggestions' => collect()];
        }

        return ['query' => $q, 'matches' => collect(), 'suggestions' => $scored->where('score', '>=', 45)->take(3)->pluck('item')->values()];
    }
}
