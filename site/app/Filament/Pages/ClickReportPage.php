<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Books\BookResource;
use App\Filament\Resources\BookSets\BookSetResource;
use App\Filament\Support\HasPeriod;
use App\Support\ClickReport;
use App\Support\ClickWorkbook;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use UnitEnum;

class ClickReportPage extends Page implements HasTable
{
    use HasPeriod, InteractsWithTable;

    private const SORTABLE = ['sayi', 'onceki', 'bakan', 'oran', 'tutar', 'zaman'];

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
        return [Action::make('excel')->label('Excel raporu indir')->icon(Heroicon::OutlinedArrowDownTray)->action(function () {
            $path = tempnam(sys_get_temp_dir(), 'rapor');
            (new ClickWorkbook($this->report))->save($path);

            return response()->streamDownload(function () use ($path) {
                readfile($path);
                unlink($path);
            }, "satin-al-raporu-{$this->from}-{$this->to}.xlsx", ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
        })];
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Bütün ürünler')
            ->description('Bir satıra dokununca o ürünün kendi raporu açılır.')
            ->records(function (?string $search, ?string $sortColumn, ?string $sortDirection, array $filters, int|string $page, int|string $recordsPerPage) {
                $rows = $this->report->products()
                    ->when(filled($search), fn ($all) => $all->filter(fn ($r) => str_contains(Str::lower(Str::ascii($r['ad'])), Str::lower(Str::ascii($search)))))
                    ->when($filters['tur']['value'] ?? null, fn ($all, $type) => $all->where('tur', $type))
                    ->when(in_array($sortColumn, self::SORTABLE, true), fn ($all) => $all->sortBy($sortColumn, SORT_REGULAR, $sortDirection === 'desc'));

                return new LengthAwarePaginator($rows->forPage((int) $page, (int) $recordsPerPage), $rows->count(), (int) $recordsPerPage, (int) $page);
            })
            ->searchable()
            ->paginated([10, 25, 50, 100])
            ->filters([SelectFilter::make('tur')->label('Tür')->options(['Kitap' => 'Kitap', 'Set' => 'Set'])])
            ->columns([
                ImageColumn::make('kapak')->label('')->visibleFrom('sm')->imageHeight(56)->checkFileExistence(false)->extraImgAttributes(['alt' => '', 'loading' => 'lazy']),
                TextColumn::make('ad')->label('Ürün')->weight('bold')->wrap()->extraAttributes(['style' => 'min-width:9.5rem'])->description(fn (array $record) => $record['tur'].', '.$record['durum']),
                TextColumn::make('sayi')->label('Tıklama')->numeric(0, ',', '.')->alignEnd()->sortable(),
                TextColumn::make('pay')->label('Payı')->visibleFrom('xl')->formatStateUsing(fn ($state) => '%'.number_format($state, 1, ',', '.'))->alignEnd(),
                TextColumn::make('onceki')->label('Önceki dönem')->visibleFrom('md')->numeric(0, ',', '.')->alignEnd()->sortable(),
                TextColumn::make('bakan')->label('Bakan')->visibleFrom('md')->tooltip('Aynı tarihlerde sayfasını açan ziyaretçi')->numeric(0, ',', '.')->alignEnd()->sortable(),
                TextColumn::make('oran')->label('100 bakışta')->visibleFrom('md')->tooltip('Sayfasına bakan her 100 kişiye düşen tıklama')->numeric(1, ',', '.')->placeholder('–')->alignEnd()->sortable(),
                TextColumn::make('tutar')->label('Fiyat toplamı')->visibleFrom('xl')->tooltip('Tıklandıkları andaki fiyatların toplamı; satış geliri değildir')->formatStateUsing(fn ($state) => $state ? tl($state) : '–')->alignEnd()->sortable(),
                TextColumn::make('zaman')->label('Son tıklama')->visibleFrom('xl')->formatStateUsing(fn (Carbon $state) => $state->locale('tr')->isoFormat('D MMM').' '.$state->format('H.i'))->alignEnd()->sortable(),
            ])
            ->recordAction('ayrinti')
            ->recordActions([
                Action::make('ayrinti')->label('Ayrıntı')->link()->color('gray')->slideOver()->modalHeading('Ürünün raporu')->modalSubmitAction(false)->modalCancelActionLabel('Kapat')
                    ->modalContent(fn (array $record) => view('filament.rapor.urun', ['p' => $record, 'report' => $this->report->only(...self::product($record['anahtar'])), 'url' => match (true) {
                        (bool) $record['kitap'] => BookResource::getUrl('edit', ['record' => $record['kitap']]),
                        (bool) $record['set'] => BookSetResource::getUrl('edit', ['record' => $record['set']]),
                        default => null,
                    }])),
            ])
            ->emptyStateHeading('Bu tarihlerde tıklama yok')
            ->emptyStateIcon(Heroicon::OutlinedCursorArrowRays);
    }

    /** "baski-12" → ["baski", 12] @return array{0: string, 1: int} */
    private static function product(string $key): array
    {
        [$type, $id] = explode('-', $key);

        return [$type, (int) $id];
    }
}
