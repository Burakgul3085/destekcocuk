<?php

namespace Tests\Feature;

use App\Filament\Pages\PreviewSettings;
use App\Filament\Resources\Books\Pages\BookPages;
use App\Models\ActivityLog;
use App\Models\Media;
use App\Models\PreviewPage;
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
}
