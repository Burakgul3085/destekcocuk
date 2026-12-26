<?php

namespace App\Support;

use App\Models\Book;
use App\Models\BookSet;
use App\Models\Colouring;
use App\Models\Comment;
use App\Models\FormSubmission;
use App\Models\Page;
use App\Models\Person;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\Redirect;
use App\Models\Series;
use App\Models\ShopClick;
use App\Models\Subscriber;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Ziyaretlerin özeti. Ziyaretçi, gün içinde bir kez sayılan kişidir; ertesi gün gelirse yeniden sayılır. */
class VisitReport extends PeriodReport
{
    public const TYPES = ['sayfa' => 'Site sayfası', 'kitap' => 'Kitap', 'yazi' => 'Blog yazısı', 'seri' => 'Seri', 'set' => 'Set', 'boyama' => 'Boyama resmi', 'kisi' => 'Yazar ya da çizer', 'kategori' => 'Blog kategorisi', 'icerik' => 'Sayfa'];

    public const MODELS = ['kitap' => Book::class, 'yazi' => Post::class, 'seri' => Series::class, 'set' => BookSet::class, 'boyama' => Colouring::class, 'kisi' => Person::class, 'kategori' => PostCategory::class, 'icerik' => Page::class];

    /** Kapak ya da fotoğrafın bulunduğu ilişki */
    private const PICTURES = ['kitap' => 'visibleEditions.front', 'yazi' => 'cover', 'set' => 'cover', 'kisi' => 'photo'];

    private const DEPTHS = ['1' => 'Yalnız 1 sayfa', '2-3' => '2–3 sayfa', '4-7' => '4–7 sayfa', '8+' => '8 ve daha çok'];

    /** Geldiği yer => hangi yoldan geldiği; burada olmayanlar "Başka siteler" */
    private const CHANNELS = [
        'Arama motoru' => ['Google', 'Bing', 'Yandex', 'DuckDuckGo', 'Yahoo'], 'Sosyal medya' => ['Instagram', 'Facebook', 'YouTube', 'LinkedIn', 'Pinterest', 'TikTok', 'X', 'WhatsApp'],
        'Yapay zekâ' => ['ChatGPT', 'Claude'], 'Doğrudan' => [Visits::DIRECT], 'Grubun siteleri' => ['Destek Dükkan', 'Destek Medya Grubu'],
    ];

    /** @return array{ziyaretci: int, goruntuleme: int, onceki: int, onceki_goruntuleme: int, sure: ?float, olcum: int, tek: ?float} */
    public function totals(): array
    {
        return once(function () {
            $sum = fn (self $report) => $report->query('toplam')->selectRaw('coalesce(sum(visitors), 0) as z, coalesce(sum(views), 0) as g')->first();
            [$now, $before] = [$sum($this), $sum($this->previous())];
            $time = $this->query('sure')->selectRaw('coalesce(sum(seconds), 0) as s, coalesce(sum(views), 0) as n')->first();
            $depth = $this->depth();

            return ['ziyaretci' => (int) $now->z, 'goruntuleme' => (int) $now->g, 'onceki' => (int) $before->z, 'onceki_goruntuleme' => (int) $before->g,
                'sure' => $time->n > 0 ? (float) ($time->s / $time->n) : null, 'olcum' => (int) $time->n, 'tek' => $depth->isEmpty() ? null : (float) ($depth->firstWhere('ad', self::DEPTHS['1'])['pay'] ?? 0)];
        });
    }

    /** @param 'visitors'|'views' $what @return Collection<int, array{ad: string, kisa: string, tarih: CarbonImmutable, sayi: int}> */
    public function series(string $what = 'visitors', ?string $page = null): Collection
    {
        $column = $what === 'views' ? 'views' : 'visitors';

        return $this->fill($this->query($page ? 'sayfa' : 'toplam')->when($page, fn ($q) => $q->where('name', $page))
            ->selectRaw(($this->daily() ? 'day as d' : "date_format(day, '%Y-%m') as d").", sum({$column}) as n")->groupBy('d')->pluck('n', 'd'));
    }

    /** O saatte sitede olan kişi @return list<list<int>> 7 gün (pazartesi ilk) × 24 saat */
    public function hours(): array
    {
        return once(function () {
            $grid = array_fill(0, 7, array_fill(0, 24, 0));
            foreach ($this->query('saat')->selectRaw('weekday(day) as g, name, sum(visitors) as n')->groupBy('g', 'name')->get() as $row) {
                $grid[$row->g][(int) $row->name] = (int) $row->n;
            }

            return $grid;
        });
    }

