<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Person;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class PersonController extends Controller
{
    public function index(): View
    {
        return view('site.kisiler', ['people' => $this->people()]);
    }

    public function show(string $slug): View
    {
        $card = [...Book::CARD, 'authors.photo', 'illustrators.photo', 'visibleEditions.translators.photo'];
        $person = Person::listed()->where('slug', $slug)->with(['photo', 'books' => fn ($q) => $q->published()->with($card)->newest()])
            ->withCount('liveTranslations as translations_count')->firstOrFail();
        $translated = Book::published()->whereHas('visibleEditions.translators', fn ($q) => $q->whereKey($person->id))->with($card)->newest()->get();

        $shelves = collect([
            'yazdi' => $person->books->where('pivot.role', 'author'), 'cizdi' => $person->books->where('pivot.role', 'illustrator'), 'cevirdi' => $translated,
        ])->filter->isNotEmpty()->map->values();
        $books = $shelves->flatten()->unique('id');

        return view('site.kisi', ['person' => $person, 'shelves' => $shelves, 'books' => $books, 'partners' => $this->partners($person, $books), 'neighbours' => $this->neighbours($person)]);
    }

    /** Ağaçta yaşayanlar, Türkçe alfabe sırasıyla @return Collection<int, Person> */
    private function people(): Collection
    {
        return Person::listed()->with(['photo', 'books' => fn ($q) => $q->published()->with('visibleEditions.front')->newest()])->withCount('liveTranslations as translations_count')->get()
            ->sort(fn ($a, $b) => collator_create('tr')->compare($a->name, $b->name))->values();
    }

    /**
     * Aynı kitapta emeği olanlar; en çok kitabı birlikte yaptıkları önde
     *
     * @return Collection<int, array{kisi: Person, kitaplar: Collection<int, Book>}>
     */
    private function partners(Person $person, Collection $books): Collection
    {
        return $books->flatMap(fn (Book $b) => $b->authors->concat($b->illustrators)->concat($b->visibleEditions->flatMap->translators)->unique('id')->map(fn (Person $p) => ['kisi' => $p, 'kitap' => $b]))
            ->reject(fn ($row) => $row['kisi']->is($person))->groupBy(fn ($row) => $row['kisi']->id)
            ->map(fn (Collection $rows) => ['kisi' => $rows[0]['kisi'], 'kitaplar' => $rows->pluck('kitap')])
            ->sortByDesc(fn ($row) => $row['kitaplar']->count())->take(6)->values();
    }

    /** Alfabede önceki ve sonraki kişi; uçtakiler başa döner @return Collection<string, Person> */
    private function neighbours(Person $person): Collection
    {
        $people = $this->people();
        $at = $people->search(fn (Person $p) => $p->is($person));
        $count = $people->count();

        return collect(['onceki' => $people[($at + $count - 1) % $count], 'sonraki' => $people[($at + 1) % $count]])->reject(fn (Person $p) => $p->is($person))->unique('id');
    }
}
