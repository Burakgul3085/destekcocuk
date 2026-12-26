<?php

namespace App\Filament\Resources\Colourings;

use App\Filament\Resources\Books\BookResource;
use App\Filament\Support\SeoFields;
use App\Models\Book;
use App\Models\Colouring;
use App\Support\ColouringStore;
use App\Support\MediaStore;
use App\Support\PageCache;
use App\Support\Translation\Translator;
use BackedEnum;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class ColouringResource extends Resource
{
    protected static ?string $model = Colouring::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPaintBrush;

    protected static string|UnitEnum|null $navigationGroup = 'Sayfalar ve blog';

    protected static ?int $navigationSort = 6;

    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $modelLabel = 'boyama resmi';

    protected static ?string $pluralModelLabel = 'Boyama resimleri';

    protected static ?string $navigationLabel = 'Boyama resimleri';

    protected static ?string $slug = 'boyama-resimleri';

    public static function getRecordTitle(mixed $record): ?string
    {
        return $record?->activityTitle();
    }

    public static function form(Schema $schema): Schema
    {
        $upload = fn (string $name) => FileUpload::make($name)->imagePreviewHeight('220')->storeFiles(false)->acceptedFileTypes(ColouringStore::MIMES)->maxSize(MediaStore::MAX_MB * 1024);

        return $schema->columns(1)->components([
            View::make('filament.boyama-resmi')->visibleOn('edit'),
            Section::make('Resim')->columns(2)->schema([
                TextInput::make('title.tr')->label('Resmin adı')->required()->maxLength(90),
                TextInput::make('title.en')->label('Resmin adı (İngilizce)')->maxLength(Translator::limit(90))->helperText(Translator::HINT),
                $upload('cizgi')->label(fn (string $operation) => $operation === 'create' ? 'Çizgi resmi' : 'Yeni çizgi resmi')->required(fn (string $operation) => $operation === 'create')
                    ->helperText(fn (string $operation) => ($operation === 'create' ? '' : 'Boş bırakırsanız şimdiki resim kalır. ').'Beyaz kâğıtta koyu çizgili resim: PNG, JPG ya da WebP. Uzun kenarı 2000 nokta olursa en güzel görünür.'),
                $upload('renkli')->label('Boyalı örnek (isteğe bağlı)')
                    ->helperText('Aynı resmin boyanmış hâli. Yüklerseniz “Sayılarla boyama” açılır ve resim ana sayfada kendi renkleriyle canlanır.'),
            ]),
            Section::make('Yeri')->columns(2)->schema([
                Select::make('level')->label('Kime göre?')->options(Colouring::LEVELS)->default('orta')->required()->selectablePlaceholder(false),
                Select::make('book_id')->label('Kitabı')->searchable()->live()->options(fn () => Book::orderBy('title')->pluck('title', 'id')->all())->placeholder('Bir kitaba bağlı değil')->helperText('Seçerseniz kitabın sayfasında bu resme giden bir düğme çıkar.'),
                Toggle::make('from_book')->label('Bu resim kitabın kendi içinden')->helperText('Kapalıysa sitede “Bu kitapla güzel gider” yazar.')->visible(fn (Get $get) => filled($get('book_id'))),
                Toggle::make('is_published')->label('Sitede yayınla')->default(true),
                BookResource::slug('boyama')->maxLength(120),
            ]),
            SeoFields::make(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('book'))
            ->columns([
                ImageColumn::make('resim')->label('')->state(fn (Colouring $r) => $r->url($r->has_sample ? 'kucuk-renkli' : 'kucuk'))->imageHeight(72)->extraImgAttributes(['style' => 'width:auto;border-radius:8px;border:1px solid #0001', 'loading' => 'lazy', 'alt' => '']),
                TextColumn::make('title')->label('Ad')->state(fn (Colouring $r) => $r->activityTitle())->weight('bold')->wrap()->searchable(query: fn (Builder $query, string $search) => $query->whereRaw("title->>'$.tr' collate utf8mb4_turkish_ci like ?", ['%'.addcslashes($search, '%_\\').'%']))
                    ->description(fn (Colouring $r) => $r->book ? ($r->from_book ? 'Kitaptan: ' : 'Kitabı: ').$r->book->title : null),
                TextColumn::make('level')->label('Kime göre')->formatStateUsing(fn (string $state) => Colouring::LEVELS[$state] ?? $state)->visibleFrom('md'),
                TextColumn::make('gaps')->label('Çizgiler')->badge()->visibleFrom('md')->state(fn (Colouring $r) => $r->gaps ? count($r->gaps).' yere bakın' : 'Sorunsuz')->color(fn (Colouring $r) => $r->gaps ? 'warning' : 'success')
                    ->tooltip(fn (Colouring $r) => $r->gaps ? 'Çizgi açık kalmış olabilir. “Düzenle”de resmin üstünde işaretli.' : null),
                TextColumn::make('finished')->label('Bitiren')->numeric(0, ',', '.')->alignEnd()->tooltip('“Bitirdim” düğmesine basılma sayısı. Aynı kişi aynı resimde günde bir kez sayılır, kim olduğu tutulmaz.'),
                ToggleColumn::make('is_published')->label('Yayında'),
            ])
            ->defaultSort('sort')
            ->reorderable('sort')
            ->reorderRecordsTriggerAction(fn ($action, bool $isReordering) => $action->button()->label($isReordering ? 'Sıralamayı bitir' : 'Sırayı değiştir'))
            ->afterReordering(fn () => PageCache::flush())
            ->paginated(false)
            ->recordActions([
                EditAction::make(),
                ActionGroup::make([DeleteAction::make()->modalHeading(fn (Colouring $r) => "“{$r->activityTitle()}” silinsin mi?")->modalDescription('Resim siteden kalkar ve çöp kutusuna taşınır, 30 gün içinde geri yüklenebilir.')]),
            ])
            ->emptyStateHeading('Henüz boyama resmi yok')->emptyStateDescription('Resim eklenene kadar boyama atölyesi sitede görünmez.');
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListColourings::route('/'), 'create' => Pages\CreateColouring::route('/ekle'), 'edit' => Pages\EditColouring::route('/{record}/duzenle')];
    }
}
