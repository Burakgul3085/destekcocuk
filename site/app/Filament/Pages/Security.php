<?php

namespace App\Filament\Pages;

use App\Support\ShieldReport;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

/** Saldırı denemeleri ve güvenlik kontrol listesi: yalnız süper yönetici */
class Security extends Page
{
    protected string $view = 'filament.guvenlik';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Yönetim';

    protected static ?int $navigationSort = 4;

    protected static ?string $title = 'Güvenlik';

    protected static ?string $slug = 'guvenlik';

    public static function canAccess(): bool
    {
        return Gate::allows('super');
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        return ['report' => new ShieldReport];
    }
}
