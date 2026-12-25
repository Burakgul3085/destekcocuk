<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\BookSet;
use App\Models\Edition;
use App\Support\Catalog;
use App\Support\Viewer;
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
    public function show(Request $request, string $slug): View
    {
        $draft = $request->query('signature') && $request->hasValidSignatureWhileIgnoring(['baski']);
        $book = Book::query()->when(! $draft, fn ($q) => $q->published())->where('slug', $slug)->with([
            'visibleEditions' => ['front', 'back', 'spine', 'pages', 'translators'], 'authors', 'illustrators', 'ageGroups', 'genres', 'series',
            'approvedComments',
        ])->firstOrFail();

        abort_if($book->visibleEditions->isEmpty(), 404);

        $chosen = $book->visibleEditions->first(fn (Edition $e) => (string) $e->id === $request->query('baski')) ?? $book->edition();
        $viewer = $book->visibleEditions->mapWithKeys(fn (Edition $e) => [$e->id => Viewer::edition($book, $e)]);

        // Kitabın serisi ve setleri: yayındaki öbür kitaplarıyla
        $family = $book->series?->is_published ? $book->series->books()->published()->with(Book::CARD)->get() : collect();
        $sets = BookSet::forShelf()->whereHas('books', fn ($q) => $q->whereKey($book->getKey()))->get();

        return view('site.kitap', ['book' => $book, 'chosen' => $chosen, 'viewer' => $viewer, 'draft' => $draft && ! $book->isLive(), 'similar' => Catalog::similar($book), 'family' => $family->count() > 1 ? $family : collect(), 'sets' => $sets]);
    }
}
