<?php

use App\Models\FormSubmission;
use App\Models\Subscriber;
use App\Support\BlogImport;
use App\Support\ColouringPack;
use App\Support\Health;
use App\Support\Legal;
use App\Support\Mailing;
use App\Support\Shield;
use App\Support\Texts;
use App\Support\Translation\Translator;
use App\Support\Trash;
use App\Support\Visits;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('yazilar:esitle', function () {
    Texts::sync();
    $this->info('Site yazıları eşitlendi.');
})->purpose('Koda eklenen yeni site yazılarını panele işler (her kurulumda çalışır)');

Artisan::command('yasal:kur', function () {
    $done = Legal::install();
    $this->info($done ? implode(PHP_EOL, $done) : 'Yasal sayfaların hepsi zaten var, hiçbir şey değişmedi.');
})->purpose('Eksik KVKK, gizlilik ve çerez sayfalarını taslak metinleriyle açar; var olan yazılara dokunmaz');

Artisan::command('boyama:kur', fn () => $this->info(ColouringPack::install().' boyama resmi eklendi.'))->purpose('Siteyle gelen boyama resimlerinden eksik olanları ekler');

Artisan::command('cop:temizle', fn () => $this->info(Trash::prune().' kayıt kalıcı olarak silindi.'))->purpose('Süresi dolan çöp kutusu kayıtlarını siler');

Artisan::command('veri:temizle', fn () => $this->info(FormSubmission::prune().' eski başvuru, '.Subscriber::prune().' onaylanmamış üyelik, '.Visits::prune().' eski ziyaret işareti, '.Shield::prune().' eski saldırı sayımı silindi.'))->purpose('Saklama süresi dolan başvuruları ve onaylanmayan bülten üyeliklerini siler');
Artisan::command('bulten:gonder', fn () => $this->info(Mailing::run().' bülten e-postası gönderildi.'))->purpose('Gönderilen bülteni sıradaki üyelere yollar');

Artisan::command('blog:aktar {adresler* : Yazıların adresleri}', function (array $adresler) {
    foreach ($adresler as $url) {
        $import = new BlogImport;
        try {
            $post = $import->import($url);
            $this->info("Taslak eklendi: {$post->activityTitle()}".($import->warnings ? ' (indirilemeyen görsel: '.implode(', ', $import->warnings).')' : ''));
        } catch (RuntimeException $e) {
            $this->error("{$url}: {$e->getMessage()}");
        }
    }
})->purpose('Eski WordPress blogundan yazıyı taslak olarak aktarır');

Artisan::command('ceviri:calistir', fn () => $this->info(Translator::run().' kayıt İngilizceye çevrildi.'))->purpose('Çevrilmeyi bekleyen içeriği İngilizceye çevirir');
Artisan::command('ceviri:esitle', fn () => $this->info(Translator::sync().' kayıt çevrilmeyi bekliyor.'))->purpose('Bütün içeriğin İngilizcesini gözden geçirir (her kurulumda çalışır)');

// Uzun sürebilir: kendi başına çalışır, öteki işleri bekletmez
Schedule::command('ceviri:calistir')->everyMinute()->withoutOverlapping(30)->runInBackground();
Schedule::command('ceviri:esitle')->dailyAt('04:30')->withoutOverlapping();
Schedule::command('cop:temizle')->dailyAt('04:10')->withoutOverlapping();
Schedule::command('veri:temizle')->dailyAt('04:20')->withoutOverlapping();
Schedule::command('bulten:gonder')->everyMinute()->withoutOverlapping(5);
Schedule::call(fn () => Health::beat())->name('nabiz')->everyMinute();
