<?php

namespace App\Filament\Pages;

use App\Models\Page as SitePage;
use App\Support\Company;
use App\Support\PageCache;
use App\Support\Settings;
use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use UnitEnum;

/** Şirketin resmî bilgileri. Yasal sayfalardaki köşeli ayraçlı yerler buradan dolar (App\Support\Company). */
class CompanySettings extends SettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static string|UnitEnum|null $navigationGroup = 'Görünüm';

    protected static ?int $navigationSort = 1;

    protected static ?string $title = 'Şirket bilgileri';

    protected static ?string $slug = 'sirket-bilgileri';

    /** @var Collection<int, SitePage>|null Bu kayıtta metni değişen sayfalar */
    private ?Collection $touched = null;

    protected static function keys(): array
    {
        return array_keys(Company::PLACES);
    }

    protected static function activityName(): string
    {
        return 'şirket bilgilerini';
    }

    protected function beforeSave(array $state): array
    {
        $changed = array_filter(self::keys(), fn ($key) => data_get($state, $key) !== Settings::get($key));
        $this->touched = collect($changed)->flatMap(fn ($key) => Company::pages($key))->unique('id')->values();

        return $state;
    }

    protected function afterSave(): string
    {
        if (! $this->touched?->isNotEmpty()) {
            return 'Yasal sayfaların metninde değişen bir yer yok.';
        }
        // Sayfanın üstündeki "Son güncelleme" tarihi de doğru olsun
        SitePage::whereIn('id', $this->touched->pluck('id'))->toBase()->update(['updated_at' => now()]);
        PageCache::flush();

        return $this->touched->map(fn (SitePage $page) => "“{$page->activityTitle()}”")->join(', ', ' ve ').' sayfasında hemen görünür.';
    }

    public function form(Schema $schema): Schema
    {
        // Metinde yeri kalmamışsa (elle yazılmış ya da silinmişse) kutu bunu söyler
        $where = fn (string $key, string $hint = ''): string => trim($hint.(Company::pages($key)->isEmpty() ? ' Şu an hiçbir yasal sayfada '.Company::PLACES[$key][0].' yeri yok; buraya yazılan sitede görünmez.' : ''));
        $two = fn (string $key, string $label, string $example, string $english) => [
            TextInput::make("{$key}.tr")->label($label)->maxLength(200)->placeholder("Örnek: {$example}")->helperText(fn () => $where($key)),
            TextInput::make("{$key}.en")->label("{$label} (İngilizce)")->maxLength(200)->placeholder("Örnek: {$english}")->helperText('Boşsa Türkçesi görünür.'),
        ];

        return $schema->statePath('data')->components([
            Section::make('Resmî bilgiler')->description('Bir kez yazın; KVKK aydınlatma metninin Türkçesine ve İngilizcesine kendiliğinden yerleşir. Boş bırakılan yer sitede renkli görünür.')->columns(2)->schema([
                TextInput::make('company.name')->label('Şirket unvanı')->maxLength(200)->columnSpanFull()->helperText(fn () => $where('company.name', 'Ticaret sicilindeki tam adı, kısaltmadan.')),
                TextInput::make('company.mersis')->label('MERSİS numarası')->maxLength(24)->regex('~^\s*(\d[\s-]*){16}$~')->validationMessages(['regex' => 'MERSİS numarası 16 rakamdır.'])->helperText(fn () => $where('company.mersis', '16 rakam.')),
                TextInput::make('company.kep')->label('KEP adresi')->email()->maxLength(190)->helperText(fn () => $where('company.kep', 'Kayıtlı elektronik posta adresi.')),
                TextInput::make('company.address')->label('Tebligat adresi')->maxLength(300)->columnSpanFull()->helperText(fn () => $where('company.address', 'Resmî yazıların gönderileceği adres. İletişim sayfasındaki adres ayrıdır, o “Bilgiler ve sayfalar” ekranından değişir.')),
                TextInput::make('company.email')->label('Kişisel veri başvuruları için e-posta')->email()->maxLength(190)->columnSpanFull()->helperText(fn () => $where('company.email')),
            ]),
            Section::make('Sitenin çalıştığı hizmetler')->description('Site yayına çıkarken belli olur. Bilgiyi siteyi kuran kişiden alın.')->columns(2)->schema([
                ...$two('company.host', 'Sunucu şirketi ve sunucunun ülkesi', 'Şirketin adı, Almanya', 'Company name, Germany'),
                ...$two('company.mailer', 'E-posta hizmeti ve ülkesi', 'Hizmetin adı, Türkiye', 'Service name, Türkiye'),
                ...$two('company.retention', 'Kayıtların ve yedeklerin saklama süresi', '30 gün', '30 days'),
            ]),
        ]);
    }
}
