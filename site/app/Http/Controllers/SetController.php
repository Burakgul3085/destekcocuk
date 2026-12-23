<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\BookSet;
use App\Support\Viewer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;

class SetController extends Controller
{
    /** Set sayfasının altındaki rafta en çok kaç set durur */
    private const OTHERS = 3;

    public function index(): View
    {
        return view('site.setler', ['sets' => $this->sets()->get()]);
    }

    public function show(string $slug): View
    {
        $set = $this->sets()->where('slug', $slug)->firstOrFail();
        $set->loadMissing(['books.visibleEditions.pages', 'books.illustrators']);

        return view('site.set', [
            'set' => $set, 'others' => $this->sets()->whereKeyNot($set->id)->limit(self::OTHERS)->get(),
            'viewer' => $set->books->mapWithKeys(fn (Book $book) => [$book->edition()->id => Viewer::edition($book, $book->edition())]),
        ]);
    }

    private function sets(): Builder
    {
        return BookSet::published()->with(['cover', 'books' => fn ($q) => $q->published()->with([...Book::CARD, 'visibleEditions.back', 'visibleEditions.spine'])])->orderBy('sort')->orderBy('id');
    }
}
