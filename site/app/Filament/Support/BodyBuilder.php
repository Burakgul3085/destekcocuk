<?php

namespace App\Filament\Support;

use App\Models\Book;
use App\Models\Form;
use App\Support\Blocks;
use App\Support\Showcase;
use App\Support\Translation\Translator;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;

/** Blog yazısı ve sayfaların gövdesi: bölümler alt alta eklenir, sürüklenip sıralanır (App\Support\Blocks) */
class BodyBuilder
{
    private const TOOLS = [['bold', 'italic', 'underline', 'strike', 'link'], ['h2', 'h3', 'blockquote'], ['bulletList', 'orderedList', 'table', 'horizontalRule'], ['undo', 'redo']];

    /**
     * @param  bool  $forMail  Bülten: e-postaya konulamayan bölümler (form) listede olmaz
     * @param  bool  $showcase  Sayfalar: tanıtım sayfasının bölümleri de eklenir (App\Support\Showcase)
     */
    public static function make(string $name = 'body', bool $forMail = false, bool $showcase = false): Builder
    {
        $editor = fn (string $code) => RichEditor::make("metin.{$code}")->hiddenLabel()->toolbarButtons(self::TOOLS)->fileAttachments(false)->maxLength(100000)->extraInputAttributes(['style' => 'min-height:14rem']);

        return Builder::make($name)->label('İçerik')->addActionLabel('Bölüm ekle')->blockNumbers(false)->collapsible()->cloneable()->maxItems(60)->reorderableWithButtons()
            ->deleteAction(fn ($action) => $action->requiresConfirmation()->modalHeading('Bölüm silinsin mi?')->modalDescription('Kaydetmeden çıkarsanız geri gelir.'))
            ->blocks(array_values(array_filter([
                Block::make('metin')->icon(Heroicon::OutlinedBars3BottomLeft)->label(fn (?array $state) => self::title('Metin', strip_tags((string) (is_string($state['metin']['tr'] ?? null) ? $state['metin']['tr'] : ''))))->schema([
                    Tabs::make()->tabs([Tab::make('Türkçe')->schema([$editor('tr')]), Tab::make('İngilizce')->schema([$editor('en')->helperText('Boşsa İngilizce sitede Türkçesi görünür.')])]),
                ]),
                Block::make('gorsel')->icon(Heroicon::OutlinedPhoto)->label(fn (?array $state) => self::title('Görsel', $state['yazi']['tr'] ?? ''))->columns(2)->schema([
                    MediaPicker::make('media_id')->label('Görsel')->required()->columnSpanFull(),
                    TextInput::make('yazi.tr')->label('Altındaki yazı')->maxLength(200), TextInput::make('yazi.en')->label('Altındaki yazı (İngilizce)')->maxLength(Translator::limit(200)),
                    Toggle::make('genis')->label('Yazıdan daha geniş dursun'),
                ]),
                Block::make('kitap')->icon(Heroicon::OutlinedBookOpen)->label('Kitaplar')->schema([
                    Select::make('books')->label('Kitaplar')->multiple()->searchable()->required()->maxItems(8)->options(fn () => Book::orderBy('title')->pluck('title', 'id')->all())->helperText('Kapakları ve fiyatlarıyla görünür. Yayında olmayan kitap sitede çıkmaz.'),
                ]),
                Block::make('alinti')->icon(Heroicon::OutlinedChatBubbleBottomCenterText)->label(fn (?array $state) => self::title('Alıntı', $state['soz']['tr'] ?? ''))->columns(2)->schema([
                    Textarea::make('soz.tr')->label('Söz')->required()->rows(3)->maxLength(500), Textarea::make('soz.en')->label('Söz (İngilizce)')->rows(3)->maxLength(Translator::limit(500)),
                    TextInput::make('kim')->label('Kimin sözü')->maxLength(120),
                ]),
                Block::make('dugme')->icon(Heroicon::OutlinedCursorArrowRays)->label(fn (?array $state) => self::title('Düğme', $state['yazi']['tr'] ?? ''))->columns(2)->schema([
                    TextInput::make('yazi.tr')->label('Düğmenin yazısı')->maxLength(60)->helperText('Boşsa gittiği yerin adı yazar.'), TextInput::make('yazi.en')->label('Düğmenin yazısı (İngilizce)')->maxLength(Translator::limit(60)),
                    ...TargetField::make(),
                ]),
                $forMail ? null : Block::make('form')->icon(Heroicon::OutlinedClipboardDocumentList)->label('Form')->schema([
                    Select::make('form_id')->label('Form')->options(fn () => Form::orderBy('name')->pluck('name', 'id')->all())->required()->helperText('Formlar, İletişim bölümünde hazırlanır. Kapalı form sitede görünmez.'),
                ]),
                ...($showcase ? self::showcase() : []),
            ])))
            // Yapıştırılan metindeki gizli kod ve biçimler kayda hiç girmez
            ->mutateDehydratedStateUsing(fn (?array $state) => array_values(array_map(function (array $block) {
                foreach ($block['type'] === 'metin' ? ['tr', 'en'] : [] as $code) {
                    $html = Blocks::clean((string) ($block['data']['metin'][$code] ?? ''));
                    $block['data']['metin'][$code] = filled(strip_tags($html, '<hr>')) ? $html : null;
                }

                return $block;
            }, $state ?? [])));
    }

