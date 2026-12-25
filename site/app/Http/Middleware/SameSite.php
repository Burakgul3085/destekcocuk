<?php

namespace App\Http\Middleware;

use App\Support\Shield;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sitedeki formlar yalnız sitenin kendi sayfasından gönderilebilir: başka bir site, ziyaretçinin tarayıcısını kullanıp onun adına gönderemez.
 * Ziyaretçiye çerez bırakılmadığı için jeton yerine tarayıcının kendi bildirdiği kaynak bilgisine bakılır.
 */
class SameSite
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('POST') && ! self::isOwn($request)) {
            Shield::noteOnce($request, 'yabanci');

            return $request->expectsJson() ? response()->json(['mesaj' => t('hata.yabanci')], 403) : response()->view('errors.403', status: 403);
        }

        return $next($request);
    }

    private static function isOwn(Request $request): bool
    {
        $fetch = $request->headers->get('Sec-Fetch-Site');
        $origin = $request->headers->get('Origin');
        if ($fetch === 'same-origin' || $fetch === 'none') {
            return true;
        }
        if ($origin !== null) {
            return strtolower((string) parse_url($origin, PHP_URL_HOST)) === strtolower($request->getHost());
        }

        // İkisi de yoksa çok eski bir tarayıcıdır; yalnız "başka siteden" dediği kesin olan geri çevrilir
        return $fetch === null;
    }
}
