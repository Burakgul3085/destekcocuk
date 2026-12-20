<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Person;
use Illuminate\View\View;

class PersonController extends Controller
{
    public function index(): View
    {
        $people = Person::listed()->with(['photo', 'books' => fn ($q) => $q->published()])->withCount(['translations' => fn ($q) => $q->where('is_published', true)])->get()
            ->sort(fn ($a, $b) => collator_create('tr')->compare($a->name, $b->name))->values();

        return view('site.kisiler', ['people' => $people]);
    }

    public function show(string $slug): View
    {
        $person = Person::listed()->where('slug', $slug)->with(['photo', 'books' => fn ($q) => $q->published()->with(Book::CARD)->newest()])->firstOrFail();
        $translated = Book::published()->whereHas('visibleEditions.translators', fn ($q) => $q->whereKey($person->id))->with(Book::CARD)->newest()->get();

        return view('site.kisi', ['person' => $person, 'shelves' => collect([
            'yazdi' => $person->books->where('pivot.role', 'author'), 'cizdi' => $person->books->where('pivot.role', 'illustrator'), 'cevirdi' => $translated,
        ])->filter->isNotEmpty()]);
    }
}
