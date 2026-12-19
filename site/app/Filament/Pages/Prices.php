<?php

namespace App\Filament\Pages;

use App\Enums\Stock;
use App\Filament\Resources\Books\BookResource;
use App\Filament\Support\ShopFields;
use App\Models\Edition;
use App\Support\Languages;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class Prices extends Page implements HasTable
{
    use InteractsWithTable;

    protected string $view = 'filament.table-page';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static string|UnitEnum|null $navigationGroup = 'Kitaplar';

    protected static ?int $navigationSort = 2;

    protected static ?string $title = 'Fiyat ve stok';

    protected static ?string $slug = 'fiyatlar';

    public function getSubheading(): string
    {
        return 'Kutuya yazıp çıkınca kaydedilir. Birden çok kitap seçip fiyatları topluca da değiştirebilirsiniz. Setlerin fiyatı “Setler” bölümünde.';
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => Edition::query()->with(['book', 'front'])->whereHas('book', fn ($q) => $q->withoutTrashed()))
            ->columns([
                ImageColumn::make('cover')->label('')->state(fn (Edition $r) => $r->front?->url(480))->imageHeight(52)->extraImgAttributes(['loading' => 'lazy', 'alt' => '']),
                TextColumn::make('book.title')->label('Kitap')->weight('bold')->wrap()->sortable()->description(fn (Edition $r) => $r->languageLabel('tr'))->url(fn (Edition $r) => BookResource::getUrl('edit', ['record' => $r->book]))
                    ->searchable(query: function (Builder $query, string $search) {
                        $like = '%'.addcslashes($search, '%_\\').'%';

                        return $query->where(fn ($q) => $q->where('title', 'like', $like)->orWhere('isbn', 'like', $like)->orWhereHas('book', fn ($b) => $b->where('title', 'like', $like)));
                    }),
                ...ShopFields::columns(),
            ])
            ->filters([
                SelectFilter::make('stock')->label('Durum')->options(Stock::class),
                SelectFilter::make('language')->label('Dil')->options(fn () => Edition::distinct()->pluck('language')->mapWithKeys(fn ($code) => [$code => Languages::name($code, 'tr')])->all()),
                ShopFields::staleFilter(),
                Filter::make('no_price')->label('Fiyatı boş olan')->query(fn (Builder $query) => $query->whereNull('price')),
            ])
            ->defaultSort('id', 'desc')
            ->paginated([25, 50, 100])
            ->toolbarActions(ShopFields::bulkActions())
            ->emptyStateHeading('Henüz kitap yok');
    }
}
