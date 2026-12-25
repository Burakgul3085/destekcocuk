<?php

namespace App\Support;

use App\Models\Post;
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
        return Cache::memo()->rememberForever(self::VERSION, fn () => bin2hex(random_bytes(8)));
    }

    public static function flush(): void
    {
        Cache::memo()->forever(self::VERSION, bin2hex(random_bytes(8)));
    }

    /** Saniye: en çok bir gün; ileri tarihli blog yazısı varsa onun yayın anına kadar */
    public static function lifetime(): int
    {
        $next = Post::where('is_published', true)->where('published_at', '>', now())->min('published_at');

        return $next ? (int) max(1, min(86400, ceil(now()->diffInSeconds($next)))) : 86400;
    }

    /** İçerik değişene kadar saklanan değer */
    public static function remember(string $key, callable $make, int $seconds = 86400): mixed
    {
        $version = self::version();
        $saved = Cache::memo()->get($key);

        if (is_array($saved) && ($saved['v'] ?? null) === $version) {
            return $saved['d'];
        }

        $data = $make();
        Cache::memo()->put($key, ['v' => $version, 'd' => $data], min($seconds, self::lifetime()));

        return $data;
    }
}
