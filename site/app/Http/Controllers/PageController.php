<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Support\Blocks;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PageController extends Controller
{
    public function __invoke(Request $request, string $slug): View
    {
        $draft = $request->query('signature') && $request->hasValidSignature();
        $page = Page::query()->when(! $draft, fn ($q) => $q->published())->where('slug', $slug)->firstOrFail();

        return view('site.sayfa', ['page' => $page, 'blocks' => Blocks::present($page->body), 'draft' => $draft && ! $page->isLive()]);
    }
}
