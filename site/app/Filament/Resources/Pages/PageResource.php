<?php

namespace App\Filament\Resources\Pages;

use App\Filament\Resources\Books\BookResource;
use App\Filament\Support\BodyBuilder;
use App\Filament\Support\SeoFields;
use App\Models\Page;
use App\Support\Legal;
use App\Support\Showcase;
use App\Support\Translation\Translator;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use UnitEnum;

class PageResource extends Resource
{
    protected static ?string $model = Page::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static string|UnitEnum|null $navigationGroup = 'Sayfalar ve blog';

    protected static ?int $navigationSort = 4;

    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $modelLabel = 'sayfa';

    protected static ?string $pluralModelLabel = 'Diğer sayfalar';

    protected static ?string $navigationLabel = 'Diğer sayfalar';

    protected static ?string $slug = 'sayfalar';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make('Sayfa')->columns(2)->schema([
                TextInput::make('title.tr')->label('Başlık')->required()->maxLength(160), TextInput::make('title.en')->label('Başlık (İngilizce)')->maxLength(Translator::limit(160))->helperText('Boşsa İngilizce sitede Türkçesi görünür.'),
                Textarea::make('description.tr')->label('Arama motoru açıklaması')->rows(2)->maxLength(200)->helperText('Boşsa sayfanın ilk cümleleri alınır.'), Textarea::make('description.en')->label('Arama motoru açıklaması (İngilizce)')->rows(2)->maxLength(Translator::limit(200)),
                BookResource::slug('')->prefix('/')->notIn(Page::RESERVED)->validationMessages(['not_in' => 'Bu adresi sitenin kendisi kullanıyor, başka bir adres yazın.', 'regex' => 'Yalnız küçük harf, rakam ve tire kullanın.']),
                Toggle::make('is_published')->label('Sitede yayınla')->helperText('Yayınlayınca bağlantısını Menüler bölümünden ekleyin.')->inline(false),
                Toggle::make('auto_translate')->label('İngilizcesi kendiliğinden hazırlansın')->helperText('Hakkımızda gibi sayfalarda açın. KVKK, çerez ve sözleşme gibi hukuki metinlerde kapalı kalsın.')->inline(false),
            ]),
            Section::make('Sayfanın görünüşü')->description('Tanıtım sayfası: üstte en yeni kitapların kapaklarıyla açılan bir kitap durur; kapakçıklar, adımlar, sayılar ve grup bölümleri kullanılabilir. Yasal sayfa: KVKK, gizlilik, çerez gibi metinler için çizim, “Kısaca” kutusu, içindekiler listesi ve yazdırma düğmesi gelir.')->columns(2)->collapsible()->collapsed(fn (?Page $record) => ! $record?->legal)->schema([
                Select::make('legal')->label('Görünüş')->options([Showcase::LOOK => 'Tanıtım sayfası (Hakkımızda)'] + array_map(fn (array $look) => "Yasal sayfa: {$look[0]}", Legal::LOOKS))->placeholder('Normal sayfa')->live()->columnSpanFull()
                    ->helperText('Yasal sayfalarda köşeli ayraç içindeki yerler, örneğin [Şirket unvanı], Site ayarları → Site ve şirket bilgileri ekranından dolar; metinde olduğu gibi bırakın. Bilgisi girilmeyen yer sitede renkli görünür. Elle yazacaksanız ayraçları da silin.'),
                Textarea::make('summary.tr')->label(fn (Get $get) => $get('legal') === Showcase::LOOK ? 'Başlığın altındaki yazı' : 'Kısaca')->rows(5)->maxLength(900)->visible(fn (Get $get) => filled($get('legal')))
                    ->helperText(fn (Get $get) => $get('legal') === Showcase::LOOK ? 'Bir iki cümle yeter. Boşsa yalnız başlık görünür.' : 'Her satır bir madde olur, en çok 8 satır. Boşsa kutu görünmez.'),
                Textarea::make('summary.en')->label(fn (Get $get) => $get('legal') === Showcase::LOOK ? 'Başlığın altındaki yazı (İngilizce)' : 'Kısaca (İngilizce)')->rows(5)->maxLength(Translator::limit(900))->visible(fn (Get $get) => filled($get('legal')))->helperText('Boşsa İngilizce sitede Türkçesi görünür.'),
            ]),
            BodyBuilder::make(showcase: true),
            SeoFields::make(false),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->label('Başlık')->state(fn (Page $r) => $r->activityTitle())->weight('bold')->wrap(),
                TextColumn::make('slug')->label('Adres')->formatStateUsing(fn (string $state) => "/{$state}")->copyable()->copyableState(fn (Page $r) => lroute('pages.show', $r->slug, 'tr')),
                TextColumn::make('updated_at')->label('Son değişiklik')->dateTime('d.m.Y H:i')->sortable(),
                ToggleColumn::make('is_published')->label('Yayında'),
            ])
            ->defaultSort('id')
            ->recordActions([EditAction::make(), ActionGroup::make([self::openAction(), self::deleteAction()])])
            ->emptyStateHeading('Henüz sayfa yok')->emptyStateDescription('Hakkımızda, KVKK ve çerez metinleri gibi sayfaları buradan ekleyin.');
    }

    public static function openAction(): Action
    {
        return Action::make('open')->label(fn (Page $record) => $record->isLive() ? 'Sitede gör' : 'Taslağı gör')->color('gray')->icon(Heroicon::OutlinedArrowTopRightOnSquare)
            ->url(fn (Page $record) => $record->isLive() ? lroute('pages.show', $record->slug, 'tr') : $record->draftUrl(), shouldOpenInNewTab: true);
    }

    public static function deleteAction(): DeleteAction
    {
        return DeleteAction::make()->modalHeading(fn (Page $r) => "“{$r->activityTitle()}” silinsin mi?")->modalDescription('Menülerdeki bağlantısı da görünmez olur. Çöp kutusuna taşınır, 30 gün içinde geri yüklenebilir.');
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListPages::route('/'), 'create' => Pages\CreatePage::route('/ekle'), 'edit' => Pages\EditPage::route('/{record}')];
    }
}
