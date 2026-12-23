<?php

namespace App\Filament\Resources\BookSets;

use App\Filament\Resources\Books\BookResource;
use App\Filament\Support\LinkPicker;
use App\Filament\Support\MediaPicker;
use App\Filament\Support\SeoFields;
use App\Filament\Support\ShopFields;
use App\Models\Book;
use App\Models\BookSet;
use App\Support\PageCache;
use App\Support\Translation\Translator;
use BackedEnum;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class BookSetResource extends Resource
{
    protected static ?string $model = BookSet::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGift;

    protected static string|UnitEnum|null $navigationGroup = 'Kitaplar';

    protected static ?int $navigationSort = 4;

    protected static ?string $modelLabel = 'set';

    protected static ?string $pluralModelLabel = 'setler';

    protected static ?string $navigationLabel = 'Setler';

    protected static ?string $slug = 'setler';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make('Set')->columns(2)->schema([
                TextInput::make('name')->label('Setin adı')->required()->maxLength(200),
                TextInput::make('name_en')->label('İngilizce adı')->maxLength(200)->helperText('Boşsa İngilizce sitede Türkçesi görünür.'),
                LinkPicker::make('books', 'İçindeki kitaplar', Book::class, ordered: true)->columnSpanFull()->required()->helperText('Sitede seçtiğiniz sırayla görünür.'),
                Textarea::make('description.tr')->label('Tanıtım')->rows(4)->maxLength(4000),
                Textarea::make('description.en')->label('Tanıtım (İngilizce)')->rows(4)->maxLength(Translator::limit(4000)),
                MediaPicker::make('cover_id')->label('Set görseli')->helperText('Boşsa kitapların kapakları yan yana görünür.'),
                ColorPicker::make('color')->label('Sayfa rengi')->hex()->regex('/^#[0-9a-fA-F]{6}$/')->validationMessages(['regex' => 'Rengi #3DA5B8 biçiminde yazın.'])->helperText('Boşsa renk görselden alınır.'),
                Toggle::make('boxed')->label('Bu set kutulu satılıyor')->helperText('Açıksa kitaplar sitede karton kutunun içinde durur. Set kutusuyla gönderilmiyorsa kapalı bırakın.')->default(false)->columnSpanFull(),
            ]),
            Section::make('Satış')->columns(3)->schema(ShopFields::form()),
            Section::make('Yayın')->columns(2)->schema([Toggle::make('is_published')->label('Sitede yayınla')->default(false), BookResource::slug('setler')]),
            SeoFields::make(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('books'))
            ->columns([
                TextColumn::make('name')->label('Ad')->weight('bold')->searchable()->wrap()->description(fn (BookSet $r) => $r->books->count().' kitap')->tooltip(fn (BookSet $r) => $r->books->pluck('title')->join(', ')),
                ...ShopFields::columns(),
                ToggleColumn::make('is_published')->label('Yayında'),
            ])
            ->filters([ShopFields::staleFilter()])
            ->defaultSort('sort')
            ->reorderable('sort')
            ->reorderRecordsTriggerAction(fn ($action, bool $isReordering) => $action->button()->label($isReordering ? 'Sıralamayı bitir' : 'Sırayı değiştir'))
            ->afterReordering(fn () => PageCache::flush())
            ->paginated(false)
            ->recordActions([
                EditAction::make(),
                ActionGroup::make([DeleteAction::make()->modalHeading(fn (BookSet $r) => "“{$r->name}” silinsin mi?")->modalDescription('İçindeki kitaplar silinmez. Set çöp kutusuna taşınır, 30 gün içinde geri yüklenebilir.')]),
            ])
            ->groupedBulkActions(ShopFields::bulkActions())
            ->emptyStateHeading('Henüz set yok');
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListBookSets::route('/'), 'create' => Pages\CreateBookSet::route('/ekle'), 'edit' => Pages\EditBookSet::route('/{record}/duzenle')];
    }
}
