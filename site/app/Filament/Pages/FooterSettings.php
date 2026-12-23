<?php

namespace App\Filament\Pages;

use App\Filament\Support\MediaPicker;
use App\Support\Icons;
use App\Support\Menus;
use BackedEnum;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class FooterSettings extends SettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedLink;

    protected static string|UnitEnum|null $navigationGroup = 'Görünüm';

    protected static ?int $navigationSort = 5;

    protected static ?string $title = 'Sosyal medya, markalar ve künye';

    protected static ?string $slug = 'alt-bilgi';

    protected static function keys(): array
    {
        return ['footer.social', 'footer.brands', 'credit.show', 'credit.name', 'credit.title', 'credit.phone', 'credit.email', 'credit.linkedin'];
    }

    protected static function activityName(): string
    {
        return 'sosyal medya ve marka bağlantılarını';
    }

    public function form(Schema $schema): Schema
    {
        $url = fn (string $label) => TextInput::make('adres')->label($label)->url()->regex('~^https?://~i')->maxLength(500)->placeholder('https://...');

        return $schema->statePath('data')->components([
            Section::make('Sosyal medya')->description('Sitenin altında ve iletişim sayfasında ikonlarıyla görünür. Eklenmeyen hesap sitede yer tutmaz.')->schema([
                Repeater::make('footer.social')->hiddenLabel()->columns(2)->addActionLabel('Hesap ekle')->defaultItems(0)->maxItems(count(Menus::SOCIAL))->reorderableWithButtons()->schema([
                    Select::make('tur')->label('Nerede')->options(collect(Menus::SOCIAL)->map(fn ($name, $key) => Icons::label($key, $name))->all())->allowHtml()->required()->distinct()->validationMessages(['distinct' => 'Aynı yer iki kez eklenmiş.']),
                    $url('Hesabın adresi')->required(),
                ]),
            ]),
            Section::make('Yazılım künyesi')->description('Sitenin en alt satırında, sağda görünür. Boş bırakılan bilgi görünmez.')->columns(2)->schema([
                Toggle::make('credit.show')->label('Künye görünsün')->columnSpanFull(),
                TextInput::make('credit.name')->label('Ad soyad')->maxLength(60)->helperText('Boşsa künye görünmez.'),
                TextInput::make('credit.phone')->label('Telefon')->maxLength(24)->regex('~^\+?[\d\s().\-/]{7,24}$~')->validationMessages(['regex' => 'Numarayı kontrol edin. Örnek: 0532 123 45 67']),
                TextInput::make('credit.title.tr')->label('Unvan')->maxLength(60), TextInput::make('credit.title.en')->label('Unvan (İngilizce)')->maxLength(60),
                TextInput::make('credit.email')->label('E-posta')->email()->maxLength(190),
                TextInput::make('credit.linkedin')->label('LinkedIn adresi')->url()->regex('~^https://~i')->maxLength(500)->placeholder('https://www.linkedin.com/in/...'),
            ]),
            Section::make('Grup markaları')->description('Sayfanın en altında, Destek Medya Grubu’nun öteki markaları. Adres yazılırsa tıklanınca o siteye gider.')->schema([
                Repeater::make('footer.brands')->hiddenLabel()->columns(3)->addActionLabel('Marka ekle')->defaultItems(0)->maxItems(20)->reorderableWithButtons()->schema([
                    TextInput::make('ad')->label('Marka')->required()->maxLength(60),
                    MediaPicker::make('media_id')->label('Logo')->helperText('Boşsa adı yazar. Beyaz bir kartın içinde görünür: özgün renkli logo iyi durur, beyaz ya da açık renkli logo seçmeyin.'),
                    $url('Sitesi'),
                ]),
            ]),
        ]);
    }

    protected function beforeSave(array $state): array
    {
        foreach (['social', 'brands'] as $key) {
            $state['footer'][$key] = array_values($state['footer'][$key] ?? []);
        }

        return $state;
    }
}
