<?php

namespace App\Support;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Sitenin kalkanı: kimin ne kadar sık istek gönderebileceğini sınırlar ve şüpheli denemeleri sayar.
 * Kim olduğu saklanmaz: adres (IP) yalnız karıştırılmış hâliyle ve kısa süre, sınır için tutulur; sayımda hiç geçmez.
 */
class Shield
{
    /** Hazır kopyadan sunulamayan sayfalar (süzgeç, arama, bulunmayan adres): bir adresten dakikada */
    public const PAGES = 180;

    /** Panel: aynı ofisten birkaç kişi birlikte çalışabilir, büyük kitap yüklemesi yüzlerce istek yapar */
    public const PANEL = 900;

    /** Sayımların saklandığı gün */
    public const DAYS = 90;

    /** @var array<string, array{0: string, 1: string}> tür => [panelde görünen ad, sitenin ne yaptığı] */
    public const KINDS = [
        'giris' => ['Hatalı panel girişi', 'Şifre ya da e-posta yanlıştı, içeri alınmadı.'],
        'kilit' => ['Çok fazla giriş denemesi', 'Art arda yanlış deneyen bir süre bekletildi.'],
        'sifre' => ['Onay şifresi yanlış', 'Panelde önemli bir işlem için sorulan şifre tutmadı, işlem yapılmadı.'],
        'yetki' => ['Yetkisiz ekran denemesi', 'Giriş yapmış biri yetkisi olmayan bir ekranı ya da işlemi istedi, izin verilmedi.'],
        'tarama' => ['Açık arayan robot', 'Sitede olmayan bilinen açık adresleri yokladı, hiçbir şey bulamadı.'],
        'kod' => ['Zararlı kod denemesi', 'Adrese ya da aramaya kod yazıldı. Yazı olarak işlendi, çalışmadı.'],
        'yabanci' => ['Başka siteden gönderim', 'Başka bir site, ziyaretçi adına form göndermeye çalıştı. Kabul edilmedi.'],
        'hiz' => ['Çok sık istek', 'Kısa sürede çok fazla istek gönderen bir süre bekletildi.'],
        'robot' => ['Form dolduran robot', 'İnsanların görmediği kutuyu doldurdu, gönderdiği kaydedilmedi.'],
        'dosya' => ['Kabul edilmeyen dosya', 'PDF, Word ya da JPG olmayan bir dosya yüklenmek istendi, alınmadı.'],
    ];

    /** Saldırı araçlarının yokladığı adresler; sitede hiçbiri yok */
    private const SCAN = '~\.(?:php\d?|phtml|env|git|svn|aspx?|jsp|cgi|sql|bak|old|ini|ya?ml|log|zip|tar|gz|7z|pem|key)(?:$|[/.\~])|/(?:wp-|wordpress|phpmyadmin|pma|admin(?:er|istrator)?$|cgi-bin|vendor/|\.well-known/.*\.php|_ignition|telescope|actuator|solr|boaform|etc/passwd|\.aws|\.ssh|\.vscode|\.ds_store)|\.\./~i';

    /** Sorguda görülünce sayılan kod parçaları; engellemek için değil, haber vermek için: site bunları zaten yazı olarak işler */
    private const CODE = '~<\s*(?:script|img|svg|iframe|object|body)\b|javascript:|\bon(?:error|load|mouseover)\s*=|\bunion\b.{1,40}\bselect\b|\b(?:sleep|benchmark|extractvalue|updatexml)\s*\(|information_schema|\bor\b\s+[\'"]?\d+[\'"]?\s*=\s*[\'"]?\d|\.\./\.\./|php://|\$\{jndi:|\{\{.*\}\}|\bxp_cmdshell\b~i';

    /** Sınırlar için kimlik. IPv6'da bir kişi milyarlarca adres kullanabildiğinden ev bağlantısının tamamı (/64) tek sayılır. */
    public static function who(Request $request): string
    {
        $ip = (string) $request->ip();
        $raw = @inet_pton($ip);
        if ($raw !== false && strlen($raw) === 16) {
            // ::ffff:1.2.3.4 gerçekte IPv4 adresidir
            $ip = str_starts_with($raw, str_repeat("\0", 10)."\xff\xff") ? (string) inet_ntop(substr($raw, 12)) : bin2hex(substr($raw, 0, 8));
        }

        return hash('sha256', $ip);
    }

    public static function limits(): void
    {
        $limit = fn (string $name, int $perMinute) => RateLimiter::for($name, fn (Request $request) => Limit::perMinute($perMinute)->by($name.':'.self::who($request))
            ->response(fn (Request $request, array $headers) => self::slowDown($request)->withHeaders($headers)));
        $limit('gonderim', 30);
        $limit('arama', 120);
        $limit('satinal', 60);
        $limit('sayac', 240);
        $limit('dosyalar', 60);
        $limit('yukleme', 300);
    }

    /** Bu adresin hakkı kaldı mı? Kalmadıysa verilecek cevap */
    public static function check(Request $request, string $name, int $perMinute): ?Response
    {
        $key = "kalkan:{$name}:".self::who($request);
        if (RateLimiter::tooManyAttempts($key, $perMinute)) {
            return self::slowDown($request)->withHeaders(['Retry-After' => max(1, RateLimiter::availableIn($key))]);
        }
        RateLimiter::hit($key, 60);

        return null;
    }

    public static function slowDown(Request $request): \Illuminate\Http\Response|JsonResponse
    {
        self::noteOnce($request, 'hiz');
        $message = t('hata.yavas');

        return $request->expectsJson() || $request->hasHeader('X-Livewire') ? response()->json(['mesaj' => $message, 'message' => $message], 429) : response()->view('errors.429', status: 429);
    }

    /** Bulunmayan adres bir saldırı aracının yokladığı adres mi? */
    public static function isScan(string $path): bool
    {
        return (bool) preg_match(self::SCAN, '/'.ltrim(rawurldecode(mb_strcut($path, 0, 500)), '/'));
    }

    public static function looksHostile(string $query): bool
    {
        return $query !== '' && preg_match(self::CODE, urldecode(mb_strcut($query, 0, 2000))) === 1;
    }

    /** Şüpheli denemeyi sayar. Yalnız gün, saat ve tür yazılır. */
    public static function note(string $kind): void
    {
        try {
            DB::table('attack_counts')->upsert([['day' => today()->toDateString(), 'hour' => (int) now()->format('G'), 'kind' => $kind, 'count' => 1]], ['day', 'hour', 'kind'], ['count' => DB::raw('`count` + 1')]);
        } catch (Throwable $e) {
            report($e); // sayaç bozulsa bile site çalışır
        }
    }

    /** Aynı adresin art arda denemeleri dakikada bir kez sayılır; saldırı sırasında veritabanı yorulmaz */
    public static function noteOnce(Request $request, string $kind): void
    {
        if (Cache::add("kalkan-sayim:{$kind}:".self::who($request), 1, 60)) {
            self::note($kind);
        }
    }

    public static function prune(): int
    {
        return DB::table('attack_counts')->where('day', '<', today()->subDays(self::DAYS)->toDateString())->delete();
    }
}
