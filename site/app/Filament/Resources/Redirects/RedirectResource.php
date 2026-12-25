<?php

namespace App\Filament\Resources\Redirects;

use App\Filament\Support\TargetField;
use App\Models\Redirect;
use App\Support\Links;
use App\Support\Redirects;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use UnitEnum;

class RedirectResource extends Resource
{
    protected static ?string $model = Redirect::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowUturnRight;

    protected static string|UnitEnum|null $navigationGroup = 'Yönetim';

    protected static ?int $navigationSort = 6;

    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $modelLabel = 'taşınan adres';

    protected static ?string $pluralModelLabel = 'Taşınan adresler';

    protected static ?string $slug = 'yonlendirmeler';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            TextInput::make('path')->label('Eski adres')->required()->maxLength(190)->placeholder('/eski-sayfa')->prefix(url('/'))
                ->regex('~^/[^\s?#]*$~')->validationMessages(['regex' => '/ ile başlayan, boşluksuz bir adres yazın. Soru işaretinden sonrası yazılmaz.', 'unique' => 'Bu adres için zaten bir yönlendirme var.'])
                ->unique(ignoreRecord: true)->dehydrateStateUsing(fn (string $state) => Redirects::path($state))
                ->helperText('Bu sitedeki eski adres. Örnek: /kitaplar/eski-ad. Bu adres sitede çalışan bir sayfaysa yönlendirme kullanılmaz.'),
            ...array_map(fn ($field) => $field->getName() === 'target' ? $field->helperText('Seçilen yer silinirse ya da yayından kalkarsa yönlendirme çalışmaz, eski adres “sayfa bulunamadı” gösterir.') : $field, TargetField::make('Nereye gitsin?')),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('path')->label('Eski adres')->weight('bold')->searchable()->wrap(),
                TextColumn::make('target')->label('Gittiği yer')->state(fn (Redirect $r) => Links::name($r->target, $r->url) ?? 'Silinmiş, yönlendirme çalışmıyor')->wrap(),
                TextColumn::make('is_auto')->label('Kim ekledi')->badge()->color('gray')->formatStateUsing(fn (bool $state) => $state ? 'Adres değişince kendiliğinden' : 'Elle'),
                TextColumn::make('hits')->label('Kullanıldı')->numeric(0, ',', '.')->sortable()->description(fn (Redirect $r) => $r->last_used_at ? 'Son: '.$r->last_used_at->format('d.m.Y') : null),
            ])
            ->filters([TernaryFilter::make('is_auto')->label('Kendiliğinden eklenenler')])
            ->defaultSort('id', 'desc')
            ->recordActions([EditAction::make(), DeleteAction::make()->modalHeading('Yönlendirme silinsin mi?')->modalDescription('Eski adrese gelenler “sayfa bulunamadı” görür.')])
            ->emptyStateHeading('Henüz yönlendirme yok')
            ->emptyStateDescription('Bir kitabın, yazının ya da sayfanın adresini değiştirdiğinizde eski adres buraya kendiliğinden eklenir.');
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageRedirects::route('/')];
    }
}
