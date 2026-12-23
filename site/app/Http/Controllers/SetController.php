<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\BookSet;
use App\Support\Viewer;
use Illuminate\View\View;

class SetController extends Controller
{
    /** Set sayfasının altındaki rafta en çok kaç set durur */
    private const OTHERS = 3;

    public function index(): View
    {
        return view('site.setler', ['sets' => BookSet::forShelf()->get()]);
    }

    public function show(string $slug): View
    {
        $set = BookSet::forShelf()->where('slug', $slug)->firstOrFail();
        $set->loadMissing(['books.visibleEditions.pages', 'books.illustrators']);

        return view('site.set', [
            'set' => $set, 'others' => BookSet::forShelf()->whereKeyNot($set->id)->limit(self::OTHERS)->get(),
            'viewer' => $set->books->mapWithKeys(fn (Book $book) => [$book->edition()->id => Viewer::edition($book, $book->edition())]),
        ]);
    }
}
