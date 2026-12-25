<?php

namespace App\Filament\Resources\Books;

use App\Enums\Binding;
use App\Enums\Stock;
use App\Filament\Support\LinkPicker;
use App\Filament\Support\MediaPicker;
use App\Filament\Support\SeoFields;
use App\Filament\Support\ShopFields;
use App\Models\AgeGroup;
use App\Models\Book;
use App\Models\Edition;
use App\Models\Genre;
use App\Models\Person;
use App\Models\Series;
use App\Support\Languages;
use App\Support\Translation\Translator;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Pages\Enums\SubNavigationPosition;
use Filament\Resources\Pages\Page;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use UnitEnum;

class BookResource extends Resource
{
    protected static ?string $model = Book::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static string|UnitEnum|null $navigationGroup = 'Kitaplar';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'kitap';

    protected static ?string $pluralModelLabel = 'kitaplar';

    protected static ?string $navigationLabel = 'Kitaplar';

    protected static ?string $slug = 'kitaplar';

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?SubNavigationPosition $subNavigationPosition = SubNavigationPosition::Top;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make('Kitap')->columns(2)->schema([
                TextInput::make('title')->label('Kitabın adı')->required()->maxLength(250),
                TextInput::make('title_en')->label('İngilizce adı')->maxLength(250)->helperText('Boşsa İngilizce sitede Türkçe adı görünür.'),
                Textarea::make('description.tr')->label('Tanıtım yazısı')->rows(7)->maxLength(6000)->helperText('Paragraf ayırmak için bir satır boş bırakın.'),
                Textarea::make('description.en')->label('Tanıtım yazısı (İngilizce)')->rows(7)->maxLength(Translator::limit(6000))->helperText(Translator::HINT),
                self::people('authors', 'Yazar'),
                self::people('illustrators', 'Çizer'),
                LinkPicker::make('ageGroups', 'Yaş grubu', AgeGroup::class),
                LinkPicker::make('genres', 'Tür', Genre::class),
                Select::make('series_id')->label('Seri')->searchable()->options(fn () => Series::orderBy('name')->pluck('name', 'id')->all())->live()
                    ->createOptionForm([TextInput::make('name')->label('Serinin adı')->required()->maxLength(200)])
                    ->createOptionUsing(fn (array $data) => Series::create($data)->getKey()),
                TextInput::make('series_no')->label('Serinin kaçıncı kitabı?')->integer()->minValue(1)->maxValue(999)->visible(fn ($get) => filled($get('series_id'))),
            ]),
            Section::make('Baskılar')->description('Kitap başka bir dilde de basıldıysa onu da ekleyin. Her dilin fiyatı, kapağı ve sayfaları ayrıdır.')->schema([
                Repeater::make('editions')->hiddenLabel()->relationship()->orderColumn('sort')->minItems(1)->maxItems(20)->addActionLabel('Başka bir baskı ekle')
                    ->collapsible()->itemLabel(fn (array $state) => collect([
                        ($state['language'] ?? null) ? Languages::name($state['language'], 'tr').' baskı' : 'Yeni baskı', ($state['is_published'] ?? true) ? null : 'sitede gizli',
                    ])->filter()->join(', '))
                    ->deleteAction(fn (Action $action) => $action->requiresConfirmation()->modalHeading('Bu baskı silinsin mi?')->modalDescription('“Kaydet” deyince çöp kutusuna taşınır, 30 gün içinde geri yüklenebilir.'))
                    ->columns(3)->schema(self::edition()),
            ]),
            Section::make('Yayın')->columns(3)->schema([
                Toggle::make('is_published')->label('Sitede yayınla')->helperText('Kapalıyken kitabı yalnız panelde görürsünüz.'),
                DatePicker::make('released_on')->label('Çıkış tarihi')->native(false)->displayFormat('d.m.Y')->helperText('“Yeni çıkanlar” sırası buna göre. Boşsa eklendiği gün sayılır.'),
                ColorPicker::make('color')->label('Sayfa rengi')->hex()->regex('/^#[0-9a-fA-F]{6}$/')->validationMessages(['regex' => 'Rengi #3DA5B8 biçiminde yazın.'])->helperText('Boşsa renk kapaktan alınır.'),
                self::slug('kitaplar'),
            ]),
            SeoFields::make(),
        ]);
    }

    /** @return list<mixed> */
    private static function edition(): array
    {
        return [
            Select::make('language')->label('Dil')->options(Languages::options())->default('tr')->required()->searchable()->selectablePlaceholder(false)->live(),
            TextInput::make('title')->label('Bu dildeki adı')->maxLength(250)->helperText('Boşsa kitabın adı kullanılır.')->columnSpan(2),
            ...ShopFields::form(),
            MediaPicker::make('front_id')->label('Ön kapak')->helperText('Arka kapak ve sırtı açık kapak dosyasından kesmek için kaydedip “Kapak ve sayfalar”a geçin.'),
            MediaPicker::make('back_id')->label('Arka kapak'),
            MediaPicker::make('spine_id')->label('Sırt')->helperText('Boşsa sırta kitabın adı yazılır.'),
            Section::make('Künye')->description('Boş bıraktıklarınız sitede hiç görünmez.')->columns(3)->columnSpanFull()->collapsible()->schema([
                TextInput::make('page_count')->label('Sayfa sayısı')->integer()->minValue(1)->maxValue(5000),
                Select::make('binding')->label('Cilt')->options(Binding::class)->helperText('3D kitabın biçimini de belirler.'),
                TextInput::make('print_no')->label('Baskı')->maxLength(60)->placeholder('1. baskı'),
                TextInput::make('width_mm')->label('En')->numeric()->minValue(30)->maxValue(900)->suffix('mm'),
                TextInput::make('height_mm')->label('Boy')->numeric()->minValue(30)->maxValue(900)->suffix('mm'),
                TextInput::make('thickness_mm')->label('Sırt kalınlığı')->numeric()->minValue(1)->maxValue(150)->suffix('mm')->helperText('Boşsa sayfa sayısından hesaplanır.'),
                TextInput::make('print_year')->label('Basım yılı')->integer()->minValue(1900)->maxValue(fn () => now()->year + 2),
                TextInput::make('original_title')->label('Özgün adı')->maxLength(250)->helperText('Çeviri kitaplar için.'),
                self::people('translators', 'Çevirmen'),
                Textarea::make('description')->label('Bu baskıya özel tanıtım')->rows(4)->maxLength(6000)->columnSpanFull()->helperText('Boşsa kitabın tanıtım yazısı kullanılır.'),
            ]),
            Toggle::make('is_published')->label('Bu baskı sitede görünsün')->default(true)->live(),
            Toggle::make('preview_enabled')->label('Sayfaları sitede çevrilebilsin')->default(true),
        ];
    }

    private static function people(string $relation, string $label): Select
    {
        return LinkPicker::make($relation, $label, Person::class, ordered: true)
            ->createOptionForm([TextInput::make('name')->label('Ad soyad')->required()->maxLength(160)])
            ->createOptionUsing(function (array $data) {
                $name = trim(preg_replace('/\s+/u', ' ', $data['name']));

                return (Person::where('name', $name)->first() ?? Person::create(['name' => $name]))->getKey();
            })
            ->helperText('Listede yoksa + ile ekleyin.');
    }

    public static function slug(string $path): TextInput
    {
        return TextInput::make('slug')->label('Sayfa adresi')->prefix("/{$path}/")->maxLength(200)->regex('/^[a-z0-9]+(-[a-z0-9]+)*$/')->unique(ignoreRecord: true)->visibleOn('edit')->required()
            ->validationMessages(['regex' => 'Yalnız küçük harf, rakam ve tire kullanın.'])->helperText('Değiştirirseniz eski adrese gelenler yeni adrese gönderilir.');
    }

    public static function table(Table $table): Table
    {
        $missing = fn (Book $book) => $book->editions->flatMap(fn (Edition $e) => array_map(fn ($m) => $e->languageLabel('tr').': '.$m, $e->missing()));

        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['editions.front', 'authors'])->withExists('visibleEditions'))
            ->columns([
                ImageColumn::make('cover')->label('')->state(fn (Book $r) => $r->editions->first()?->front?->url(480))->imageHeight(64)->extraImgAttributes(['loading' => 'lazy', 'alt' => '']),
                TextColumn::make('title')->label('Ad')->weight('bold')->wrap()->sortable()->description(fn (Book $r) => $r->authors->pluck('name')->join(', '))
                    ->searchable(query: function (Builder $query, string $search) {
                        $like = '%'.addcslashes($search, '%_\\').'%';

                        return $query->where(fn ($q) => $q->where('title', 'like', $like)->orWhere('title_en', 'like', $like)
                            ->orWhereHas('authors', fn ($a) => $a->where('name', 'like', $like))
                            ->orWhereHas('editions', fn ($e) => $e->where('title', 'like', $like)->orWhere('isbn', 'like', $like)));
                    }),
                TextColumn::make('languages')->label('Baskılar')->state(fn (Book $r) => $r->editions->map(fn (Edition $e) => $e->languageLabel('tr'))->all())->badge()->color('gray'),
                TextColumn::make('price')->label('Fiyat')->state(fn (Book $r) => ($p = $r->editions->first()?->price) !== null ? tl($p) : null)->placeholder('Yok'),
                TextColumn::make('stock')->label('Durum')->state(fn (Book $r) => $r->editions->first()?->stock)->badge(),
                TextColumn::make('missing')->label('Eksikler')->state(fn (Book $r) => ($n = $missing($r)->count()) ? "{$n} eksik" : 'Tamam')->badge()
                    ->color(fn (string $state) => $state === 'Tamam' ? 'success' : 'warning')->tooltip(fn (Book $r) => $missing($r)->join(', ') ?: null),
                ToggleColumn::make('is_published')->label('Yayında'),
            ])
            ->filters([
                TernaryFilter::make('is_published')->label('Yayında'),
                SelectFilter::make('stock')->label('Durum')->options(Stock::class)->query(fn (Builder $query, array $data) => $query->when($data['value'] ?? null, fn ($w, $v) => $w->whereHas('editions', fn ($e) => $e->where('stock', $v)))),
                SelectFilter::make('series')->label('Seri')->options(fn () => Series::orderBy('name')->pluck('name', 'id')->all())->attribute('series_id'),
                SelectFilter::make('age')->label('Yaş grubu')->options(fn () => AgeGroup::all()->mapWithKeys(fn ($a) => [$a->id => $a->activityTitle()])->all())
                    ->query(fn (Builder $query, array $data) => $query->when($data['value'] ?? null, fn ($w, $v) => $w->whereHas('ageGroups', fn ($a) => $a->whereKey($v)))),
                Filter::make('missing')->label('Bilgisi eksik olanlar')->query(fn (Builder $query) => $query->whereHas('editions', fn ($e) => $e->incomplete())),
            ])
            ->defaultSort('id', 'desc')
            ->recordActions([
                EditAction::make(),
                ActionGroup::make([
                    Action::make('pages')->label('Kapak ve sayfalar')->icon(Heroicon::OutlinedRectangleStack)->url(fn (Book $r) => self::getUrl('pages', ['record' => $r])),
                    self::openAction(),
                    DeleteAction::make()->modalHeading(fn (Book $r) => "“{$r->title}” silinsin mi?")->modalDescription('Kitap bütün baskılarıyla çöp kutusuna taşınır, 30 gün içinde geri yüklenebilir.'),
                ]),
            ])
            ->groupedBulkActions([
                BulkAction::make('publish')->label('Yayınla')->icon(Heroicon::OutlinedEye)->action(fn (Collection $records) => $records->each->update(['is_published' => true]))->deselectRecordsAfterCompletion(),
                BulkAction::make('hide')->label('Yayından kaldır')->icon(Heroicon::OutlinedEyeSlash)->action(fn (Collection $records) => $records->each->update(['is_published' => false]))->deselectRecordsAfterCompletion(),
                DeleteBulkAction::make()->modalDescription('Seçilen kitaplar çöp kutusuna taşınır, 30 gün içinde geri yüklenebilir.'),
            ])
            ->emptyStateHeading('Henüz kitap yok')
            ->emptyStateDescription('“Kitap ekle” düğmesiyle ilk kitabı ekleyin.');
    }

    /** Yayındaysa sitedeki sayfası, değilse bir saat çalışan özel taslak bağlantısı açılır */
    public static function openAction(): Action
    {
        return Action::make('open')->label(fn (Book $record) => $record->isLive() ? 'Sitede gör' : 'Taslağı gör')->color('gray')->icon(Heroicon::OutlinedArrowTopRightOnSquare)
            ->url(fn (Book $record) => $record->isLive() ? lroute('books.show', $record->slug, 'tr') : $record->draftUrl(), shouldOpenInNewTab: true)
            ->visible(fn (Book $record) => $record->getAttributes()['visible_editions_exists'] ?? $record->visibleEditions()->exists());
    }

    public static function getRecordSubNavigation(Page $page): array
    {
        return $page->generateNavigationItems([Pages\EditBook::class, Pages\BookPages::class]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBooks::route('/'),
            'create' => Pages\CreateBook::route('/ekle'),
            'edit' => Pages\EditBook::route('/{record}/duzenle'),
            'pages' => Pages\BookPages::route('/{record}/kapak-ve-sayfalar'),
        ];
    }
}
