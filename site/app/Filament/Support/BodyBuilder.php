<?php

namespace App\Filament\Support;

use App\Models\Book;
use App\Models\Form;
use App\Support\Blocks;
use App\Support\Translation\Translator;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;

/** Blog yazısı ve sayfaların gövdesi: bölümler alt alta eklenir, sürüklenip sıralanır (App\Support\Blocks) */
class BodyBuilder
{
    private const TOOLS = [['bold', 'italic', 'underline', 'strike', 'link'], ['h2', 'h3', 'blockquote'], ['bulletList', 'orderedList', 'table', 'horizontalRule'], ['undo', 'redo']];

    /** @param bool $forMail Bülten: e-postaya konulamayan bölümler (form) listede olmaz */
    public static function make(string $name = 'body', bool $forMail = false): Builder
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

    private static function title(string $name, ?string $text): string
    {
        return filled($text = trim((string) $text)) ? "{$name}: ".Str::limit(html_entity_decode($text), 60) : $name;
    }
}
