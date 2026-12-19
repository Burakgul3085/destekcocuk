<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\BookSet;
use Illuminate\View\View;

class SetController extends Controller
{
    public function index(): View
    {
        return view('site.setler', ['sets' => BookSet::published()->with($this->relations())->orderBy('sort')->orderBy('id')->get()]);
    }

    public function show(string $slug): View
    {
        return view('site.set', ['set' => BookSet::published()->where('slug', $slug)->with($this->relations())->firstOrFail()]);
    }

    private function relations(): array
    {
        return ['cover', 'books' => fn ($q) => $q->published()->with(Book::CARD)];
    }
}
