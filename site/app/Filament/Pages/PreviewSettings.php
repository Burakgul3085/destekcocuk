<?php

namespace App\Filament\Pages;

use App\Filament\Support\MediaPicker;
use App\Jobs\RefreshWatermarks;
use App\Support\Settings;
use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Arr;
use UnitEnum;

class PreviewSettings extends SettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Görünüm';

    protected static ?int $navigationSort = 8;

    protected static ?string $title = 'Sayfa önizleme koruması';

    protected static ?string $slug = 'onizleme';

    protected static function keys(): array
    {
        return ['preview.watermark', 'preview.watermark_image', 'preview.watermark_opacity'];
    }

    protected static function activityName(): string
    {
        return 'sayfa önizleme ayarlarını';
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Section::make('Filigran')->description('Sitede çevrilen iç sayfaların üstüne hafifçe basılır. Ekran görüntüsü alınmasını engellemez, kopyalanan sayfanın nereden geldiğini gösterir.')->schema([
                Toggle::make('preview.watermark')->label('Sayfalara filigran bas')->live(),
                TextInput::make('preview.watermark_opacity')->label('Belirginlik')->integer()->minValue(5)->maxValue(60)->required()->prefix('%')->helperText('5 ile 60 arası. 16 hafif görünür. Açık sayfada koyu, koyu sayfada açık basılır.')->visible(fn ($get) => $get('preview.watermark')),
                MediaPicker::make('preview.watermark_image')->label('Filigran görseli')->helperText('Arka planı saydam PNG. Boşsa ördek ve site adresi basılır.')->visible(fn ($get) => $get('preview.watermark')),
            ]),
        ]);
    }

    protected function beforeSave(array $state): array
    {
        // Filigran kapalıyken gizlenen kutuların değeri kaybolmasın
        foreach (static::keys() as $key) {
            if (! Arr::has($state, $key)) {
                Arr::set($state, $key, Settings::get($key));
            }
        }

        return $state;
    }

    protected function afterSave(): string
    {
        RefreshWatermarks::dispatch();

        return 'Ekli sayfalar birkaç dakika içinde yenilenir.';
    }
}
