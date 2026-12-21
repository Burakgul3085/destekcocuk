<?php

namespace Tests\Feature;

use App\Models\AgeGroup;
use App\Models\Book;
use App\Models\BookSet;
use App\Models\Genre;
use App\Models\Person;
use App\Models\PostCategory;
use App\Models\Series;
use App\Support\PageCache;
use App\Support\SiteSearch;
use Tests\Concerns\MakesBooks;
use Tests\Concerns\MakesContent;
use Tests\TestCase;

class SearchTest extends TestCase
{
    use MakesBooks, MakesContent;

    /** @return array<string, list<string>> grup türü => bulunan adlar */
    private function found(string $text): array
    {
        return collect(SiteSearch::run($text, 50))->mapWithKeys(fn ($g) => [$g['tur'] => array_column($g['ogeler'], 'ad')])->all();
    }

    private function world(): void
    {
        $person = Person::create(['name' => 'Zümrüt Kalemci', 'has_profile' => true]);
        $series = Series::create(['name' => 'Kuyruklu Yıldız Serisi', 'is_published' => true]);
        $age = AgeGroup::create(['name' => ['tr' => '6-8 yaş', 'en' => 'Ages 6-8']]);
        $genre = Genre::create(['name' => ['tr' => 'Macera', 'en' => 'Adventure']]);
        $book = $this->book(['title' => 'Pırıltılı Deniz', 'title_en' => 'Glittering Sea', 'series_id' => $series->id]);
        $book->authors()->attach($person);
        $book->ageGroups()->attach($age);
        $book->genres()->attach($genre);
        $this->book(['title' => 'Gizli Taslak Kitap', 'is_published' => false])->authors()->attach(Person::create(['name' => 'Gizli Yazar']));
        BookSet::create(['name' => 'Yaz Tatili Seti', 'is_published' => true])->books()->attach($book);
        BookSet::create(['name' => 'Yayında Olmayan Set', 'is_published' => false]);
        $category = PostCategory::create(['name' => ['tr' => 'Ebeveynlere', 'en' => 'For parents']]);
        $this->blogPost(['title' => ['tr' => 'Masal saatinde neler okunur?', 'en' => 'What to read at story time'], 'post_category_id' => $category->id, 'body' => [$this->text('<p>Uykudan önce çocuklarla kitap okumak.</p>')]]);
        $this->blogPost(['title' => ['tr' => 'Taslak yazı masal', 'en' => null], 'is_published' => false]);
        $this->sitePage(['title' => ['tr' => 'Hakkımızda', 'en' => 'About us'], 'slug' => 'hakkimizda']);
    }

    public function test_search_finds_books_people_series_sets_categories_posts_and_pages(): void
    {
        $this->world();

        $this->assertSame(['Pırıltılı Deniz'], $this->found('pırıltı')['kitap']);
        $this->assertSame(['Pırıltılı Deniz'], $this->found('PIRILTILI')['kitap']);
        $this->assertSame(['Zümrüt Kalemci'], $this->found('zumrut')['kisi']);
        $this->assertContains('Pırıltılı Deniz', $this->found('zümrüt')['kitap']); // yazarın kitabı da gelir
        $this->assertSame(['Kuyruklu Yıldız Serisi'], $this->found('kuyruklu')['seri']);
        $this->assertSame(['Yaz Tatili Seti'], $this->found('tatil')['set']);
        $this->assertSame(['6-8 yaş'], $this->found('6-8')['kategori']);
        $this->assertSame(['Macera'], $this->found('macera')['kategori']);
        $this->assertContains('Ebeveynlere', $this->found('ebeveyn')['kategori']);
        $this->assertSame(['Masal saatinde neler okunur?'], $this->found('masal')['yazi']);
        $this->assertSame(['Masal saatinde neler okunur?'], $this->found('uykudan')['yazi']); // yazının içindeki kelime
        $this->assertSame(['Hakkımızda'], $this->found('hakkimizda')['sayfa']);
        $this->assertContains('İletişim', $this->found('iletisim')['sayfa'] ?? []);
        $this->assertContains('Toplu alım', $this->found('okul')['sayfa'] ?? []); // sayfaya eklenen anahtar kelimeyle
        $this->assertContains('Kitaplar', $this->found('kitaplar')['sayfa']);

        // yayında olmayanlar hiç görünmez
        foreach (['gizli', 'taslak', 'yayinda olmayan'] as $hidden) {
            $this->assertSame([], array_diff_key($this->found($hidden), ['sayfa' => 1]), $hidden);
        }
        $this->assertSame([], SiteSearch::run(''));
        $this->assertSame([], SiteSearch::run('  %_<>  '));
        $this->assertSame([], SiteSearch::run('pırıltı yokböylekelime'));
    }

    public function test_search_endpoint_returns_groups_and_the_results_page(): void
    {
        $this->world();

        $this->getJson('/ara?q=deniz')->assertOk()->assertJsonPath('gruplar.0.tur', 'kitap')->assertJsonPath('gruplar.0.ogeler.0.ad', 'Pırıltılı Deniz')
            ->assertJsonPath('gruplar.0.ogeler.0.adres', '/kitaplar/'.Book::where('title', 'Pırıltılı Deniz')->value('slug'))->assertJsonPath('tumu', url('/ara?q=deniz'));
        $this->getJson('/ara?q=a')->assertOk()->assertJsonPath('gruplar', [])->assertJsonPath('toplam', 0);
        $this->getJson('/ara?q[]=x')->assertOk()->assertJsonPath('gruplar', []);
        $this->getJson('/ara?q='.str_repeat('ğ', 500))->assertOk();
        $this->getJson('/en/search?q=glittering')->assertJsonPath('gruplar.0.ogeler.0.ad', 'Glittering Sea')->assertJsonPath('gruplar.0.baslik', 'Books');
        $this->getJson('/en/search?q=adventure')->assertJsonPath('gruplar.0.ogeler.0.ad', 'Adventure');

        $this->get('/ara?q=zümrüt')->assertOk()->assertSee('Arama')->assertSee('Zümrüt Kalemci')->assertSee('Pırıltılı Deniz')
            ->assertSee('href="#sonuc-kisi"', false)->assertSee('noindex', false);
        $this->get('/ara?q=yokbøylebirsey')->assertOk()->assertSee(t('arama.yok'));
        $this->get('/ara')->assertOk()->assertSee(t('arama.bos_baslik'))->assertSee('6-8 yaş');
        $this->get('/ara?q=<script>alert(1)</script>')->assertOk()->assertDontSee('<script>alert(1)</script>', false);
        $this->get('/en/search?q=about')->assertOk()->assertSee('About us');

        // her sayfadaki arama penceresi: kutu doğru adrese gider, hızlı erişimde yaş grupları vardır
        $this->get('/kitaplar')->assertSee('data-ara="'.url('/ara').'"', false)->assertSee('action="'.url('/ara').'"', false)->assertSee('aramacip yas', false);
    }

    public function test_results_follow_panel_changes(): void
    {
        $this->world();
        $this->assertSame(['Pırıltılı Deniz'], $this->found('pırıltı')['kitap']);

        Book::where('title', 'Pırıltılı Deniz')->first()->update(['title' => 'Işıltılı Deniz']);
        $this->assertArrayNotHasKey('kitap', $this->found('pırıltı'));
        $this->assertSame(['Işıltılı Deniz'], $this->found('isiltili')['kitap']);

        Series::where('name', 'Kuyruklu Yıldız Serisi')->update(['is_published' => false]);
        PageCache::flush();
        $this->assertArrayNotHasKey('seri', $this->found('kuyruklu'));
    }
}
