<?php

use App\Models\FormSubmission;
use App\Models\Subscriber;
use App\Support\Health;
use App\Support\Mailing;
use App\Support\Texts;
use App\Support\Trash;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('yazilar:esitle', function () {
    Texts::sync();
    $this->info('Site yazıları eşitlendi.');
})->purpose('Koda eklenen yeni site yazılarını panele işler (her kurulumda çalışır)');

Artisan::command('cop:temizle', fn () => $this->info(Trash::prune().' kayıt kalıcı olarak silindi.'))->purpose('Süresi dolan çöp kutusu kayıtlarını siler');

Artisan::command('veri:temizle', fn () => $this->info(FormSubmission::prune().' eski başvuru, '.Subscriber::prune().' onaylanmamış üyelik silindi.'))->purpose('Saklama süresi dolan başvuruları ve onaylanmayan bülten üyeliklerini siler');
Artisan::command('bulten:gonder', fn () => $this->info(Mailing::run().' bülten e-postası gönderildi.'))->purpose('Gönderilen bülteni sıradaki üyelere yollar');

Schedule::command('cop:temizle')->dailyAt('04:10')->withoutOverlapping();
Schedule::command('veri:temizle')->dailyAt('04:20')->withoutOverlapping();
Schedule::command('bulten:gonder')->everyMinute()->withoutOverlapping(5);
Schedule::call(fn () => Health::beat())->name('nabiz')->everyMinute();
