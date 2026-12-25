<?php

namespace App\Http\Middleware;

use App\Support\PageCache;
use App\Support\Shield;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/** Sorgusuz sayfalar hazır kopyadan sunulur. Güvenlik anahtarı (nonce) her ziyarette yenilenir. */
class CachePage
{
    private const NONCE = '__NONCE__';

    /** Reklam ve paylaşım bağlantılarının adrese eklediği, sayfayı değiştirmeyen bilgiler */
    private const TRACKING = '/^(?:utm_[a-z_]{1,20}|fbclid|gclid|gbraid|wbraid|msclkid|igshid|igsh|yclid|ttclid|mc_[ce]id|srsltid)$/';

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethod('GET')) {
            return $next($request);
        }
        $query = array_filter(array_keys($request->query->all()), fn ($name) => ! preg_match(self::TRACKING, (string) $name));
        // Aynı sayfa %6b gibi değişik yazımlarla açılabilir; yalnız düz yazılışının kopyası saklanır, disk doldurulamaz
        $plain = ! $query && preg_match('~^(?:/|[a-z0-9/\-]{1,250})$~', $request->path());
        $key = config('panel.page_cache') && $plain ? 'sayfa:'.sha1($request->getSchemeAndHttpHost().'/'.$request->path()) : null;
        $version = $key ? PageCache::version() : null;
        $saved = $key ? Cache::get($key) : null;
        if (is_array($saved) && ($saved['v'] ?? null) === $version) {
            return response(str_replace(self::NONCE, (string) Vite::cspNonce(), $saved['d']))->header('X-Sayfa', 'hazir');
        }
        if ($blocked = Shield::check($request, 'sayfa', Shield::PAGES)) {
            return $blocked;
        }
        if ($query && Shield::looksHostile((string) $request->server('QUERY_STRING'))) {
            Shield::noteOnce($request, 'kod');
        }
        $response = $next($request);
        if ($key && $request->query->count() === 0 && $response->getStatusCode() === 200 && str_contains((string) $response->headers->get('Content-Type', 'text/html'), 'text/html')) {
            Cache::put($key, ['v' => $version, 'd' => str_replace((string) Vite::cspNonce(), self::NONCE, (string) $response->getContent())], PageCache::lifetime());
        }

        return $response;
    }
}
