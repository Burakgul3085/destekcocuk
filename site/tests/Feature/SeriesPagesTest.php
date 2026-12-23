<?php

namespace Tests\Feature;

use App\Models\BookSet;
use App\Models\PreviewPage;
use App\Models\Series;
use App\Support\PageCache;
use App\Support\Rows;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesBooks;
use Tests\TestCase;

/** Seriler: büyük açık kitap ve okuma şeridi */
class SeriesPagesTest extends TestCase
{
    use MakesBooks, RefreshDatabase;

    /** @param array<int, string> $titles sıra numarası => ad */
    private function series(string $name, array $titles, array $data = []): Series
    {
        $series = Series::create($data + ['name' => $name, 'is_published' => true]);
        foreach ($titles as $no => $title) {
            $this->book(['title' => $title, 'series_id' => $series->id, 'series_no' => $no], ['page_count' => 32]);
        }

        return $series->fresh();
    }

    private function page(string $url): string
    {
        PageCache::flush();

        return $this->get($url)->assertOk()->getContent();
    }

    public function test_one_series_has_a_page_but_no_tabs_or_arrows(): void
    {
        $this->series('Gölet Dizisi', [1 => 'Birinci', 2 => 'İkinci'], ['description' => ['tr' => 'Kısa tanıtım', 'en' => null]]);
        $html = $this->page('/seriler');

        foreach (['Gölet Dizisi', 'Kısa tanıtım', '2 kitabı gör', 'Birinci', 'İkinci', 'data-defter'] as $text) {
            $this->assertStringContainsString($text, $html);
        }
        $this->assertStringNotContainsString('defterayrac', $html);
        $this->assertStringNotContainsString('deftercevir', $html);
    }

    public function test_several_series_get_tabs_and_drafts_stay_hidden(): void
    {
        $a = $this->series('Gölet Dizisi', [1 => 'Birinci']);
        $b = $this->series('Orman Dizisi', [1 => 'Ağaç']);
        $this->series('Gizli Dizi', [1 => 'Saklı'], ['is_published' => false]);
        $this->series('Boş Dizi', []);
        $html = $this->page('/seriler');

        $this->assertStringContainsString('href="#seri-'.$a->slug.'"', $html);
        $this->assertStringContainsString('id="seri-'.$b->slug.'"', $html);
        $this->assertSame(1, preg_match_all('/<article class="defteryaprak secili"/', $html));
        $this->assertStringContainsString('1 / 2', $html);
        $this->assertStringNotContainsString('Gizli Dizi', $html);
        $this->assertStringNotContainsString('Boş Dizi', $html);
    }

    public function test_no_series_shows_a_plain_message(): void
    {
        $html = $this->page('/seriler');
        $this->assertStringContainsString(e(t('seri.bos')), $html);
        $this->assertStringNotContainsString('data-defter', $html);
    }

    public function test_long_series_shows_twelve_books_on_the_page_and_all_on_its_own(): void
    {
        $series = $this->series('Uzun Dizi', array_combine(range(1, 14), array_map(fn ($i) => "Cilt-$i-", range(1, 14))));
        $html = $this->page('/seriler');

        $this->assertStringContainsString('Cilt-12-', $html);
        $this->assertStringNotContainsString('Cilt-13-', $html);
        $this->assertStringContainsString('14 kitabı gör', $html);
        $this->assertStringContainsString('id="durak-14"', $this->page('/seriler/'.$series->slug));
    }

    public function test_detail_follows_the_reading_order(): void
    {
        $series = $this->series('Gölet Dizisi', [3 => 'Üçüncü', 1 => 'Birinci', 2 => 'İkinci']);
        $this->book(['title' => 'Taslak Kitap', 'series_id' => $series->id, 'series_no' => 4, 'is_published' => false]);
        PageCache::flush();

        $this->get('/seriler/'.$series->slug)->assertOk()->assertDontSee('Taslak Kitap')
            ->assertSeeInOrder(['1. kitaptan başla', 'id="durak-1"', 'Birinci', 'id="durak-2"', 'İkinci', 'id="durak-3"', 'Üçüncü'], false)
            ->assertSee('toplam 96 sayfa')->assertDontSee('Bu serinin seti var')->assertDontSee('Diğer seriler')->assertDontSee('data-yerinde', false);
    }

