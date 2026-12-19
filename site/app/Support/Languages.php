<?php

namespace App\Support;

use Illuminate\Support\Str;
use Locale;

/** Baskı dilleri. Adları sitenin dilinde yazılır. */
class Languages
{
    public const CODES = ['tr', 'en', 'de', 'fr', 'es', 'it', 'pt', 'nl', 'ru', 'uk', 'ar', 'fa', 'az', 'ku', 'el', 'bg', 'ro', 'sq', 'bs', 'sr', 'pl', 'cs', 'hu', 'sv', 'da', 'no', 'fi', 'ka', 'hy', 'he', 'kk', 'uz', 'zh', 'ja', 'ko'];

    public static function name(string $code, ?string $locale = null): string
    {
        return Str::ucfirst((string) Locale::getDisplayLanguage($code, $locale ?? app()->getLocale()));
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        $names = array_combine(self::CODES, array_map(fn ($code) => self::name($code, 'tr'), self::CODES));
        $first = array_slice($names, 0, 2, true);
        $rest = array_slice($names, 2, null, true);
        collator_asort(collator_create('tr'), $rest);

        return $first + $rest;
    }
}
