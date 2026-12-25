<?php

namespace App\Filament\Pages;

use App\Filament\Support\MediaPicker;
use App\Models\Page as SitePage;
use App\Support\Company;
use App\Support\Legal;
use App\Support\PageCache;
use App\Support\Settings;
use BackedEnum;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use UnitEnum;

/** Site sekmesi sitenin kimliği; Şirket sekmesindeki resmî bilgiler yasal metinlere yerleşir (App\Support\Company) */
class SiteInfo extends SettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected static string|UnitEnum|null $navigationGroup = 'Site ayarları';

    protected static ?int $navigationSort = 1;

    protected static ?string $title = 'Site ve şirket bilgileri';

    protected static ?string $slug = 'site-bilgileri';

    /** @var Collection<int, SitePage>|null Bu kayıtta metni değişen yasal sayfalar */
    private ?Collection $touched = null;

    protected static function keys(): array
    {
        return ['site.name', 'site.slogan', 'site.description', 'site.company', 'site.logo', 'site.favicon', ...array_keys(Company::PLACES)];
    }

    protected static function activityName(): string
    {
        return 'site ve şirket bilgilerini';
    }

    protected function beforeSave(array $state): array
    {
        $plain = fn ($value) => is_array($value) ? [$value['tr'] ?? null, $value['en'] ?? null] : $value; // veritabanı dil sırasını değiştirebilir
        $changed = array_filter(array_keys(Company::PLACES), fn ($key) => $plain(data_get($state, $key)) !== $plain(Settings::get($key)));
        $this->touched = collect($changed)->flatMap(fn ($key) => Company::pages($key))->unique('id')->values();

        return $state;
    }

    protected function afterSave(): string
    {
        if (! $this->touched?->isNotEmpty()) {
            return parent::afterSave();
        }
        // Sayfanın üstündeki "Son güncelleme" tarihi de doğru olsun
        SitePage::whereIn('id', $this->touched->pluck('id'))->toBase()->update(['updated_at' => now()]);
        PageCache::flush();

        return $this->touched->map(fn (SitePage $page) => "“{$page->activityTitle()}”")->join(', ', ' ve ').' sayfasına da işlendi. '.parent::afterSave();
    }

    public function form(Schema $schema): Schema
    {
        // Metinde yeri kalmamışsa (elle yazılmış ya da silinmişse) kutu bunu söyler
        $legal = Legal::live();
        $where = fn (string $key, string $hint = ''): string => trim($hint.(Company::pages($key, $legal)->isEmpty() ? ' Şu an hiçbir yasal sayfada '.Company::PLACES[$key][0].' yeri yok; buraya yazılan sitede görünmez.' : ''));
        $two = fn (string $key, string $label, string $example, string $english) => [
            TextInput::make("{$key}.tr")->label($label)->maxLength(200)->placeholder("Örnek: {$example}")->helperText(fn () => $where($key)),
            TextInput::make("{$key}.en")->label("{$label} (İngilizce)")->maxLength(200)->placeholder("Örnek: {$english}")->helperText('Boşsa Türkçesi görünür.'),
        ];

        return $schema->statePath('data')->components([
            Tabs::make()->persistTabInQueryString()->tabs([
                Tab::make('Site')->id('site')->schema([
                    Section::make('Kimlik')->columns(2)->schema([
                        TextInput::make('site.name')->label('Site adı')->required()->maxLength(60)->columnSpanFull(),
                        TextInput::make('site.slogan.tr')->label('Slogan (Türkçe)')->required()->maxLength(120),
                        TextInput::make('site.slogan.en')->label('Slogan (İngilizce)')->maxLength(120)->helperText('Boşsa Türkçesi görünür.'),
                        MediaPicker::make('site.logo')->label('Logo')->helperText('Boşsa ördekli geçici logo görünür.'),
                        MediaPicker::make('site.favicon')->label('Sekme simgesi')->helperText('Tarayıcı sekmesindeki küçük resim. Kare olmalı.'),
                    ]),
                    Section::make('Yazılar')->columns(2)->schema([
                        Textarea::make('site.description.tr')->label('Arama motoru açıklaması (Türkçe)')->rows(3)->maxLength(200)->helperText('Google sonuçlarında sitenin altında görünen cümle.'),
                        Textarea::make('site.description.en')->label('Arama motoru açıklaması (İngilizce)')->rows(3)->maxLength(200),
                        TextInput::make('site.company.tr')->label('Alt bilgi yazısı (Türkçe)')->maxLength(200),
                        TextInput::make('site.company.en')->label('Alt bilgi yazısı (İngilizce)')->maxLength(200),
                    ]),
                ]),
                Tab::make('Şirket')->id('sirket')->schema([
                    Section::make('Resmî bilgiler')->description('Bir kez yazın; KVKK aydınlatma metninin Türkçesine ve İngilizcesine kendiliğinden yerleşir. Boş bırakılan yer sitede renkli görünür.')->columns(2)->schema([
                        TextInput::make('company.name')->label('Şirket unvanı')->maxLength(200)->columnSpanFull()->helperText(fn () => $where('company.name', 'Ticaret sicilindeki tam adı, kısaltmadan.')),
                        TextInput::make('company.mersis')->label('MERSİS numarası')->maxLength(24)->regex('~^\s*(\d[\s-]*){16}$~')->validationMessages(['regex' => 'MERSİS numarası 16 rakamdır.'])->helperText(fn () => $where('company.mersis', '16 rakam.')),
                        TextInput::make('company.kep')->label('KEP adresi')->email()->maxLength(190)->helperText(fn () => $where('company.kep', 'Kayıtlı elektronik posta adresi.')),
                        TextInput::make('company.address')->label('Tebligat adresi')->maxLength(300)->columnSpanFull()->helperText(fn () => $where('company.address', 'Resmî yazıların gönderileceği adres. İletişim sayfasındaki adres ayrıdır, o “İletişim bilgileri” ekranından değişir.')),
                        TextInput::make('company.email')->label('Kişisel veri başvuruları için e-posta')->email()->maxLength(190)->columnSpanFull()->helperText(fn () => $where('company.email')),
                    ]),
                    Section::make('Sitenin çalıştığı hizmetler')->description('Site yayına çıkarken belli olur. Bilgiyi siteyi kuran kişiden alın.')->columns(2)->schema([
                        ...$two('company.host', 'Sunucu şirketi ve sunucunun ülkesi', 'Şirketin adı, Almanya', 'Company name, Germany'),
                        ...$two('company.mailer', 'E-posta hizmeti ve ülkesi', 'Hizmetin adı, Türkiye', 'Service name, Türkiye'),
                        ...$two('company.retention', 'Kayıtların ve yedeklerin saklama süresi', '30 gün', '30 days'),
                    ]),
                ]),
            ]),
        ]);
    }
}
