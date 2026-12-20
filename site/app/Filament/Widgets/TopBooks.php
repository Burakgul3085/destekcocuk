<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\VisitReportPage;
use App\Support\VisitReport;
use Filament\Widgets\Widget;
use Illuminate\Support\Collection;

/** Göstergede son 30 günün en çok bakılan kitapları */
class TopBooks extends Widget
{
    protected static ?int $sort = 5;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.cok-bakilan';

    protected function getViewData(): array
    {
        return ['books' => $this->books(), 'url' => VisitReportPage::getUrl(['filters' => ['tur' => ['value' => 'kitap']]])];
    }

    private function books(): Collection
    {
        return VisitReport::between(null, null)->pages('kitap', 8)->reject(fn ($r) => $r['silindi'])->values();
    }
}
