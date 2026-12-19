<?php

namespace App\Support;

use App\Models\BookSet;
use App\Models\Edition;
use App\Models\ShopClick;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/** Destek Dükkan bağlantıları ve Satın Al tıklama kaydı */
class Shop
{
    /** @var array<string, class-string<Model>> */
    public const TYPES = ['baski' => Edition::class, 'set' => BookSet::class];

    /** Satın Al yalnız izin verilen dükkan adresine gider; başka siteye yönlendirme yapılamaz */
    public static function isAllowed(?string $url): bool
    {
        $parts = parse_url((string) $url);

        return is_array($parts) && ($parts['scheme'] ?? '') === 'https' && ! isset($parts['user']) && ! isset($parts['port'])
            && in_array(strtolower($parts['host'] ?? ''), config('panel.shop_hosts'), true) && strlen($parts['path'] ?? '') > 1;
    }

    /** Dükkan'ın kendi raporunda da görünsün diye adrese kaynak bilgisi eklenir */
    public static function target(string $url, string $type): string
    {
        [$base, $hash] = array_pad(explode('#', $url, 2), 2, null);
        $utm = http_build_query(['utm_source' => 'destekcocuk', 'utm_medium' => 'referral', 'utm_campaign' => $type === 'set' ? 'set' : 'kitap']);

        return $base.(str_contains($base, '?') ? '&' : '?').$utm.($hash !== null ? "#{$hash}" : '');
    }

    public static function record(Request $request, Edition|BookSet $product): void
    {
        $agent = (string) $request->userAgent();
        $isRobot = $agent === '' || preg_match('/bot|crawl|spider|slurp|preview|facebookexternalhit|curl|wget|python|monitor/i', $agent);

        if ($isRobot || str_contains((string) $request->header('Sec-Purpose', $request->header('Purpose')), 'prefetch')) {
            return;
        }

        // Aynı kişinin art arda basması tek sayılır. Anahtar yarım dakika sonra silinir, kimlik bilgisi saklanmaz.
        $key = 'tik:'.hash('sha256', implode('|', [$request->ip(), $agent, $product::shopType(), $product->getKey()]));
        if (! Cache::add($key, 1, 30)) {
            return;
        }

        ShopClick::create([
            'product_type' => $product::shopType(), 'product_id' => $product->getKey(), 'title' => Str::limit($product->shopTitle(), 290),
            'stock' => $product->stock, 'locale' => app()->getLocale(),
        ]);
    }
}
