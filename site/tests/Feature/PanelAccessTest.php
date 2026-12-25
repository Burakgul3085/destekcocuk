<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** Panelin bütün ekranları: kim açabilir, kim açamaz. Yeni ekran eklenince kendiliğinden bu denetime girer. */
class PanelAccessTest extends TestCase
{
    private const SUPER_ONLY = ['yonetim/yoneticiler', 'yonetim/islem-gunlugu', 'yonetim/e-posta-ayarlari', 'yonetim/guvenlik'];

    private const OPEN = ['yonetim/login', 'yonetim/password-reset/request', 'yonetim/password-reset/reset'];

    /** @return list<string> */
    private function screens(): array
    {
        return collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($r) => in_array('GET', $r->methods(), true) && str_starts_with($r->uri(), 'yonetim') && ! str_contains($r->uri(), '{'))
            ->map->uri()->reject(fn ($u) => in_array($u, self::OPEN, true))->unique()->values()->all();
    }

    public function test_guests_and_closed_accounts_see_no_screen(): void
    {
        $this->assertGreaterThan(35, count($this->screens()));
        foreach ($this->screens() as $uri) {
            $this->get("/{$uri}")->assertRedirect('/yonetim/login');
        }

        $this->actingAs(User::factory()->create(['is_active' => false]));
        foreach ($this->screens() as $uri) {
            $status = $this->get("/{$uri}")->status();
            $this->assertContains($status, [302, 403], "{$uri} kapalı hesaba açıldı");
        }
    }

    public function test_admins_open_everything_but_super_admin_screens(): void
    {
        $this->asAdmin();
        foreach ($this->screens() as $uri) {
            $this->get("/{$uri}")->assertStatus(in_array($uri, self::SUPER_ONLY, true) ? 403 : 200);
        }
    }

    public function test_super_admin_opens_every_screen(): void
    {
        $this->asSuper();
        foreach ($this->screens() as $uri) {
            $this->get("/{$uri}")->assertOk();
        }
    }
}
