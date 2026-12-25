<?php

namespace App\Support;

use App\Models\ActivityLog;
use App\Models\Book;
use App\Models\Edition;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/** İşlem günlüğünü süper yöneticinin okuyacağı hâle getirir: kim, hangi bölümde, neyi neyle değiştirdi. */
class ActivityReader
{
    public const SUMMARY_DAYS = 30;

    /** işlem => [adı, rengi, simgesi] */
    public const EVENTS = [
        'created' => ['Ekledi', 'ekle', Heroicon::Plus], 'updated' => ['Değiştirdi', 'degis', Heroicon::PencilSquare],
        'deleted' => ['Çöpe attı', 'sil', Heroicon::Trash], 'purged' => ['Kalıcı sildi', 'sil', Heroicon::XMark], 'restored' => ['Geri yükledi', 'ekle', Heroicon::ArrowUturnLeft],
        'login' => ['Giriş', 'giris', Heroicon::ArrowRightEndOnRectangle], 'logout' => ['Çıkış', 'giris', Heroicon::ArrowLeftStartOnRectangle], 'login_failed' => ['Başarısız giriş', 'sil', Heroicon::ExclamationTriangle],
        ActivityLog::CLEARED => ['Günlük temizliği', 'sil', Heroicon::ArchiveBoxXMark],
    ];

    /** bölüm => [adı, içindeki kayıt türleri] */
    public const AREAS = [
        'kitap' => ['Kitaplar', ['book', 'edition', 'series', 'book_set', 'age_group', 'genre']],
        'kisi' => ['Yazar, çizer ve çevirmenler', ['person']],
        'blog' => ['Blog', ['post', 'post_category']],
        'yorum' => ['Yorumlar', ['comment']],
        'gorsel' => ['Görseller', ['media']],
        'basvuru' => ['Formlar ve başvurular', ['form', 'form_submission']],
        'bulten' => ['Bülten', ['newsletter', 'subscriber']],
        'site' => ['Sayfalar, menüler ve ayarlar', ['page', 'menu_item', 'home_section', 'ui_text', 'redirect', 'mail_account']],
        'yonetici' => ['Yöneticiler ve girişler', ['user']],
    ];

    private const ENTRY = ['login', 'logout', 'login_failed', ActivityLog::CLEARED];

    public static function area(ActivityLog $log): string
    {
        $key = collect(self::AREAS)->search(fn ($area) => in_array($log->subject_type, $area[1], true));

        return self::AREAS[$key ?: (in_array($log->event, self::ENTRY, true) ? 'yonetici' : 'site')][0];
    }

    public static function inArea(Builder $query, string $key): Builder
    {
        return $query->where(fn (Builder $q) => $q->whereIn('subject_type', self::AREAS[$key][1] ?? [])
            ->when($key === 'yonetici', fn ($q) => $q->orWhereIn('event', self::ENTRY))
            ->when($key === 'site', fn ($q) => $q->orWhere(fn ($q) => $q->whereNull('subject_type')->whereNotIn('event', self::ENTRY))));
    }

    /** Cümlenin öznesiz hâli: adı zaten yanında yazar */
    public static function what(ActivityLog $log): string
    {
        $text = Str::chopStart($log->sentence, "{$log->user_name}, ");

        return mb_strtoupper(strtr(mb_substr($text, 0, 1), ['i' => 'İ'])).mb_substr($text, 1);
    }

    /** @return list<array{alan: string, eski: ?string, yeni: ?string}> boş kalan taraf null */
    public static function changes(ActivityLog $log): array
    {
        $tidy = fn (string $field, string $value) => match (true) {
            $value === 'boş' => null,
            is_numeric($value) && str_contains(mb_strtolower($field), 'fiyat') => tl($value),
            $field === 'Dil' => ['tr' => 'Türkçe', 'en' => 'İngilizce'][$value] ?? $value,
            default => $value,
        };

        return collect($log->changes)->map(fn ($c) => ['alan' => $c['alan'], 'eski' => $tidy($c['alan'], (string) $c['eski']), 'yeni' => $tidy($c['alan'], (string) $c['yeni'])])->all();
    }

    /** İki yazının farklı kelimelerini işaretler @return array{0: HtmlString, 1: HtmlString} */
    public static function marked(string $old, string $new): array
    {
        [$a, $b] = [explode(' ', $old), explode(' ', $new)];
        for ($start = 0; $start < min(count($a), count($b)) && $a[$start] === $b[$start]; $start++);
        for ($end = 0; $end < min(count($a), count($b)) - $start && $a[count($a) - 1 - $end] === $b[count($b) - 1 - $end]; $end++);
        $draw = function (array $words) use ($start, $end) {
            $middle = implode(' ', array_slice($words, $start, count($words) - $start - $end));
            $parts = [e(implode(' ', array_slice($words, 0, $start))), $middle === '' ? '' : '<mark>'.e($middle).'</mark>', $end ? e(implode(' ', array_slice($words, -$end))) : ''];

            return new HtmlString(implode(' ', array_filter($parts, fn ($p) => $p !== '')));
        };

        return $start + $end ? [$draw($a), $draw($b)] : [new HtmlString(e($old)), new HtmlString(e($new))];
    }