    /** @return list<Block> */
    private static function showcase(): array
    {
        $only = 'Yalnız görünüşü “Tanıtım sayfası” olan sayfada çıkar.';
        $heading = fn (string $help) => [
            TextInput::make('baslik.tr')->label('Bölüm başlığı')->required()->maxLength(120), TextInput::make('baslik.en')->label('Bölüm başlığı (İngilizce)')->maxLength(Translator::limit(120)),
            Textarea::make('metin.tr')->label('Açıklama')->rows(3)->maxLength(700)->helperText("{$help} {$only}"), Textarea::make('metin.en')->label('Açıklama (İngilizce)')->rows(3)->maxLength(Translator::limit(700)),
        ];
        $name = fn (string $label, int $max = 60) => [TextInput::make('ad.tr')->label($label)->required()->maxLength($max), TextInput::make('ad.en')->label("{$label} (İngilizce)")->maxLength(Translator::limit($max))];
        $text = fn (int $max = 240) => [Textarea::make('metin.tr')->label('Yazı')->rows(2)->maxLength($max), Textarea::make('metin.en')->label('Yazı (İngilizce)')->rows(2)->maxLength(Translator::limit($max))];
        $picture = fn () => Select::make('resim')->label('Resim')->options(Showcase::PICTURES)->required();
        $parts = fn (string $type, string $label, string $add) => Repeater::make('parcalar')->label($label)->addActionLabel($add)->columns(2)->minItems($type === 'grup' ? 0 : 1)->defaultItems($type === 'grup' ? 0 : 1)->maxItems(Showcase::BLOCKS[$type])
            ->reorderableWithButtons()->collapsible()->columnSpanFull()->itemLabel(fn (array $state) => is_string($state['ad']['tr'] ?? null) ? $state['ad']['tr'] : null);
        $label = fn (string $name) => fn (?array $state) => self::title($name, is_string($state['baslik']['tr'] ?? null) ? $state['baslik']['tr'] : '');

        return [
            Block::make('kapakcik')->icon(Heroicon::OutlinedGift)->label($label('Kapakçıklar'))->columns(2)->schema([
                ...$heading('Ziyaretçi kapakçığı açınca altından yazı ve seçilen kitap çıkar.'),
                $parts('kapakcik', 'Kapakçıklar', 'Kapakçık ekle')->schema([
                    ...$name('Kapağın üstündeki yazı', 40), ...$text(160), $picture(),
                    Select::make('book_id')->label('Altındaki kitap')->searchable()->options(fn () => Book::orderBy('title')->pluck('title', 'id')->all())->helperText('Boş bırakılabilir. Yayında olmayan kitap sitede çıkmaz.'),
                ]),
            ]),
            Block::make('adim')->icon(Heroicon::OutlinedQueueList)->label($label('Adımlar'))->columns(2)->schema([
                ...$heading('Masanın üstüne dizilen numaralı kâğıtlar.'),
                $parts('adim', 'Adımlar', 'Adım ekle')->schema([...$name('Adı'), ...$text(), $picture()]),
            ]),
            Block::make('sayi')->icon(Heroicon::OutlinedChartBar)->label($label('Sayılar'))->columns(2)->schema([
                ...$heading('Üst üste duran kitapların sırtında yazar. Kitap, kişi ve seri sayıları siteden kendiliğinden gelir.'),
                $parts('sayi', 'Sayılar', 'Sayı ekle')->schema([
                    Select::make('tur')->label('Hangi sayı?')->options(Showcase::COUNTS)->default('elle')->required()->selectablePlaceholder(false)->live(),
                    TextInput::make('deger')->label('Sayı')->maxLength(12)->placeholder('3–12')->required(fn (Get $get) => $get('tur') === 'elle')->visible(fn (Get $get) => $get('tur') === 'elle'),
                    ...$name('Yanındaki yazı', 40),
                ]),
            ]),
            Block::make('grup')->icon(Heroicon::OutlinedBuildingLibrary)->label($label('Grup ve tarihçe'))->columns(2)->schema([
                ...$heading('Tarihler sırayla dizilir.'),
                Toggle::make('logolar')->label('Grup yayınevlerinin logolarını göster')->default(true)->helperText('Logolar “Sosyal medya, markalar ve künye” ekranından gelir.')->columnSpanFull(),
                $parts('grup', 'Tarihler', 'Tarih ekle')->schema([TextInput::make('yil.tr')->label('Yıl')->maxLength(12)->placeholder('2006 ya da Bugün'), TextInput::make('yil.en')->label('Yıl (İngilizce)')->maxLength(Translator::limit(12)), ...$name('Başlık', 80), ...$text()]),
            ]),
        ];
    }

    private static function title(string $name, ?string $text): string
    {
        return filled($text = trim((string) $text)) ? "{$name}: ".Str::limit(html_entity_decode($text), 60) : $name;
    }
}
