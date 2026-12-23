<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Support\Blocks;
use App\Support\Legal;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PageController extends Controller
{
    public function __invoke(Request $request, string $slug): View
    {
        $draft = $request->query('signature') && $request->hasValidSignature();
        $page = Page::query()->when(! $draft, fn ($q) => $q->published())->where('slug', $slug)->firstOrFail();

        $data = ['page' => $page, 'blocks' => Blocks::present($page->body), 'draft' => $draft && ! $page->isLive()];

        if (! isset(Legal::LOOKS[$page->legal])) {
            return view('site.sayfa', $data);
        }
        [$data['blocks'], $toc] = Legal::prepare($data['blocks']);

        return view('site.yasal', $data + ['toc' => $toc, 'summary' => Legal::summary($page), 'pages' => Legal::pages()]);
    }
}