    /** @return Collection<int, array{ad: string, sayi: int, kez: int, ortalama: float}> */
    public function weekdays(): Collection
    {
        return once(fn () => $this->averages($this->query('toplam')->selectRaw('weekday(day) as g, sum(visitors) as n')->groupBy('g')->pluck('n', 'g')->all()));
    }

    /** @param 'kaynak'|'cihaz'|'dil' $kind @return Collection<int, array{ad: string, sayi: int, pay: float}> Çoktan aza; uzun liste "Diğer" ile biter */
    public function split(string $kind, int $limit = 8): Collection
    {
        return $this->shares($this->sources($kind)->mapWithKeys(fn ($n, $name) => [['tr' => 'Türkçe site', 'en' => 'İngilizce site'][$name] ?? (string) $name => $n]), $limit);
    }

    /** Arama motorundan mı, sosyal medyadan mı, doğrudan mı @return Collection<int, array{ad: string, sayi: int, pay: float}> */
    public function channels(): Collection
    {
        $counts = [];
        foreach ($this->sources('kaynak') as $name => $n) {
            $channel = array_key_first(array_filter(self::CHANNELS, fn ($names) => in_array($name, $names, true))) ?? 'Başka siteler';
            $counts[$channel] = ($counts[$channel] ?? 0) + $n;
        }

        return $this->shares(collect($counts)->sortDesc(), 6);
    }

    /** Bir günde kaç ayrı sayfaya bakmışlar; azdan çoğa sıralı @return Collection<int, array{ad: string, sayi: int, pay: float}> */
    public function depth(): Collection
    {
        return once(function () {
            $rows = $this->query('derinlik')->selectRaw('name, sum(visitors) as n')->groupBy('name')->pluck('n', 'name');

            return $this->shares(collect(self::DEPTHS)->mapWithKeys(fn ($label, $key) => [$label => (int) ($rows[$key] ?? 0)])->filter(), 4);
        });
    }

    /** Siteye ilk hangi sayfadan girmişler @return Collection<int, array{ad: string, sayi: int, pay: float}> */
    public function landings(int $limit = 8): Collection
    {
        return $this->named($this->query('giris')->selectRaw('name, sum(visitors) as n')->groupBy('name')->orderByDesc('n')->orderBy('name')->pluck('n', 'name'), $limit);
    }

    /** Bu sayfaya sitenin hangi sayfasından geçmişler ya da buradan nereye gitmişler @return Collection<int, array{ad: string, sayi: int, pay: float}> */
    public function moves(string $page, bool $to, int $limit = 6): Collection
    {
        $rows = $this->query('gecis')->whereRaw("substring_index(name, '>', ?) = ?", [$to ? -1 : 1, $page])
            ->selectRaw("substring_index(name, '>', ?) as sayfa, sum(views) as n", [$to ? 1 : -1])->groupBy('sayfa')->orderByDesc('n')->orderBy('sayfa')->pluck('n', 'sayfa');

        return $this->named($rows, $limit);
    }

    /** Sitedeki en çok izlenen geçişler @return Collection<int, array{ad: string, sayi: int, pay: float}> */
    public function paths(int $limit = 20): Collection
    {
        $rows = $this->query('gecis')->selectRaw('name, sum(views) as n')->groupBy('name')->orderByDesc('n')->orderBy('name')->pluck('n', 'name');
        $total = max(1, $rows->sum());
        $rows = $rows->take($limit);
        $names = self::names($rows->keys()->flatMap(fn ($k) => explode('>', $k))->unique()->values());

        return $rows->map(fn ($n, $key) => ['ad' => implode(' → ', array_map(fn ($k) => $names[$k], explode('>', $key))), 'sayi' => (int) $n, 'pay' => round($n / $total * 100, 1)])->values();
    }

