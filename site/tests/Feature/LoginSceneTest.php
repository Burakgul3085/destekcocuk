<?php

namespace Tests\Feature;

use Tests\TestCase;

/** Panel girişindeki yaşayan kitaplar yalnız süstür: girişin kendisi değişmez, sahne başka sayfaya karışmaz. */
class LoginSceneTest extends TestCase
{
    public function test_login_and_password_pages_show_the_books(): void
    {
        foreach (['/yonetim/login', '/yonetim/password-reset/request'] as $path) {
            $html = $this->get($path)->assertOk()->getContent();
            $this->assertStringContainsString('<div class="girissahne" data-giris aria-hidden="true">', $html);
            $this->assertStringContainsString('type="email"', $html);

            // resimlerin hepsi yerinde: 3D çalışmayan bilgisayarda durağan kitaplar görünür
            preg_match_all('~<img[^>]+src="[^"]*/(gorsel/[^"]+)"~', $html, $m);
            $this->assertContains('gorsel/giris/kitaplar.webp', $m[1]);
            foreach (array_unique($m[1]) as $file) {
                $this->assertFileExists(public_path($file));
            }
        }
    }

    public function test_the_books_stay_out_of_the_panel(): void
    {
        $this->asAdmin();
        $this->get('/yonetim')->assertOk()->assertDontSee('data-giris', false);
    }

    /** Şifre kutusunun içeriğine sahne kodu hiç dokunmaz */
    public function test_the_scene_never_reads_the_password(): void
    {
        $code = file_get_contents(resource_path('js/giris.js'));
        $this->assertSame(1, preg_match_all('~\.value\b~', $code), 'Yalnız e-posta kutusunun uzunluğu okunur');
        $this->assertStringContainsString("gizli(g) || g.type === 'checkbox') return;", $code);
        $this->assertDoesNotMatchRegularExpression('~\.value\b|input~i', file_get_contents(resource_path('js/yasayan.js')));
    }
}
