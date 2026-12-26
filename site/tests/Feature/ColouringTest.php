<?php

namespace Tests\Feature;

use App\Filament\Resources\Colourings\Pages\CreateColouring;
use App\Filament\Resources\Colourings\Pages\EditColouring;
use App\Filament\Resources\Colourings\Pages\ListColourings;
use App\Models\ActivityLog;
use App\Models\Colouring;
use App\Support\ColouringMap;
use App\Support\ColouringPack;
use App\Support\ColouringStore;
use App\Support\Home;
use App\Support\Links;
use App\Support\Settings;
use App\Support\SiteSearch;
use App\Support\Trash;
use App\Support\VisitReport;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\MakesContent;
use Tests\TestCase;

class ColouringTest extends TestCase
{
    use MakesContent;

    private const AGENT = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/140.0 Safari/537.36';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    /** Beyaz kâğıtta iki kare; $gap verilirse soldakinin kenarında o kadar açıklık kalır */
    private function drawing(int $w = 1000, int $h = 750, int $gap = 0, bool $coloured = false): string
    {
        $im = imagecreatetruecolor($w, $h);
        imagefill($im, 0, 0, 0xFFFFFF);
        foreach ([[.1, 0xF2695C], [.55, 0x5B9FE8]] as $i => [$x, $colour]) {
            [$l, $t, $r, $b] = [(int) ($w * $x), (int) ($h * .25), (int) ($w * ($x + .35)), (int) ($h * .75)];
            imagefilledrectangle($im, $l, $t, $r, $b, 0x111111);
            imagefilledrectangle($im, $l + 10, $t + 10, $r - 10, $b - 10, $coloured ? $colour : 0xFFFFFF);
            if ($gap && ! $i) {
                imagefilledrectangle($im, $l - 2, (int) ($h / 2), $l + 12, (int) ($h / 2) + $gap, 0xFFFFFF);
            }
        }
        $path = tempnam(sys_get_temp_dir(), 'boya').'.png';
        imagepng($im, $path);

        return $path;
    }