    /** Sitede aranan sözler @return Collection<int, array{ad: string, sayi: int, bulundu: bool}> */
    public function searches(int $limit = 10, ?bool $found = null): Collection
    {
        return DB::table('visit_counts')->whereIn('kind', $found === null ? ['arama', 'aramayok'] : [$found ? 'arama' : 'aramayok'])->whereBetween('day', $this->range())
            ->selectRaw('name, sum(views) as n, max(concat(day, kind)) as son')->groupBy('name')->orderByDesc('n')->orderBy('name')->limit($limit)->get()
            // Aynı söz önce bulunmayıp sonra bulunduysa son durumu geçerlidir
            ->map(fn ($r) => ['ad' => $r->name, 'sayi' => (int) $r->n, 'bulundu' => ! str_ends_with($r->son, 'yok')]);
    }

    /** Açılmak istenip bulunamayan adresler @return Collection<int, array{ad: string, sayi: int, duzeldi: bool}> */
    public function missing(int $limit = 10): Collection
    {
        $rows = $this->query('kayip')->selectRaw('name, sum(views) as n')->groupBy('name')->orderByDesc('n')->orderBy('name')->limit($limit)->get();
        $fixed = Redirect::whereIn('path', $rows->pluck('name'))->pluck('path')->flip();

        return $rows->map(fn ($r) => ['ad' => $r->name, 'sayi' => (int) $r->n, 'duzeldi' => $fixed->has($r->name) || Visits::page($r->name) !== null]);
    }

    /** Ziyaretlerin nelere dönüştüğü @return list<array{ad: string, sayi: int, onceki: int}> */
    public function results(): array
    {
        $before = $this->previous();
        $count = fn (string $class, string $column = 'created_at') => array_map(
            fn (self $r) => $class::query()->where($column, '>=', $r->from->startOfDay())->where($column, '<', $r->to->addDay()->startOfDay())->count(), [$this, $before]);

        return array_map(fn ($name, $n) => ['ad' => $name, 'sayi' => $n[0], 'onceki' => $n[1]], ['Satın Al tıklaması', 'Form başvurusu', 'Onaylanan bülten üyeliği', 'Yazılan yorum'],
            [$count(ShopClick::class), $count(FormSubmission::class), $count(Subscriber::class, 'confirmed_at'), $count(Comment::class)]);
    }

    /** @return Collection<string, array<string, mixed>> Çok bakılandan aza; kitaplarda Satın Al tıklamasıyla birlikte */
    public function pages(?string $type = null, ?int $limit = null): Collection
    {
        return once(function () use ($type, $limit) {
            $rows = $this->query('sayfa')->when($type, fn ($q) => $q->where('name', 'like', "{$type}:%"))
                ->selectRaw('name, sum(visitors) as z, sum(views) as g')->groupBy('name')->orderByDesc('g')->orderBy('name')->when($limit, fn ($q) => $q->limit($limit))->get();
            $before = $this->previous()->query('sayfa')->whereIn('name', $rows->pluck('name'))->selectRaw('name, sum(visitors) as z')->groupBy('name')->pluck('z', 'name');
            $times = $this->query('sure')->whereIn('name', $rows->pluck('name'))->selectRaw('name, sum(seconds) / greatest(1, sum(views)) as s')->groupBy('name')->pluck('s', 'name');
            $records = self::records($rows->pluck('name'));
            $clicks = $rows->contains(fn ($r) => str_starts_with($r->name, 'kitap:') || str_starts_with($r->name, 'set:')) ? (new ClickReport($this->from, $this->to))->products() : collect();
            $clicks = ['kitap' => $clicks->whereNotNull('kitap')->groupBy('kitap')->map->sum('sayi'), 'set' => $clicks->whereNotNull('set')->groupBy('set')->map->sum('sayi')];

            return $rows->mapWithKeys(function ($row) use ($records, $clicks, $before, $times) {
                [$t, $key] = explode(':', $row->name, 2);
                $record = $records[$row->name] ?? null;

                return [$row->name => [
                    'anahtar' => $row->name, 'ad' => $t === 'sayfa' ? (Links::PAGES[$key] ?? $key) : ($record?->activityTitle() ?? 'Silinmiş içerik'), 'tur' => $t, 'numara' => $key, 'silindi' => $t !== 'sayfa' && ($record === null || $record->trashed()),
                    'ziyaretci' => (int) $row->z, 'goruntuleme' => (int) $row->g, 'onceki' => (int) ($before[$row->name] ?? 0), 'sure' => isset($times[$row->name]) ? (float) $times[$row->name] : null,
                    'tiklama' => isset($clicks[$t]) ? (int) ($clicks[$t][(int) $key] ?? 0) : null,
                ]];
            });
        });
    }

