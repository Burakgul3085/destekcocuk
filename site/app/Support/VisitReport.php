<?php

namespace App\Support;

use App\Models\Book;
use App\Models\BookSet;
use App\Models\Page;
use App\Models\Person;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\Series;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Ziyaretlerin özeti. Ziyaretçi, gün içinde bir kez sayılan kişidir; ertesi gün gelirse yeniden sayılır. */
class VisitReport extends PeriodReport
{
    public const TYPES = ['sayfa' => 'Site sayfası', 'kitap' => 'Kitap', 'yazi' => 'Blog yazısı', 'seri' => 'Seri', 'set' => 'Set', 'kisi' => 'Yazar ya da çizer', 'kategori' => 'Blog kategorisi', 'icerik' => 'Sayfa'];

    private const MODELS = ['kitap' => Book::class, 'yazi' => Post::class, 'seri' => Series::class, 'set' => BookSet::class, 'kisi' => Person::class, 'kategori' => PostCategory::class, 'icerik' => Page::class];

    /** @return array{ziyaretci: int, goruntuleme: int, onceki: int} */
    public function totals(): array
    {
        $row = $this->query('toplam')->selectRaw('coalesce(sum(visitors), 0) as z, coalesce(sum(views), 0) as g')->first();

        return ['ziyaretci' => (int) $row->z, 'goruntuleme' => (int) $row->g, 'onceki' => (int) $this->previous()->query('toplam')->sum('visitors')];
    }

    /** @return Collection<int, array{ad: string, kisa: string, sayi: int}> */
    public function series(): Collection
    {
        return $this->fill($this->query('toplam')->selectRaw($this->daily() ? 'day as d, sum(visitors) as n' : "date_format(day, '%Y-%m') as d, sum(visitors) as n")->groupBy('d')->pluck('n', 'd'));
    }

    /** @param 'kaynak'|'cihaz'|'dil' $kind @return Collection<int, array{ad: string, sayi: int, pay: float}> Çoktan aza; uzun liste "Diğer" ile biter */
    public function split(string $kind, int $limit = 8): Collection
    {
        $rows = $this->query($kind)->selectRaw('name, sum(visitors) as n')->groupBy('name')->orderByDesc('n')->orderBy('name')->pluck('n', 'name');
        $total = max(1, $rows->sum());
        if ($rows->count() > $limit) {
            $rows = $rows->take($limit - 1)->put('Diğer', $rows->skip($limit - 1)->sum());
        }

        return $rows->map(fn ($n, $name) => ['ad' => ['tr' => 'Türkçe site', 'en' => 'İngilizce site'][$name] ?? (string) $name, 'sayi' => (int) $n, 'pay' => round($n / $total * 100, 1)])->values();
    }

    /** @return Collection<string, array<string, mixed>> Çok bakılandan aza; kitaplarda Satın Al tıklamasıyla birlikte */
    public function pages(?string $type = null, ?int $limit = null): Collection
    {
        $rows = $this->query('sayfa')->when($type, fn ($q) => $q->where('name', 'like', "{$type}:%"))
            ->selectRaw('name, sum(visitors) as z, sum(views) as g')->groupBy('name')->orderByDesc('g')->orderBy('name')->when($limit, fn ($q) => $q->limit($limit))->get();
        $split = $rows->map(fn ($r) => explode(':', $r->name, 2));
        $records = collect(self::MODELS)->map(fn ($class, $t) => ($ids = $split->where(0, $t)->pluck(1))->isEmpty() ? collect() : $class::withTrashed()->findMany($ids)->keyBy('id'));
        $clicks = $split->contains(0, 'kitap') ? (new ClickReport($this->from, $this->to))->products()->whereNotNull('kitap')->groupBy('kitap')->map(fn ($g) => $g->sum('sayi')) : collect();

        return $rows->mapWithKeys(function ($row) use ($records, $clicks) {
            [$t, $key] = explode(':', $row->name, 2);
            $record = $records[$t][$key] ?? null;

            return [$row->name => [
                'ad' => $t === 'sayfa' ? (Links::PAGES[$key] ?? $key) : ($record?->activityTitle() ?? 'Silinmiş içerik'), 'tur' => $t, 'numara' => $key, 'silindi' => $t !== 'sayfa' && ($record === null || $record->trashed()),
                'ziyaretci' => (int) $row->z, 'goruntuleme' => (int) $row->g, 'tiklama' => $t === 'kitap' ? (int) ($clicks[(int) $key] ?? 0) : null,
            ]];
        });
    }

    private function query(string $kind): Builder
    {
        return DB::table('visit_counts')->where('kind', $kind)->whereBetween('day', [$this->from->toDateString(), $this->to->toDateString()]);
    }
}
