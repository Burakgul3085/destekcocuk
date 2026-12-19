<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

/**
 * Panelde bir şey kaydedilince sürüm değişir; eski sürümle saklanan sayfalar kullanılmaz.
 * Sürüm kaydın içinde durduğu için eski kopyalar birikmez, üzerine yazılır.
 */
class PageCache
{
    private const VERSION = 'icerik-surumu';

    public static function version(): string
    {
        return Cache::rememberForever(self::VERSION, fn () => bin2hex(random_bytes(8)));
    }

    public static function flush(): void
    {
        Cache::forever(self::VERSION, bin2hex(random_bytes(8)));
    }

    /** İçerik değişene kadar saklanan değer */
    public static function remember(string $key, callable $make, int $seconds = 86400): mixed
    {
        $version = self::version();
        $saved = Cache::get($key);

        if (is_array($saved) && ($saved['v'] ?? null) === $version) {
            return $saved['d'];
        }

        $data = $make();
        Cache::put($key, ['v' => $version, 'd' => $data], $seconds);

        return $data;
    }
}
