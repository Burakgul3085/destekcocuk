<?php

namespace App\Support;

use App\Models\AgeGroup;
use App\Models\Book;
use App\Models\BookSet;
use App\Models\Colouring;
use App\Models\Edition;
use App\Models\Genre;
use App\Models\HomeSection;
use App\Models\Media;
use App\Models\Person;
use App\Models\Post;
use App\Models\Series;
use Illuminate\Support\Collection;

/** Ana sayfa bölümlerinin içeriği. Gösterecek bir şeyi olmayan bölüm sitede hiç çıkmaz. */
class Home
{
    /** Panelde renk seçilmemişse kullanılan zeminler; null: temanın rengi */
    public const COLORS = ['raf' => null, 'seri' => null, 'onizleme' => '#E6F5F2', 'setler' => '#FFE3D3', 'boyama' => '#FFFFFF', 'kisiler' => '#1D2B5C', 'blog' => '#FFFFFF', 'toplu' => '#FFB99D', 'bulten' => null, 'yazi' => '#FFF6D8'];

    /** Kitap önizlemesinde sayfalar açılınca arkadan kalkan kâğıt parçalar (resources/js/okuma.js) */
    public const THEMES = ['orman' => 'Orman: ağaçlar, baykuş, ayı, mantar', 'golet' => 'Gölet: saz, ördek, kuş, balık', 'deniz' => 'Deniz: fener, balina, kayık, balıklar', 'gokyuzu' => 'Gökyüzü: balon, bulut, kuş, yıldız'];

    /** @return Collection<int, array<string, mixed>> */
    public static function sections(): Collection
    {
        $viewer = false; // çevrilen kitap sayfada bir kez olabilir

        return HomeSection::where('is_visible', true)->orderBy('sort')->orderBy('id')->get()->map(function (HomeSection $section) use (&$viewer) {
            if ($section->type === 'onizleme' && $viewer) {
                return null;
            }
            $data = match ($section->type) {
                'raf' => self::shelf($section), 'seri' => self::series($section), 'onizleme' => self::preview($section), 'setler' => self::sets($section),
                'kisiler' => self::people($section), 'blog' => self::posts($section), 'toplu' => self::bulk($section), 'bulten' => self::newsletter(), 'yazi' => self::text($section), 'boyama' => self::colouring($section),
                default => null,
            };

            $viewer = $viewer || ($section->type === 'onizleme' && $data);

            return $data === null ? null : $data + ['bolum' => $section, 'tur' => $section->type, 'renk' => self::color($section, $data)];
        })->filter()->values();
    }

    /** Bölümün gösterecek içeriği var mı (panel listesindeki not için) */
    public static function isEmpty(HomeSection $section): bool
    {
        return self::{['raf' => 'shelf', 'seri' => 'series', 'onizleme' => 'preview', 'setler' => 'sets', 'kisiler' => 'people', 'blog' => 'posts', 'toplu' => 'bulk', 'bulten' => 'newsletter', 'yazi' => 'text', 'boyama' => 'colouring'][$section->type]}($section) === null;
    }

    private static function count(HomeSection $s, int $default, int $max): int
    {
        return max(1, min($max, (int) ($s->data['sayi'] ?? $default)));
    }

    private static function color(HomeSection $section, array $data): string
    {
        $chosen = $section->data['renk'] ?? null;

        return is_string($chosen) && preg_match('/^#[0-9a-f]{6}$/i', $chosen) ? $chosen : ($data['ton'] ?? self::COLORS[$section->type] ?? Theme::color('primary'));
    }

    private static function shelf(HomeSection $s): ?array
    {
        $query = Book::published()->with(Book::CARD);
        $source = $s->data['kaynak'] ?? 'yeni';

        if ($source === 'secilen') {
            $ids = array_map(intval(...), (array) ($s->data['books'] ?? []));
            $books = $query->findMany($ids)->sortBy(fn ($b) => array_search($b->id, $ids, true))->values();
        } else {
            $id = (int) ($s->data['grup_id'] ?? 0);
            $relation = ['yas' => 'ageGroups', 'tur' => 'genres'][$source] ?? null;
            $books = $query->when($relation, fn ($q) => $q->whereHas($relation, fn ($r) => $r->whereKey($id)))->newest()->limit(self::count($s, 12, 24))->get();
        }
        if ($books->isEmpty()) {
            return null;
        }
        $ages = ($s->data['yaslar'] ?? false) ? $books->flatMap->ageGroups->unique('id')->sortBy('sort')->values() : collect();
        $more = match ($source) {
            'yas' => Links::resolve('yas:'.(int) ($s->data['grup_id'] ?? 0)), 'tur' => Links::resolve('tur:'.(int) ($s->data['grup_id'] ?? 0)), default => Links::resolve('sayfa:books.index'),
        };

        return ['books' => $books, 'yaslar' => $ages->count() > 1 ? $ages : collect(), 'tumu' => $more];
    }

