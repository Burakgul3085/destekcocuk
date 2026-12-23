<?php

namespace App\Filament\Pages;

use App\Filament\Support\BodyBuilder;
use App\Filament\Support\MediaPicker;
use App\Models\Form;
use App\Models\Page as SitePage;
use App\Support\Hours;
use App\Support\Postman;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class ContactSettings extends SettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    protected static string|UnitEnum|null $navigationGroup = 'İletişim';

    protected static ?int $navigationSort = 5;

    protected static ?string $title = 'İletişim bilgileri ve sayfaları';

    protected static ?string $navigationLabel = 'Bilgiler ve sayfalar';

    protected static ?string $slug = 'iletisim-bilgileri';

    private const PHONE = '~^\+?[\d\s().\-/]{7,24}$~';

    protected static function keys(): array
    {
        return array_values(array_filter(array_keys(config('ayarlar')), fn ($key) => preg_match('/^(contact|bulk|newsletter)\./', $key)));
    }

    protected static function activityName(): string
    {
        return 'iletişim bilgilerini ve sayfalarını';
    }

    public function form(Schema $schema): Schema
    {
        $two = fn (string $key, string $label, int $max) => [TextInput::make("{$key}.tr")->label($label)->maxLength($max), TextInput::make("{$key}.en")->label("{$label} (İngilizce)")->maxLength($max)];
        $area = fn (string $key, string $label, int $max) => [Textarea::make("{$key}.tr")->label($label)->rows(3)->maxLength($max), Textarea::make("{$key}.en")->label("{$label} (İngilizce)")->rows(3)->maxLength($max)];
        $form = fn (string $key) => Select::make($key)->label('Sayfadaki form')->options(fn () => Form::orderBy('name')->pluck('name', 'id')->all())->placeholder('Form olmasın');
        $list = fn (string $key, string $add) => Repeater::make($key)->hiddenLabel()->addActionLabel($add)->defaultItems(0)->maxItems(12)->reorderableWithButtons()->columns(3);
        $name = [TextInput::make('ad.tr')->label('Açıklama')->maxLength(60)->placeholder('Örnek: Satış'), TextInput::make('ad.en')->label('Açıklama (İngilizce)')->maxLength(60)];

        return $schema->statePath('data')->components([
            Tabs::make()->persistTabInQueryString()->tabs([
                Tab::make('İletişim bilgileri')->id('bilgiler')->schema([
                    Section::make('Telefonlar')->description('İletişim sayfasında ve sitenin altında görünür. Eklenmeyen bilgi sitede yer tutmaz.')->schema([
                        $list('contact.phones', 'Telefon ekle')->schema([TextInput::make('no')->label('Numara')->required()->maxLength(24)->regex(self::PHONE)->validationMessages(['regex' => 'Numarayı kontrol edin. Örnek: 0212 123 45 67']), ...$name]),
                    ]),
                    Section::make('E-posta adresleri')->schema([$list('contact.emails', 'E-posta ekle')->schema([TextInput::make('adres')->label('E-posta')->email()->required()->maxLength(190), ...$name])]),
                    Section::make('Adresler')->schema([
                        $list('contact.addresses', 'Adres ekle')->columns(2)->schema([
                            Textarea::make('adres')->label('Adres')->required()->rows(3)->maxLength(400)->columnSpanFull(), ...$name,
                            TextInput::make('konum')->label('Haritada aranacak yer')->maxLength(200)->placeholder('Örnek: Destek Medya Grubu, Küçükçekmece')->helperText('Boşsa adres aranır. Harita yanlış yeri gösterirse buraya yerin adını yazın.'),
                            TextInput::make('harita')->label('Harita bağlantısı')->url()->regex('~^https://~i')->maxLength(500)->placeholder('https://maps.app.goo.gl/...')->helperText('Boşsa adres, haritada kendiliğinden aranır.'),
                            MediaPicker::make('media_id')->label('Harita resmi')->helperText('İsteğe bağlı. Sayfada görünür, tıklanınca harita açılır.'),
                        ]),
                    ]),
                    Section::make('Çalışma saatleri')->description('Günleri girince iletişim sayfasında “Şu an açığız” ışığı çalışır; kapalıyken ne zaman açılacağı yazar.')
                        ->headerActions([Action::make('haftaIci')->label('Pazartesiyi cumaya kadar uygula')->icon(Heroicon::OutlinedDocumentDuplicate)->color('gray')->action(function (Get $get, Set $set) {
                            foreach (range(2, 5) as $day) {
                                $set("contact.week.{$day}", $get('contact.week.1'));
                            }
                        })])
                        ->schema([
                            ...array_map(fn (int $day) => Grid::make(['default' => 2, 'sm' => 3])->schema([
                                Toggle::make("contact.week.{$day}.acik")->label(Hours::day($day, 'tr'))->live()->inline(false)->columnSpan(['default' => 2, 'sm' => 1]),
                                Select::make("contact.week.{$day}.ac")->label('Açılış')->options(Hours::times())->searchable()->required()->visible(fn (Get $get) => $get("contact.week.{$day}.acik")),
                                Select::make("contact.week.{$day}.kapa")->label('Kapanış')->options(Hours::times())->searchable()->required()->visible(fn (Get $get) => $get("contact.week.{$day}.acik"))
                                    ->rule(fn (Get $get) => fn (string $attribute, $value, $fail) => $value > $get("contact.week.{$day}.ac") || $fail('Kapanış, açılıştan sonra olmalı.')),
                            ]), range(1, 7)),
                            Repeater::make('contact.closed')->label('Kapalı günler')->helperText('Resmî tatiller ve izin günleri. Geçmiş günler kendiliğinden dikkate alınmaz.')->addActionLabel('Kapalı gün ekle')->defaultItems(0)->maxItems(60)->columns(4)->schema([
                                DatePicker::make('tarih')->label('Gün')->native(false)->displayFormat('d.m.Y')->required(),
                                DatePicker::make('bitis')->label('Son gün')->native(false)->displayFormat('d.m.Y')->afterOrEqual('tarih')->validationMessages(['after_or_equal' => 'Son gün, ilk günden önce olamaz.'])->helperText('Tek günse boş bırakın.'),
                                TextInput::make('ad.tr')->label('Açıklama')->maxLength(60)->placeholder('Örnek: Yılbaşı'), TextInput::make('ad.en')->label('Açıklama (İngilizce)')->maxLength(60),
                            ]),
                            Grid::make(2)->schema(array_map(fn ($field) => $field->helperText('Yalnız yukarıda hiç gün açık değilse sitede bu yazı görünür.'), $area('contact.hours', 'Saatler yerine yazı', 300))),
                        ]),
                    Section::make('WhatsApp, harita ve aydınlatma metni')->columns(2)->schema([
                        TextInput::make('contact.whatsapp')->label('WhatsApp numarası')->maxLength(24)->regex(self::PHONE)->validationMessages(['regex' => 'Numarayı kontrol edin. Örnek: 0532 123 45 67'])->placeholder('0532 123 45 67')->helperText('Yazınca sitede “WhatsApp’tan yazın” düğmesi çıkar.'),
                        Toggle::make('contact.map')->label('İletişim sayfasında harita gösterilsin')->helperText('Google haritası, ziyaretçi “Haritayı göster”e bastığında yüklenir. Kapalıysa yalnız yol tarifi bağlantısı görünür.')->columnSpanFull(),
                        Select::make('contact.privacy')->label('Aydınlatma metni')->options(fn () => SitePage::all()->mapWithKeys(fn (SitePage $p) => [$p->id => $p->activityTitle()])->all())->placeholder('Seçilmedi')->helperText('Formların altında bu sayfaya bağlantı çıkar. Sayfa yayında olmalı.'),
                    ]),
                ]),
                Tab::make('İletişim sayfası')->id('iletisim')->schema([Section::make()->columns(2)->schema([...$two('contact.title', 'Başlık', 80), ...$area('contact.text', 'Kısa yazı', 400), $form('contact.form')])]),
                Tab::make('Toplu alım sayfası')->id('toplu-alim')->schema([
                    Section::make()->columns(2)->schema([...$two('bulk.title', 'Başlık', 80), ...$area('bulk.text', 'Kısa yazı', 400), $form('bulk.form')->helperText('Form seçilmezse toplu alım sayfası sitede görünmez.')]),
                    Section::make('Nasıl işler?')->description('Formun yanında numaralı adımlar olarak görünür. Hiç adım yoksa bu bölüm sitede yer tutmaz.')->schema([
                        Repeater::make('bulk.steps')->hiddenLabel()->addActionLabel('Adım ekle')->defaultItems(0)->maxItems(5)->reorderableWithButtons()->columns(2)->schema([
                            TextInput::make('baslik.tr')->label('Başlık')->required()->maxLength(60), TextInput::make('baslik.en')->label('Başlık (İngilizce)')->maxLength(60),
                            Textarea::make('metin.tr')->label('Kısa açıklama')->rows(2)->maxLength(200), Textarea::make('metin.en')->label('Kısa açıklama (İngilizce)')->rows(2)->maxLength(200),
                        ]),
                    ]),
                    Section::make('Ek içerik')->description('İsteğe bağlı. Kamyonun altında, formdan önce görünür.')->schema([BodyBuilder::make('bulk.body')->hiddenLabel()]),
                ]),
                Tab::make('Bülten sayfası')->id('bulten')->schema([
                    Callout::make('Bülten üyeliği şu an sitede görünmüyor')->warning()->description('Onay e-postası gönderilemediği için. Süper yönetici “E-posta ayarları” ekranından gönderim hesabını girince kendiliğinden açılır.')->visible(fn () => ! Postman::ready(Postman::NEWS)),
                    Section::make()->columns(2)->schema([Toggle::make('newsletter.open')->label('Siteden bültene üye olunabilsin')->columnSpanFull(), ...$two('newsletter.title', 'Başlık', 80), ...$area('newsletter.text', 'Kısa yazı', 400)]),
                ]),
            ]),
        ]);
    }

    protected function beforeSave(array $state): array
    {
        foreach (['phones', 'emails', 'addresses', 'closed'] as $key) {
            $state['contact'][$key] = array_values($state['contact'][$key] ?? []);
        }
        $state['bulk']['steps'] = array_values($state['bulk']['steps'] ?? []);

        return $state;
    }
}
