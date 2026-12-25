<?php

namespace App\Providers\Filament;

use App\Filament\Auth\EditProfile;
use App\Filament\Auth\Login;
use App\Filament\Auth\RequestPasswordReset;
use App\Filament\Support\InitialsAvatar;
use App\Filament\Support\PanelGuide;
use App\Filament\Support\PanelSearch;
use App\Filament\Support\TranslationNotice;
use App\Http\Controllers\PanelController;
use App\Http\Middleware\RequirePasswordChange;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Auth\Pages\PasswordReset\ResetPassword;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Icons\Heroicon;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('yonetim')
            ->login(Login::class)
            ->passwordReset(RequestPasswordReset::class)
            ->profile(EditProfile::class, isSimple: false)
            ->multiFactorAuthentication([AppAuthentication::make()->recoverable()->brandName('Destek Çocuk')], isRequired: fn () => config('panel.two_factor_required'))
            ->brandName('Destek Çocuk')
            ->brandLogo(fn () => view('filament.brand'))
            ->brandLogoHeight('2.6rem')
            ->favicon(asset('ikon.svg'))
            ->defaultAvatarProvider(InitialsAvatar::class)
            ->colors([
                // 600 tonu marka mavisi: düğmeler mavi zemin, beyaz yazı olur
                'primary' => [
                    50 => '#eef8fa', 100 => '#d5edf2', 200 => '#aedbe5', 300 => '#78c1d1', 400 => '#3da5b8',
                    500 => '#26889f', 600 => '#1a6d85', 700 => '#135871', 800 => '#124a5f', 900 => '#133e50', 950 => '#082836',
                ],
                'gray' => Color::Slate,
                'warning' => Color::Amber,
            ])
            ->renderHook(PanelsRenderHook::PAGE_START, TranslationNotice::show(...))
            ->renderHook(PanelsRenderHook::PAGE_HEADER_HEADING_AFTER, PanelGuide::intro(...))
            ->renderHook(PanelsRenderHook::SIDEBAR_NAV_START, fn () => view('filament.menu-durumu'))
            ->globalSearch(PanelSearch::class)
            ->renderHook(PanelsRenderHook::SIMPLE_LAYOUT_START, fn () => view('filament.giris-sahne'), scopes: [Login::class, RequestPasswordReset::class, ResetPassword::class])
            ->sidebarCollapsibleOnDesktop()
            ->unsavedChangesAlerts()
            ->databaseTransactions()
            ->navigationGroups([
                // Her gün kullanılanlar açık durur; ötekiler kapalı gelir, içindeyken açılır (filament.menu-durumu)
                NavigationGroup::make('Kitaplar'),
                NavigationGroup::make('Sayfalar ve blog'),
                NavigationGroup::make('Mesajlar ve bülten'),
                NavigationGroup::make('Raporlar')->collapsed(),
                NavigationGroup::make('Site ayarları')->collapsed(),
                NavigationGroup::make('Yönetim')->collapsed(),
            ])
            ->navigationItems([
                NavigationItem::make('Siteyi aç')->url(fn () => url('/'), shouldOpenInNewTab: true)->icon(Heroicon::OutlinedArrowTopRightOnSquare)->sort(0),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authenticatedRoutes(function () {
                Route::get('basvuru-dosyasi/{submission}/{field}', [PanelController::class, 'file'])->whereNumber('submission')->name('basvuru-dosyasi');
                Route::get('bulten-onizleme/{newsletter}', [PanelController::class, 'newsletter'])->whereNumber('newsletter')->name('bulten-onizleme');
            })
            ->authMiddleware([Authenticate::class])
            // Kalıcı: yalnız ekran açılırken değil, ekrandaki her düğmede de denetlenir
            ->authMiddleware([RequirePasswordChange::class], isPersistent: true);
    }
}
