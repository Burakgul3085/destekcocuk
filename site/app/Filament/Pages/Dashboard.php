<?php

namespace App\Filament\Pages;

use App\Support\PanelSummary;
use Filament\Support\Components\Attributes\Exposed;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;

/** Panelin açılış sayfası: siteye kim geldi, neyle ilgilenmek gerekiyor, kitaplar ne durumda */
class Dashboard extends \Filament\Pages\Dashboard
{
    public const PERIODS = [7 => 'Son 7 gün', 30 => 'Son 30 gün', 90 => 'Son 90 gün'];

    protected static ?string $title = 'Panel';

    protected string $view = 'filament.ana-panel';

    #[Url(as: 'gun')]
    public int|string $days = 30;

    /** Başlık, sayfanın kendi karşılama bölümünde */
    public function getHeading(): string
    {
        return '';
    }

    #[Exposed]
    public function period(int $days): void
    {
        $this->days = $days;
        unset($this->summary);
    }

    #[Computed]
    public function summary(): PanelSummary
    {
        return new PanelSummary(auth()->user(), isset(self::PERIODS[(int) $this->days]) ? (int) $this->days : 30);
    }
}