    /** Satırlara kapak ya da fotoğraf eklenir @param Collection<array-key, array<string, mixed>> $rows @return Collection<array-key, array<string, mixed>> */
    public static function withPictures(Collection $rows): Collection
    {
        $records = self::records($rows->pluck('anahtar'), true);

        return $rows->map(function ($row) use ($records) {
            $record = $records[$row['anahtar']] ?? null;
            $picture = match (true) {
                $record instanceof Book => $record->visibleEditions->first()?->front,
                $record instanceof Person => $record->photo,
                $record instanceof Post, $record instanceof BookSet => $record->cover,
                default => null,
            };

            return $row + ['kapak' => $record instanceof Colouring ? $record->url($record->has_sample ? 'kucuk-renkli' : 'kucuk') : $picture?->url(160)];
        });
    }

    /** "sayfa:home" → "Ana sayfa", "yazi:12" → "Blog yazısı: …" @param Collection<int, string> $keys @return Collection<string, string> */
    public static function names(Collection $keys): Collection
    {
        $records = self::records($keys);

        return $keys->mapWithKeys(function ($key) use ($records) {
            [$type, $id] = explode(':', $key, 2) + [1 => ''];

            return [$key => match ($type) {
                'dis' => 'Siteye bu sayfadan girenler',
                'sayfa' => $id === 'search' ? 'Arama sonuçları' : (Links::PAGES[$id] ?? $id),
                default => (self::TYPES[$type] ?? $type).': '.(($records[$key] ?? null)?->activityTitle() ?? 'silinmiş'),
            }];
        });
    }

    /** Yeni bilgiler bu aralığın ortasında toplanmaya başladıysa o gün; hiç toplanmadıysa ya da aralığın tamamı ölçülüyse null */
    public function started(): ?CarbonImmutable
    {
        return once(function () {
            $first = DB::table('visit_counts')->where('kind', 'saat')->min('day');

            return $first && $first > $this->from->toDateString() && $first <= $this->to->toDateString() ? CarbonImmutable::parse($first) : null;
        });
    }

    /** Rakamların ne söylediği; yalnız verinin gerçekten gösterdiği yazılır @return list<array{tur: string, baslik: string, metin: string}> */
    public function findings(): array
    {
        $t = $this->totals();
        if (! $t['ziyaretci']) {
            return [];
        }
        $out = [];
        $add = function (string $kind, string $title, string $text) use (&$out) {
            $out[] = ['tur' => $kind, 'baslik' => $title, 'metin' => $text];
        };
        $n = fn (int|float $v, int $d = 0) => number_format($v, $d, ',', '.');
        $diff = $t['ziyaretci'] - $t['onceki'];
        $before = "Önceki {$n($this->days())} günde {$n($t['onceki'])}, bu dönemde {$n($t['ziyaretci'])} ziyaretçi var.";
        match (true) {
            $t['onceki'] === 0 => $add('artti', 'İlk ziyaretler geldi', 'Önceki dönemde hiç ziyaret sayılmamış.'),
            $diff > 0 => $add('artti', "Ziyaretçi {$n($diff)} arttı", $before),
            $diff < 0 => $add('azaldi', "Ziyaretçi {$n(-$diff)} azaldı", $before),
            default => $add('ayni', 'Ziyaretçi sayısı değişmedi', $before),
        };
        $enough = $t['ziyaretci'] >= self::ENOUGH;
        $live = $this->pages()->where('silindi', false)->whereIn('tur', ['kitap', 'yazi', 'set', 'seri', 'kisi']);
        if ($top = $live->sortByDesc('ziyaretci')->first()) {
            $add('yildiz', "En çok ilgi gören: {$top['ad']}", self::TYPES[$top['tur']].". {$n($top['ziyaretci'])} kişi baktı.");
        }
        if ($rising = $live->filter(fn ($p) => $p['onceki'] > 0 && $p['ziyaretci'] - $p['onceki'] >= 5 && $p['ad'] !== $top['ad'])->sortByDesc(fn ($p) => $p['ziyaretci'] - $p['onceki'])->first()) {
            $add('artti', "Yükselen sayfa: {$rising['ad']}", "{$n($rising['onceki'])} kişiden {$n($rising['ziyaretci'])} kişiye çıktı.");
        }
        if ($enough) {
            $way = $this->channels()->first();
            $add('yol', "En çok gelinen yol: {$way['ad']}", "Ziyaretçilerin %{$n($way['pay'])} kadarı bu yoldan geldi.");
            $day = $this->weekdays()->sortByDesc('ortalama')->first();
            $add('saat', "En hareketli gün: {$day['ad']}", array_sum(array_map('array_sum', $this->hours())) >= self::ENOUGH
                ? sprintf('En yoğun üç saat %02d.00 ile %02d.00 arası. Yeni yazı ve duyuru için iyi bir zaman.', $best = self::busiest($this->hours()), $best + 3) : "Bir {$day['ad']} gününde ortalama {$n($day['ortalama'], 1)} ziyaretçi geliyor.");
            if ($t['tek'] >= 60 && $this->depth()->sum('sayi') >= self::ENOUGH) {
                $add('firsat', "Her 100 kişiden {$n($t['tek'])} kadarı tek sayfaya bakıp çıkıyor", 'En çok girilen sayfalara başka kitaplara götüren bağlantılar eklemek işe yarayabilir.');
            }
        }
        if ($lost = $this->searches(1, false)->first()) {
            $add('firsat', "Aranıyor ama bulunamıyor: “{$lost['ad']}”", "{$n($lost['sayi'])} kez arandı, sonuç çıkmadı. Bu konuda bir kitap ya da yazı varsa adında veya tanıtımında bu söz geçsin.");
        }
        if ($broken = $this->missing(20)->firstWhere('duzeldi', false)) {
            $add('uyari', "Bulunamayan adres: {$broken['ad']}", "{$n($broken['sayi'])} kez açılmak istendi. Taşınan adresler bölümünden doğru sayfaya gönderebilirsiniz.");
        }
        $enough || $add('bilgi', 'Sayılar henüz az', 'Birkaç kişi bile yüzdeleri çok değiştirir. Kesin sonuç çıkarmak için biraz daha veri birikmesini bekleyin.');

        return $out;
    }

