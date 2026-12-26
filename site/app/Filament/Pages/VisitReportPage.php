<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Books\BookResource;
use App\Filament\Resources\BookSets\BookSetResource;
use App\Filament\Resources\Colourings\ColouringResource;
use App\Filament\Resources\Pages\PageResource;
use App\Filament\Resources\Posts\PostResource;
use App\Filament\Support\HasPeriod;
use App\Support\Links;
use App\Support\VisitReport;
use App\Support\VisitWorkbook;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use UnitEnum;

class VisitReportPage extends Page implements HasTable
{
    use HasPeriod, InteractsWithTable;

    private const SORTABLE = ['ziyaretci', 'onceki', 'goruntuleme', 'sure', 'tiklama'];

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

    protected function getHeaderActions(): array
    {
        return [Action::make('excel')->label('Excel raporu indir')->icon(Heroicon::OutlinedArrowDownTray)->action(fn () => $this->workbook(new VisitWorkbook($this->report), 'ziyaret-raporu'))];
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Bütün sayfalar')
            ->description('Bir satıra dokununca o sayfanın kendi raporu açılır.')
            ->records(function (?string $search, ?string $sortColumn, ?string $sortDirection, array $filters, int|string $page, int|string $recordsPerPage) {
                $rows = $this->report->pages($filters['tur']['value'] ?? null)
                    ->when(! ($filters['silinen']['isActive'] ?? false), fn ($all) => $all->where('silindi', false))
                    ->when(filled($search), fn ($all) => $all->filter(fn ($r) => str_contains(Str::lower(Str::ascii($r['ad'])), Str::lower(Str::ascii($search)))))
                    ->when(in_array($sortColumn, self::SORTABLE, true), fn ($all) => $all->sortBy($sortColumn, SORT_REGULAR, $sortDirection === 'desc'), fn ($all) => $all->sortByDesc('ziyaretci'));

                return new LengthAwarePaginator(VisitReport::withPictures($rows->forPage((int) $page, (int) $recordsPerPage)), $rows->count(), (int) $recordsPerPage, (int) $page);
            })
            ->searchable()
            ->paginated([10, 25, 50, 100])
            ->filters([
                SelectFilter::make('tur')->label('Tür')->options(VisitReport::TYPES),
                Filter::make('silinen')->label('Silinmiş içerikleri de göster')->toggle(),
            ])
            ->columns([
                ImageColumn::make('kapak')->label('')->visibleFrom('sm')->imageHeight(56)->checkFileExistence(false)->extraImgAttributes(['alt' => '', 'loading' => 'lazy']),
                TextColumn::make('ad')->label('Sayfa')->weight('bold')->wrap()->extraAttributes(['style' => 'min-width:9.5rem'])->description(fn (array $record) => (VisitReport::TYPES[$record['tur']] ?? '').($record['silindi'] ? ', silinmiş' : '')),
                TextColumn::make('ziyaretci')->label('Ziyaretçi')->numeric(0, ',', '.')->alignEnd()->sortable(),
                TextColumn::make('onceki')->label('Önceki dönem')->visibleFrom('md')->numeric(0, ',', '.')->alignEnd()->sortable(),
                TextColumn::make('goruntuleme')->label('Görüntüleme')->visibleFrom('md')->numeric(0, ',', '.')->alignEnd()->sortable(),
                TextColumn::make('sure')->label('Kalma süresi')->visibleFrom('md')->tooltip('Sayfanın ortalama açık kalma süresi')->formatStateUsing(fn ($state) => VisitReport::time($state))->placeholder('–')->alignEnd()->sortable(),
                TextColumn::make('tiklama')->label('Satın Al')->visibleFrom('xl')->numeric(0, ',', '.')->alignEnd()->placeholder('–')->tooltip('Aynı tarihlerde bu kitabın Satın Al düğmesine basılma sayısı')->sortable(),
            ])
            ->recordAction('ayrinti')
            ->recordActions([
                Action::make('ayrinti')->label('Ayrıntı')->link()->color('gray')->slideOver()->modalHeading('Sayfanın raporu')->modalSubmitAction(false)->modalCancelActionLabel('Kapat')
                    ->modalContent(fn (array $record) => view('filament.rapor.sayfa', ['p' => $record, 'report' => $this->report, 'edit' => $record['silindi'] ? null : match ($record['tur']) {
                        'kitap' => BookResource::getUrl('edit', ['record' => $record['numara']]),
                        'yazi' => PostResource::getUrl('edit', ['record' => $record['numara']]),
                        'set' => BookSetResource::getUrl('edit', ['record' => $record['numara']]),
                        'boyama' => ColouringResource::getUrl('edit', ['record' => $record['numara']]),
                        'icerik' => PageResource::getUrl('edit', ['record' => $record['numara']]),
                        default => null,
                    }, 'site' => $record['silindi'] ? null : (Links::resolve($record['anahtar'])['adres'] ?? null)])),
            ])
            ->emptyStateHeading('Bu tarihlerde ziyaret yok')
            ->emptyStateIcon(Heroicon::OutlinedChartBarSquare);
    }
}
