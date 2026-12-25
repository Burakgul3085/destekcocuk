<?php

namespace App\Support;

use App\Enums\Stock;
use App\Models\Book;
use App\Models\BookSet;
use App\Models\Edition;
use App\Models\ShopClick;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Satın Al tıklamalarının özeti. Satış sayısı değildir: kaç kez Dükkan'a gidildiğini söyler. */
class ClickReport extends PeriodReport
{
    /** Bu sayının altında yüzdeler bir iki tıklamayla çok oynar; kesin konuşulmaz */
    public const ENOUGH = 30;

    public const DAYS = ['Pazartesi', 'Salı', 'Çarşamba', 'Perşembe', 'Cuma', 'Cumartesi', 'Pazar'];

    /** Bölünebilen bilgiler => sütunu */
    private const SPLITS = ['cihaz' => 'device', 'kaynak' => 'source', 'dil' => 'locale', 'durum' => 'stock', 'dugme' => 'place', 'tur' => 'product_type'];

    private const NAMES = [
        'dil' => ['tr' => 'Türkçe site', 'en' => 'İngilizce site'], 'dugme' => ['ust' => 'Sayfadaki düğme', 'alt' => 'Telefonda alttaki çubuk'],
        'tur' => ['baski' => 'Kitap', 'set' => 'Set'], 'durum' => ['in_stock' => 'Satışta', 'preorder' => 'Ön siparişte'],
    ];

    /** @var array{0: string, 1: int}|null Yalnız bir ürünün raporu */
    private ?array $only = null;

    public function only(string $type, int $id): static
    {
        $report = new static($this->from, $this->to);
        $report->only = [$type, $id];

        return $report;
    }

    public function previous(): static
    {
        $report = parent::previous();
        $report->only = $this->only;

        return $report;
    }

