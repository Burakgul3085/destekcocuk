<?php

namespace App\Http\Middleware;

use App\Support\PageCache;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/** Sorgusuz sayfalar hazır kopyadan sunulur. Güvenlik anahtarı (nonce) her ziyarette yenilenir. */
class CachePage
{
    private const NONCE = '__NONCE__';

    public function handle(Request $request, Closure $next): Response
    {
        if (! config('panel.page_cache') || ! $request->isMethod('GET') || $request->query->count() > 0) {
            return $next($request);
        }

        $key = 'sayfa:'.sha1($request->getSchemeAndHttpHost().'/'.$request->path());
        $version = PageCache::version();
        $saved = Cache::get($key);

        if (is_array($saved) && ($saved['v'] ?? null) === $version) {
            return response(str_replace(self::NONCE, (string) Vite::cspNonce(), $saved['d']))->header('X-Sayfa', 'hazir');
        }

        $response = $next($request);

        if ($response->getStatusCode() === 200 && str_contains((string) $response->headers->get('Content-Type', 'text/html'), 'text/html')) {
            Cache::put($key, ['v' => $version, 'd' => str_replace((string) Vite::cspNonce(), self::NONCE, (string) $response->getContent())], PageCache::lifetime());
        }

        return $response;
    }
}
