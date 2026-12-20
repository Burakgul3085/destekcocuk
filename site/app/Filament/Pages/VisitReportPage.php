<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Books\BookResource;
use App\Filament\Resources\Posts\PostResource;
use App\Filament\Support\HasPeriod;
use App\Support\ClickReport;
use App\Support\VisitReport;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use UnitEnum;

class VisitReportPage extends Page implements HasTable
{
    use HasPeriod, InteractsWithTable;

    protected string $view = 'filament.ziyaret-raporu';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBarSquare;

    protected static string|UnitEnum|null $navigationGroup = 'Raporlar';

    protected static ?int $navigationSort = 1;

    protected static ?string $title = 'Ziyaret raporu';

    protected static ?string $slug = 'ziyaret-raporu';

    public function getSubheading(): string
    {
        return 'Sitenin kendi sayacıdır: çerez kullanmaz, ziyaretçinin kim olduğunu kaydetmez. Yöneticilerin gezintisi ve arama motorları sayılmaz.';
    }

    #[Computed]
    public function report(): VisitReport
    {
        return VisitReport::between($this->from, $this->to);
    }

    #[Computed]
    public function clicks(): int
    {
        return ClickReport::between($this->from, $this->to)->totals()['toplam'];
    }

    protected function getHeaderActions(): array
    {
        return [Action::make('csv')->label('Excel için indir')->icon(Heroicon::OutlinedArrowDownTray)->color('gray')->disabled(fn () => $this->report->totals()['goruntuleme'] === 0)
            ->action(fn () => $this->csv('ziyaret', ['Sayfa', 'Tür', 'Ziyaretçi', 'Görüntüleme', 'Satın Al tıklaması'], $this->report->pages()->map(fn ($r) => [$r['ad'], VisitReport::TYPES[$r['tur']] ?? '', $r['ziyaretci'], $r['goruntuleme'], $r['tiklama'] ?? ''])->values()))];
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('En çok bakılanlar')
            ->records(function (?string $search, array $filters, int|string $page, int|string $recordsPerPage) {
                $rows = $this->report->pages($filters['tur']['value'] ?? null)->when(filled($search), fn ($all) => $all->filter(fn ($r) => str_contains(Str::lower(Str::ascii($r['ad'])), Str::lower(Str::ascii($search)))));

                return new LengthAwarePaginator($rows->forPage((int) $page, (int) $recordsPerPage), $rows->count(), (int) $recordsPerPage, (int) $page);
            })
            ->searchable()
            ->paginated([25, 50, 100])
            ->filters([SelectFilter::make('tur')->label('Tür')->options(VisitReport::TYPES)])
            ->columns([
                TextColumn::make('ad')->label('Sayfa')->weight('bold')->wrap()->description(fn (array $record) => $record['silindi'] ? 'Silinmiş' : null)
                    ->url(fn (array $record) => $record['silindi'] ? null : match ($record['tur']) {
                        'kitap' => BookResource::getUrl('edit', ['record' => $record['numara']]),
                        'yazi' => PostResource::getUrl('edit', ['record' => $record['numara']]),
                        default => null,
                    }),
                TextColumn::make('tur')->label('Tür')->badge()->color('gray')->formatStateUsing(fn (string $state) => VisitReport::TYPES[$state] ?? $state),
                TextColumn::make('ziyaretci')->label('Ziyaretçi')->numeric(0, ',', '.')->alignEnd(),
                TextColumn::make('goruntuleme')->label('Görüntüleme')->numeric(0, ',', '.')->alignEnd(),
                TextColumn::make('tiklama')->label('Satın Al')->numeric(0, ',', '.')->alignEnd()->placeholder('–')->tooltip('Aynı tarihlerde bu kitabın Satın Al düğmesine basılma sayısı'),
            ])
            ->emptyStateHeading('Bu tarihlerde ziyaret yok')
            ->emptyStateIcon(Heroicon::OutlinedChartBarSquare);
    }
}
