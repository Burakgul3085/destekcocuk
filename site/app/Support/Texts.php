<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class Texts
{
    private const CACHE = 'site-yazilari';

    /** @return array{label: string, group: string, tr: string, en: string}|null */
    public static function definition(string $key): ?array
    {
        return config('metinler')[$key] ?? null;
    }

    public static function get(string $key, ?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        $saved = Cache::memo()->rememberForever(self::CACHE, fn () => DB::table('ui_texts')->get(['key', 'tr', 'en'])->mapWithKeys(fn ($r) => [$r->key => ['tr' => $r->tr, 'en' => $r->en]])->all());
        $default = self::definition($key) ?? [];

        // Sıra: panelden girilen → varsayılan → Türkçesi
        return ($saved[$key][$locale] ?? null) ?: ($default[$locale] ?? null) ?: ($saved[$key]['tr'] ?? null) ?: ($default['tr'] ?? $key);
    }

    /** Yeni eklenen anahtarları tabloya işler, kalkanları siler; değiştirilmiş yazılara dokunmaz. */
    public static function sync(): void
    {
        $keys = array_keys(config('metinler'));
        $now = now();
        DB::table('ui_texts')->insertOrIgnore(array_map(fn ($key) => ['key' => $key, 'created_at' => $now, 'updated_at' => $now], $keys));
        DB::table('ui_texts')->whereNotIn('key', $keys)->delete();
        self::forget();
    }

    public static function forget(): void
    {
        Cache::memo()->forget(self::CACHE);
    }
}