    private static function series(HomeSection $s): ?array
    {
        $series = Series::published()->with(['books' => fn ($q) => $q->published()->with(Book::CARD)])->when($s->data['series_id'] ?? null, fn ($q, $id) => $q->whereKey($id))->orderBy('sort')->orderBy('id')->first();

        if (! $series) {
            return null;
        }
        $tones = Theme::tones($series->color ?: $series->books->first()->tones()[2]);
        $chosen = $s->data['renk'] ?? null; // bölüme ayrı renk seçildiyse deniz de o renkten kurulur

        return ['series' => $series, 'ton' => $tones[4], 'tonlar' => is_string($chosen) && preg_match('/^#[0-9a-f]{6}$/i', $chosen) ? Theme::tones($chosen) : $tones];
    }

    private static function preview(HomeSection $s): ?array
    {
        $editions = fn ($q) => $q->where('is_published', true)->where('preview_enabled', true)->whereNotNull('front_id')->whereHas('pages');
        $book = Book::published()->whereHas('visibleEditions', $editions)->when($s->data['book_id'] ?? null, fn ($q, $id) => $q->whereKey($id))
            ->with(['visibleEditions' => ['front', 'back', 'spine', 'pages']])->newest()->first();
        if (! $book) {
            return null;
        }
        $usable = $book->visibleEditions->filter(fn (Edition $e) => $e->preview_enabled && $e->front && $e->pages->isNotEmpty());

        $theme = $s->data['tema'] ?? null;

        return ['book' => $book, 'edition' => $usable->firstWhere('language', app()->getLocale()) ?? $usable->first(),
            'tema' => is_string($theme) && isset(self::THEMES[$theme]) ? $theme : 'orman', 'oyun' => (bool) ($s->data['oyun'] ?? true)];
    }

    private static function sets(HomeSection $s): ?array
    {
        $sets = BookSet::published()->with(['cover', 'books' => fn ($q) => $q->published()->with(Book::CARD)])->orderBy('sort')->orderBy('id')->limit(self::count($s, 3, 6))->get();

        return $sets->isEmpty() ? null : ['sets' => $sets];
    }

    /** Dokundukça renklenen resim: boyalı örneği olmayan resim burada canlanamaz */
    private static function colouring(HomeSection $s): ?array
    {
        $all = Colouring::published()->where('has_sample', true)->ordered();
        $colouring = (($id = $s->data['colouring_id'] ?? null) ? (clone $all)->find($id) : null) ?? $all->first();

        return $colouring ? ['colouring' => $colouring] : null;
    }

    private static function people(HomeSection $s): ?array
    {
        $ids = array_map(intval(...), (array) ($s->data['people'] ?? []));
        $query = Person::listed()->with(['photo', 'books' => fn ($q) => $q->published()->with(Book::CARD)])->withCount('liveTranslations as translations_count');
        $people = $ids ? $query->findMany($ids)->sortBy(fn ($p) => array_search($p->id, $ids, true))
            : $query->get()->sortBy([fn ($a, $b) => $b->books->count() <=> $a->books->count(), fn ($a, $b) => $a->id <=> $b->id])->take(self::count($s, 6, 12));

        return $people->isEmpty() ? null : ['people' => $people->values()];
    }

    private static function posts(HomeSection $s): ?array
    {
        $posts = Post::published()->with(['cover', 'category'])->latest('published_at')->latest('id')->limit(self::count($s, 3, 7))->get();

        return $posts->isEmpty() ? null : ['posts' => $posts];
    }

    /** Kitap seçimi yalnız teklif formunda kitap sorusu varken çıkar; yoksa seçilenler forma taşınamaz */
    private static function bulk(HomeSection $s): ?array
    {
        if (! ($link = Links::resolve('sayfa:bulk')) || ! ($form = Contact::form('bulk.form'))) {
            return null;
        }
        $asks = collect($form->fields)->contains('type', 'kitap');

        return ['link' => $link, 'form' => $form->id, 'books' => $asks ? Book::published()->with(Book::CARD)->newest()->limit(self::count($s, 12, 24))->get() : collect()];
    }

    private static function newsletter(): ?array
    {
        return Mailing::open() ? ['ton' => Theme::color('sea'), 'kitap' => Book::published()->with(Book::CARD)->newest()->first()] : null;
    }

    private static function text(HomeSection $s): ?array
    {
        $media = ($id = $s->data['media_id'] ?? null) ? Media::find($id) : null;

        return $s->text('baslik') || $s->text('metin') || $media ? ['gorsel' => $media, 'link' => Links::resolve($s->data['target'] ?? null, $s->data['url'] ?? null)] : null;
    }

    /** Panelde rafın hangi gruptan dolacağı @return array<int, string> */
    public static function groups(?string $source): array
    {
        $class = ['yas' => AgeGroup::class, 'tur' => Genre::class][$source] ?? null;

        return $class ? $class::all()->mapWithKeys(fn ($g) => [$g->id => $g->activityTitle()])->all() : [];
    }
}
