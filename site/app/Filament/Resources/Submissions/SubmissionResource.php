<?php

namespace App\Filament\Resources\Submissions;

use App\Enums\SubmissionStatus;
use App\Models\Form;
use App\Models\FormSubmission;
use BackedEnum;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;
use UnitEnum;

class SubmissionResource extends Resource
{
    protected static ?string $model = FormSubmission::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInbox;

    protected static string|UnitEnum|null $navigationGroup = 'Mesajlar ve bülten';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'başvuru';

    protected static ?string $pluralModelLabel = 'Gelen mesajlar';

    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $navigationLabel = 'Gelen mesajlar';

    protected static ?string $slug = 'gelen-kutusu';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) FormSubmission::where('status', SubmissionStatus::Fresh)->count() ?: null;
    }

    public static function getNavigationBadgeColor(): string
    {
        return 'warning';
    }

    public static function getNavigationBadgeTooltip(): string
    {
        return 'Okunmamış başvuru';
    }

    public static function table(Table $table): Table
    {
        $all = fn (SubmissionStatus $to) => fn (Collection $records) => $records->each->update(['status' => $to]);

        return $table
            ->description('Başvurular iki yıl saklanır, sonra dosyalarıyla birlikte kendiliğinden silinir.')
            ->columns([
                TextColumn::make('sender')->label('Gönderen')->placeholder('Ad yazılmamış')->searchable(['sender', 'email'])->weight(fn (FormSubmission $r) => $r->status === SubmissionStatus::Fresh ? 'bold' : null)->description(fn (FormSubmission $r) => $r->email)->wrap(),
                TextColumn::make('ozet')->label('Mesaj')->wrap()->color('gray')->state(fn (FormSubmission $r) => Str::limit(preg_replace('/\s+/u', ' ', collect($r->answers)->reject(fn ($a) => in_array($a['value'], [$r->sender, $r->email], true))->pluck('value')->join(', ')), 140)),
                TextColumn::make('form_name')->label('Form')->wrap(),
                TextColumn::make('created_at')->label('Geldi')->dateTime('d.m.Y H:i')->sortable(),
                TextColumn::make('status')->label('Durum')->badge(),
            ])
            ->filters([SelectFilter::make('form_id')->label('Form')->options(fn () => Form::withTrashed()->orderBy('name')->pluck('name', 'id')->all())])
            ->defaultSort('id', 'desc')
            ->recordUrl(fn (FormSubmission $r) => self::getUrl('view', ['record' => $r]))
            ->recordActions([ViewAction::make()->label('Oku'), ActionGroup::make([self::deleteAction()])])
            ->groupedBulkActions([
                BulkAction::make('okundu')->label('Okundu say')->icon(Heroicon::OutlinedCheck)->action($all(SubmissionStatus::Read))->deselectRecordsAfterCompletion(),
                BulkAction::make('istenmeyen')->label('İstenmeyen say')->icon(Heroicon::OutlinedNoSymbol)->action($all(SubmissionStatus::Spam))->deselectRecordsAfterCompletion(),
                DeleteBulkAction::make()->modalDescription('Seçilen başvurular çöp kutusuna taşınır, 30 gün içinde geri yüklenebilir.'),
            ])
            ->emptyStateHeading('Burada mesaj yok')->emptyStateIcon(self::$navigationIcon);
    }

    public static function deleteAction(): DeleteAction
    {
        return DeleteAction::make()->modalHeading('Başvuru silinsin mi?')->modalDescription('Çöp kutusuna taşınır, 30 gün içinde geri yüklenebilir. Sonra dosyalarıyla birlikte silinir.');
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListSubmissions::route('/'), 'view' => Pages\ViewSubmission::route('/{record}')];
    }
}
