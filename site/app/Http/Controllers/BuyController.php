<?php

namespace App\Http\Controllers;

use App\Models\Edition;
use App\Support\Shop;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Throwable;

/** Satın Al: tıklamayı sayar, Destek Dükkan'daki ürüne gönderir */
class BuyController extends Controller
{
    public function __invoke(Request $request, string $type, int $id): RedirectResponse
    {
        $class = Shop::TYPES[$type];
        $product = $class === Edition::class
            ? Edition::where('is_published', true)->whereHas('book', fn ($q) => $q->withoutTrashed()->published())->with('book')->findOrFail($id)
            : $class::published()->findOrFail($id);
        abort_unless($product->buyable(), 404);

        try {
            Shop::record($request, $product);
        } catch (Throwable $e) {
            report($e); // sayaç bozulsa bile müşteri dükkana gider
        }

        return redirect()->away(Shop::target($product->shop_url, $type))->withHeaders(['Cache-Control' => 'no-store', 'X-Robots-Tag' => 'noindex, nofollow']);
    }
}
