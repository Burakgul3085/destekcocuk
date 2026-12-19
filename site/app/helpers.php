<?php

use App\Support\Catalog;
use App\Support\Texts;

/** Panelden değiştirilebilen site yazısı: {{ t('menu.kitaplar') }} */
function t(string $key): string
{
    return Texts::get($key);
}

/** Sayfanın istenen dildeki adresi: lroute('books.show', $slug). Türkçe kökte, İngilizce /en altında. */
function lroute(string $name, mixed $params = [], ?string $locale = null): string
{
    return route(($locale ?? app()->getLocale()).".{$name}", $params);
}

/** Açık sayfanın diğer dildeki adresi; bilinen süzgeçler korunur */
function same_page(string $locale, bool $withQuery = false): string
{
    $route = request()->route();
    $name = $route?->getName();

    if (! $name || ! preg_match('/^(tr|en)\\.(.+)$/', $name, $m)) {
        return lroute('home', [], $locale);
    }

    return lroute($m[2], $route->originalParameters() + ($withQuery ? request()->only(Catalog::FILTERS) : []), $locale);
}

/** 1.250 TL, 189,90 TL */
function tl(mixed $amount): string
{
    $amount = (float) $amount;
    $decimals = fmod(round($amount, 2), 1.0) > 0 ? 2 : 0;

    return app()->getLocale() === 'en' ? number_format($amount, $decimals).' TL' : number_format($amount, $decimals, ',', '.').' TL';
}
