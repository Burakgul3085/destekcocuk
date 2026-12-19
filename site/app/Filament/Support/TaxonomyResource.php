<?php

namespace App\Filament\Support;

use App\Filament\Resources\Books\BookResource;
use App\Support\PageCache;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

/** Yaş grupları ve türler: eklenir, adı değişir, sürüklenip sıralanır, silinir. */
abstract class TaxonomyResource extends Resource
{
    protected static string|UnitEnum|null $navigationGroup = 'Kitaplar';

    /** Sitedeki süzgeç adı: /kitaplar?yas=... */
    abstract protected static function filterName(): string;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            TextInput::make('name.tr')->label('Ad')->required()->maxLength(80),
            TextInput::make('name.en')->label('İngilizce adı')->maxLength(80)->helperText('Boşsa İngilizce sitede Türkçesi görünür.'),
            BookResource::slug('kitaplar?'.static::filterName().'=')->prefix('/kitaplar?'.static::filterName().'='),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->withCount('books'))
            ->columns([
                TextColumn::make('name')->label('Ad')->state(fn (Model $r) => $r->activityTitle())->weight('bold')->wrap(),
                TextColumn::make('en')->label('İngilizce adı')->state(fn (Model $r) => $r->name['en'] ?? null)->placeholder('Girilmemiş'),
                TextColumn::make('books_count')->label('Kitap sayısı'),
            ])
            ->reorderable('sort')
            ->reorderRecordsTriggerAction(fn ($action, bool $isReordering) => $action->button()->label($isReordering ? 'Sıralamayı bitir' : 'Sırayı değiştir'))
            ->afterReordering(fn () => PageCache::flush()) // toplu güncelleme model olayı üretmez
            ->paginated(false)
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->modalHeading(fn (Model $r) => "“{$r->activityTitle()}” silinsin mi?")
                    ->modalDescription(fn (Model $r) => ($r->books_count ? "{$r->books_count} kitapta kullanılıyor, o kitaplardan da kalkar. " : '').'Çöp kutusuna taşınır, 30 gün içinde geri yüklenebilir.'),
            ])
            ->emptyStateHeading('Henüz kayıt yok');
    }
}
