<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Cookie\CookieValuePrefix;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Throwable;

/**
 * Siteyi okuyan ya da form gönderen ziyaretçiye çerez bırakılmaz ve oturum açılmaz.
 * Oturum yalnız panelde ve JavaScript'i kapalı tarayıcıda form hatası gösterilirken gerekir.
 */
class NoSessionForVisitors
{
    public function handle(Request $request, Closure $next): mixed
    {
        // Sayfalar okunur, formlar ise JSON cevap alır; ikisi de oturum kullanmaz
        $light = in_array($request->getMethod(), ['GET', 'HEAD'], true) || $request->is('sayac') || $request->expectsJson();
        if ($light && ! $request->is('yonetim*', 'livewire*') && ! $this->hasOwnCookie($request)) {
            config(['session.driver' => 'array']);
            $response = $next($request);
            $response->headers->removeCookie(config('session.cookie'));

            return $response;
        }

        return $next($request);
    }

    /** Çerez gerçekten bu sitenin verdiği çerez mi? Uydurma çerezle her istekte yeni oturum kaydı açtırılamaz. */
    private function hasOwnCookie(Request $request): bool
    {
        $name = config('session.cookie');
        $value = $request->cookies->get($name);
        if (! is_string($value) || $value === '') {
            return false;
        }
        try {
            return CookieValuePrefix::validate($name, (string) Crypt::decryptString($value), Crypt::getAllKeys()) !== null;
        } catch (Throwable) {
            return false;
        }
    }
}
