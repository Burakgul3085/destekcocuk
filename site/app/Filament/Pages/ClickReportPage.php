<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Books\BookResource;
use App\Filament\Resources\BookSets\BookSetResource;
use App\Support\ClickReport;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Components\Attributes\Exposed;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

class ClickReportPage extends Page implements HasTable
{
    use InteractsWithTable;

    public const PRESETS = [7 => 'Son 7 gün', 30 => 'Son 30 gün', 90 => 'Son 90 gün', 365 => 'Son 1 yıl'];

    protected string $view = 'filament.satin-al-raporu';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static string|UnitEnum|null $navigationGroup = 'Kitaplar';

    protected static ?int $navigationSort = 8;

    protected static ?string $title = 'Satın Al raporu';

    protected static ?string $slug = 'satin-al-raporu';

    #[Url(as: 'bas')]
    public ?string $from = null;

    #[Url(as: 'son')]
    public ?string $to = null;

    public function mount(): void
    {
        $this->normalize();
    }

    public function updated(string $name): void
    {
        if (in_array($name, ['from', 'to'], true)) {
            $this->normalize();
            $this->resetPage();
        }
    }

    public function getSubheading(): string
    {
        return 'Ziyaretçilerin kaç kez Satın Al düğmesine basıp Destek Dükkan’a gittiğini gösterir. Satış sayısı değildir; satışı Dükkan’ın kendi raporunda görürsünüz.';
    }

    #[Exposed]
    public function preset(int $days): void
    {
        if (isset(self::PRESETS[$days])) {
            $this->to = today()->toDateString();
            $this->from = today()->subDays($days - 1)->toDateString();
            $this->normalize();
            $this->resetPage();
        }
    }

    #[Computed]
    public function report(): ClickReport
    {
        return ClickReport::between($this->from, $this->to);
    }

    protected function getHeaderActions(): array
    {
        return [Action::make('csv')->label('Excel için indir')->icon(Heroicon::OutlinedArrowDownTray)->color('gray')->action(fn () => $this->csv())->disabled(fn () => $this->report->totals()['toplam'] === 0)];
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

    private function csv(): StreamedResponse
    {
        $report = $this->report;

        return response()->streamDownload(function () use ($report) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // Excel Türkçe harfleri doğru açsın
            $write = fn (array $row) => fputcsv($out, array_map(self::cell(...), $row), ';', '"', '');
            $write(['Ürün', 'Tür', 'Tıklama', 'Payı (%)']);
            foreach ($report->products() as $row) {
                $write([$row['ad'], $row['tur'], $row['sayi'], number_format($row['pay'], 1, ',', '')]);
            }
            fclose($out);
        }, "satin-al-{$report->from->toDateString()}-{$report->to->toDateString()}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Excel "=" ya da "+" ile başlayan adı formül sanıp çalıştırmasın */
    private static function cell(mixed $value): string
    {
        return is_string($value) && preg_match('/^[=+\-@\t\r]/', $value) ? "'{$value}" : (string) $value;
    }

    private function normalize(): void
    {
        unset($this->report);
        $this->from = $this->report->from->toDateString();
        $this->to = $this->report->to->toDateString();
    }
}
