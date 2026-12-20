<?php

namespace App\Filament\Resources\Series;

use App\Filament\Resources\Books\BookResource;
use App\Filament\Support\SeoFields;
use App\Models\Series;
use App\Support\PageCache;
use App\Support\Translation\Translator;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class SeriesResource extends Resource
{
    protected static ?string $model = Series::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQueueList;

    protected static string|UnitEnum|null $navigationGroup = 'Kitaplar';

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'seri';

    protected static ?string $pluralModelLabel = 'seriler';

    protected static ?string $navigationLabel = 'Seriler';

    protected static ?string $slug = 'seriler';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            TextInput::make('name')->label('Serinin adı')->required()->maxLength(200),
            Textarea::make('description.tr')->label('Tanıtım')->rows(4)->maxLength(2000),
            Textarea::make('description.en')->label('Tanıtım (İngilizce)')->rows(4)->maxLength(Translator::limit(2000)),
            ColorPicker::make('color')->label('Sayfa rengi')->hex()->regex('/^#[0-9a-fA-F]{6}$/')->validationMessages(['regex' => 'Rengi #3DA5B8 biçiminde yazın.'])->helperText('Boşsa renk ilk kitabın kapağından alınır.'),
            Toggle::make('is_published')->label('Sitede yayınla')->default(true),
            BookResource::slug('seriler'),
            SeoFields::make(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('books'))
            ->description('Kitabı seriye eklemek için kitabın “Bilgiler” bölümünde seriyi seçin.')
            ->columns([
                TextColumn::make('name')->label('Ad')->weight('bold')->searchable()->wrap(),
                TextColumn::make('titles')->label('Kitapları')->state(fn (Series $r) => $r->books->map(fn ($b) => ($b->series_no ? "{$b->series_no}. " : '').$b->title)->join(', '))->placeholder('Henüz kitap yok')->limit(120)->wrap(),
                ToggleColumn::make('is_published')->label('Yayında'),
            ])
            ->defaultSort('sort')
            ->reorderable('sort')
            ->reorderRecordsTriggerAction(fn ($action, bool $isReordering) => $action->button()->label($isReordering ? 'Sıralamayı bitir' : 'Sırayı değiştir'))
            ->afterReordering(fn () => PageCache::flush())
            ->paginated(false)
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->modalHeading(fn (Series $r) => "“{$r->name}” silinsin mi?")->modalDescription('Kitapları silinmez. Seri çöp kutusuna taşınır, 30 gün içinde geri yüklenebilir.'),
            ])
            ->emptyStateHeading('Henüz seri yok');
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageSeries::route('/')];
    }
}
