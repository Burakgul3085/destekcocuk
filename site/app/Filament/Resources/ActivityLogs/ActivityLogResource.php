<?php

namespace App\Filament\Resources\ActivityLogs;

use App\Filament\Support\OwnPassword;
use App\Models\ActivityLog;
use App\Support\ActivityReader;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Component;
use UnitEnum;

class ActivityLogResource extends Resource
{
    private const PERIODS = ['bugun' => 'Bugün', 'dun' => 'Dün', '7' => 'Son 7 gün', '30' => 'Son 30 gün', 'aralik' => 'Tarih seç'];

    protected static ?string $model = ActivityLog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static string|UnitEnum|null $navigationGroup = 'Yönetim';

    protected static ?int $navigationSort = 3;

    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $modelLabel = 'işlem';

    protected static ?string $pluralModelLabel = 'İşlem günlüğü';

    protected static ?string $navigationLabel = 'İşlem günlüğü';

    protected static ?string $slug = 'islem-gunlugu';

    public static function table(Table $table): Table
    {
        return $table
            ->header(fn ($livewire) => view('filament.gunluk-ozet', ['people' => ActivityReader::summary(), 'chosen' => (string) ($livewire->tableFilters['kim']['value'] ?? '')]))
            ->modifyQueryUsing(fn (Builder $query) => $query->with('user'))
            ->columns([Stack::make([
                ViewColumn::make('sentence')->view('filament.gunluk-satir')->searchable(query: fn (Builder $query, string $search) => $query->where(fn ($q) => $q
                    ->whereLike('sentence', $like = '%'.addcslashes($search, '%_\\').'%')
                    ->orWhereRaw('CONVERT(changes USING utf8mb4) COLLATE utf8mb4_unicode_ci LIKE ?', [$like]))),
            ])])
            ->searchPlaceholder('Kitap, kişi, fiyat ara')
            ->defaultSort('id', 'desc')
            ->groups([Group::make('created_at')->label('Gün')->titlePrefixedWithLabel(false)
                ->getKeyFromRecordUsing(fn (ActivityLog $r) => $r->created_at->toDateString())->scopeQueryByKeyUsing(fn (Builder $query, string $key) => $query->whereDate('created_at', $key))
                ->getTitleFromRecordUsing(fn (ActivityLog $r) => in_array($day = ActivityReader::day($r->created_at), ['Bugün', 'Dün'], true) ? $day.', '.$r->created_at->locale('tr')->isoFormat('D MMMM dddd') : $r->created_at->locale('tr')->isoFormat('D MMMM YYYY dddd'))
                ->orderQueryUsing(fn (Builder $query) => $query)])
            ->defaultGroup('created_at')->groupingSettingsHidden()
            ->filters([
                SelectFilter::make('kim')->label('Kim')->placeholder('Herkes')->options(ActivityReader::people(...))->searchable()
                    ->query(fn (Builder $query, array $data) => filled($data['value'] ?? null) ? ActivityReader::byPerson($query, (string) $data['value']) : $query),
                SelectFilter::make('bolum')->label('Hangi bölümde')->placeholder('Bütün bölümler')->options(array_map(fn ($area) => $area[0], ActivityReader::AREAS))
                    ->query(fn (Builder $query, array $data) => filled($data['value'] ?? null) ? ActivityReader::inArea($query, (string) $data['value']) : $query),
                Filter::make('tarih')->columns(2)->schema([
                    Select::make('donem')->label('Ne zaman')->placeholder('Bütün zamanlar')->options(self::PERIODS)->live()->columnSpanFull(),
                    DatePicker::make('from')->label('Başlangıç')->native(false)->displayFormat('d.m.Y')->visible(fn (Get $get) => $get('donem') === 'aralik'),
                    DatePicker::make('until')->label('Bitiş')->native(false)->displayFormat('d.m.Y')->visible(fn (Get $get) => $get('donem') === 'aralik'),
                ])->query(function (Builder $query, array $data) {
                    $period = $data['donem'] ?? null;

                    return match (true) {
                        $period === 'bugun' => $query->where('created_at', '>=', today()),
                        $period === 'dun' => $query->where('created_at', '>=', today()->subDay())->where('created_at', '<', today()),
                        in_array($period, ['7', '30'], true) || in_array($period, [7, 30], true) => $query->where('created_at', '>=', today()->subDays((int) $period - 1)),
                        $period === 'aralik' => $query->when($data['from'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '>=', $d))->when($data['until'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '<=', $d)),
                        default => $query,
                    };
                }),
            ], FiltersLayout::AboveContent)->filtersFormColumns(['default' => 1, 'md' => 3])->deferFilters(false)
            ->recordAction('ayrinti')
            ->recordActions([
                Action::make('ayrinti')->label('Ayrıntı')->link()->color('gray')->slideOver()->modalHeading('İşlemin ayrıntısı')
                    ->modalContent(fn (ActivityLog $record) => view('filament.gunluk-ayrinti', ['log' => $record, 'url' => ActivityReader::url($record)]))
                    ->modalSubmitAction(false)->modalCancelActionLabel('Kapat'),
            ])
            ->checkIfRecordIsSelectableUsing(fn (ActivityLog $record) => $record->event !== ActivityLog::CLEARED)
            ->toolbarActions([
                BulkAction::make('sil')->label('Seçilenleri sil')->icon(Heroicon::OutlinedTrash)->color('danger')->authorize('deleteAny', ActivityLog::class)->fetchSelectedRecords(false)
                    ->requiresConfirmation()->modalHeading('Seçilen kayıtlar günlükten silinsin mi?')
                    ->modalDescription('Kayıtlar kalıcı olarak silinir, çöp kutusuna gitmez ve geri getirilemez. Kitaplara, yazılara ve ayarlara bir şey olmaz. Kimin kaç kayıt sildiği günlükte görünür.')->schema([OwnPassword::field()])
                    ->modalSubmitActionLabel('Kalıcı olarak sil')->deselectRecordsAfterCompletion()
                    ->action(fn (Component $livewire) => self::cleared(ActivityLog::clear($livewire->getSelectedTableRecords(false)))),
            ])
            ->emptyStateHeading('Bu seçime uyan işlem yok')->emptyStateDescription('Süzgeçleri değiştirin ya da kaldırın.')
            ->paginated([25, 50, 100]);
    }

    public static function cleared(int $count): void
    {
        $count ? Notification::make()->success()->title("{$count} kayıt silindi")->send() : Notification::make()->warning()->title('Silinecek kayıt yok')->send();
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListActivityLogs::route('/')];
    }
}
