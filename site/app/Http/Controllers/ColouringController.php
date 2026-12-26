<?php

namespace App\Http\Controllers;

use App\Models\Colouring;
use App\Support\Robots;
use App\Support\Visits;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Boyama atölyesi: resimlerin duvarı ve boyama masası */
class ColouringController extends Controller
{
    /** Boyama masasının altında önerilen başka resim sayısı */
    private const OTHERS = 6;

    public function index(): View
    {
        return view('site.boyamalar', ['colourings' => Colouring::published()->with('book')->ordered()->get()]);
    }

    public function show(string $slug): View
    {
        $colouring = Colouring::published()->with(['book.visibleEditions.front'])->where('slug', $slug)->firstOrFail();

        return view('site.boyama', [
            'colouring' => $colouring, 'book' => $colouring->liveBook(),
            'others' => Colouring::published()->whereKeyNot($colouring->id)->orderByRaw('level = ? desc', [$colouring->level])->ordered()->limit(self::OTHERS)->get(),
        ]);
    }

    /** "Bitirdim"e basıldı: yalnız sayı artar, kimin bastığı ve ne çizdiği bilinmez */
    public function finished(Request $request): Response
    {
        $id = $request->input('no');
        if (is_scalar($id) && ctype_digit((string) $id) && strlen((string) $id) < 16 && ! Robots::is($request) && ! $request->user() && Colouring::published()->whereKey($id)->exists() && Visits::first($request, "boyama-{$id}")) {
            DB::table('colourings')->where('id', $id)->increment('finished');
        }

        return response()->noContent();
    }
}
