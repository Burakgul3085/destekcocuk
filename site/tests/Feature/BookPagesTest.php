<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\BookSet;
use App\Models\Edition;
use App\Models\PreviewPage;
use App\Models\Series;
use App\Support\MediaStore;
use App\Support\PageCache;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\MakesBooks;
use Tests\TestCase;

/** Kitaplar sayfasının rafları ve kitap sayfasının bölümleri */
class BookPagesTest extends TestCase
{
    use MakesBooks, RefreshDatabase;

    private function page(string $url): string
    {
        PageCache::flush();

        return $this->get($url)->assertOk()->getContent();
    }

    private function preview(Edition $edition, int $count): void
    {
        foreach (range(1, $count) as $i) {
            (new PreviewPage)->forceFill(['edition_id' => $edition->id, 'folder' => "e{$edition->id}s{$i}", 'width' => 800, 'height' => 1000, 'sort' => $i])->save();
        }
    }

    public function test_ribbons_say_the_state_and_the_place_in_the_series(): void
    {
        $series = Series::create(['name' => 'Gölet Dizisi', 'is_published' => true]);
        $hidden = Series::create(['name' => 'Gizli Dizi', 'is_published' => false]);
        $this->book(['title' => 'Sıralı', 'series_id' => $series->id, 'series_no' => 2]);
        $this->book(['title' => 'Bitmiş'], ['stock' => 'sold_out']);
        $this->book(['title' => 'Bekleyen'], ['stock' => 'preorder']);
        $this->book(['title' => 'Gizli serili', 'series_id' => $hidden->id, 'series_no' => 7]);
        $this->book(['title' => 'Sade']);
        $html = $this->page('/kitaplar');

        foreach (['<b class="s-sira">2. kitap</b>', '<b class="s-tukendi">Tükendi</b>', '<b class="s-on-siparis">Ön siparişte</b>'] as $ribbon) {
            $this->assertSame(1, substr_count($html, $ribbon), $ribbon);
        }
        $this->assertSame(3, substr_count($html, 'class="sarkan"'));
        $this->assertStringNotContainsString('7. kitap', $html);
    }

    public function test_shelf_shows_the_real_spine_and_writes_the_title_when_there_is_none(): void
    {
        $tall = MediaStore::store($this->picture(60, 2400), 'sirt.jpg');
        $short = MediaStore::store($this->picture(30, 700, [200, 40, 40]), 'sirt2.jpg');
        $broken = MediaStore::store($this->picture(50, 2000, [40, 200, 40]), 'sirt3.jpg');
        Storage::disk('public')->put("medya/{$broken->folder}/{$broken->file}", 'bozuk');
        $this->book(['title' => 'Uzun sırtlı'], ['spine_id' => $tall->id]);
        $this->book(['title' => 'Kısa sırtlı'], ['spine_id' => $short->id]);
        $this->book(['title' => 'Bozuk sırtlı'], ['spine_id' => $broken->id]);
        $this->book(['title' => 'Sırtsız']);

        foreach (['/kitaplar', '/en/books'] as $url) {
            $html = $this->page($url);
            $this->assertStringContainsString("medya/{$tall->folder}/sirt.webp", $html);
            $this->assertStringContainsString($short->url(480), $html, 'küçük görsel olduğu gibi kullanılır');
            $this->assertStringContainsString($broken->url(480), $html, 'kopya üretilemezse sayfa yine açılır');
            $this->assertSame(1, substr_count($html, '<span class="sirt" aria-hidden="true"><i>'));
            $this->assertStringContainsString('<i>Sırtsız</i>', $html);
        }

        [$w, $h] = getimagesizefromstring(Storage::disk('public')->get("medya/{$tall->folder}/sirt.webp"));
        $this->assertSame([23, 900], [$w, $h]);
        Storage::disk('public')->assertMissing("medya/{$short->folder}/sirt.webp");
    }

    public function test_opened_cover_shows_the_first_page_only_when_allowed(): void
    {
        $open = $this->book()->editions()->first();
        $this->preview($open, 2);
        $closed = $this->book([], ['preview_enabled' => false])->editions()->first();
        $this->preview($closed, 1);
        $this->book();
        $html = $this->page('/kitaplar');

        $this->assertSame(3, substr_count($html, 'class="ic"'));
        $this->assertSame(1, substr_count($html, 'data-ic="'));
        $this->assertStringContainsString("sayfa/e{$open->id}s1/kucuk", $html);
        $this->assertStringNotContainsString("sayfa/e{$closed->id}s1", $html);
    }

