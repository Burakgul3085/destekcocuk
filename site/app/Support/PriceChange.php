<?php

namespace App\Support;

use App\Models\BookSet;
use App\Models\Edition;

/** Toplu fiyat değişikliği. Hesap kuruşla yapılır, ondalık hatası olmaz. */
class PriceChange
{
    public const ROUNDINGS = ['0.01' => 'Yuvarlama', '1' => 'Tam liraya (183)', '5' => '5’in katına (185)', '10' => '10’un katına (180)', '.90' => 'Sonu ,90 olsun (182,90)'];

    public const OLD_PRICES = ['keep' => 'Olduğu gibi kalsın', 'set' => 'Şimdiki fiyat eski fiyat olarak görünsün', 'clear' => 'Kaldırılsın'];

    public static function round(int $kurus, string $rounding): int
    {
        $rounded = match ($rounding) {
            '1' => (int) round($kurus / 100) * 100,
            '5' => (int) round($kurus / 500) * 500,
            '10' => (int) round($kurus / 1000) * 1000,
            '.90' => (int) round(($kurus - 90) / 100) * 100 + 90,
            default => $kurus,
        };

        return max(100, $rounded);
    }

    /** @return bool Bir şey değişti mi */
    public static function apply(Edition|BookSet $product, float $percent, string $rounding, string $old): bool
    {
        if ($product->price === null) {
            return false;
        }

        $now = (int) round((float) $product->price * 100);
        $product->price = number_format(self::round((int) round($now * (100 + $percent) / 100), $rounding) / 100, 2, '.', '');

        if ($old === 'clear') {
            $product->list_price = null;
        } elseif ($old === 'set' && $product->isDirty('price')) {
            $product->list_price = number_format($now / 100, 2, '.', '');
        }

        return $product->isDirty() && $product->save();
    }
}
