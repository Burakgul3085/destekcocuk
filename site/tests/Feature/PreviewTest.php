<?php

namespace Tests\Feature;

use App\Filament\Pages\PreviewSettings;
use App\Filament\Resources\Books\Pages\BookPages;
use App\Models\ActivityLog;
use App\Models\Media;
use App\Models\PreviewPage;
use App\Support\MediaStore;
use App\Support\PageStore;
use App\Support\Settings;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Concerns\MakesBooks;
use Tests\TestCase;

class PreviewTest extends TestCase
{
    use MakesBooks;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function upload(string $path): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('sayfa.jpg', file_get_contents($path));
    }

    public function test_pages_are_watermarked_and_the_original_stays_private(): void
    {
        $edition = $this->book()->editions()->first();
        $page = PageStore::store($edition, $this->picture(1800, 2400));

        $this->assertSame([1800, 2400], [$page->width, $page->height]);
        Storage::disk('local')->assertExists("sayfa/{$page->folder}.webp");
        Storage::disk('public')->assertMissing("sayfa/{$page->folder}.webp");
        $marked = Storage::disk('public')->get("sayfa/{$page->folder}/buyuk.webp");
        $this->assertSame(1500, imagesy(imagecreatefromstring($marked)));
        $this->assertSame(800, imagesy(imagecreatefromstring(Storage::disk('public')->get("sayfa/{$page->folder}/kucuk.webp"))));

        Settings::save(['preview.watermark' => false], 'deneme');
        PageStore::render($page);
        $this->assertNotSame(md5($marked), md5(Storage::disk('public')->get("sayfa/{$page->folder}/buyuk.webp")));

        $page->delete();
        $this->assertSame([], Storage::disk('public')->allFiles('sayfa'));
        $this->assertSame([], Storage::disk('local')->allFiles('sayfa'));
    }

    public function test_bad_files_and_too_many_pages_are_refused_without_leftovers(): void
    {
        $edition = $this->book()->editions()->first();
        file_put_contents($bad = tempnam(sys_get_temp_dir(), 'dc'), '<?php echo 1;');
        foreach ([$bad, '/yok/boyle/dosya'] as $path) {
            try {
                PageStore::store($edition, $path);
                $this->fail('Bozuk dosya kabul edildi');
            } catch (ValidationException) {
            }
        }
        $page = PageStore::store($edition, $this->picture(90, 120));
        PreviewPage::withoutEvents(fn () => collect(range(2, PageStore::MAX_PAGES))->each(fn ($i) => $page->replicate()->forceFill(['folder' => "kopya{$i}"])->save()));
        $this->expectException(ValidationException::class);
        PageStore::store($edition, $this->picture(90, 120));
    }

    public function test_pages_are_added_sorted_and_removed_in_the_panel(): void
    {
        $this->asAdmin();
        $book = $this->book(['title' => 'Sayfalı'], ['front_id' => $this->cover()->id]);
        $edition = $book->editions()->first();
        $page = Livewire::test(BookPages::class, ['record' => $book->id]);

        foreach (range(1, 3) as $i) {
            $page->set('upload', $this->upload($this->picture(300, 400, [$i * 60, 90, 150])))->call('addPage')->assertReturned([]);
        }
        $page->call('addPage')->assertReturned(['hata' => 'Dosya sunucuya ulaşmadı. Yeniden deneyin.']);
        $page->call('finish')->assertNotified('3 sayfa eklendi');
        $this->assertStringContainsString('baskısına 3 önizleme sayfası ekledi', ActivityLog::latest('id')->value('sentence'));

        [$a, $b, $c] = $edition->pages()->pluck('id')->all();
        $stranger = PageStore::store($this->book()->editions()->first(), $this->picture());
        $page->call('sortPages', [$c, $a, $stranger->id, 'x']);
        $this->assertSame([$c, $a, $b], $edition->pages()->pluck('id')->all());
        $page->call('movePage', $c, -1)->call('movePage', $b, -1);
        $this->assertSame([$c, $b, $a], $edition->pages()->pluck('id')->all());

        $this->get("/kitaplar/{$book->slug}")->assertSee(PreviewPage::find($c)->folder);
        $page->call('togglePreview');
        $this->get("/kitaplar/{$book->slug}")->assertDontSee(PreviewPage::find($c)->folder);

        // Başka kitabın sayfası bu ekrandan silinemez
        $page->callAction('deletePage', arguments: ['id' => $stranger->id]);
        $this->assertModelExists($stranger);
        $page->callAction('deletePage', arguments: ['id' => $c]);
        $this->assertSame([$b, $a], $edition->pages()->pluck('id')->all());
        $page->callAction('clearPages');
        $this->assertSame(0, $edition->pages()->count());
    }

    public function test_cover_parts_are_saved_to_the_right_side(): void
    {
        $this->asAdmin();
        $book = $this->book();
        $other = $this->book()->editions()->first();
        $page = Livewire::test(BookPages::class, ['record' => $book->id])->set('editionId', $other->id);

        foreach (['back' => [200, 40, 40], 'spine' => [40, 200, 40], 'front' => [40, 40, 200]] as $side => $rgb) {
            $page->set('upload', $this->upload($this->picture(rgb: $rgb)))->call('setCover', $side)->assertReturned([]);
        }
        $edition = $book->editions()->first();
        $this->assertCount(3, array_unique([$edition->front_id, $edition->back_id, $edition->spine_id]));
        $this->assertNull($other->fresh()->front_id, 'adresten başka kitabın baskısı seçilemez');
        $this->assertStringEndsWith('(ön kapak)', Media::find($edition->front_id)->name);
        $this->assertNotEmpty(Media::find($edition->front_id)->usages());
        $page->call('setCover', 'price')->assertNotFound();
    }

    public function test_permanent_delete_removes_page_files(): void
    {
        $book = $this->book();
        PageStore::store($book->editions()->first(), $this->picture());
        $book->delete();
        $this->assertNotSame([], Storage::disk('public')->allFiles('sayfa'));
        $book->forceDelete();
        $this->assertSame(0, PreviewPage::count());
        $this->assertSame([], Storage::disk('public')->allFiles('sayfa'));
        $this->assertSame([], Storage::disk('local')->allFiles('sayfa'));
    }

    public function test_watermark_setting_renews_existing_pages(): void
    {
        $this->asAdmin();
        $page = PageStore::store($this->book()->editions()->first(), $this->picture(900, 1200));
        $file = "sayfa/{$page->folder}/buyuk.webp";
        $before = md5(Storage::disk('public')->get($file));
        $url = $page->fresh()->url();
        $this->travel(5)->seconds();

        Livewire::test(PreviewSettings::class)->fillForm(['preview' => ['watermark' => true, 'watermark_opacity' => 99]])->call('save')->assertHasFormErrors(['preview.watermark_opacity']);
        Livewire::test(PreviewSettings::class)->fillForm(['preview' => ['watermark' => true, 'watermark_opacity' => 55]])->call('save')->assertHasNoFormErrors();
        $this->assertNotSame($before, md5(Storage::disk('public')->get($file)));
        $this->assertNotSame($url, $page->fresh()->url());

        // Kapatınca belirginlik ayarı kaybolmaz
        Livewire::test(PreviewSettings::class)->fillForm(['preview' => ['watermark' => false]])->call('save')->assertHasNoFormErrors();
        $this->assertSame(55, (int) Settings::get('preview.watermark_opacity'));
    }

    /** İşaret bir dikdörtgen bölgede zeminden ne kadar ayrılıyor: [en koyu, en açık] */
    private function tones(string $path, int $x, int $w): array
    {
        $image = imagecreatefromstring(Storage::disk('public')->get($path));
        $tones = [];
        for ($j = 0; $j < imagesy($image); $j += 2) {
            for ($i = $x; $i < $x + $w; $i += 2) {
                $c = imagecolorat($image, $i, $j);
                $tones[] = (int) (.299 * ($c >> 16 & 255) + .587 * ($c >> 8 & 255) + .114 * ($c & 255));
            }
        }

        return [min($tones), max($tones)];
    }

    /** @param list<array{0: int, 1: int, 2: int}> $columns yan yana eşit sütunların renkleri */
    private function striped(array $columns): string
    {
        $image = imagecreatetruecolor(1200, 1500);
        foreach ($columns as $i => $rgb) {
            $w = intdiv(1200, count($columns));
            imagefilledrectangle($image, $i * $w, 0, ($i + 1) * $w - 1, 1499, imagecolorallocate($image, ...$rgb));
        }
        imagepng($image, $path = tempnam(sys_get_temp_dir(), 'dc'));

        return $path;
    }

    public function test_watermark_shows_on_light_dark_and_mixed_pages(): void
    {
        $edition = $this->book()->editions()->first();
        $file = fn (array $columns) => 'sayfa/'.PageStore::store($edition, $this->striped($columns))->folder.'/buyuk.webp';

        [$dark, $light] = $this->tones($file([[255, 255, 255]]), 0, 1200);
        $this->assertLessThan(215, $dark, 'beyaz sayfada işaret koyu basılır');
        $this->assertGreaterThan(140, $dark, 'altındaki yazı okunur kalır');
        $this->assertGreaterThan(250, $light);

        $light = $this->tones($file([[20, 20, 30]]), 0, 1200)[1];
        $this->assertGreaterThan(45, $light, 'koyu sayfada işaret açık basılır');

        // Yarısı beyaz yarısı koyu sayfa: iki yarıda da görünür
        $mixed = $file([[255, 255, 255], [20, 20, 30]]);
        $this->assertLessThan(225, $this->tones($mixed, 0, 560)[0]);
        $this->assertGreaterThan(45, $this->tones($mixed, 640, 560)[1]);
    }

    public function test_uploaded_watermark_gets_its_opposite_tone_too(): void
    {
        $image = imagecreatetruecolor(300, 90);
        imagefilledrectangle($image, 0, 0, 299, 89, imagecolorallocate($image, 200, 0, 0));
        imagepng($image, $path = tempnam(sys_get_temp_dir(), 'dc'));
        $media = MediaStore::store($path, 'isaret.png');
        Settings::save(['preview.watermark' => true, 'preview.watermark_image' => $media->id, 'preview.watermark_opacity' => 60], 'deneme');
        $edition = $this->book()->editions()->first();

        foreach ([[[255, 255, 255], 0], [[10, 10, 10], 1]] as [$rgb, $edge]) {
            $page = PageStore::store($edition, $this->striped([$rgb]));
            $tone = $this->tones("sayfa/{$page->folder}/buyuk.webp", 0, 1200)[$edge];
            $edge ? $this->assertGreaterThan(100, $tone) : $this->assertLessThan(190, $tone);
        }
    }

    public function test_magnifier_button_waits_for_the_open_book_in_both_languages(): void
    {
        $book = $this->book(['title' => 'Mercekli', 'title_en' => 'Lens']);
        PageStore::store($book->editions()->first(), $this->picture(900, 1200));

        foreach (['/kitaplar/' => 'Büyüteç', '/en/books/' => 'Magnifier'] as $path => $label) {
            $html = $this->get($path.$book->slug)->assertOk()->getContent();
            $this->assertMatchesRegularExpression('~class="kucuk buyutec" aria-pressed="false" hidden>'.$label.'</button>~', $html);
        }
    }
}
