<?php

namespace App\Models\Concerns;

/** İngilizcesi otomatik hazırlanan içerik. Takibini App\Support\Translation\Translator yapar. */
trait Translates
{
    /** @return list<string> İçinde {"tr","en"} bulunan alanlar; iç içe listelerdekiler de bulunur */
    abstract public static function translatable(): array;

    /** Kapalıysa çevrilmez, yalnız eksik olduğu panelde söylenir */
    public function translatesItself(): bool
    {
        return true;
    }

    /** Son kayıtta, çeviriyi etkileyen bir bilgi değiştiyse programın yazdıkları yeniden hazırlanır */
    public function translationOutdated(): bool
    {
        return false;
    }

    /** Programın çevirisi bu kayda uygun hâle getirilir @return array{0: ?string, 1: ?string} [İngilizce, kullanılamıyorsa sebebi] */
    public function adaptTranslation(string $english): array
    {
        return [$english, null];
    }
}