    /** @return array{toplam: int, onceki: int, kisi: int, onsiparis: int, indirimli: int, ingilizce: int, tutar: float, fiyatsiz: int, urun: int, olcusuz: int} */
    public function totals(): array
    {
        return once(function () {
            $row = $this->query()->selectRaw("count(*) as toplam, coalesce(sum(is_first), 0) as kisi, coalesce(sum(stock = 'preorder'), 0) as onsiparis, count(list_price) as indirimli, coalesce(sum(locale = 'en'), 0) as ingilizce,
                coalesce(sum(price), 0) as tutar, count(*) - count(price) as fiyatsiz, count(distinct product_type, product_id) as urun, count(*) - count(device) as olcusuz")->toBase()->first();

            return ['toplam' => (int) $row->toplam, 'onceki' => $this->previous()->query()->count(), 'kisi' => (int) $row->kisi, 'onsiparis' => (int) $row->onsiparis, 'indirimli' => (int) $row->indirimli,
                'ingilizce' => (int) $row->ingilizce, 'tutar' => (float) $row->tutar, 'fiyatsiz' => (int) $row->fiyatsiz, 'urun' => (int) $row->urun, 'olcusuz' => (int) $row->olcusuz];
        });
    }

    /** @return Collection<int, array{ad: string, kisa: string, sayi: int}> Tıklama olmayan günler de sıfırla yer alır */
    public function series(): Collection
    {
        return once(fn () => $this->fill($this->query()->selectRaw($this->daily() ? 'date(created_at) as d, count(*) as n' : "date_format(created_at, '%Y-%m') as d, count(*) as n")->groupBy('d')->toBase()->pluck('n', 'd')));
    }

    /** Hangi saatte kaç tıklama @return list<list<int>> 7 gün (pazartesi ilk) × 24 saat */
    public function hours(): array
    {
        return once(function () {
            $grid = array_fill(0, 7, array_fill(0, 24, 0));
            foreach ($this->query()->selectRaw('weekday(created_at) as g, hour(created_at) as s, count(*) as n')->groupBy('g', 's')->toBase()->get() as $row) {
                $grid[$row->g][$row->s] = (int) $row->n;
            }

            return $grid;
        });
    }

    /** Aralıkta beş pazartesi ama dört salı olabilir; günler ortalamayla karşılaştırılır @return Collection<int, array{ad: string, sayi: int, kez: int, ortalama: float}> */
    public function weekdays(): Collection
    {
        $first = $this->from->dayOfWeekIso - 1;

        return collect($this->hours())->map(function ($hours, $day) use ($first) {
            $times = intdiv($this->days(), 7) + (($day - $first + 7) % 7 < $this->days() % 7 ? 1 : 0);

            return ['ad' => self::DAYS[$day], 'sayi' => $n = array_sum($hours), 'kez' => $times, 'ortalama' => $times ? round($n / $times, 2) : 0.0];
        });
    }

    /**
     * Tıklamaların bir bilgiye göre dağılımı, çoktan aza. Bilgisi olmayan tıklamalar paya katılmaz.
     *
     * @param  key-of<self::SPLITS>  $kind
     * @return Collection<int, array{ad: string, sayi: int, pay: float}>
     */
    public function split(string $kind, int $limit = 6): Collection
    {
        $column = self::SPLITS[$kind];
        $rows = $this->query()->whereNotNull($column)->selectRaw("{$column} as ad, count(*) as n")->groupBy($column)->orderByDesc('n')->orderBy('ad')->toBase()->pluck('n', 'ad');

        return $this->shares($rows->mapWithKeys(fn ($n, $name) => [self::NAMES[$kind][$name] ?? (string) $name => (int) $n]), $limit);
    }

    /** Ürün sayfasına sitenin hangi sayfasından gelinmiş @return Collection<int, array{ad: string, sayi: int, pay: float}> */
    public function cameFrom(int $limit = 8): Collection
    {
        $rows = $this->query()->whereNotNull('came_from')->selectRaw('came_from as ad, count(*) as n')->groupBy('came_from')->orderByDesc('n')->orderBy('ad')->toBase()->pluck('n', 'ad');
        $pages = $this->pageNames($rows->keys());
        $names = [];
        foreach ($rows as $key => $n) {
            $names[$pages[$key]] = ($names[$pages[$key]] ?? 0) + (int) $n;
        }

        return $this->shares(collect($names)->sortDesc(), $limit);
    }

    /** "sayfa:home" → "Ana sayfa", "yazi:12" → "Blog yazısı: …" @param Collection<int, string> $keys @return Collection<string, string> */
    public function pageNames(Collection $keys): Collection
    {
        $split = $keys->mapWithKeys(fn ($k) => [$k => explode(':', $k, 2) + [1 => '']]);
        $ids = $split->groupBy(0)->map->pluck(1);
        $records = collect(VisitReport::MODELS)->intersectByKeys($ids)->map(fn ($class, $type) => $class::withTrashed()->findMany($ids[$type])->keyBy('id'));

        return $split->map(fn ($part) => match ($part[0]) {
            'dis' => 'Siteye bu sayfadan girenler',
            'sayfa' => $part[1] === 'search' ? 'Arama sonuçları' : (Links::PAGES[$part[1]] ?? $part[1]),
            default => (VisitReport::TYPES[$part[0]] ?? $part[0]).': '.(($records[$part[0]][$part[1]] ?? null)?->activityTitle() ?? 'silinmiş'),
        });
    }

    /**
     * Kitap tıklamalarının yazara, seriye, yaşa ya da türe göre dağılımı. İki yazarlı kitabın tıklaması ikisine de yazılır; bu yüzden payların toplamı 100'ü geçebilir.
     *
     * @param  'yazar'|'seri'|'yas'|'tur'  $kind
     * @return Collection<int, array{ad: string, sayi: int, pay: float}>
     */
    public function groups(string $kind, int $limit = 8): Collection
    {
        $clicks = $this->bookClicks();
        $counts = [];
        foreach ($this->books() as $book) {
            $names = match ($kind) {
                'yazar' => $book->authors->pluck('name'),
                'seri' => collect([$book->series?->name])->filter(),
                'yas' => $book->ageGroups->map->activityTitle(),
                'tur' => $book->genres->map->activityTitle(),
            };
            foreach ($names->unique() as $name) {
                $counts[$name] = ($counts[$name] ?? 0) + $clicks[$book->id];
            }
        }
        $total = max(1, $clicks->sum());

        return collect($counts)->sortDesc()->take($limit)->map(fn ($n, $name) => ['ad' => (string) $name, 'sayi' => $n, 'pay' => round($n / $total * 100, 1)])->values();
    }

    /** @return Collection<string, array<string, mixed>> Çok tıklanandan aza; ürün silinmişse tıklandığı günkü adıyla */
    public function products(): Collection
    {
        return once(function () {
            $rows = $this->query()->selectRaw('product_type, product_id, max(id) as son, max(created_at) as zaman, count(*) as n, coalesce(sum(price), 0) as tutar')->groupBy('product_type', 'product_id')->orderByDesc('n')->orderBy('product_id')->toBase()->get();
            $before = $this->previous()->query()->selectRaw("concat(product_type, '-', product_id) as urun, count(*) as n")->groupBy('product_type', 'product_id')->toBase()->pluck('n', 'urun');
            $titles = ShopClick::whereKey($rows->pluck('son'))->pluck('title', 'id');
            $editions = Edition::with(['book', 'front'])->whereHas('book', fn ($q) => $q->withoutTrashed())->findMany($rows->where('product_type', 'baski')->pluck('product_id'))->keyBy('id');
            $sets = BookSet::with('cover')->findMany($rows->where('product_type', 'set')->pluck('product_id'))->keyBy('id');
            $viewers = $this->viewers();
            $total = max(1, $rows->sum('n'));

            return $rows->mapWithKeys(function ($row) use ($titles, $editions, $sets, $total, $before, $viewers) {
                $product = ($row->product_type === 'set' ? $sets : $editions)->get($row->product_id);
                $seen = $product ? (int) ($viewers[$product instanceof Edition ? "kitap:{$product->book_id}" : "set:{$product->id}"] ?? 0) : 0;

                return [$key = "{$row->product_type}-{$row->product_id}" => [
                    'ad' => $product?->shopTitle() ?? $titles[$row->son], 'tur' => $row->product_type === 'set' ? 'Set' : 'Kitap', 'sayi' => (int) $row->n, 'pay' => round($row->n / $total * 100, 1),
                    'silindi' => $product === null, 'kitap' => $product instanceof Edition ? $product->book_id : null, 'set' => $product instanceof BookSet ? $product->id : null,
                    'anahtar' => $key, 'onceki' => (int) ($before[$key] ?? 0), 'bakan' => $seen, 'oran' => $seen >= $row->n ? round($row->n / $seen * 100, 1) : null, 'tutar' => (float) $row->tutar, 'zaman' => Carbon::parse($row->zaman),
                    'durum' => $product ? self::state($product) : 'Silinmiş', 'fiyat' => $product?->price === null ? null : (float) $product->price, 'kapak' => ($product instanceof Edition ? $product->front : $product?->cover)?->url(160),
                ]];
            });
        });
    }

    /** Sayfasına bakılmış ama Satın Al'a hiç basılmamış kitap ve setler, çok bakılandan aza @return Collection<int, array{ad: string, bakan: int, durum: string, satilir: bool, kitap: ?int, set: ?int, kapak: ?string}> */
    public function untouched(): Collection
    {
        return once(function () {
            $clicked = $this->products();
            $seen = $this->viewers()->map(fn ($n) => (int) $n);
            $ids = fn (string $type) => $seen->keys()->filter(fn ($k) => str_starts_with($k, "{$type}:"))->map(fn ($k) => (int) substr($k, strlen($type) + 1));
            $books = Book::with(['visibleEditions.front'])->where('is_published', true)->whereKey($ids('kitap'))->whereKeyNot($clicked->pluck('kitap')->filter())->get()->filter(fn ($b) => $b->visibleEditions->isNotEmpty());
            $sets = BookSet::with('cover')->where('is_published', true)->whereKey($ids('set'))->whereKeyNot($clicked->pluck('set')->filter())->get();

            return collect()
                ->concat($books->map(fn (Book $b) => ($e = $b->visibleEditions->first(fn ($e) => $e->buyable()) ?? $b->visibleEditions->first()) ? ['ad' => $b->title, 'bakan' => $seen["kitap:{$b->id}"], 'durum' => self::state($e->setRelation('book', $b)), 'satilir' => $e->buyable(), 'kitap' => $b->id, 'set' => null, 'kapak' => $e->front?->url(160)] : null))
                ->concat($sets->map(fn (BookSet $s) => ['ad' => $s->shopTitle(), 'bakan' => $seen["set:{$s->id}"], 'durum' => self::state($s), 'satilir' => $s->buyable(), 'kitap' => null, 'set' => $s->id, 'kapak' => $s->cover?->url(160)]))
                ->filter(fn ($r) => $r && $r['bakan'] > 0)->sortByDesc('bakan')->values();
        });
    }

    /**
     * Siteye gelen kişiden Satın Al'a basana. Kişi, gün içinde bir kez sayılır; ertesi gün gelirse yeniden sayılır.
     *
     * @return array{gelen: int, bakan: int, basan: int, baslangic: ?Carbon}|null ölçüm bu aralıkta başlamamışsa null
     */
    public function funnel(): ?array
    {
        return once(function () {
            $start = DB::table('visit_counts')->where('kind', 'adim')->min('day');
            if ($start === null || $start > $this->to->toDateString()) {
                return null;
            }
            $from = max($start, $this->from->toDateString());
            $sum = fn (string $kind) => (int) DB::table('visit_counts')->where('kind', $kind)->whereBetween('day', [$from, $this->to->toDateString()])->sum('visitors');
            $buyers = (int) $this->query()->where('created_at', '>=', $from)->sum('is_first');

            // Sayacı engelleyen tarayıcı yine de Satın Al'a basabilir; adımlar birbirini aşmasın
            return ['basan' => $buyers, 'bakan' => $seen = max($sum('adim'), $buyers), 'gelen' => max($sum('toplam'), $seen), 'baslangic' => $from > $this->from->toDateString() ? Carbon::parse($from) : null];
        });
    }

    /** Rakamların ne söylediği; yalnız verinin gerçekten gösterdiği yazılır @return list<array{tur: string, baslik: string, metin: string}> */
    public function findings(): array
    {
        $t = $this->totals();
        $out = [];
        $add = function (string $kind, string $title, string $text) use (&$out) {
            $out[] = ['tur' => $kind, 'baslik' => $title, 'metin' => $text];
        };
        $n = fn (int|float $v, int $d = 0) => number_format($v, $d, ',', '.');

        if ($t['toplam']) {
            $diff = $t['toplam'] - $t['onceki'];
            $before = "Önceki {$n($this->days())} günde {$n($t['onceki'])}, bu dönemde {$n($t['toplam'])} tıklama var.";
            match (true) {
                $t['onceki'] === 0 => $add('artti', 'İlk tıklamalar geldi', 'Önceki dönemde hiç tıklama yoktu.'),
                $diff > 0 => $add('artti', "Tıklamalar {$n($diff)} arttı", $before),
                $diff < 0 => $add('azaldi', "Tıklamalar {$n(-$diff)} azaldı", $before),
                default => $add('ayni', 'Tıklama sayısı değişmedi', $before),
            };
            $top = $this->products()->first();
            $add('yildiz', "En çok ilgi gören: {$top['ad']}", "{$n($top['sayi'])} tıklama aldı; bütün tıklamaların %{$n($top['pay'])} kadarı.");

            $rising = $this->products()->filter(fn ($p) => $p['onceki'] > 0 && $p['sayi'] - $p['onceki'] >= 3 && $p['ad'] !== $top['ad'])->sortByDesc(fn ($p) => $p['sayi'] - $p['onceki'])->first();
            $rising && $add('artti', "Yükselen ürün: {$rising['ad']}", "{$n($rising['onceki'])} tıklamadan {$n($rising['sayi'])} tıklamaya çıktı.");
        }
        if ($t['toplam'] >= self::ENOUGH) {
            $day = $this->weekdays()->sortByDesc('ortalama')->first();
            $hours = array_map(fn ($h) => array_sum(array_column($this->hours(), $h)), range(0, 23));
            $best = collect(range(0, 21))->sortByDesc(fn ($h) => $hours[$h] + $hours[$h + 1] + $hours[$h + 2])->first();
            $add('saat', "En hareketli gün: {$day['ad']}", sprintf('En yoğun üç saat %02d.00 ile %02d.00 arası. Duyuru ve paylaşım için iyi bir zaman.', $best, $best + 3));
        }
        $open = $this->untouched()->where('satilir', true)->where('bakan', '>=', 5)->first();
        $open && $add('firsat', "Bakılıyor ama tıklanmıyor: {$open['ad']}", "Sayfasına {$n($open['bakan'])} kişi baktı, Satın Al’a hiç basılmadı. Fiyatına, tanıtımına ve kapağına bir göz atın.");
        $closed = $this->untouched()->where('satilir', false)->where('bakan', '>=', 2)->first();
        $closed && $add('uyari', "Satın Al düğmesi yok: {$closed['ad']}", "Sayfasına {$n($closed['bakan'])} kişi baktı ama satın alınamıyor. Durumu: {$closed['durum']}.");
        if ($t['toplam'] && $t['toplam'] < self::ENOUGH) {
            $add('bilgi', 'Sayılar henüz az', 'Birkaç tıklama bile yüzdeleri çok değiştirir. Kesin sonuç çıkarmak için biraz daha veri birikmesini bekleyin.');
        }

        return $out;
    }

    /** Excel'deki tek tek tıklama listesi, yeniden eskiye */
    public function clicks(int $limit): Collection
    {
        return $this->query()->orderByDesc('id')->limit($limit)->get();
    }

    public static function label(string $kind, ?string $value): ?string
    {
        return $value === null ? null : (self::NAMES[$kind][$value] ?? $value);
    }

    /** Panelde ve Excel'de görünen durum: düğme çalışmıyorsa nedenini söyler */
    private static function state(Edition|BookSet $product): string
    {
        return match (true) {
            ! $product->is_published || ($product instanceof Edition && ! $product->book?->is_published) => 'Yayında değil',
            $product->stock !== Stock::SoldOut && ! $product->buyable() => 'Dükkan adresi yok',
            default => (string) $product->stock->getLabel(),
        };
    }

    /** @param Collection<string, int> $rows çoktan aza @return Collection<int, array{ad: string, sayi: int, pay: float}> */
    private function shares(Collection $rows, int $limit): Collection
    {
        $total = max(1, $rows->sum());
        if ($rows->count() > $limit) {
            $rest = $rows->skip($limit - 1)->sum() + ($rows->take($limit - 1)['Diğer'] ?? 0);
            $rows = $rows->take($limit - 1)->forget('Diğer')->put('Diğer', $rest);
        }

        return $rows->map(fn ($n, $name) => ['ad' => (string) $name, 'sayi' => $n, 'pay' => round($n / $total * 100, 1)])->values();
    }

    /** @return Collection<int, int> kitap => tıklama */
    private function bookClicks(): Collection
    {
        return $this->products()->whereNotNull('kitap')->groupBy('kitap')->map(fn ($g) => $g->sum('sayi'));
    }

    private function books(): Collection
    {
        return once(fn () => Book::with(['authors', 'series', 'ageGroups', 'genres'])->findMany($this->bookClicks()->keys()));
    }

    /** Ürün sayfalarına bakanlar @return Collection<string, int> "kitap:3" => kişi */
    private function viewers(): Collection
    {
        return once(fn () => DB::table('visit_counts')->where('kind', 'sayfa')->whereBetween('day', [$this->from->toDateString(), $this->to->toDateString()])
            ->where(fn ($q) => $q->where('name', 'like', 'kitap:%')->orWhere('name', 'like', 'set:%'))->selectRaw('name, sum(visitors) as z')->groupBy('name')->pluck('z', 'name'));
    }

    private function query(): Builder
    {
        return ShopClick::query()->where('created_at', '>=', $this->from->startOfDay())->where('created_at', '<', $this->to->addDay()->startOfDay())
            ->when($this->only, fn ($q, $only) => $q->where('product_type', $only[0])->where('product_id', $only[1]));
    }
}