    /** 75 → "1 dk 15 sn" */
    public static function time(?float $seconds): string
    {
        $s = (int) round((float) $seconds);

        return match (true) {
            $seconds === null => '–',
            $s < 60 => "{$s} sn",
            default => intdiv($s, 60).' dk'.($s % 60 ? ' '.($s % 60).' sn' : ''),
        };
    }

    /** @param Collection<int, string> $keys @return Collection<string, Model> "kitap:3" => kayıt; silinmiş ama çöpte duranlar da gelir */
    private static function records(Collection $keys, bool $pictures = false): Collection
    {
        $out = collect();
        foreach ($keys->filter(fn ($k) => str_contains($k, ':'))->unique()->groupBy(fn ($k) => strstr($k, ':', true)) as $type => $all) {
            if ($class = self::MODELS[$type] ?? null) {
                $class::withTrashed()->when($pictures && isset(self::PICTURES[$type]), fn ($q) => $q->with(self::PICTURES[$type]))->findMany($all->map(fn ($k) => (int) substr(strstr($k, ':'), 1)))
                    ->each(fn ($record) => $out->put("{$type}:{$record->getKey()}", $record));
            }
        }

        return $out;
    }

    /** @param Collection<string, int> $rows sayfa anahtarı => sayı @return Collection<int, array{ad: string, sayi: int, pay: float}> */
    private function named(Collection $rows, int $limit): Collection
    {
        $names = self::names($rows->keys());
        $counts = [];
        foreach ($rows as $key => $n) {
            $counts[$names[$key]] = ($counts[$names[$key]] ?? 0) + (int) $n;
        }

        return $this->shares(collect($counts)->sortDesc(), $limit);
    }

    /** @return Collection<string, int> */
    private function sources(string $kind): Collection
    {
        return $this->query($kind)->selectRaw('name, sum(visitors) as n')->groupBy('name')->orderByDesc('n')->orderBy('name')->pluck('n', 'name')->map(fn ($n) => (int) $n);
    }

    /** @return array{0: string, 1: string} */
    private function range(): array
    {
        return [$this->from->toDateString(), $this->to->toDateString()];
    }

    private function query(string $kind): Builder
    {
        return DB::table('visit_counts')->where('kind', $kind)->whereBetween('day', $this->range());
    }
}
