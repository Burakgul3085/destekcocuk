<?php

namespace App\Support\Translation;

/** Türkçedeki "o" İngilizcede he ya da she olur; program kişiyi tanımadığı için hangisi olduğu panelden seçilir */
class Pronouns
{
    public const CHOICES = ['she' => 'she / her (kadın)', 'he' => 'he / his (erkek)'];

    private const WORDS = '~\b(he|she|him|his|her|hers|himself|herself)\b~i';

    /** @return string|null Yazıda he ya da she geçiyor ama seçim yapılmamışsa null */
    public static function fit(string $text, ?string $choice): ?string
    {
        if (! preg_match(self::WORDS, strip_tags($text))) {
            return $text;
        }
        if (! isset(self::CHOICES[$choice])) {
            return null;
        }
        $map = $choice === 'she'
            ? ['he' => 'she', 'him' => 'her', 'his' => 'her', 'himself' => 'herself']
            : ['she' => 'he', 'hers' => 'his', 'herself' => 'himself'];

        // "her book" → "his book", "about her." → "about him."
        if ($choice === 'he') {
            $text = preg_replace_callback('~\b(her)\b(?=(\s+(?!(?:to|in|at|on|and|with|for|from|by|as|when|that|the|a|an|was|is|into|through|while)\b)\p{L}+)?)~iu',
                fn ($m) => self::cased($m[1], isset($m[2]) ? 'his' : 'him'), $text);
        }

        return preg_replace_callback(self::WORDS, fn ($m) => self::cased($m[1], $map[strtolower($m[1])] ?? strtolower($m[1])), $text);
    }

    private static function cased(string $like, string $word): string
    {
        return match (true) {
            $like === strtoupper($like) => strtoupper($word),
            $like[0] === strtoupper($like[0]) => ucfirst($word),
            default => $word,
        };
    }
}
