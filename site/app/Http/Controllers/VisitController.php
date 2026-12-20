<?php

namespace App\Http\Controllers;

use App\Support\Visits;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class VisitController extends Controller
{
    /** Sayfa açılınca tarayıcı burayı haberdar eder; sayfalar hazır kopyadan geldiği için sayma işi ayrıdır */
    public function __invoke(Request $request): Response
    {
        Visits::record($request);

        return response()->noContent();
    }
}
