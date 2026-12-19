<?php

namespace App\Jobs;

use App\Models\PreviewPage;
use App\Support\PageStore;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Filigran ayarı değişince bütün önizleme sayfalarını arka planda yeniler */
class RefreshWatermarks implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $timeout = 3600;

    public int $uniqueFor = 3600;

    public function handle(): void
    {
        PreviewPage::query()->eachById(function (PreviewPage $page) {
            PageStore::render($page);
            $page->touch(); // adresi değişir, tarayıcılar eskisini göstermez
        }, 50);
    }
}
