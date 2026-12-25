<?php

namespace App\Filament\Pages;

use App\Filament\Support\PanelGuide;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;

/** Panelin yol göstericisi: iş seçilir, doğru ekran açılır. İşlerin listesi App\Filament\Support\PanelGuide */
class Guide extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedLightBulb;

    protected static ?int $navigationSort = -3;

    protected static ?string $title = 'Ne yapmak istiyorsunuz?';

    protected static ?string $slug = 'ne-yapmak-istiyorsunuz';

    protected string $view = 'filament.yol-gosterici';

    public string $q = '';

    public function getSubheading(): string
    {
        return 'Yapmak istediğiniz işe tıklayın, doğru ekran açılsın. Bulamazsanız aşağıya birkaç kelime yazın.';
    }

    /** @return Collection<string, Collection<int, array<string, mixed>>> Menüdeki başlık => işler */
    public function groups(): Collection
    {
        return trim($this->q) === '' ? PanelGuide::tasks()->groupBy('grup') : collect(['Bulunanlar' => PanelGuide::search($this->q)->take(12)])->filter->isNotEmpty();
    }
}
