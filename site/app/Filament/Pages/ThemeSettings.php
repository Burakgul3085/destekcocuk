<?php

namespace App\Filament\Pages;

use App\Support\Theme;
use BackedEnum;
use Closure;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class ThemeSettings extends SettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSwatch;

    protected static string|UnitEnum|null $navigationGroup = 'Site ayarları';

    protected static ?int $navigationSort = 5;

    protected static ?string $title = 'Renkler ve yazı tipleri';

    protected static ?string $slug = 'tema';

    protected static function keys(): array
    {
        return ['theme.primary', 'theme.ink', 'theme.accent', 'theme.deep', 'theme.sea', 'theme.heading_font', 'theme.body_font'];
    }

    protected static function activityName(): string
    {
        return 'renk ve yazı tiplerini';
    }

    public function form(Schema $schema): Schema
    {
        $color = fn (string $key, string $label, string $help) => ColorPicker::make("theme.{$key}")->label($label)->hex()->required()->regex('/^#[0-9a-fA-F]{6}$/')->helperText($help)
            ->validationMessages(['regex' => 'Rengi #FFB900 biçiminde yazın.']);
        // Okunmayan renk birleşimi kaydedilmez
        $onWhite = fn () => function (string $attribute, $value, Closure $fail) {
            if (preg_match('/^#[0-9a-f]{6}$/i', (string) $value) && Theme::contrast($value, '#ffffff') < 4.5) {
                $fail('Bu renk beyaz zeminde zor okunur. Daha koyu bir ton seçin.');
            }
        };
        $withText = fn (Get $get) => function (string $attribute, $value, Closure $fail) use ($get) {
            $ink = (string) $get('theme.ink');
            if (preg_match('/^#[0-9a-f]{6}$/i', (string) $value) && preg_match('/^#[0-9a-f]{6}$/i', $ink) && max(Theme::contrast($value, '#ffffff'), Theme::contrast($value, $ink)) < 4.5) {
                $fail('Bu rengin üstünde ne beyaz ne koyu yazı rahat okunuyor. Daha açık ya da daha koyu bir ton seçin.');
            }
        };

        return $schema->statePath('data')->components([
            Section::make('Renkler')->columns(2)->schema([
                $color('primary', 'Ana renk', 'Düğmeler ve öne çıkan yerler.')->rule($withText),
                $color('ink', 'Yazı rengi', 'Başlıklar ve metinler.')->rule($onWhite),
                $color('accent', 'Vurgu rengi', 'Logo yazısı ve küçük vurgular.')->rule($onWhite),
                $color('deep', 'Koyu zemin', 'Alt bilgi gibi koyu bölümler.')->rule($withText),
                $color('sea', 'Açık zemin', 'Renkli, açık bölümler.')->rule($withText),
            ]),
            Section::make('Yazı tipleri')->columns(2)->schema([
                Select::make('theme.heading_font')->label('Başlıklar')->options(Theme::HEADING_FONTS)->required()->selectablePlaceholder(false),
                Select::make('theme.body_font')->label('Metinler')->options(Theme::BODY_FONTS)->required()->selectablePlaceholder(false),
            ]),
        ]);
    }
}
