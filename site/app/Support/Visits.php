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

    /** Bir ziyaretçinin gün içinde baktığı ayrı sayfa sayısı => raporda sayıldığı grup */
    public const DEPTHS = ['1' => 1, '2-3' => 2, '4-7' => 4, '8+' => 8];

    /** Ziyaretçinin yazdığı arama sözleri ve adresler listeyi şişirmesin: günde en çok bu kadar değişik kayıt */
    private const FREE_LIMIT = 300;

    /** Tek seferde sayılan en uzun süre; açık unutulan sayfa ortalamayı bozmasın */
    private const LONGEST = 1800;

    public static function record(Request $request): void
    {
        $path = (string) $request->input('yol');
        // Yöneticilerin kendi gezintisi sayılmaz
        if (Robots::is($request) || $request->user()) {
            return;
        }
        if ($request->has('ara')) {
            self::search($request, (string) $request->input('ara'), (int) $request->input('bulunan') > 0);

            return;
        }
        $page = self::page($path);
        if ($request->has('kayip')) {
            $page || self::missing($request, $path);

            return;
        }
        if (! $page) {
            return;
        }
        if ($request->has('sure')) {
            self::stayed($request, $page);

            return;
        }
        $source = self::source((string) $request->input('kaynak'), (string) $request->input('utm'), $request->getHost());

        $newPage = self::first($request, $page);
        $newToday = self::first($request, 'site', $source, 1);
        $hour = now()->format('H');
        $counts = [['sayfa', $page, $newPage], ['toplam', 'site', $newToday], ['saat', $hour, self::first($request, "saat-{$hour}")]];
        if (preg_match('/^(kitap|set):/', $page)) {
            $counts[] = ['adim', 'urun', self::first($request, 'urun')]; // Satın Al raporu: kaç kişi bir ürün sayfasına baktı
        }
        if ($newToday) {
            $counts[] = ['kaynak', $source, true];
            $counts[] = ['cihaz', self::device((string) $request->userAgent()), true];
            $counts[] = ['dil', preg_match('~^/en(/|$)~', $path) ? 'en' : 'tr', true];
            $counts[] = ['giris', $page, true];
            $counts[] = ['derinlik', '1', true];
        } elseif (($from = self::page((string) $request->input('once'))) && $from !== $page) {
            $counts[] = ['gecis', "{$from}>{$page}", false];
        }
        self::add($counts);
        if ($newPage && ! $newToday) {
            self::deeper($request);
        }
    }

    /** Ziyaretçi bir sayfaya daha baktı: günlük grubu değişiyorsa eskisinden düşülür, yenisine eklenir */
    private static function deeper(Request $request): void
    {
        DB::transaction(function () use ($request) {
            $mark = DB::table('visit_marks')->where('day', today()->toDateString())->where('mark', self::mark($request, 'site'));
            $pages = (int) $mark->clone()->lockForUpdate()->value('pages');
            // 0: işaret, bu ölçüm başlamadan önce konmuş
            if ($pages === 0 || $pages >= 65000) {
                return;
            }
            $mark->update(['pages' => $pages + 1]);
            if (($old = self::depth($pages)) !== $new = self::depth($pages + 1)) {
                DB::table('visit_counts')->where(['day' => today()->toDateString(), 'kind' => 'derinlik', 'name' => $old])->where('visitors', '>', 0)->decrement('visitors');
                self::add([['derinlik', $new, true]]);
            }
        }, 3);
    }

    private static function depth(int $pages): string
    {
        return (string) array_key_last(array_filter(self::DEPTHS, fn ($least) => $pages >= $least));
    }

    /** Tarayıcı, sayfa kapanırken ne kadar açık kaldığını söyler. Yalnız bugün gerçekten açılmış sayfa için geçerlidir. */
    private static function stayed(Request $request, string $page): void
    {
        $seconds = min(self::LONGEST, (int) $request->input('sure'));
        if ($seconds < 1 || ! DB::table('visit_marks')->where('day', today()->toDateString())->where('mark', self::mark($request, $page))->exists()) {
            return;
        }
        self::add([['sure', $page, false]], $seconds, $request->boolean('ilk'));
    }

    /** Arama sayfasında aranan söz. Kişiye ait olabilecek yazılar (e-posta, telefon) alınmaz. */
    private static function search(Request $request, string $text, bool $found): void
    {
        $text = trim((string) preg_replace('/\s+/u', ' ', $text));
        $text = mb_strtolower(strtr($text, ['I' => 'ı', 'İ' => 'i']));
        $digits = preg_match_all('/\d/', $text);
        if (! preg_match('/^[\pL\pN][\pL\pN \'’.,&!?\-]{1,49}$/u', $text) || ($digits > 6 && ! preg_match('/^97[89][\d\- ]{10,14}$/', $text))) {
            return;
        }
        self::free($request, $found ? 'arama' : 'aramayok', $text);
    }

    /** Sitede olmayan bir adres açılmak istendi */
    private static function missing(Request $request, string $path): void
    {
        $path = rawurldecode($path);
        if (preg_match('~^/[\pL\pN/_.\-]{1,118}$~u', $path) && ! preg_match('~\.(php|env|asp|aspx|xml|sql|zip|git)|/wp-|//|\d{7}~i', $path)) {
            self::free($request, 'kayip', $path);
        }
    }

    private static function free(Request $request, string $kind, string $name): void
    {
        $today = DB::table('visit_counts')->where('day', today()->toDateString())->where('kind', $kind);
        if ($today->clone()->where('name', $name)->exists() || $today->count() < self::FREE_LIMIT) {
            self::add([[$kind, $name, self::first($request, "{$kind}-{$name}")]]);
        }
    }

    /** Günün toplamları tek seferde artırılır @param list<array{0: string, 1: string, 2: bool}> $counts [tür, ad, bu kişi bugün ilk kez mi] */
    private static function add(array $counts, int $seconds = 0, bool $view = true): void
    {
        sort($counts); // hep aynı sırayla kilitlensin
        $day = today()->toDateString();
        $rows = array_map(fn ($c) => ['day' => $day, 'kind' => $c[0], 'name' => $c[1], 'views' => (int) $view, 'visitors' => (int) $c[2], 'seconds' => $seconds], $counts);
        DB::transaction(fn () => DB::table('visit_counts')->upsert($rows, ['day', 'kind', 'name'], [
            'views' => DB::raw('views + values(views)'), 'visitors' => DB::raw('visitors + values(visitors)'), 'seconds' => DB::raw('seconds + values(seconds)'),
        ]), 3);
    }

    /** Bu kişi bugün bunu ilk kez mi yapıyor? */
    public static function first(Request $request, string $what, ?string $source = null, int $pages = 0): bool
    {
        return DB::table('visit_marks')->insertOrIgnore(['day' => today()->toDateString(), 'mark' => self::mark($request, $what), 'source' => $source, 'pages' => $pages]) === 1;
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
