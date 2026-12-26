<?php

namespace App\Filament\Resources\HomeSections;

use App\Filament\Support\MediaPicker;
use App\Filament\Support\TargetField;
use App\Models\Book;
use App\Models\Colouring;
use App\Models\HomeSection;
use App\Models\Person;
use App\Models\Series;
use App\Support\Home;
use App\Support\PageCache;
use App\Support\Translation\Translator;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use UnitEnum;

class HomeSectionResource extends Resource
{
    protected static ?string $model = HomeSection::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static string|UnitEnum|null $navigationGroup = 'Sayfalar ve blog';

    protected static ?int $navigationSort = 2;

    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $modelLabel = 'bölüm';

    protected static ?string $pluralModelLabel = 'Ana sayfa: bölümler';

    protected static ?string $navigationLabel = 'Ana sayfa: bölümler';

    protected static ?string $slug = 'ana-sayfa';

    public static function form(Schema $schema): Schema
    {
        $is = fn (string ...$types) => fn (Get $get) => in_array($get('type'), $types, true);
        $count = fn (string $type, int $default, int $max) => TextInput::make('data.sayi')->key("sayi-{$type}")->label('En çok kaç tane görünsün?')->integer()->minValue(1)->maxValue($max)->default($default)->visible(fn (Get $get) => $get('type') === $type && ! in_array($get('data.kaynak'), $type === 'raf' ? ['secilen'] : [], true));

        return $schema->columns(1)->components([
            Select::make('type')->label('Bölümün türü')->options(HomeSection::TYPES)->default('raf')->required()->live()->disabledOn('edit')->selectablePlaceholder(false),
            Grid::make(2)->visible(fn (Get $get) => filled($get('type')))->schema([
                TextInput::make('data.baslik.tr')->label('Başlık')->maxLength(120)->required($is('raf'))->helperText(fn (Get $get) => ['seri' => 'Boşsa serinin adı yazar.', 'onizleme' => 'Boşsa kitabın adı yazar.', 'boyama' => 'Boşsa “Bu sayfanın renkleri eksik” yazar.'][$get('type')] ?? null),
                TextInput::make('data.baslik.en')->label('Başlık (İngilizce)')->maxLength(Translator::limit(120))->helperText(Translator::HINT),
                Textarea::make('data.metin.tr')->label('Kısa yazı')->rows(3)->maxLength(600), Textarea::make('data.metin.en')->label('Kısa yazı (İngilizce)')->rows(3)->maxLength(Translator::limit(600)),
            ]),

            Select::make('data.kaynak')->label('Rafta hangi kitaplar dursun?')->options(['yeni' => 'En yeniler', 'yas' => 'Bir yaş grubu', 'tur' => 'Bir tür', 'secilen' => 'Kendim seçeceğim'])->default('yeni')->required()->live()->selectablePlaceholder(false)->visible($is('raf')),
            Select::make('data.grup_id')->label(fn (Get $get) => $get('data.kaynak') === 'tur' ? 'Tür' : 'Yaş grubu')->options(fn (Get $get) => Home::groups($get('data.kaynak')))->required()->visible(fn (Get $get) => $get('type') === 'raf' && in_array($get('data.kaynak'), ['yas', 'tur'], true)),
            Select::make('data.books')->label('Kitaplar')->multiple()->searchable()->maxItems(24)->required()->options(fn () => Book::orderBy('title')->pluck('title', 'id')->all())->visible(fn (Get $get) => $get('type') === 'raf' && $get('data.kaynak') === 'secilen')->helperText('Seçtiğiniz sırayla dizilir.'),
            $count('raf', 12, 24),
            Toggle::make('data.yaslar')->label('Başlığın yanında yaş düğmeleri olsun')->visible($is('raf')),

            Select::make('data.series_id')->label('Seri')->options(fn () => Series::orderBy('name')->pluck('name', 'id')->all())->placeholder('İlk seri')->visible($is('seri')),
            Select::make('data.book_id')->label('Kitap')->searchable()->options(fn () => Book::whereHas('editions', fn ($q) => $q->whereHas('pages'))->orderBy('title')->pluck('title', 'id')->all())->placeholder('Sayfaları eklenmiş en yeni kitap')->helperText('Yalnız iç sayfaları eklenmiş kitaplar listelenir.')->visible($is('onizleme')),
            Select::make('data.tema')->label('Sayfalar açılınca arkadan ne çıksın?')->options(Home::THEMES)->default('orman')->formatStateUsing(fn ($state) => $state ?? 'orman')->required()->selectablePlaceholder(false)->helperText('Kitaba en çok yakışanı seçin. Her sayfada başka parçalar ayağa kalkar.')->visible($is('onizleme')),
            Toggle::make('data.oyun')->label('Yıldız toplama oyunu olsun')->default(true)->formatStateUsing(fn (?HomeSection $record) => (bool) ($record?->data['oyun'] ?? true))->helperText('Her sayfada sahnenin bir yerine yıldız saklanır, çocuk bulup toplar.')->visible($is('onizleme')),
            Select::make('data.colouring_id')->label('Boyama resmi')->searchable()->options(fn () => Colouring::where('has_sample', true)->ordered()->get()->mapWithKeys(fn (Colouring $c) => [$c->id => $c->activityTitle()])->all())->placeholder('Sıradaki ilk resim')->helperText('Ziyaretçi dokundukça renklenir. Yalnız boyalı örneği yüklenmiş resimler listelenir.')->visible($is('boyama')),
            $count('toplu', 12, 24)->label('Kamyona yüklenebilecek kitap sayısı')->helperText('En yeni kitaplardan bu kadarı gösterilir. Teklif formunda “Sitedeki kitaplardan seçim” sorusu yoksa kitaplar çıkmaz.'),
            $count('setler', 3, 6),
            Select::make('data.people')->label('Kişiler')->multiple()->searchable()->maxItems(12)->options(fn () => Person::orderBy('name')->pluck('name', 'id')->all())->helperText('Boşsa en çok kitabı olanlar görünür. Profil sayfası kapalı kişi çıkmaz.')->live()->visible($is('kisiler')),
            $count('kisiler', 6, 12)->visible(fn (Get $get) => $get('type') === 'kisiler' && blank($get('data.people'))),
            $count('blog', 3, 7),

            Grid::make(1)->visible($is('yazi'))->schema([
                MediaPicker::make('data.media_id')->label('Görsel')->helperText('Boşsa yazı ortalanır.'),
                Toggle::make('data.ters')->label('Görsel sağda dursun'),
                Grid::make(2)->schema([TextInput::make('data.dugme.tr')->label('Düğmenin yazısı')->maxLength(60), TextInput::make('data.dugme.en')->label('Düğmenin yazısı (İngilizce)')->maxLength(Translator::limit(60))]),
                ...TargetField::make('Düğme nereye gitsin?', required: false, in: 'data.'),
            ]),
            TextInput::make('data.dugme.tr')->key('seri-dugme')->label('Düğmenin yazısı')->maxLength(60)->helperText(fn (Get $get) => ['seri' => 'Boşsa serideki kitap sayısı yazar.', 'boyama' => 'Boşsa “Boyamaya başla” yazar.'][$get('type')] ?? 'Boşsa “Toplu alım” yazar.')->visible($is('seri', 'toplu', 'boyama')),
            TextInput::make('data.dugme.en')->key('seri-dugme-en')->label('Düğmenin yazısı (İngilizce)')->maxLength(Translator::limit(60))->visible($is('seri', 'toplu', 'boyama')),

            ColorPicker::make('data.renk')->label('Zemin rengi')->hex()->regex('/^#[0-9a-fA-F]{6}$/')->validationMessages(['regex' => 'Rengi #3DA5B8 biçiminde yazın.'])->helperText('Boşsa bölümün kendi rengi kullanılır. Yazı rengi zemine göre kendiliğinden koyu ya da açık olur.')->visible(fn (Get $get) => filled($get('type'))),
            Toggle::make('is_visible')->label('Göster')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->description('Açılan kitap sahnesinin altında, yukarıdan aşağıya bu sırayla dizilir. Sürükleyerek yerini değiştirin.')
            ->columns([
                TextColumn::make('title')->label('Bölüm')->state(fn (HomeSection $r) => $r->activityTitle())->description(fn (HomeSection $r) => $r->activityTitle() === HomeSection::TYPES[$r->type] ? null : HomeSection::TYPES[$r->type])->weight('bold')->wrap(),
                TextColumn::make('durum')->label('Sitede')->badge()->state(fn (HomeSection $r) => ! $r->is_visible ? 'Gizli' : (Home::isEmpty($r) ? 'İçi boş' : 'Görünüyor'))->color(fn (string $state) => ['Görünüyor' => 'success', 'Gizli' => 'gray'][$state] ?? 'warning')
                    ->tooltip(fn (HomeSection $r) => $r->is_visible && Home::isEmpty($r) ? 'Gösterecek içerik olmadığı için sitede çıkmıyor. İçerik eklenince kendiliğinden görünür.' : null),
                ToggleColumn::make('is_visible')->label('Göster'),
            ])
            ->defaultSort('sort')
            ->reorderable('sort')
            ->reorderRecordsTriggerAction(fn ($action, bool $isReordering) => $action->button()->label($isReordering ? 'Sıralamayı bitir' : 'Sırayı değiştir'))
            ->afterReordering(fn () => PageCache::flush())
            ->paginated(false)
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->modalHeading(fn (HomeSection $r) => "“{$r->activityTitle()}” ana sayfadan silinsin mi?")->modalDescription('Yalnız bölüm silinir, içindeki kitap ve yazılar durur. 30 gün içinde çöp kutusundan geri yüklenebilir.'),
            ])
            ->emptyStateHeading('Ana sayfada bölüm yok')->emptyStateDescription('Sahnenin altında hiçbir şey görünmüyor.');
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageHomeSections::route('/')];
    }
}
