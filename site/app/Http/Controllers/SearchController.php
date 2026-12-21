<?php

namespace App\Http\Controllers;

use App\Models\AgeGroup;
use App\Support\Menus;
use App\Support\SiteSearch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Sitede arama: kutuya yazınca öneriler (JSON), Enter'a basınca bütün sonuçlar sayfası */
class SearchController extends Controller
{
    public function __invoke(Request $request): JsonResponse|View
    {
        $q = $request->query('q');
        $text = mb_substr(trim((string) preg_replace('/\s+/u', ' ', is_string($q) ? $q : '')), 0, 80);

        if ($request->wantsJson()) {
            $groups = mb_strlen($text) >= 2 ? SiteSearch::run($text, 4) : [];

            return response()->json(['gruplar' => $groups, 'toplam' => array_sum(array_column($groups, 'toplam')), 'tumu' => lroute('search', ['q' => $text])]);
        }

        $groups = mb_strlen($text) >= 2 ? SiteSearch::run($text, 60) : [];

        return view('site.ara', [
            'text' => $text, 'groups' => $groups, 'total' => array_sum(array_column($groups, 'toplam')),
            'quick' => collect(Menus::items('ust'))->reject(fn ($i) => $i['dis'])->values()->all(),
            'ages' => AgeGroup::whereHas('books', fn ($q) => $q->published())->get(),
        ]);
    }
}
