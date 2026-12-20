<?php

namespace App\Filament\Pages;

use App\Filament\Support\MediaPicker;
use App\Models\Page as SitePage;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class SeoSettings extends SettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMagnifyingGlass;

    protected static string|UnitEnum|null $navigationGroup = 'Görünüm';

    protected static ?int $navigationSort = 6;

    protected static ?string $title = 'Google ve paylaşım';

    protected static ?string $slug = 'google-ve-paylasim';

    protected static function keys(): array
    {
        return ['seo.indexing', 'seo.verify', 'seo.image', 'stats.ga', 'stats.cookie_page'];
    }

    protected static function activityName(): string
    {
        return 'Google ve paylaşım ayarlarını';
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Section::make('Arama motorları')->columns(2)->schema([
                Toggle::make('seo.indexing')->label('Site Google’da görünsün')->columnSpanFull()
                    ->helperText('Kapatırsanız arama motorlarından siteyi listelememeleri istenir. Site herkese açık kalır. Yayına çıkmadan önceki denemelerde işe yarar.'),
                TextInput::make('seo.verify')->label('Google Search Console doğrulama kodu')->maxLength(300)
                    ->helperText('Search Console’un verdiği “HTML etiketi”nin tamamını ya da yalnız içindeki kodu yapıştırın.'),
                MediaPicker::make('seo.image')->label('Paylaşım görseli')->helperText('Kendi görseli olmayan bir sayfa WhatsApp, Instagram ya da X’te paylaşılınca bu görünür. Yatay ve en az 1200×630 piksel olsun.'),
            ]),
            Section::make('Google Analytics')->description('İsteğe bağlı. Sitenin kendi ziyaret sayacı zaten çalışıyor; Google Analytics ayrıca istenirse buraya girilir.')->columns(2)->schema([
                TextInput::make('stats.ga')->label('Ölçüm kimliği')->placeholder('G-XXXXXXXXXX')->maxLength(20)->regex('/^G-[A-Z0-9]{4,16}$/')
                    ->validationMessages(['regex' => 'Kimlik G- ile başlar ve büyük harf ile rakamlardan oluşur. Örnek: G-AB12CD34EF'])
                    ->helperText('Girince sitenin altında çerez izni sorulur. İzin veren ziyaretçide Google Analytics çalışır, vermeyende hiç yüklenmez.'),
                Select::make('stats.cookie_page')->label('Çerez politikası sayfası')->options(fn () => SitePage::all()->mapWithKeys(fn (SitePage $p) => [$p->id => $p->activityTitle()])->all())->placeholder('Seçilmedi')
                    ->helperText('Çerez izni kutusunda bu sayfaya bağlantı çıkar. Sayfayı “Sayfalar” bölümünden yazın ve yayınlayın.'),
            ]),
        ]);
    }

    protected function beforeSave(array $state): array
    {
        // Etiketin tamamı yapıştırıldıysa yalnız kod alınır
        $verify = trim((string) ($state['seo']['verify'] ?? ''));
        if (preg_match('/content=["\']([^"\']+)["\']/', $verify, $m)) {
            $verify = $m[1];
        }
        $state['seo']['verify'] = preg_match('/^[A-Za-z0-9_\-]{10,100}$/', $verify) ? $verify : null;
        $state['stats']['ga'] = filled($state['stats']['ga'] ?? null) ? $state['stats']['ga'] : null;

        return $state;
    }

    protected function afterSave(): string
    {
        return 'Değişiklik sitede hemen görünür.'.(filled($this->data['seo']['verify'] ?? null) ? '' : ' Doğrulama kodu tanınmadıysa boş kaydedilir.');
    }
}
