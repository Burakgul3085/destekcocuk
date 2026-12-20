<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Books\BookResource;
use App\Filament\Resources\BookSets\BookSetResource;
use App\Filament\Support\HasPeriod;
use App\Support\ClickReport;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use UnitEnum;

class ClickReportPage extends Page implements HasTable
{
    use HasPeriod, InteractsWithTable;

    protected string $view = 'filament.satin-al-raporu';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static string|UnitEnum|null $navigationGroup = 'Raporlar';

    protected static ?int $navigationSort = 2;

    protected static ?string $title = 'Satın Al raporu';

    protected static ?string $slug = 'satin-al-raporu';

    public function getSubheading(): string
    {
        return 'Ziyaretçilerin kaç kez Satın Al düğmesine basıp Destek Dükkan’a gittiğini gösterir. Satış sayısı değildir; satışı Dükkan’ın kendi raporunda görürsünüz.';
    }

    #[Computed]
    public function report(): ClickReport
    {
        return ClickReport::between($this->from, $this->to);
    }

    protected function getHeaderActions(): array
    {
        return [Action::make('csv')->label('Excel için indir')->icon(Heroicon::OutlinedArrowDownTray)->color('gray')->action(fn () => $this->csv('satin-al', ['Ürün', 'Tür', 'Tıklama', 'Payı (%)'], $this->report->products()->map(fn ($r) => [$r['ad'], $r['tur'], $r['sayi'], number_format($r['pay'], 1, ',', '')])->values()))->disabled(fn () => $this->report->totals()['toplam'] === 0)];
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Ürünlere göre')
            ->records(function (?string $search, int|string $page, int|string $recordsPerPage) {
                $rows = $this->report->products()->when(filled($search), fn ($all) => $all->filter(fn ($r) => str_contains(Str::lower(Str::ascii($r['ad'])), Str::lower(Str::ascii($search)))));

                return new LengthAwarePaginator($rows->forPage((int) $page, (int) $recordsPerPage), $rows->count(), (int) $recordsPerPage, (int) $page);
            })
            ->searchable()
            ->paginated([25, 50, 100])
            ->columns([
                TextColumn::make('ad')->label('Ürün')->weight('bold')->wrap()->description(fn (array $record) => $record['silindi'] ? 'Silinmiş' : null)
                    ->url(fn (array $record) => match (true) {
                        (bool) $record['kitap'] => BookResource::getUrl('edit', ['record' => $record['kitap']]),
                        (bool) $record['set'] => BookSetResource::getUrl('edit', ['record' => $record['set']]),
                        default => null,
                    }),
                TextColumn::make('tur')->label('Tür')->badge()->color('gray'),
                TextColumn::make('sayi')->label('Tıklama')->numeric(0, ',', '.')->alignEnd(),
                TextColumn::make('pay')->label('Payı')->formatStateUsing(fn ($state) => '%'.number_format($state, 1, ',', '.'))->alignEnd(),
            ])
            ->emptyStateHeading('Bu tarihlerde tıklama yok')
            ->emptyStateIcon(Heroicon::OutlinedCursorArrowRays);
    }
}
