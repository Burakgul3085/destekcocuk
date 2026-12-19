<?php

use App\Support\Texts;

/** Panelden değiştirilebilen site yazısı: {{ t('menu.kitaplar') }} */
function t(string $key): string
{
    return Texts::get($key);
}

/** Aynı sayfanın istenen dildeki adresi. Türkçe kökte, İngilizce /en altında. */
function locale_url(string $path = '', ?string $locale = null): string
{
    $prefix = ($locale ?? app()->getLocale()) === 'en' ? 'en/' : '';

    return rtrim(url($prefix.ltrim($path, '/')), '/');
}
