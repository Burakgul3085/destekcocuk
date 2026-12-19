<?php

namespace Tests\Feature;

use App\Filament\Auth\Login;
use App\Models\User;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Tests\TestCase;

/** Sunucudaki gibi: iki adımlı giriş zorunlu */
class TwoFactorTest extends TestCase
{
    private ?string $before = null;

    public function createApplication()
    {
        $this->before = $_ENV['PANEL_2FA_REQUIRED'] ?? null;
        $_ENV['PANEL_2FA_REQUIRED'] = $_SERVER['PANEL_2FA_REQUIRED'] = 'true';
        putenv('PANEL_2FA_REQUIRED=true');

        return parent::createApplication();
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        $_ENV['PANEL_2FA_REQUIRED'] = $_SERVER['PANEL_2FA_REQUIRED'] = $this->before;
        putenv("PANEL_2FA_REQUIRED={$this->before}");
    }

    public function test_setup_is_forced_before_anything_else(): void
    {
        $this->asAdmin();
        foreach (['', '/gorseller', '/tema'] as $path) {
            $location = $this->get('/yonetim'.$path)->assertRedirect()->headers->get('Location');
            $this->assertStringContainsString('multi-factor', $location);
        }
        $this->get($location)->assertOk();
    }

    public function test_login_needs_the_right_code(): void
    {
        $app = collect(Filament::getPanel('admin')->getMultiFactorAuthenticationProviders())->first(fn ($p) => $p instanceof AppAuthentication);
        $user = User::factory()->create(['email' => 'ali@ornek.com'])->fresh();
        $user->saveAppAuthenticationSecret($secret = $app->generateSecret());

        $this->assertStringNotContainsString($secret, $user->fresh()->getRawOriginal('app_authentication_secret'));

        $page = Livewire::test(Login::class)->fillForm(['email' => 'ali@ornek.com', 'password' => 'Deneme12345'])->call('authenticate');
        $this->assertGuest();

        $page->fillForm([$app->getId() => ['code' => '000000']], 'multiFactorChallengeForm')->call('authenticate');
        $this->assertGuest();

        $page->fillForm([$app->getId() => ['code' => $app->getCurrentCode($user)]], 'multiFactorChallengeForm')->call('authenticate');
        $this->assertAuthenticatedAs($user);
    }
}
