<?php

namespace App\Filament\Resources\MenuItems;

use App\Filament\Support\TargetField;
use App\Models\MenuItem;
use App\Support\Links;
use App\Support\PageCache;
use App\Support\Translation\Translator;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use UnitEnum;

class MenuItemResource extends Resource
{
    protected static ?string $model = MenuItem::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBars3;

    protected static string|UnitEnum|null $navigationGroup = 'Site ayarları';

    protected static ?int $navigationSort = 4;

    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $modelLabel = 'bağlantı';

    protected static ?string $pluralModelLabel = 'Menüler';

    protected static ?string $navigationLabel = 'Menüler';

    protected static ?string $slug = 'menuler';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Select::make('place')->label('Yeri')->options(MenuItem::PLACES)->required()->selectablePlaceholder(false)->default(fn ($livewire) => isset(MenuItem::PLACES[$livewire->activeTab ?? '']) ? $livewire->activeTab : 'ust')
                ->live()->helperText('En alt satır KVKK ve çerez gibi yasal metinler içindir.'),
            Select::make('heading')->label('Hangi başlığın altında?')->options(MenuItem::HEADINGS)->placeholder('Kendiliğinden')->visible(fn (Get $get) => $get('place') === 'alt')
                ->helperText('Boş bırakırsanız kitap, seri, kişi ve yazılar Yayınlar’a, ötekiler Kurumsal’a girer.'),
            ...TargetField::make(),
            TextInput::make('label.tr')->label('Yazısı')->maxLength(40)->helperText('Boşsa gittiği yerin adı yazar.'),
            TextInput::make('label.en')->label('Yazısı (İngilizce)')->maxLength(Translator::limit(40)),
            Toggle::make('is_visible')->label('Göster')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('label')->label('Yazı')->state(fn (MenuItem $r) => $r->localized('label', 'tr') ?: (Links::resolve($r->target, $r->url)['ad'] ?? $r->activityTitle()))->weight('bold'),
                TextColumn::make('target')->label('Gittiği yer')->state(fn (MenuItem $r) => Links::name($r->target, $r->url))->placeholder('Silinmiş'),
                TextColumn::make('durum')->label('Sitede')->badge()->state(fn (MenuItem $r) => ! $r->is_visible ? 'Gizli' : (Links::resolve($r->target, $r->url) ? 'Görünüyor' : 'Görünmüyor'))
                    ->color(fn (string $state) => ['Görünüyor' => 'success', 'Gizli' => 'gray'][$state] ?? 'warning')
                    ->tooltip(fn (MenuItem $r) => $r->is_visible && ! Links::resolve($r->target, $r->url) ? 'Gittiği yer yayında değil ya da içi boş. Dolunca kendiliğinden görünür.' : null),
                ToggleColumn::make('is_visible')->label('Göster'),
            ])
            ->defaultSort('sort')
            ->reorderable('sort')
            ->reorderRecordsTriggerAction(fn ($action, bool $isReordering) => $action->button()->label($isReordering ? 'Sıralamayı bitir' : 'Sırayı değiştir'))
            ->afterReordering(fn () => PageCache::flush())
            ->paginated(false)
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->modalHeading(fn (MenuItem $r) => "“{$r->activityTitle()}” menüden silinsin mi?")->modalDescription('Yalnız bağlantı silinir, gittiği sayfa durur. 30 gün içinde çöp kutusundan geri yüklenebilir.'),
            ])
            ->emptyStateHeading('Bu menüde bağlantı yok');
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageMenuItems::route('/')];
    }
}
