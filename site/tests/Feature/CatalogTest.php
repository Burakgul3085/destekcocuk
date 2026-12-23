<?php

namespace Tests\Feature;

use App\Enums\Stock;
use App\Models\AgeGroup;
use App\Models\Book;
use App\Models\BookSet;
use App\Models\Genre;
use App\Models\Person;
use App\Models\Series;
use App\Support\Catalog;
use App\Support\PageCache;
use App\Support\Settings;
use App\Support\Theme;
use Tests\Concerns\MakesBooks;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use MakesBooks;

    public function test_every_page_opens_when_there_is_nothing(): void
    {
        foreach (['/kitaplar', '/seriler', '/setler', '/en/books', '/en/series', '/en/sets', '/ara?q=a'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/kitaplar')->assertSee(t('liste.bos'))->assertDontSee('>Seriler<', false);
    }

    public function test_selected_fonts_are_requested_with_the_page(): void
    {
        if (! is_file(public_path('build/manifest.json'))) {
            $this->markTestSkipped('Önce npm run build çalıştırılmalı.');
        }
        $this->withVite();
        $html = $this->get('/kitaplar')->assertOk()->getContent();
        preg_match_all('/<link rel="preload" as="font"[^>]*href="([^"]+)"/', $html, $m);
        $this->assertCount(6, $m[1]);

        foreach (array_keys(Theme::HEADING_FONTS) as $heading) {
            foreach (array_keys(Theme::BODY_FONTS) as $body) {
                Settings::save(['theme.heading_font' => $heading, 'theme.body_font' => $body], 'Yazı tipleri');
                foreach (Theme::fontFiles() as $file) {
                    $this->assertFileExists(public_path(parse_url($file, PHP_URL_PATH)));
                }
            }
        }
    }

    public function test_language_link_leads_to_the_same_page(): void
    {
        $book = $this->book();
        $pairs = ['/' => '/en', '/en' => '', '/kitaplar' => '/en/books', "/kitaplar/{$book->slug}" => "/en/books/{$book->slug}", '/en/sets' => '/setler', '/kitaplar?sirala=ad' => '/en/books?sirala=ad'];
        foreach ($pairs as $from => $to) {
            $html = $this->get($from)->assertOk()->getContent();
            $this->assertSame(1, preg_match('/class="dil" href="([^"]*)"/', $html, $m));
            $this->assertSame(url($to), rtrim($m[1], '/'), $from);
        }
    }

    public function test_only_published_books_with_a_visible_edition_are_shown(): void
    {
        $live = $this->book(['title' => 'Görünen Kitap']);
        $this->book(['title' => 'Taslak Kitap', 'is_published' => false]);
        $this->book(['title' => 'Baskısı Gizli Kitap'], ['is_published' => false]);
        $gone = $this->book(['title' => 'Silinen Kitap']);
        $gone->delete();

        $this->get('/kitaplar')->assertSee('Görünen Kitap')->assertDontSee('Taslak Kitap')->assertDontSee('Baskısı Gizli')->assertDontSee('Silinen Kitap');
        $this->get("/kitaplar/{$live->slug}")->assertOk();
        foreach (['taslak-kitap', 'baskisi-gizli-kitap', $gone->slug, 'hic-olmayan'] as $slug) {
            $this->get("/kitaplar/{$slug}")->assertNotFound();
        }
    }

    public function test_filters_narrow_the_list_and_bad_values_are_ignored(): void
    {
        $age = AgeGroup::create(['name' => ['tr' => '3-5 yaş', 'en' => 'Ages 3-5']]);
        $genre = Genre::create(['name' => ['tr' => 'Masal', 'en' => 'Tale']]);
        $series = Series::create(['name' => 'Ördek Serisi']);
        $person = Person::create(['name' => 'Elif Örnek']);
        $a = $this->book(['title' => 'Birinci Kitap', 'series_id' => $series->id], ['price' => 50, 'stock' => Stock::SoldOut]);
        $a->ageGroups()->attach($age);
        $a->genres()->attach($genre);
        $a->authors()->attach($person);
        $b = $this->book(['title' => 'İkinci Kitap'], ['price' => 90]);
        $b->illustrators()->attach($person);
        $c = $this->book(['title' => 'Üçüncü Kitap'], ['language' => 'en', 'price' => 70]);
        $this->edition($c, ['stock' => Stock::SoldOut]);

        foreach (['yas' => $age->slug, 'tur' => 'masal', 'seri' => 'ordek-serisi'] as $name => $value) {
            $this->get("/kitaplar?{$name}={$value}")->assertSee('Birinci Kitap')->assertDontSee('İkinci Kitap');
        }
        $this->get('/kitaplar?kisi=elif-ornek')->assertSee('Birinci Kitap')->assertSee('İkinci Kitap')->assertDontSee('Üçüncü Kitap');
        $this->get('/kitaplar?dil=en')->assertSee('Üçüncü Kitap')->assertDontSee('Birinci Kitap');
        // Dil ve durum aynı baskıda aranır
        $this->get('/kitaplar?dil=en&durum=tukendi')->assertDontSee('Üçüncü Kitap');
        $this->get('/kitaplar?dil=tr&durum=tukendi')->assertSee('Üçüncü Kitap')->assertSee('Birinci Kitap');
        $this->get('/kitaplar?sirala=ucuz')->assertSeeInOrder(['Birinci Kitap', 'İkinci Kitap']);
        $this->get('/kitaplar?sirala=pahali')->assertSeeInOrder(['İkinci Kitap', 'Üçüncü Kitap', 'Birinci Kitap']);
        foreach (['yas=yok', 'sirala=drop', 'yas[]=1', 'durum=%27', 'sayfa=-3', 'q[]=a'] as $bad) {
            $this->get("/kitaplar?{$bad}")->assertOk()->assertSee('Birinci Kitap');
        }
        $this->get('/kitaplar?sayfa=99')->assertNotFound();
        $this->get('/en/books?yas='.$age->slug)->assertSee('Ages 3-5');
    }

    public function test_search_ignores_case_and_turkish_letters(): void
    {
        $book = $this->book(['title' => 'Işıl Işıl Gökyüzü', 'title_en' => 'Sparkling Sky'], ['isbn' => '978-605-311-000-2']);
        $book->authors()->attach(Person::create(['name' => 'Çağrı Ünlü']));
        $this->book(['title' => 'Başka Bir Şey']);

        foreach (['işil', 'ISIL', 'gokyuzu', 'GÖKYÜZÜ', 'cagri', 'unlu isil', 'sparkling', '9786053110002'] as $text) {
            $this->assertSame([$book->id], Catalog::search($text), $text);
        }
        $this->assertSame([], Catalog::search('işil yokböylekelime'));
        $this->assertSame([], Catalog::search('   %_  '));
        $this->getJson('/ara?q=isil')->assertOk()->assertJsonPath('gruplar.0.tur', 'kitap')->assertJsonCount(1, 'gruplar.0.ogeler')->assertJsonPath('gruplar.0.ogeler.0.ad', 'Işıl Işıl Gökyüzü')->assertJsonPath('gruplar.0.ogeler.0.fiyat', '100 TL');
        $this->getJson('/en/search?q=isil')->assertJsonPath('gruplar.0.ogeler.0.ad', 'Sparkling Sky');
    }

    public function test_book_page_shows_only_filled_information(): void
    {
        $book = $this->book(['title' => 'Künyeli', 'description' => ['tr' => "Birinci <b>paragraf</b>.\n\nİkinci paragraf.", 'en' => null]], ['page_count' => 48, 'width_mm' => 205, 'height_mm' => 280]);

        $this->get("/kitaplar/{$book->slug}")->assertSee('48')->assertSee('20,5 × 28 cm')->assertSee('<div class="tek">', false)->assertSee('<p>İkinci paragraf.</p>', false)->assertSee('&lt;b&gt;paragraf', false)
            ->assertDontSee('ISBN')->assertDontSee('Özgün adı')->assertDontSee('Çeviren')->assertDontSee('class="baski"', false);
        // İngilizcesi yoksa Türkçesi görünür ve dili doğru belirtilir
        $this->get("/en/books/{$book->slug}")->assertSee('İkinci paragraf.')->assertSee('class="tanitim" lang="tr"', false);
    }

    public function test_language_buttons_follow_the_editions(): void
    {
        $book = $this->book(['title' => 'Cesur Ördek'], ['price' => 180]);
        $english = $this->edition($book, ['language' => 'en', 'title' => 'The Brave Duck', 'price' => 210]);
        $hidden = $this->edition($book, ['language' => 'de', 'title' => 'Die Ente', 'is_published' => false]);

        $this->get("/kitaplar/{$book->slug}")->assertSee('data-baski="'.$english->id.'"', false)->assertDontSee('data-baski="'.$hidden->id.'"', false)->assertDontSee('Die Ente');
        $this->get("/kitaplar/{$book->slug}?baski={$english->id}")->assertSee('<title>The Brave Duck', false);
        $this->get("/kitaplar/{$book->slug}?baski={$hidden->id}")->assertSee('<title>Cesur Ördek', false);
        // İngilizce sitede İngilizce baskı önce açılır
        $this->get("/en/books/{$book->slug}")->assertSee('<title>The Brave Duck', false);
    }

    public function test_old_price_and_buttons(): void
    {
        $sale = $this->book([], ['price' => 100, 'list_price' => 150]);
        $this->get("/kitaplar/{$sale->slug}")->assertSee('150 TL</s>', false)->assertSee('Fiyatlar Destek Dükkan satış fiyatıdır');
        $raised = $this->book([], ['price' => 200, 'list_price' => 175]);
        $this->get("/kitaplar/{$raised->slug}")->assertDontSee('175 TL');

        $link = fn (Book $b) => '/git/baski/'.$b->editions()->first()->id;
        $this->get("/kitaplar/{$sale->slug}")->assertSee($link($sale));
        foreach ([['stock' => Stock::SoldOut], ['shop_url' => null]] as $state) {
            $book = $this->book([], $state);
            $this->get("/kitaplar/{$book->slug}")->assertOk()->assertDontSee($link($book));
        }
        $this->get('/kitaplar/'.$this->book([], ['stock' => Stock::Preorder])->slug)->assertSee('ön sipariş ver');
        $this->get('/kitaplar/'.$this->book([], ['stock' => Stock::SoldOut])->slug)->assertSee('Tükendi');
    }

    public function test_series_and_sets(): void
    {
        $series = Series::create(['name' => 'Vakvak Serisi']);
        $empty = Series::create(['name' => 'Boş Seri']);
        $second = $this->book(['title' => 'Vakvak İki', 'series_id' => $series->id, 'series_no' => 2]);
        $first = $this->book(['title' => 'Vakvak Bir', 'series_id' => $series->id, 'series_no' => 1]);
        $draft = $this->book(['title' => 'Vakvak Taslak', 'series_id' => $series->id, 'is_published' => false]);
        $set = BookSet::create(['name' => 'Vakvak Seti', 'price' => 300, 'list_price' => 400, 'shop_url' => self::SHOP, 'is_published' => true]);
        $set->books()->attach([$second->id, $draft->id]);
        $hidden = BookSet::create(['name' => 'Gizli Set', 'is_published' => false]);

        $this->get('/seriler')->assertSee('Vakvak Serisi')->assertDontSee('Boş Seri');
        $this->get("/seriler/{$series->slug}")->assertSeeInOrder(['Vakvak Bir', 'Vakvak İki'])->assertDontSee('Vakvak Taslak');
        $this->get("/seriler/{$empty->slug}")->assertNotFound();
        $this->get('/setler')->assertSee('Vakvak Seti')->assertSee('300 TL')->assertDontSee('Gizli Set');
        $this->get("/setler/{$set->slug}")->assertSee('Vakvak İki')->assertDontSee('Vakvak Taslak')->assertSee("/git/set/{$set->id}");
        $this->get("/setler/{$hidden->slug}")->assertNotFound();
        $this->get("/kitaplar/{$second->slug}")->assertSee('Vakvak Seti');
        $this->get("/kitaplar/{$first->slug}")->assertDontSee('Vakvak Seti');
        $this->get('/kitaplar')->assertSee('/seriler')->assertSee('/setler');
    }

    public function test_drafts_open_only_with_the_panel_link(): void
    {
        $book = $this->book(['title' => 'Gizli Taslak', 'is_published' => false]);
        $url = $book->draftUrl();

        $this->get($url)->assertOk()->assertSee('Gizli Taslak')->assertSee('Taslak: bu kitap henüz yayında değil')->assertSee('noindex');
        $this->get($url.'1')->assertNotFound();
        $this->get("/kitaplar/{$book->slug}?signature=abc")->assertNotFound();
        $this->travel(61)->minutes();
        $this->get($url)->assertNotFound();
    }

    public function test_long_and_odd_names_do_not_break_pages(): void
    {
        $book = $this->book(['title' => str_repeat('Çokuzunbirkelime', 15), 'title_en' => '<script>alert(1)</script>'], ['price' => null, 'shop_url' => null]);
        $same = $this->book(['title' => $book->title]);

        $this->assertNotSame($book->slug, $same->slug);
        $this->get("/kitaplar/{$book->slug}")->assertOk();
        $this->get("/en/books/{$book->slug}")->assertOk()->assertDontSee('<script>alert(1)</script>', false);
        $this->get('/en/books')->assertOk()->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_page_copies_refresh_when_content_changes(): void
    {
        config(['panel.page_cache' => true]);
        $book = $this->book(['title' => 'Eski Ad']);
        PageCache::flush();
        $url = "/kitaplar/{$book->slug}";
        $first = $this->get($url)->assertSee('Eski Ad');

        Book::withoutEvents(fn () => $book->update(['title' => 'Sessiz Değişiklik']));
        $second = $this->get($url)->assertSee('Eski Ad'); // hazır kopya geliyor
        // Güvenlik kodu kopyada bile her ziyarette değişir
        $nonce = fn ($r) => preg_match("/'nonce-([^']+)'/", $r->headers->get('Content-Security-Policy'), $m) ? $m[1] : null;
        $this->assertNotSame($nonce($first), $nonce($second));
        $this->assertStringContainsString('nonce="'.$nonce($second).'"', $second->getContent());

        $book->editions()->first()->update(['price' => 777]);
        $this->get($url)->assertSee('Sessiz Değişiklik')->assertSee('777 TL');
        $book->update(['is_published' => false]);
        $this->get($url)->assertNotFound();
    }
}
