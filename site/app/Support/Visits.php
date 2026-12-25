<?php

namespace App\Support;

use App\Models\Book;
use App\Models\BookSet;
use App\Models\Page;
use App\Models\Person;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\Series;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Throwable;

/**
 * Sitenin kendi ziyaret sayacı. Çerez bırakmaz, IP adresi saklamaz, kişi kişi kayıt tutmaz: yalnız günlük toplamları artırır.
 * Aynı kişiyi gün içinde bir kez saymak için kullanılan işaret, her gün değişen gizli bir anahtarla karıştırılır ve ertesi gün silinir.
 */
class Visits
{
    /** Sayfa adresi => içerik türü (App\Support\Links ile aynı adlar) */
    private const RECORDS = [
        'books.show' => ['kitap', Book::class], 'series.show' => ['seri', Series::class], 'sets.show' => ['set', BookSet::class], 'people.show' => ['kisi', Person::class],
        'posts.show' => ['yazi', Post::class], 'posts.category' => ['kategori', PostCategory::class], 'pages.show' => ['icerik', Page::class],
    ];

    private const SOURCES = [
        'google' => 'Google', 'bing' => 'Bing', 'yandex' => 'Yandex', 'duckduckgo' => 'DuckDuckGo', 'yahoo' => 'Yahoo', 'instagram' => 'Instagram', 'facebook' => 'Facebook', 'youtube' => 'YouTube',
        'linkedin' => 'LinkedIn', 'pinterest' => 'Pinterest', 'tiktok' => 'TikTok', 'twitter' => 'X', 'whatsapp' => 'WhatsApp', 'chatgpt' => 'ChatGPT', 'claude' => 'Claude', 'destekdukkan' => 'Destek Dükkan', 'destekmedyagrubu' => 'Destek Medya Grubu',
    ];

    public const DIRECT = 'Doğrudan';

    public static function record(Request $request): void
    {
        $path = (string) $request->input('yol');
        // Yöneticilerin kendi gezintisi sayılmaz
        if (Robots::is($request) || $request->user() || ! ($page = self::page($path))) {
            return;
        }
        $day = today()->toDateString();
        $source = self::source((string) $request->input('kaynak'), (string) $request->input('utm'), $request->getHost());

        $counts = [['sayfa', $page, self::first($request, $page)]];
        $newToday = self::first($request, 'site', $source);
        $counts[] = ['toplam', 'site', $newToday];
        if (preg_match('/^(kitap|set):/', $page)) {
            $counts[] = ['adim', 'urun', self::first($request, 'urun')]; // Satın Al raporu: kaç kişi bir ürün sayfasına baktı
        }
        if ($newToday) {
            $counts[] = ['kaynak', $source, true];
            $counts[] = ['cihaz', self::device((string) $request->userAgent()), true];
            $counts[] = ['dil', preg_match('~^/en(/|$)~', $path) ? 'en' : 'tr', true];
        }
        foreach ($counts as [$kind, $name, $new]) {
            DB::table('visit_counts')->upsert(
                [['day' => $day, 'kind' => $kind, 'name' => $name, 'views' => 1, 'visitors' => (int) $new]], ['day', 'kind', 'name'],
                ['views' => DB::raw('views + 1'), 'visitors' => DB::raw('visitors + '.(int) $new)],
            );
        }
    }

    /** Bu kişi bugün bunu ilk kez mi yapıyor? */
    public static function first(Request $request, string $what, ?string $source = null): bool
    {
        return DB::table('visit_marks')->insertOrIgnore(['day' => today()->toDateString(), 'mark' => self::mark($request, $what), 'source' => $source]) === 1;
    }

    /** Bu kişi bugün siteye nereden gelmiş; bilinmiyorsa boş */
    public static function sourceToday(Request $request): ?string
    {
        return DB::table('visit_marks')->where('day', today()->toDateString())->where('mark', self::mark($request, 'site'))->value('source');
    }

    private static function mark(Request $request, string $what): string
    {
        $salt = Cache::remember('ziyaret-anahtari.'.today()->toDateString(), now()->endOfDay(), fn () => bin2hex(random_bytes(16)));

        return substr(hash_hmac('sha256', implode('|', [$request->ip(), $request->userAgent(), $what]), $salt), 0, 32);
    }

    /** Eski günlerin işaretleri silinir; toplamlar kalır */
    public static function prune(): int
    {
        return DB::table('visit_marks')->where('day', '<', today()->toDateString())->delete();
    }

    /** "/kitaplar/vakvak" → "kitap:3". Yalnız sitede gerçekten var olan sayfalar sayılır. */
    public static function page(string $path): ?string
    {
        if (! str_starts_with($path, '/') || strlen($path) > 300) {
            return null;
        }
        try {
            $route = Route::getRoutes()->match(Request::create($path));
        } catch (Throwable) {
            return null;
        }
        if (! preg_match('/^(?:tr|en)\.(.+)$/', (string) $route->getName(), $m)) {
            return null;
        }
        if (! $record = self::RECORDS[$m[1]] ?? null) {
            return isset(Links::PAGES[$m[1]]) ? "sayfa:{$m[1]}" : null;
        }
        [$type, $class] = $record;
        $id = PageCache::remember("ziyaret.{$type}.".md5((string) $route->parameter('slug')), fn () => (match ($class) {
            PostCategory::class => $class::query(),
            Person::class => $class::listed(),
            default => $class::published(),
        })->where('slug', $route->parameter('slug'))->value('id'));

        return $id ? "{$type}:{$id}" : null;
    }

    private static function source(string $referrer, string $utm, string $own): string
    {
        if (preg_match('/^[\w.\- ]{2,40}$/u', trim($utm))) {
            $utm = mb_strtolower(trim($utm));

            return self::SOURCES[$utm] ?? mb_convert_case($utm, MB_CASE_TITLE);
        }
        $host = preg_replace('/^(www|m|l|lm|out|android-app)\./', '', strtolower(trim($referrer)));
        if ($host === '' || $host === preg_replace('/^www\./', '', $own) || ! preg_match('/^(?=.{4,100}$)([a-z0-9-]+\.)+[a-z]{2,}$/', $host)) {
            return self::DIRECT;
        }
        if ($host === 't.co' || $host === 'x.com') {
            return 'X';
        }
        foreach (array_reverse(explode('.', $host)) as $part) {
            if (isset(self::SOURCES[$part])) {
                return self::SOURCES[$part];
            }
        }

        return $host;
    }

    public static function device(string $agent): string
    {
        return match (true) {
            (bool) preg_match('/iPad|Tablet|PlayBook|Silk|Android(?!.*Mobile)/i', $agent) => 'Tablet',
            (bool) preg_match('/Mobi|iPhone|iPod|Android/i', $agent) => 'Telefon',
            default => 'Bilgisayar',
        };
    }
}
