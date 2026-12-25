<?php

namespace App\Http\Middleware;

use App\Support\Settings;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $isPanel = $request->is('yonetim*', 'livewire*');
        $nonce = Vite::useCspNonce();
        $response = $next($request);

        // Panel çatısı (Livewire/Alpine) satır içi kod kullanır; herkese açık sayfalarda buna izin verilmez
        $csp = $isPanel
            ? "default-src 'self'; script-src 'self' 'unsafe-inline' 'unsafe-eval'; style-src 'self' 'unsafe-inline'; img-src 'self' data: blob:; font-src 'self' data:; worker-src 'self' blob:"
            : "default-src 'self'; script-src 'self' 'nonce-{$nonce}'; style-src 'self' 'nonce-{$nonce}'; style-src-attr 'unsafe-inline'; img-src 'self' data:; font-src 'self'; frame-src https://www.google.com";

        // Google Analytics girildiyse yalnız onun adreslerine izin verilir; ziyaretçi izin vermezse dosyası hiç yüklenmez
        $google = ! $isPanel && Settings::get('stats.ga') ? ' https://www.googletagmanager.com https://*.google-analytics.com https://*.analytics.google.com' : '';
        if ($google) {
            $csp = str_replace(["script-src 'self'", "img-src 'self' data:"], ["script-src 'self' https://www.googletagmanager.com", "img-src 'self' data:{$google}"], $csp);
        }

        $headers = [
            'Content-Security-Policy' => "{$csp}; connect-src 'self'{$google}; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'",
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'DENY',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=(), payment=(), usb=(), serial=(), bluetooth=()',
            'Cross-Origin-Opener-Policy' => 'same-origin',
            'X-Permitted-Cross-Domain-Policies' => 'none',
        ];
        if ($isPanel) {
            // Panel hiçbir arama motorunda çıkmasın; çıkış yaptıktan sonra "geri" tuşu eski ekranı göstermesin
            $headers['X-Robots-Tag'] = 'noindex, nofollow';
            if (! $response->headers->hasCacheControlDirective('public')) {
                $headers['Cache-Control'] = 'no-store, private';
            }
        }
        if ($request->isSecure()) {
            $headers['Strict-Transport-Security'] = 'max-age=31536000; includeSubDomains';
            $headers['Content-Security-Policy'] .= '; upgrade-insecure-requests';
        }

        if (! app()->hasDebugModeEnabled() || ! $response->isServerError()) {
            $response->headers->add($headers);
        }
        $response->headers->remove('X-Powered-By');
        if (! headers_sent()) {
            header_remove('X-Powered-By'); // PHP'nin kendi eklediği sürüm bilgisi
        }

        return $response;
    }
}
