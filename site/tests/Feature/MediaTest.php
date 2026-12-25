<?php

namespace Tests\Feature;

use App\Filament\Pages\SiteInfo;
use App\Filament\Pages\ThemeSettings;
use App\Filament\Resources\Media\Pages\ManageMedia;
use App\Models\Media;
use App\Support\MediaStore;
use App\Support\Settings;
use Filament\Actions\Testing\TestAction;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class MediaTest extends TestCase
{
    private function temp(string $bytes): string
    {
        file_put_contents($path = tempnam(sys_get_temp_dir(), 'dc'), $bytes);

        return $path;
    }

    private function jpeg(int $w = 2000, int $h = 1500): string
    {
        $image = imagecreatetruecolor($w, $h);
        imagefill($image, 0, 0, imagecolorallocate($image, random_int(0, 255), random_int(0, 255), 60));
        ob_start();
        imagejpeg($image);

        return ob_get_clean();
    }

    public function test_image_is_rewritten_and_resized(): void
    {
        $media = MediaStore::store($this->temp($this->jpeg().'<?php echo "kod"; ?>'), 'Kapak fotoğrafı.jpg');

        $this->assertSame('Kapak fotoğrafı', $media->name);
        $this->assertSame('image/webp', $media->mime);
        $this->assertSame([480, 960, 1600], array_keys($media->sizes));
        foreach (Storage::disk('public')->allFiles('medya') as $file) {
            $this->assertStringEndsWith('.webp', $file);
            $this->assertStringNotContainsString('<?php', Storage::disk('public')->get($file));
        }
        $this->assertStringEndsWith('/960.webp', $media->url(900));
        $this->assertStringEndsWith('/asil.webp', $media->url(2500));
    }

    public function test_same_file_is_not_stored_twice(): void
    {
        $path = $this->temp($this->jpeg(600, 400));
        $this->assertTrue(MediaStore::store($path, 'a.jpg')->is(MediaStore::store($path, 'b.jpg')));
        $this->assertSame(1, Media::count());
    }

    public function test_dangerous_and_broken_files_are_refused(): void
    {
        $bad = ['php' => '<?php system("x");', 'html' => '<html><script>alert(1)</script></html>', 'exe' => "MZ\x90\x00\x03", 'yarım' => substr($this->jpeg(), 0, 300), 'boş' => ''];

        foreach ($bad as $name => $bytes) {
            try {
                MediaStore::store($this->temp($bytes), "{$name}.jpg");
                $this->fail("{$name} kabul edildi");
            } catch (ValidationException) {
                $this->assertSame(0, Media::count());
                $this->assertSame([], Storage::disk('public')->allFiles());
            }
        }
    }

    public function test_svg_is_cleaned(): void
    {
        $svg = '<?xml version="1.0"?><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 120 80" onload="alert(1)"><script>alert(2)</script><a href="javascript:alert(3)"><rect width="9" height="9"/></a><image href="https://kotu.example/x.png"/></svg>';
        $media = MediaStore::store($this->temp($svg), 'logo.svg');
        $clean = Storage::disk('public')->get("medya/{$media->folder}/asil.svg");

        $this->assertSame([120, 80], [$media->width, $media->height]);
        $this->assertStringContainsString('<rect', $clean);
        foreach (['onload', 'script', 'kotu.example'] as $word) {
            $this->assertStringNotContainsString($word, $clean);
        }
    }

    public function test_upload_from_the_panel(): void
    {
        $this->asAdmin();
        $file = UploadedFile::fake()->createWithContent('ördek.jpg', $this->jpeg(700, 500));
        Livewire::test(ManageMedia::class)->callAction('upload', ['files' => [$file]])->assertHasNoFormErrors()->assertNotified('1 görsel eklendi');
        $this->assertSame('ördek', Media::first()->name);
    }

    public function test_photographer_and_source_are_entered_in_panel(): void
    {
        $this->asAdmin();
        $media = Media::factory()->create();
        $edit = fn (string $url) => Livewire::test(ManageMedia::class)->callAction(TestAction::make('edit')->table($media), ['credit' => 'Ada Işık', 'credit_url' => $url]);

        $edit('javascript://ornek.test/%0aalert(1)')->assertHasFormErrors(['credit_url']);
        $this->assertNull($media->refresh()->credit);

        $edit('https://ornek.test/foto')->assertHasNoFormErrors();
        $this->assertSame(['Ada Işık', 'https://ornek.test/foto'], [$media->refresh()->credit, $media->credit_url]);
    }

    public function test_used_image_cannot_be_deleted(): void
    {
        $this->asAdmin();
        $media = Media::factory()->create();
        Settings::save(['site.logo' => $media->id], 'site bilgilerini');

        Livewire::test(ManageMedia::class)->callAction(TestAction::make('delete')->table($media));
        $this->assertNotSoftDeleted($media);
        $this->get('/')->assertSee($media->url(480), false);

        Settings::save(['site.logo' => null], 'site bilgilerini');
        Livewire::test(ManageMedia::class)->callAction(TestAction::make('delete')->table($media));
        $this->assertSoftDeleted($media);
    }

    public function test_site_info_form_saves_and_logs(): void
    {
        $this->asAdmin();
        Livewire::test(SiteInfo::class)->assertFormSet(['site.name' => 'Destek Çocuk'])->fillForm(['site.name' => 'Yeni Ad', 'site.slogan.en' => 'New slogan'])->call('save')->assertHasNoFormErrors();

        $this->assertSame('Yeni Ad', Settings::get('site.name'));
        $this->assertSame('New slogan', Settings::get('site.slogan')['en']);
        $this->assertDatabaseHas('activity_logs', ['sentence' => 'Yönetici Ali, site ve şirket bilgilerini güncelledi.']);
        Livewire::test(SiteInfo::class)->fillForm(['site.name' => ''])->call('save')->assertHasFormErrors(['site.name' => 'required']);
    }

    public function test_unreadable_or_malicious_colors_are_refused(): void
    {
        $this->asAdmin();
        foreach (['theme.ink' => '#FFEE88', 'theme.primary' => 'red;}body{display:none', 'theme.accent' => '#FFFF00'] as $key => $value) {
            Livewire::test(ThemeSettings::class)->fillForm([$key => $value])->call('save')->assertHasFormErrors([$key]);
        }
        Livewire::test(ThemeSettings::class)->fillForm(['theme.primary' => '#FFD000'])->call('save')->assertHasNoFormErrors();
        $this->get('/')->assertSee('--ana:#FFD000', false);
    }
}
