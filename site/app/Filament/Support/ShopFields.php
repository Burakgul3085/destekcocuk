<?php

namespace App\Filament\Support;

use App\Enums\Stock;
use App\Models\BookSet;
use App\Models\Edition;
use App\Rules\Isbn;
use App\Rules\ShopUrl;
use App\Support\PriceChange;
use Closure;
use Filament\Actions\BulkAction;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\SelectColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\TextInputColumn;
use Filament\Tables\Filters\Filter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/** Destek Dükkan'da satılan baskı ve setlerin ortak fiyat, stok ve adres alanları */
class ShopFields
{
    public const STALE_DAYS = 90;

    private const MAX_PRICE = 99999;

    /** @return list<Field> */
    public static function form(): array
    {
        return [
            Select::make('stock')->label('Durum')->options(Stock::class)->default(Stock::InStock)->required()->selectablePlaceholder(false)
                ->helperText('“Tükendi” seçilince düğme kapanır, kitap sitede kalır.'),
            TextInput::make('price')->label('Satış fiyatı')->numeric()->minValue(1)->maxValue(self::MAX_PRICE)->step(0.01)->suffix('TL')->helperText('Destek Dükkan’daki satış fiyatı.'),
            TextInput::make('list_price')->label('Eski fiyat')->numeric()->maxValue(self::MAX_PRICE)->step(0.01)->suffix('TL')->helperText('İndirim varsa yazın, üstü çizili görünür.')
                ->rule(fn (Get $get): Closure => function (string $attribute, $value, Closure $fail) use ($get) {
                    if (blank($get('price')) || (float) $value <= (float) $get('price')) {
                        $fail('Eski fiyat, satış fiyatından yüksek olmalı.');
                    }
                }),
            TextInput::make('shop_url')->label('Destek Dükkan adresi')->url()->maxLength(500)->rule(new ShopUrl)->columnSpan(2)->placeholder('https://destekdukkan.com/...')
                ->helperText('Ürünün Dükkan’daki sayfasını açıp adresini buraya yapıştırın.'),
            TextInput::make('isbn')->label('ISBN')->maxLength(20)->rule(fn ($record) => new Isbn($record instanceof Edition ? $record->getKey() : null)),
        ];
    }

    /** Listede yazılıp hemen kaydedilen sütunlar */
    public static function columns(): array
    {
        $price = fn (string $name, string $label) => TextInputColumn::make($name)->label($label)->type('number')->inputMode('decimal')->step('0.01')->sortable()
            ->rules(['nullable', 'numeric', 'min:1', 'max:'.self::MAX_PRICE])->validationAttribute($label)->width('9rem');

        return [
            $price('price', 'Satış fiyatı (TL)'),
            $price('list_price', 'Eski fiyat (TL)'),
            SelectColumn::make('stock')->label('Durum')->options(Stock::class)->selectablePlaceholder(false)->rules(['required'])->width('11rem'),
            TextColumn::make('price_updated_at')->label('Fiyat tarihi')->date('d.m.Y')->placeholder('Fiyat yok')->sortable()
                ->color(fn ($state) => $state && $state->lt(now()->subDays(self::STALE_DAYS)) ? 'warning' : null),
        ];
    }

    public static function staleFilter(): Filter
    {
        return Filter::make('stale')->label(self::STALE_DAYS.' gündür fiyatı değişmeyen')
            ->query(fn (Builder $query) => $query->whereNotNull('price')->where('price_updated_at', '<', now()->subDays(self::STALE_DAYS)));
    }

    /** @return list<BulkAction> */
    public static function bulkActions(): array
    {
        return [
            BulkAction::make('reprice')->label('Fiyatları değiştir')->icon(Heroicon::OutlinedCalculator)
                ->modalHeading('Seçilenlerin fiyatı değişsin')
                ->modalDescription(fn (Collection $records) => $records->count().' ürün seçili. Fiyatı boş olanlar atlanır.')
                ->modalSubmitActionLabel('Fiyatları değiştir')
                ->schema([
                    TextInput::make('percent')->label('Yüzde kaç değişsin?')->required()->numeric()->minValue(-90)->maxValue(300)->notIn([0])->prefix('%')->helperText('Zam için 10, indirim için -10 yazın.'),
                    Select::make('rounding')->label('Yuvarlama')->options(PriceChange::ROUNDINGS)->default('1')->required()->selectablePlaceholder(false),
                    Select::make('old')->label('Üstü çizili eski fiyat')->options(PriceChange::OLD_PRICES)->default('keep')->required()->selectablePlaceholder(false),
                ])
                ->action(function (Collection $records, array $data) {
                    $count = DB::transaction(fn () => $records->filter(fn (Edition|BookSet $p) => PriceChange::apply($p, (float) $data['percent'], $data['rounding'], $data['old']))->count());
                    Notification::make()->success()->title("{$count} ürünün fiyatı değişti")->body($count < $records->count() ? ($records->count() - $count).' ürün atlandı: fiyatı boş ya da sonuç aynı.' : null)->send();
                })
                ->deselectRecordsAfterCompletion(),
            BulkAction::make('restock')->label('Durumu değiştir')->icon(Heroicon::OutlinedTag)->modalSubmitActionLabel('Durumu değiştir')
                ->schema([Select::make('stock')->label('Yeni durum')->options(Stock::class)->required()])
                ->action(function (Collection $records, array $data) {
                    DB::transaction(fn () => $records->each->update(['stock' => $data['stock']]));
                    Notification::make()->success()->title("{$records->count()} ürün güncellendi")->send();
                })
                ->deselectRecordsAfterCompletion(),
        ];
    }
}