    public function test_filter_window_counts_choices_and_empty_shelf_has_no_duck(): void
    {
        $this->book(['title' => 'Biri']);
        $this->book(['title' => 'Öbürü'], ['stock' => 'sold_out']);
        $html = $this->page('/kitaplar?durum=tukendi&sirala=ad');

        $this->assertMatchesRegularExpression('/popovertarget="suz".*Süz<b>2<\/b>/', $html);
        $this->assertStringContainsString('Raflara bak (1 kitap)', $html);
        $this->assertDoesNotMatchRegularExpression('/Süz<b>/', $this->page('/kitaplar'));

        $empty = $this->page('/kitaplar?q=yokboyle');
        $this->assertStringContainsString('class="bostahta"', $empty);
        $this->assertStringNotContainsString('gorsel/ordek.webp', substr($empty, strpos($empty, '<section class="raf"'), strpos($empty, '</section>') - strpos($empty, '<section class="raf"')));
    }

    public function test_inside_section_pairs_pages_per_edition(): void
    {
        $book = $this->book();
        $first = $book->editions()->first();
        $this->preview($first, 4);
        $second = $this->edition($book, ['language' => 'en']);
        $this->preview($second, 1);
        $html = $this->page('/kitaplar/'.$book->slug);

        $this->assertStringContainsString('Kitabın içinden', $html);
        foreach (['1' => 2, '2-3' => 1, '4' => 1] as $no => $times) {
            $this->assertSame($times, substr_count($html, "Kitabı {$no}. sayfadan aç"), (string) $no);
        }
        $this->assertMatchesRegularExpression('/class="icinden" data-bilgi="'.$second->id.'"\s+hidden/', $html);

        Edition::query()->update(['preview_enabled' => false]);
        $html = $this->page('/kitaplar/'.$book->slug);
        $this->assertStringNotContainsString('Kitabın içinden', $html);
        $this->assertStringNotContainsString('class="devami"', $html);
    }

    public function test_size_drawing_needs_both_measures_and_keeps_the_ratio(): void
    {
        $book = $this->book([], ['width_mm' => 210, 'height_mm' => 297]);
        $html = $this->page('/kitaplar/'.$book->slug);
        $this->assertStringContainsString('Ne kadar büyük?', $html);
        $this->assertSame(2, preg_match_all('/width:calc\(106\.1px\*var\(--k,1\)\);height:calc\(150px\*/', $html), 'A4 boyundaki kitap A4 ile aynı çizilir');

        Edition::query()->update(['height_mm' => 900, 'width_mm' => 900]);
        $this->assertStringContainsString('width:calc(150px*var(--k,1));height:calc(150px*', $this->page('/kitaplar/'.$book->slug), 'çok büyük kitap da karta sığar');

        Edition::query()->update(['height_mm' => null]);
        $this->assertStringNotContainsString('Ne kadar büyük?', $this->page('/kitaplar/'.$book->slug));
    }

    public function test_series_shelf_marks_this_book_and_suggestions_do_not_repeat_it(): void
    {
        $series = Series::create(['name' => 'Gölet Dizisi', 'is_published' => true]);
        $two = $this->book(['title' => 'İkinci', 'series_id' => $series->id, 'series_no' => 2]);
        $one = $this->book(['title' => 'Birinci', 'series_id' => $series->id, 'series_no' => 1]);
        $this->book(['title' => 'Taslak', 'series_id' => $series->id, 'series_no' => 3, 'is_published' => false]);
        $other = $this->book(['title' => 'Bambaşka']);
        $html = $this->page('/kitaplar/'.$two->slug);
        $shelf = substr($html, strpos($html, 'seriraf'), strpos($html, 'class="yorumlar') - strpos($html, 'seriraf'));

        $this->assertLessThan(strpos($shelf, 'İkinci</strong>'), strpos($shelf, 'Birinci</strong>'));
        $this->assertSame(1, substr_count($shelf, 'Bu kitap'));
        $this->assertSame(1, substr_count($shelf, 'aria-current="page"'));
        $this->assertStringNotContainsString('Taslak', $html);
        $similar = substr($html, strpos($html, 'class="benzer"'));
        $this->assertStringContainsString($other->slug, $similar);
        $this->assertStringNotContainsString('Birinci</strong>', $similar);

        $series->update(['is_published' => false]);
        $html = $this->page('/kitaplar/'.$two->slug);
        $this->assertStringNotContainsString('seriraf', $html);
        $this->assertStringContainsString($one->slug, substr($html, strpos($html, 'class="benzer"')), 'seri gizliyse kitabı önerilerde çıkabilir');
    }