    private function file(string $path, string $name = 'resim.png'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, (string) file_get_contents($path));
    }

    private function colouring(array $data = [], bool $sample = true): Colouring
    {
        return ColouringStore::save(new Colouring($data + ['title' => ['tr' => 'İki Kare', 'en' => 'Two Squares'], 'is_published' => true]), $this->drawing(), $sample ? $this->drawing(coloured: true) : null)->fresh();
    }

    public function test_map_finds_closed_areas_gaps_and_colours(): void
    {
        $map = new ColouringMap(imagecreatefrompng($this->drawing()));
        $this->assertCount(3, $map->areas, 'iki kare ve kâğıdın kalanı');
        $this->assertSame([], $map->gaps);
        $inside = collect($map->areas)->sortBy(fn ($a) => ($a[6] - $a[4]) * ($a[7] - $a[5]))->take(2)->pluck(0);
        $this->assertEqualsCanonicalizing(['#f2695c', '#5b9fe8'], $inside->map(fn ($no) => $map->colours(imagecreatefrompng($this->drawing(coloured: true)))[$no])->all());

        // Haritadaki her noktanın numarası bir alana aittir
        $image = imagecreatefromstring($map->image());
        $numbers = [];
        for ($x = 0; $x < imagesx($image); $x += 7) {
            $c = imagecolorat($image, $x, intdiv(imagesy($image), 2));
            $c = imageistruecolor($image) ? $c : (imagecolorsforindex($image, $c)['green'] << 8 | imagecolorsforindex($image, $c)['red'] << 16);
            $numbers[($c >> 16 & 255) | ($c >> 8 & 255) << 8] = true;
        }
        $this->assertSame([], array_diff(array_filter(array_keys($numbers)), array_column($map->areas, 0)));

        $this->assertNotSame([], (new ColouringMap(imagecreatefrompng($this->drawing(gap: 6))))->gaps, 'ince açıklık yöneticiye gösterilir');
    }

    public function test_store_prepares_files_and_cleans_up_after_itself(): void
    {
        $colouring = $this->colouring();
        $this->assertSame('iki-kare', $colouring->slug);
        $this->assertSame([1000, 750, true], [$colouring->width, $colouring->height, $colouring->has_sample]);
        $files = fn (Colouring $c) => collect(Storage::disk('public')->files("boyama/{$c->folder}"))->map(basename(...))->sort()->values()->all();
        $this->assertSame(['alan.png', 'cizgi.webp', 'kucuk-renkli.webp', 'kucuk.webp', 'renkli.webp'], $files($colouring));

        // Yalnız boyalı örnek değişince çizgi resmi elden alınır; eski klasör silinir
        $old = $colouring->folder;
        ColouringStore::save($colouring, null, $this->drawing(coloured: true));
        $this->assertNotSame($old, $colouring->folder);
        $this->assertSame([], Storage::disk('public')->files("boyama/{$old}"));
        $this->assertCount(5, $files($colouring));

        $colouring->delete();
        $this->assertCount(5, $files($colouring), 'çöp kutusundayken dosyalar durur');
        $colouring->forceDelete();
        $this->assertSame([], $files($colouring));
        ColouringStore::forget('../boyama');
        $this->assertSame([], Storage::disk('public')->allFiles('boyama'));
    }

    /** @return array<string, array{string, string}> */
    public static function badDrawings(): array
    {
        return ['küçük' => ['kucuk', 'çok küçük'], 'boş kâğıt' => ['bos', 'kapalı alan bulunamadı'], 'şerit' => ['serit', 'ince uzun'], 'resim değil' => ['yazi', ''], 'örnek başka biçimde' => ['ornek', 'aynı biçimde değil']];
    }

    #[DataProvider('badDrawings')]
    public function test_unusable_drawings_are_refused_with_a_reason(string $kind, string $message): void
    {
        $path = match ($kind) {
            'kucuk' => $this->drawing(400, 300), 'serit' => $this->drawing(1500, 300), default => $this->drawing(),
        };
        if ($kind === 'bos') {
            $im = imagecreatetruecolor(1000, 1000);
            imagefill($im, 0, 0, 0xFFFFFF);
            imagepng($im, $path);
        } elseif ($kind === 'yazi') {
            file_put_contents($path, '<?php echo 1;');
        }
        try {
            ColouringStore::save(new Colouring(['title' => ['tr' => 'Kötü'], 'is_published' => true]), $path, $kind === 'ornek' ? $this->drawing(900, 900, coloured: true) : null);
            $this->fail('Kabul edilmemeliydi');
        } catch (ValidationException $e) {
            $this->assertStringContainsString($message, collect($e->errors())->flatten()->first());
        }
        $this->assertSame(0, Colouring::count());
        $this->assertSame([], Storage::disk('public')->allFiles('boyama'));
    }

    public function test_grey_scan_with_pale_lines_becomes_clean_line_art(): void
    {
        $im = imagecreatefrompng($path = $this->drawing());
        imagefilter($im, IMG_FILTER_CONTRAST, 40); // gri kâğıt, soluk çizgi
        imagefilter($im, IMG_FILTER_BRIGHTNESS, 20);
        imagejpeg($im, $path, 70);
        $colouring = ColouringStore::save(new Colouring(['title' => ['tr' => 'Tarama'], 'is_published' => true]), $path);
        $this->assertCount(3, $colouring->areas);
        $clean = imagecreatefromstring(Storage::disk('public')->get("boyama/{$colouring->folder}/cizgi.webp"));
        $this->assertSame(0xFFFFFF, imagecolorat($clean, 20, 20) & 0xFFFFFF);
    }

    public function test_gallery_and_studio_open_in_both_languages(): void
    {
        $book = $this->book(['title' => 'Karabalık <b>x</b>', 'title_en' => 'Black Fish'], ['front_id' => $this->cover()->id]);
        $colouring = $this->colouring(['book_id' => $book->id, 'level' => 'kolay']);
        $draft = $this->colouring(['title' => ['tr' => 'Taslak Resim'], 'is_published' => false], false);

        $this->get('/boyama')->assertOk()->assertSee('Bugün hangisini boyuyorsun?')->assertSee('İki Kare')->assertSee('Karabalık &lt;b&gt;x&lt;/b&gt; ile güzel gider', false)->assertDontSee('Taslak Resim')->assertSee('Üyelik, isim ya da e-posta istemiyoruz');
        $this->get('/en/colouring')->assertOk()->assertSee('Two Squares')->assertSee('Goes well with Black Fish');

        $html = $this->get('/boyama/iki-kare')->assertOk()->assertSee('Boya kovası')->assertSee('Suluboya')->assertSee('Sayılarla boya')->assertSee('Kitabın renkleri')->getContent();
        preg_match('~id="boyama-veri">(.*?)</script>~s', $html, $m);
        $data = json_decode($m[1], true);
        $this->assertSame([$colouring->id, $colouring->folder, 1000, 750, 'Karabalık <b>x</b>'], [$data['no'], $data['surum'], $data['en'], $data['boy'], $data['kitap']]);
        $this->assertCount(3, $data['alanlar']);
        $this->assertStringNotContainsString('<b>x</b>', $m[1]);
        foreach ([...$data['metin'], ...$data['aracnot']] as $key => $text) {
            $this->assertNotSame('', $text, $key);
            $this->assertStringNotContainsString('boyama.', $text, $key);
        }
        $this->get('/en/colouring/iki-kare')->assertOk()->assertSee('Watercolour')->assertSee('Colour by number')->assertDontSee('Boya kovası');
        $this->assertStringNotContainsString('boyama.', strip_tags(preg_replace('~<(script|style).*?</\1>~s', '', $html)));

        $this->get("/boyama/{$draft->slug}")->assertNotFound();
        $this->get('/boyama/olmayan')->assertNotFound();
        $this->get('/boyama/'.str_repeat('a', 400))->assertNotFound();
    }

    public function test_number_mode_and_book_colours_only_when_they_can_work(): void
    {
        $this->colouring(sample: false);
        $this->get('/boyama/iki-kare')->assertOk()->assertDontSee('<span>Sayılarla boya</span>', false)->assertDontSee('Bu resmin renkleri')->assertDontSee('Kitabın renkleri');
        Colouring::query()->delete();
        $this->get('/boyama')->assertOk()->assertSee('Yeni resimler hazırlanıyor');
    }

    public function test_book_page_links_to_its_drawing_and_hides_a_hidden_book(): void
    {
        $book = $this->book(['title' => 'Karabalık']);
        $colouring = $this->colouring(['book_id' => $book->id]);
        $url = lroute('books.show', $book->slug);
        $this->get($url)->assertSee('Bu kitapla güzel giden bir resim boya')->assertSee('/boyama/iki-kare');
        $colouring->update(['from_book' => true]);
        $this->get($url)->assertSee('Bu kitaptan bir resim boya');
        $colouring->update(['is_published' => false]);
        $this->get($url)->assertDontSee('/boyama/iki-kare');

        $colouring->update(['is_published' => true]);
        $book->update(['is_published' => false]);
        $this->get('/boyama/iki-kare')->assertOk()->assertDontSee('Karabalık');
        $this->get('/boyama')->assertDontSee('Karabalık');
        $book->forceDelete();
        $this->assertNull($colouring->fresh()->book_id);
    }

    public function test_home_section_needs_a_coloured_sample(): void
    {
        $this->withoutScene();
        $plain = $this->colouring(['title' => ['tr' => 'Örneksiz']], false);
        $section = $this->section('boyama', ['colouring_id' => $plain->id]);
        $this->assertTrue(Home::isEmpty($section));
        $this->get('/')->assertDontSee('data-eksik', false);

        $first = $this->colouring(['title' => ['tr' => 'Birinci']]);
        $second = $this->colouring(['title' => ['tr' => 'İkinci']]);
        $this->get('/')->assertSee('Bu sayfanın renkleri eksik')->assertSee('Boyamaya başla')->assertSee($first->url('renkli'), false);
        $section->update(['data' => ['colouring_id' => $second->id, 'baslik' => ['tr' => 'Boya <i>beni</i>'], 'dugme' => ['tr' => 'Haydi']]]);
        $this->get('/')->assertSee('Boya &lt;i&gt;beni&lt;/i&gt;', false)->assertSee('Haydi')->assertSee($second->url('renkli'), false);
        $second->delete();
        $this->get('/')->assertSee($first->url('renkli'), false);
        $section->update(['data' => []]);
        $this->get('/en')->assertSee('This page is missing its colours')->assertSee('Start colouring');
    }

    public function test_finished_count_rises_once_a_day_and_keeps_no_identity(): void
    {
        $colouring = $this->colouring();
        $send = fn (mixed $no, string $agent = self::AGENT) => $this->post('/boyama-bitti', ['no' => $no], ['User-Agent' => $agent]);
        $send($colouring->id)->assertNoContent();
        $send($colouring->id)->assertNoContent();
        $this->assertSame(1, $colouring->fresh()->finished);
        $send($colouring->id, self::AGENT.' Baska/1');
        $this->assertSame(2, $colouring->fresh()->finished);
        $send($colouring->id, 'Googlebot/2.1 (+http://www.google.com/bot.html)');
        foreach ([null, '', 'x', '0', '-1', '1 or 1=1', ['a' => 1], str_repeat('9', 40), 999999] as $bad) {
            $send($bad, self::AGENT.' Kotu/1')->assertNoContent();
        }
        $colouring->update(['is_published' => false]);
        $send($colouring->id, self::AGENT.' Gec/1');
        $this->assertSame(2, $colouring->fresh()->finished);
        $this->post('/boyama-bitti', ['no' => $colouring->id], ['Origin' => 'https://kotu.example'])->assertForbidden();
        $this->assertSame(0, ActivityLog::where('event', 'updated')->where('changes', 'like', '%finished%')->count());
    }

    public function test_drawings_reach_search_sitemap_links_trash_and_reports(): void
    {
        $this->assertNull(Links::resolve('sayfa:colouring.index'), 'resim yokken bağlantı verilmez');
        $colouring = $this->colouring(['title' => ['tr' => 'Çılgın Zürafa', 'en' => 'Silly Giraffe']]);
        $this->assertSame('Boyama Atölyesi', Links::resolve('sayfa:colouring.index')['ad']);
        $this->assertStringEndsWith('/boyama/cilgin-zurafa', Links::resolve("boyama:{$colouring->id}")['adres']);
        $this->assertSame(['boyama'], array_values(array_intersect(array_column(SiteSearch::run('zürafa'), 'tur'), ['boyama'])));
        $this->assertContains('/boyama', collect(SiteSearch::run('boyama'))->flatMap(fn ($g) => array_column($g['ogeler'], 'adres'))->all());
        Settings::save(['seo.indexing' => true], 'deneme');
        $this->get('/sitemap.xml')->assertOk()->assertSee('/boyama/cilgin-zurafa')->assertSee('/en/colouring/cilgin-zurafa')->assertSee('kucuk-renkli.webp');

        $this->post('/sayac', ['yol' => '/boyama/cilgin-zurafa'], ['User-Agent' => self::AGENT])->assertNoContent();
        $this->assertDatabaseHas('visit_counts', ['name' => "boyama:{$colouring->id}"]);
        $this->assertArrayHasKey('boyama', VisitReport::TYPES);

        $colouring->update(['slug' => 'zurafa']);
        $this->get('/boyama/cilgin-zurafa')->assertRedirect('/boyama/zurafa');
        $colouring->delete();
        $this->assertContains(Colouring::class, Trash::TYPES);
        $this->get('/boyama/zurafa')->assertNotFound();
    }

    public function test_panel_adds_edits_and_explains_drawings(): void
    {
        $this->asAdmin();
        $book = $this->book(['title' => 'Karabalık']);
        Livewire::test(CreateColouring::class)->fillForm(['title' => ['tr' => ''], 'level' => 'kolay'])->call('create')->assertHasFormErrors(['title.tr', 'cizgi']);
        Livewire::test(CreateColouring::class)->fillForm(['title' => ['tr' => 'Küçük'], 'level' => 'kolay', 'cizgi' => $this->file($this->drawing(300, 300))])->call('create')->assertHasFormErrors(['cizgi']);
        Livewire::test(CreateColouring::class)->fillForm(['title' => ['tr' => 'Açık Çizgi'], 'level' => 'kolay', 'book_id' => $book->id, 'is_published' => true, 'cizgi' => $this->file($this->drawing(gap: 6))])->call('create')->assertHasNoFormErrors();
        $colouring = Colouring::sole();
        $this->assertSame(['acik-cizgi', 'kolay', $book->id, false, true], [$colouring->slug, $colouring->level, $colouring->book_id, $colouring->has_sample, $colouring->is_published]);
        Livewire::test(EditColouring::class, ['record' => $colouring->getRouteKey()])->assertSee('Kırmızı halkalı yerlerde')->assertSee('Boyalı örnek yüklerseniz')
            ->fillForm(['title' => ['tr' => 'Kapalı Çizgi'], 'cizgi' => $this->file($this->drawing()), 'renkli' => $this->file($this->drawing(coloured: true))])->call('save')->assertHasNoFormErrors()->assertRedirect();
        Livewire::test(EditColouring::class, ['record' => $colouring->getRouteKey()])->assertSee('açık kalmış yer görünmüyor')->assertSee('bu resimde açık');
        $fresh = $colouring->fresh();
        $this->assertSame([true, [], 'Kapalı Çizgi'], [$fresh->has_sample, $fresh->gaps, $fresh->title['tr']]);
        $folder = $fresh->folder;
        Livewire::test(EditColouring::class, ['record' => $colouring->getRouteKey()])->fillForm(['level' => 'zor'])->call('save')->assertHasNoFormErrors();
        $this->assertSame([$folder, 'zor'], [$colouring->fresh()->folder, $colouring->fresh()->level], 'resim yüklenmezse eskisi kalır');

        $other = $this->colouring(['title' => ['tr' => 'Öteki']]);
        Livewire::test(ListColourings::class)->assertCanSeeTableRecords([$fresh, $other])->assertSee('Sorunsuz')->searchTable('öteki')->assertCanSeeTableRecords([$other])->assertCanNotSeeTableRecords([$fresh]);
        $this->assertTrue(ActivityLog::where('sentence', 'like', '%Kapalı Çizgi%')->exists());
    }

    public function test_ready_drawings_exist_and_missing_ones_are_added_once(): void
    {
        $names = array_keys((new \ReflectionClassConstant(ColouringPack::class, 'DRAWINGS'))->getValue());
        foreach ($names as $name) {
            $this->assertFileExists(resource_path("boyama/{$name}-cizgi.webp"));
            $this->assertFileExists(resource_path("boyama/{$name}-renkli.webp"));
        }
        // Hepsini hazırlamak uzun sürer: biri dışında hepsi var sayılır
        foreach (array_slice($names, 1) as $name) {
            Colouring::forceCreate(['title' => ['tr' => $name], 'slug' => $name, 'folder' => (string) Str::ulid(), 'width' => 10, 'height' => 10, 'areas' => []]);
        }
        $this->assertSame(1, ColouringPack::install());
        $lion = Colouring::where('slug', $names[0])->sole();
        $this->assertGreaterThan(50, count($lion->areas));
        $this->assertMatchesRegularExpression('/^#[0-9a-f]{6}$/', $lion->areas[0][8]);
        $lion->delete();
        $this->assertSame(0, ColouringPack::install(), 'silinen resim geri gelmez');
    }
}
