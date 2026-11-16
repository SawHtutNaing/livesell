<?php

namespace App\Support\Telegram;

/** Customer text: Zawgyi turned into Unicode, Myanmar digits into 0-9, spaces tidied. */
class MyanmarText
{
    /**
     * True for text typed with the Zawgyi font. Zawgyi writes the vowel sign "ေ" and the medial "ြ"
     * before the consonant (Unicode puts them after) and uses code points Unicode Burmese does not.
     */
    public static function isZawgyi(string $text): bool
    {
        return (bool) preg_match('/(^|[^\x{1000}-\x{109F}])[\x{1031}\x{103B}]+[\x{1000}-\x{1021}]|[\x{1060}-\x{1097}\x{1033}\x{1034}]|\x{1039}(?![\x{1000}-\x{1021}])/u', $text);
    }

    public static function normalize(string $text): string
    {
        $text = trim($text);
        if ($text !== '' && static::isZawgyi($text)) {
            $text = \Rabbit::zg2uni($text);
        }
        $text = strtr($text, ['၀' => '0', '၁' => '1', '၂' => '2', '၃' => '3', '၄' => '4', '၅' => '5', '၆' => '6', '၇' => '7', '၈' => '8', '၉' => '9']);

        return trim(preg_replace('/\s+/u', ' ', $text));
    }
}