    public function test_set_card_shows_price_and_real_saving(): void
    {
        [$a, $b] = [$this->book(), $this->book()];
        $set = BookSet::create(['name' => 'Kötü <b>Set</b>', 'price' => 150, 'is_published' => true]);
        $set->books()->attach([$a->id, $b->id]);
        $html = $this->page('/kitaplar/'.$a->slug);

        foreach (['Set olarak da var', 'Kötü &lt;b&gt;Set&lt;/b&gt;', '2 kitaplık set', '150 TL', '50 TL kazanç', '/setler/'.$set->slug] as $text) {
            $this->assertStringContainsString($text, $html);
        }
        $set->update(['is_published' => false]);
        $this->assertStringNotContainsString('Set olarak da var', $this->page('/kitaplar/'.$a->slug));
    }

    public function test_comment_invitation_shows_the_book_instead_of_the_duck(): void
    {
        $book = $this->book(['title' => 'Kapaklı'], ['front_id' => $this->cover()->id]);
        $html = $this->page('/kitaplar/'.$book->slug);
        $comments = substr($html, strpos($html, 'id="yorumlar"'), strpos($html, '</section>', strpos($html, 'id="yorumlar"')) - strpos($html, 'id="yorumlar"'));

        $this->assertStringContainsString('class="davet"', $comments);
        $this->assertSame(1, substr_count($comments, 'İlk yorumu siz yazın'));
        $this->assertStringNotContainsString('ordek', $comments);
    }

    public function test_pages_stay_light_and_work_in_english(): void
    {
        foreach (range(1, 6) as $i) {
            $this->book(['title' => "Kitap $i"], ['width_mm' => 200, 'height_mm' => 200]);
        }
        PageCache::flush();
        $count = 0;
        \DB::listen(function () use (&$count) {
            $count++;
        });
        $this->get('/kitaplar')->assertOk();
        $six = $count;
        foreach (range(7, 18) as $i) {
            $this->book(['title' => "Kitap $i"]);
        }
        PageCache::flush();
        $count = 0;
        $this->get('/kitaplar')->assertOk();
        $this->assertLessThanOrEqual($six + 2, $count, 'kitap sayısı arttıkça sorgu artmaz');

        $html = $this->page('/en/books/'.Book::first()->slug);
        foreach (['How big is it?', 'A4 sheet', 'Be the first to comment'] as $text) {
            $this->assertStringContainsString($text, $html);
        }
    }

    public function test_books_entered_on_the_same_day_are_listed_by_the_hour_they_were_entered(): void
    {
        foreach (['Öğlen' => 12, 'Akşam' => 20, 'Sabah' => 8] as $title => $hour) {
            $book = $this->book(['title' => $title]);
            \DB::table('books')->where('id', $book->id)->update(['created_at' => today()->subDay()->setTime($hour, 0)]);
        }
        $this->book(['title' => 'Geçen yıl', 'released_on' => today()->subYear()]);

        $this->assertSame(['Akşam', 'Öğlen', 'Sabah', 'Geçen yıl'], Book::published()->newest()->pluck('title')->all());
    }

    public function test_printing_is_written_in_the_language_of_the_page(): void
    {
        foreach (['1. baskı' => '1st, 2026', '2. Baskı' => '2nd, 2026', '3' => '3rd, 2026', '12. baskı' => '12th, 2026', 'Özel baskı' => 'Özel baskı, 2026'] as $no => $english) {
            $book = $this->book(['title' => "Baskı $no"], ['print_no' => (string) $no, 'print_year' => 2026]);
            $this->assertStringContainsString("<dd>$no, 2026</dd>", $this->page('/kitaplar/'.$book->slug));
            $this->assertStringContainsString("<dd>$english</dd>", $this->page('/en/books/'.$book->slug));
        }
    }
}
