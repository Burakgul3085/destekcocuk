<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Edition;
use App\Support\Catalog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BookController extends Controller
{
    public function index(Request $request): View
    {
        $options = Catalog::options();
        $filters = [];

        // Yalnız bilinen süzgeçler ve var olan seçenekler kabul edilir
        foreach (Catalog::FILTERS as $name) {
            $value = $request->query($name);
            if (! is_string($value) || $value === '') {
                continue;
            }
            $filters[$name] = match ($name) {
                'q' => mb_substr(trim($value), 0, 80),
                'sirala' => in_array($value, Catalog::SORTS, true) ? $value : null,
                default => isset($options[$name][$value]) ? $value : null,
            };
        }
        $filters = array_filter($filters, filled(...));

        $books = Catalog::query($filters)->paginate(24, pageName: 'sayfa')->appends($filters);
        abort_if($books->currentPage() > 1 && $books->isEmpty(), 404);

        return view('site.kitaplar', compact('books', 'filters', 'options'));
    }

    /** Üst menüdeki arama kutusu yazdıkça burayı sorar */
    public function search(Request $request): JsonResponse
    {
        $text = mb_substr(trim((string) $request->string('q')), 0, 80);
        $ids = array_slice($text === '' ? [] : Catalog::search($text), 0, 8);
        $books = Book::with(Book::CARD)->findMany($ids)->sortBy(fn ($b) => array_search($b->id, $ids, true));

        return response()->json($books->map(function (Book $book) {
            $edition = $book->edition();

            return [
                'ad' => $book->label(), 'adres' => lroute('books.show', $book->slug), 'kapak' => $edition->front?->url(480), 'renk' => $book->tones($edition)[3],
                'alt' => $book->authors->pluck('name')->merge($book->ageGroups->map->label())->join(' · '), 'fiyat' => $edition->price !== null ? tl($edition->price) : null,
            ];
        })->values());
    }

    public function show(Request $request, string $slug): View
    {
        $draft = $request->query('signature') && $request->hasValidSignatureWhileIgnoring(['baski']);
        $book = Book::query()->when(! $draft, fn ($q) => $q->published())->where('slug', $slug)->with([
            'visibleEditions' => ['front', 'back', 'spine', 'pages', 'translators'], 'authors', 'illustrators', 'ageGroups', 'genres', 'series',
            'sets' => fn ($q) => $q->published(),
        ])->firstOrFail();

        abort_if($book->visibleEditions->isEmpty(), 404);

        $chosen = $book->visibleEditions->firstWhere('id', $request->integer('baski')) ?? $book->edition();
        $viewer = $book->visibleEditions->mapWithKeys(fn (Edition $e) => [$e->id => [
            'ad' => $e->title ?: $book->label(), 'dil' => $e->language,
            'on' => $e->front?->url(1600), 'onKucuk' => $e->front?->url(960), 'arka' => $e->back?->url(1600), 'arkaKucuk' => $e->back?->url(960), 'sirt' => $e->spine?->url(960),
            'oran' => $this->ratio($e), 'boyMm' => $e->height_mm, 'kalinMm' => $e->thickness_mm, 'sayfa' => $e->page_count, 'cilt' => $e->binding?->value,
            'ton' => $book->tones($e),
            'sayfalar' => $e->preview_enabled ? $e->pages->map(fn ($p) => ['b' => $p->url(), 'k' => $p->url('kucuk')])->all() : [],
        ]]);

        return view('site.kitap', ['book' => $book, 'chosen' => $chosen, 'viewer' => $viewer, 'draft' => $draft && ! $book->isLive(), 'similar' => Catalog::similar($book)]);
    }

    /** Kitabın en/boy oranı: önce kapak görseli, yoksa girilen ölçüler */
    private function ratio(Edition $e): float
    {
        $ratio = match (true) {
            (bool) $e->front?->height => $e->front->width / $e->front->height,
            $e->width_mm && $e->height_mm => $e->width_mm / $e->height_mm,
            default => .75,
        };

        return round(max(.45, min(2, $ratio)), 4);
    }
}
