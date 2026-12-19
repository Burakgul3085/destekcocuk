<?php

use App\Support\Texts;
use App\Support\Trash;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('yazilar:esitle', function () {
    Texts::sync();
    $this->info('Site yazıları eşitlendi.');
})->purpose('Koda eklenen yeni site yazılarını panele işler (her kurulumda çalışır)');

Artisan::command('cop:temizle', fn () => $this->info(Trash::prune().' kayıt kalıcı olarak silindi.'))->purpose('Süresi dolan çöp kutusu kayıtlarını siler');

Schedule::command('cop:temizle')->dailyAt('04:10')->withoutOverlapping();
