<?php

namespace App\Support;

use Illuminate\Http\Request;

/** Arama motoru, önizleme ve denetim programlarının ziyareti sayılmaz */
class Robots
{
    public static function is(Request $request): bool
    {
        $agent = (string) $request->userAgent();

        return $agent === '' || preg_match('/bot|crawl|spider|slurp|preview|facebookexternalhit|curl|wget|python|monitor|headless|lighthouse|pingdom|scrap/i', $agent)
            || str_contains((string) $request->header('Sec-Purpose', $request->header('Purpose')), 'prefetch');
    }
}
