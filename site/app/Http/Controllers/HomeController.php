<?php

namespace App\Http\Controllers;

use App\Support\Home;
use App\Support\Scene;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $scene = Scene::present();
        $sections = Home::sections();

        // Sahne kapalı ve gösterecek bölüm yoksa açılış öncesi sayfa görünür
        return $scene || $sections->isNotEmpty() ? view('site.ana', compact('scene', 'sections')) : view('site.yakinda');
    }
}
