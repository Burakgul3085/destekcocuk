<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Series;
use Illuminate\View\View;

class SeriesController extends Controller
{
    public function index(): View
    {
        return view('site.seriler', ['series' => Series::published()->with(['books' => fn ($q) => $q->published()->with(Book::CARD)])->orderBy('sort')->orderBy('id')->get()]);
    }

    public function show(string $slug): View
    {
        return view('site.seri', ['series' => Series::published()->where('slug', $slug)->with(['books' => fn ($q) => $q->published()->with(Book::CARD)])->firstOrFail()]);
    }
}
