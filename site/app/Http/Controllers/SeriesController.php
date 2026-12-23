<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\BookSet;
use App\Models\Series;
use App\Support\Viewer;
use Illuminate\View\View;

class SeriesController extends Controller
{
    /** Seri sayfasının altında en çok kaç başka seri durur */
    private const OTHERS = 4;

    public function index(): View
    {
        return view('site.seriler', ['series' => Series::forShelf()->get()]);
    }

    public function show(string $slug): View
    {
        $series = Series::forShelf()->where('slug', $slug)->firstOrFail();
        $series->loadMissing(['books.visibleEditions.pages', 'books.illustrators']);

        return view('site.seri', [
            'series' => $series, 'set' => $this->wholeSet($series), 'others' => Series::forShelf()->whereKeyNot($series->id)->limit(self::OTHERS)->get(),
            'viewer' => $series->books->mapWithKeys(fn (Book $book) => [$book->edition()->id => Viewer::edition($book, $book->edition())]),
        ]);
    }

    /** Serinin görünen bütün kitaplarını içeren set; tek kitaplık seride aranmaz */
    private function wholeSet(Series $series): ?BookSet
    {
        if ($series->books->count() < 2) {
            return null;
        }

        return BookSet::forShelf()->whereHas('books', fn ($q) => $q->whereKey($series->books->modelKeys()), '=', $series->books->count())->first();
    }
}
