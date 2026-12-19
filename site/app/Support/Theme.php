<?php

namespace App\Support;

class Theme
{
    /** Siteyle birlikte sunulan yazı tipleri; dışarıdan yazı tipi yüklenmez. */
    public const HEADING_FONTS = ['grandstander' => 'Grandstander', 'dynapuff' => 'DynaPuff', 'baloo-2' => 'Baloo 2'];

    public const BODY_FONTS = ['andika' => 'Andika', 'nunito' => 'Nunito'];

    /** Beyaz ya da koyu yazıdan zeminde daha iyi okunanı */
    public static function textOn(string $background): string
    {
        $ink = Settings::get('theme.ink');

        return self::contrast('#ffffff', $background) >= self::contrast($ink, $background) ? '#ffffff' : $ink;
    }

    public static function contrast(string $a, string $b): float
    {
        $l = array_map(function (string $hex) {
            [$r, $g, $b] = array_map(function ($v) {
                $v = hexdec($v) / 255;

                return $v <= 0.04045 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4;
            }, str_split(ltrim($hex, '#'), 2));

            return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
        }, [$a, $b]);

        return (max($l) + 0.05) / (min($l) + 0.05);
    }

    public static function css(): string
    {
        $c = fn (string $key) => Settings::get("theme.{$key}");
        $heading = self::HEADING_FONTS[$c('heading_font')] ?? 'Grandstander';
        $body = self::BODY_FONTS[$c('body_font')] ?? 'Andika';
        $vars = [
            'ana' => $c('primary'), 'ana-ust' => self::textOn($c('primary')), 'murekkep' => $c('ink'), 'vurgu' => $c('accent'),
            'derin' => $c('deep'), 'derin-ust' => self::textOn($c('deep')), 'deniz' => $c('sea'), 'deniz-ust' => self::textOn($c('sea')),
        ];

        return ':root{'.implode('', array_map(fn ($k, $v) => "--{$k}:{$v};", array_keys($vars), $vars))
            ."--baslik:\"{$heading}\",\"{$heading} Variable\",\"Trebuchet MS\",sans-serif;--metin:\"{$body}\",\"{$body} Variable\",\"Segoe UI\",sans-serif}";
    }
}