    public static function day(Carbon $date): string
    {
        return match (true) {
            $date->isToday() => 'Bugün', $date->isYesterday() => 'Dün',
            default => $date->locale('tr')->isoFormat($date->isCurrentYear() ? 'D MMMM' : 'D MMMM YYYY'),
        };
    }

    public static function moment(Carbon $date): string
    {
        return self::day($date).' '.$date->format('H.i');
    }

    /** Kaydın panelde açılacağı yer; silinmişse yok */
    public static function url(ActivityLog $log): ?string
    {
        $class = $log->subject_type ? 'App\\Models\\'.Str::studly($log->subject_type) : null;
        $record = $class && class_exists($class) ? $class::find($log->subject_id) : null;
        if ($record instanceof Edition) {
            $record = Book::find($record->book_id);
        }
        $resource = $record ? Filament::getModelResource($record) : null;
        if (! $resource || ! $resource::canAccess()) {
            return null;
        }
        $page = collect(['edit', 'view'])->first(fn ($p) => $resource::hasPage($p));

        return $page ? $resource::getUrl($page, ['record' => $record]) : $resource::getUrl('index');
    }

    /** "Kim" süzgecinin seçenekleri: yöneticiler ve hesabı olmayanlar (Sistem, Ziyaretçi, hesabı tamamen silinenler) @return array<string, string> */
    public static function people(): array
    {
        return User::withTrashed()->orderBy('name')->pluck('name', 'id')->all()
            + ActivityLog::whereNull('user_id')->distinct()->orderBy('user_name')->pluck('user_name')->mapWithKeys(fn ($name) => ["ad:{$name}" => $name])->all();
    }

    public static function byPerson(Builder $query, string $who): Builder
    {
        return str_starts_with($who, 'ad:') ? $query->whereNull('user_id')->where('user_name', substr($who, 3)) : $query->where('user_id', $who);
    }

    /** Son 30 günde kim ne kadar iş yaptı @return Collection<int, array{kim: string, ad: string, yetki: string, son: string, ekleme: int, degisiklik: int, silme: int}> */
    public static function summary(): Collection
    {
        $rows = ActivityLog::query()->where('created_at', '>=', now()->subDays(self::SUMMARY_DAYS)->startOfDay())
            ->selectRaw("user_id, IF(user_id IS NULL, user_name, '') AS adsiz, MAX(created_at) AS son, SUM(event IN ('created', 'restored')) AS ekleme, SUM(event = 'updated') AS degisiklik, SUM(event IN ('deleted', 'purged')) AS silme")
            ->groupByRaw("user_id, IF(user_id IS NULL, user_name, '')")->orderByRaw('user_id IS NULL, MAX(id) DESC')->toBase()->get();
        $users = User::withTrashed()->findMany($rows->pluck('user_id')->filter())->keyBy('id');

        return $rows->map(function ($row) use ($users) {
            $user = $users[$row->user_id ?? 0] ?? null;

            return ['kim' => $user ? (string) $user->id : "ad:{$row->adsiz}", 'ad' => $user?->name ?? $row->adsiz, 'yetki' => $user ? ($user->trashed() ? 'Hesabı silinmiş' : ($user->is_active ? $user->role->getLabel() : 'Hesabı kapalı')) : self::nobody($row->adsiz),
                'son' => self::moment(Carbon::parse($row->son)), 'ekleme' => (int) $row->ekleme, 'degisiklik' => (int) $row->degisiklik, 'silme' => (int) $row->silme];
        });
    }

    public static function nobody(string $name): string
    {
        return ['Sistem' => 'Panele girilmeden yapılan işlemler', 'Ziyaretçi' => 'Sitedeki okur'][$name] ?? 'Hesabı silinmiş';
    }

    /** Baş harfler ve kişiye hep aynı kalan renk @return array{harf: string, ton: int} */
    public static function badge(string $name): array
    {
        $letters = collect(preg_split('/\s+/u', trim($name)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(strtr(mb_substr($w, 0, 1), ['i' => 'İ', 'ı' => 'I'])))->implode('');

        return ['harf' => $letters, 'ton' => crc32($name) % 6];
    }
}