    public function test_missing_numbers_are_not_made_up(): void
    {
        $series = $this->series('Numarasız', []);
        $this->book(['title' => 'Tek Kitap', 'series_id' => $series->id]);
        $html = $this->page('/seriler/'.$series->slug);

        $this->assertStringContainsString('İlk kitaptan başla', $html);
        $this->assertStringNotContainsString('class="durakno"', $html);
        $this->assertStringNotContainsString('class="durakkac"', $html);
    }

    public function test_set_card_only_when_the_set_covers_the_whole_series(): void
    {
        $series = $this->series('Gölet Dizisi', [1 => 'Birinci', 2 => 'İkinci']);
        $set = BookSet::create(['name' => 'Gölet Seti', 'price' => 150, 'is_published' => true]);
        $set->books()->attach($series->books()->first()->id);
        $this->assertStringNotContainsString('Bu serinin seti var', $this->page('/seriler/'.$series->slug));

        $set->books()->sync($series->books()->pluck('books.id'));
        $html = $this->page('/seriler/'.$series->slug);
        foreach (['Bu serinin seti var', 'Gölet Seti', '150 TL', '50 TL kazanç'] as $text) {
            $this->assertStringContainsString($text, $html);
        }

        $set->update(['is_published' => false]);
        $this->assertStringNotContainsString('Bu serinin seti var', $this->page('/seriler/'.$series->slug));
    }

    public function test_look_inside_needs_uploaded_pages_and_other_series_are_linked(): void
    {
        $series = $this->series('Gölet Dizisi', [1 => 'Birinci', 2 => 'İkinci']);
        $other = $this->series('Orman Dizisi', [1 => 'Ağaç']);
        $edition = $series->books()->orderBy('series_no')->first()->editions()->first();
        (new PreviewPage)->forceFill(['edition_id' => $edition->id, 'folder' => 'deneme', 'width' => 800, 'height' => 1000, 'sort' => 1])->save();
        $html = $this->page('/seriler/'.$series->slug);

        $this->assertSame(1, substr_count($html, 'data-yerinde="'));
        $this->assertStringContainsString('data-yerinde="'.$edition->id.'"', $html);
        $this->assertStringContainsString('/seriler/'.$other->slug.'"', $html);

        $edition->update(['preview_enabled' => false]);
        $this->assertStringNotContainsString('data-yerinde', $this->page('/seriler/'.$series->slug));
    }

    public function test_panel_text_is_escaped_and_english_works(): void
    {
        $series = $this->series('Kötü <b>Ad</b> "tırnak"', [1 => '<i>Eğik</i>', 2 => 'İkinci'], ['description' => ['tr' => str_repeat('Uzun <script>alert(1)</script> metin. ', 30), 'en' => 'Short text']]);

        foreach (['/seriler', '/seriler/'.$series->slug] as $url) {
            $html = $this->page($url);
            foreach (['<b>Ad</b>', '<i>Eğik</i>', '<script>alert(1)'] as $bad) {
                $this->assertStringNotContainsString($bad, $html);
            }
        }
        $html = $this->page('/en/series/'.$series->slug);
        foreach (['Short text', 'Start with book 1', 'Read them in order', '2 books'] as $text) {
            $this->assertStringContainsString($text, $html);
        }
    }

    public function test_books_stand_in_centred_rows(): void
    {
        $this->assertSame([], Rows::stand(0, 1));
        foreach ([[1, 1], [4, 1], [5, 2], [7, 3], [12, 3]] as [$count, $rows]) {
            $places = Rows::stand($count, $rows);
            $this->assertCount($count, $places);
            $this->assertCount($count, array_unique(array_map(fn ($p) => $p[0].'|'.$p[1], $places)), 'iki kitap aynı yerde durmaz');
            foreach (collect($places)->groupBy(1) as $row) {
                $this->assertEqualsWithDelta(0, collect($row)->sum(0), .001, 'sıra ortalanır');
            }
        }
    }
}
