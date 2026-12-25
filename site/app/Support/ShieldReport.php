<?php

namespace App\Support;

use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** "Güvenlik" ekranı: ne denendi, site ne yaptı, eksik bir önlem var mı? */
class ShieldReport
{
    /** Bir günde bu kadar hatalı giriş olağan değildir; ana panel uyarır */
    public const LOGIN_ALARM = 40;

    /** @var Collection<int, object{day: string, hour: int, kind: string, count: int}> */
    private Collection $rows;

    public function __construct()
    {
        $this->rows = DB::table('attack_counts')->where('day', '>=', today()->subDays(29)->toDateString())->get(['day', 'hour', 'kind', 'count']);
    }

    /** Son 24 saat, saat başlarına göre */
    public function lastDay(?string $kind = null): int
    {
        $since = now()->subHours(23)->startOfHour();

        return (int) $this->rows->filter(fn ($r) => ($kind === null || $r->kind === $kind) && today()->parse($r->day)->setTime((int) $r->hour, 0)->gte($since))->sum('count');
    }

    public function days(int $days, ?string $kind = null): int
    {
        $since = today()->subDays($days - 1)->toDateString();

        return (int) $this->rows->filter(fn ($r) => ($kind === null || $r->kind === $kind) && substr($r->day, 0, 10) >= $since)->sum('count');
    }

    /** @return Collection<int, array{ad: string, kisa: string, sayi: int}> Son 30 gün */
    public function series(): Collection
    {
        $sums = $this->rows->groupBy(fn ($r) => substr($r->day, 0, 10))->map->sum('count');

        return collect(range(29, 0))->map(function (int $back) use ($sums) {
            $day = today()->subDays($back)->locale('tr');

            return ['ad' => $day->isoFormat('D MMMM dddd'), 'kisa' => $day->isoFormat('D MMM'), 'sayi' => (int) ($sums[$day->toDateString()] ?? 0)];
        });
    }

    /** @return Collection<int, array{ad: string, ne: string, gun: int, ay: int}> En çok görülen önce */
    public function kinds(): Collection
    {
        return collect(Shield::KINDS)->map(fn (array $k, string $kind) => ['ad' => $k[0], 'ne' => $k[1], 'gun' => $this->lastDay($kind), 'ay' => $this->days(30, $kind)])->sortByDesc('ay')->values();
    }

    public static function alarm(): int
    {
        $wrong = (new self)->lastDay('giris');

        return $wrong >= self::LOGIN_ALARM ? $wrong : 0;
    }

    /**
     * Gerçek durumdan okunur; "bilgi" yalnız geliştirme bilgisayarında görünür.
     *
     * @return list<array{ad: string, not: string, durum: 'iyi'|'uyari'|'bilgi', url: ?string}>
     */
    public function checks(): array
    {
        $live = app()->isProduction();
        $people = User::where('is_active', true)->get();
        $noCode = $people->filter(fn (User $u) => blank($u->app_authentication_secret))->pluck('name');
        $temporary = $people->where('must_change_password', true)->pluck('name');
        $idle = $people->filter(fn (User $u) => ($u->last_login_at ?? $u->created_at)?->lt(now()->subDays(90)))->pluck('name');
        $admins = UserResource::getUrl();
        $row = fn (string $name, bool $ok, string $good, string $bad, ?string $url = null, bool $server = false) => ['ad' => $name, 'not' => $ok ? $good : ($server && ! $live ? 'Bu bilgisayarda kapalı, sitenin yayınlandığı sunucuda açık olmalı.' : $bad), 'durum' => $ok ? 'iyi' : ($server && ! $live ? 'bilgi' : 'uyari'), 'url' => $ok ? null : $url];

        $rows = [
            $row('Güvenli bağlantı (https)', str_starts_with((string) config('app.url'), 'https://'), 'Giriş bilgileri şifrelenerek gidiyor.', 'Giriş bilgileri şifresiz gidebilir. Siteyi kuran kişiye haber verin.', server: true),
            $row('Hata ayrıntıları gizli', ! config('app.debug'), 'Bir hata olursa ziyaretçi sitenin iç bilgilerini görmez.', 'Ziyaretçi sitenin iç bilgilerini görebilir. Siteyi kuran kişiye haber verin.', server: true),
            $row('İki adımlı giriş zorunlu', (bool) config('panel.two_factor_required'), 'Şifreyi ele geçiren biri telefondaki kod olmadan giremez.', 'Şifreyi ele geçiren biri panele girebilir. Siteyi kuran kişiye haber verin.', server: true),
            $row('Bütün yöneticiler iki adımlı girişi kurmuş', $noCode->isEmpty(), 'Kurmamış yönetici yok.', 'Henüz kurmayan: '.$noCode->join(', ').'.', $admins),
            $row('Geçici şifreyle duran hesap', $temporary->isEmpty(), 'Yok, herkes kendi şifresini belirlemiş.', 'Kendi şifresini belirlemeyen: '.$temporary->join(', ').'.', $admins),
            $row('Uzun süredir kullanılmayan hesap', $idle->isEmpty(), 'Yok.', 'Üç aydır girmeyen: '.$idle->join(', ').'. Artık çalışmıyorsa hesabını kapatın.', $admins),
        ];
        if (! $live && $rows[3]['durum'] === 'uyari') {
            $rows[3]['durum'] = 'bilgi'; // geliştirme bilgisayarında zorunlu değil
        }

        return $rows;
    }
}
