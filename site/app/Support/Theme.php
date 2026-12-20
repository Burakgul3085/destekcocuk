<?php

namespace App\Support;

use Illuminate\Support\Facades\Vite;
use Intervention\Image\Interfaces\ImageInterface;

class Theme
{
    /** Siteyle birlikte sunulan yazı tipleri; dışarıdan yazı tipi yüklenmez. */
    public const HEADING_FONTS = ['grandstander' => 'Grandstander', 'dynapuff' => 'DynaPuff', 'baloo-2' => 'Baloo 2'];

    public const BODY_FONTS = ['andika' => 'Andika', 'nunito' => 'Nunito'];

    /**
     * Seçili yazı tiplerinin sayfayla birlikte istenecek dosyaları; yoksa tarayıcı önce başka yazı tipiyle çizip sonra değiştirir.
     * latin-ext Türkçe harfler (ğ, ş, İ) içindir.
     *
     * @return list<string>
     */
    public static function fontFiles(): array
    {
        $heading = Settings::get('theme.heading_font');
        $body = Settings::get('theme.body_font');
        $variable = fn (string $font, string $set) => "node_modules/@fontsource-variable/{$font}/files/{$font}-{$set}-wght-normal.woff2";
        $files = [];

        foreach (['latin', 'latin-ext'] as $set) {
            $files[] = $variable($heading, $set);
            array_push($files, ...($body === 'andika'
                ? ["node_modules/@fontsource/andika/files/andika-{$set}-400-normal.woff2", "node_modules/@fontsource/andika/files/andika-{$set}-700-normal.woff2"]
                : [$variable($body, $set)]));
        }

        return array_values(array_filter(array_map(fn ($file) => (string) Vite::asset($file), $files)));
    }

    /** Seçili yazı tiplerinin stil dosyaları @return list<string> */
    public static function fontSheets(bool $headingOnly = false): array
    {
        return array_map(fn ($font) => "resources/css/yazi/{$font}.css", array_values(array_unique(array_filter([Settings::get('theme.heading_font'), $headingOnly ? null : Settings::get('theme.body_font')]))));
    }

    /** Beyaz ya da koyu yazıdan zeminde daha iyi okunanı */
    /** Panelde kayıtlı tema rengi; #RRGGBB değilse varsayılanı */
    public static function color(string $key): string
    {
        $value = (string) Settings::get("theme.{$key}");

        return preg_match('/^#[0-9a-fA-F]{6}$/', $value) ? $value : config('ayarlar')["theme.{$key}"]['default'];
    }

    public static function textOn(string $background): string
    {
        $ink = self::color('ink');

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

    /** @return list<string> Tek renkten açıktan koyuya beş ton; ortadaki rengin kendisi */
    public static function tones(?string $hex): array
    {
        $base = preg_match('/^#[0-9a-f]{6}$/i', (string) $hex) ? $hex : self::color('sea');

        return [self::mix($base, '#ffffff', .28), self::mix($base, '#ffffff', .6), $base, self::mix($base, '#0b1a3a', .74), self::mix($base, '#0b1a3a', .5)];
    }

    /** @param list<string> $tones */
    public static function toneCss(array $tones): string
    {
        return implode(';', array_map(fn ($i, $tone) => "--t{$i}:{$tone}", array_keys($tones), $tones));
    }

    private static function mix(string $a, string $b, float $amount): string
    {
        [$x, $y] = array_map(fn ($hex) => array_map('hexdec', str_split(ltrim($hex, '#'), 2)), [$a, $b]);

        return vsprintf('#%02x%02x%02x', array_map(fn ($p, $q) => (int) round($p * $amount + $q * (1 - $amount)), $x, $y));
    }

    /** Resmin göze çarpan rengi: canlı tonlar ağırlıklı sayılır, beyaz ve siyah sayılmaz */
    public static function dominant(ImageInterface $image): ?string
    {
        $small = (clone $image)->scaleDown(48, 48);
        $buckets = [];

        for ($x = 0; $x < $small->width(); $x++) {
            for ($y = 0; $y < $small->height(); $y++) {
                $color = $small->pickColor($x, $y);
                [$r, $g, $b, $alpha] = $color->toArray();
                $max = max($r, $g, $b);
                $delta = $max - min($r, $g, $b);
                if ($alpha < 200 || $max < 50 || $delta < 28) {
                    continue;
                }
                $hue = match ($max) {
                    $r => fmod(($g - $b) / $delta + 6, 6),
                    $g => ($b - $r) / $delta + 2,
                    default => ($r - $g) / $delta + 4,
                };
                $key = (int) floor($hue * 3);
                $weight = ($delta / $max) ** 2;
                $bucket = $buckets[$key] ?? [0, 0, 0, 0];
                $buckets[$key] = [$bucket[0] + $r * $weight, $bucket[1] + $g * $weight, $bucket[2] + $b * $weight, $bucket[3] + $weight];
            }
        }
        if (! $buckets) {
            return null;
        }

        usort($buckets, fn ($a, $b) => $b[3] <=> $a[3]);
        [$r, $g, $b, $total] = $buckets[0];

        // Ortalama alınca renk solar: doygunluğu geri verilir, parlaklığı zemin olabilecek aralıkta tutulur
        [$r, $g, $b] = array_map(fn ($v) => $v / $total / 255, [$r, $g, $b]);
        $light = (max($r, $g, $b) + min($r, $g, $b)) / 2;
        $target = max(.38, min(.64, $light));
        $room = fn ($l) => min($l, 1 - $l);
        $gain = min(1.45, $room($target) / max(.001, max(abs($r - $light), abs($g - $light), abs($b - $light))));

        return vsprintf('#%02x%02x%02x', array_map(fn ($v) => (int) round(255 * max(0, min(1, $target + ($v - $light) * $gain))), [$r, $g, $b]));
    }

    public static function css(): string
    {
        // Renk yalnız #RRGGBB biçiminde sayfaya yazılır
        $c = fn (string $key) => self::color($key);
        // Yazı tipi yalnız hazır listedeki adlardan biri olabilir
        $heading = self::HEADING_FONTS[Settings::get('theme.heading_font')] ?? 'Grandstander';
        $body = self::BODY_FONTS[Settings::get('theme.body_font')] ?? 'Andika';
        $vars = [
            'ana' => $c('primary'), 'ana-ust' => self::textOn($c('primary')), 'murekkep' => $c('ink'), 'vurgu' => $c('accent'),
            'derin' => $c('deep'), 'derin-ust' => self::textOn($c('deep')), 'deniz' => $c('sea'), 'deniz-ust' => self::textOn($c('sea')),
        ];

        return ':root{'.implode('', array_map(fn ($k, $v) => "--{$k}:{$v};", array_keys($vars), $vars))
            ."--baslik:\"{$heading}\",\"{$heading} Variable\",\"Trebuchet MS\",sans-serif;--metin:\"{$body}\",\"{$body} Variable\",\"Segoe UI\",sans-serif}";
    }
}
