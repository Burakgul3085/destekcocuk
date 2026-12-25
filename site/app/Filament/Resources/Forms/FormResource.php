<?php

namespace App\Filament\Resources\Forms;

use App\Filament\Resources\Submissions\SubmissionResource;
use App\Jobs\SendFormMail;
use App\Models\Form;
use App\Support\FormFields;
use App\Support\Icons;
use App\Support\Postman;
use App\Support\Settings;
use App\Support\Translation\Translator;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use Throwable;
use UnitEnum;

class FormResource extends Resource
{
    protected static ?string $model = Form::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = 'Site ayarları';

    protected static ?int $navigationSort = 8;

    protected static ?string $modelLabel = 'form';

    protected static ?string $pluralModelLabel = 'formlar';

    protected static ?string $navigationLabel = 'Formlar';

    protected static ?string $slug = 'formlar';

    public static function form(Schema $schema): Schema
    {
        $choice = fn (Get $get) => in_array($get('type'), ['secim', 'coklu'], true);

        return $schema->columns(1)->components([
            Section::make('Form')->columns(2)->schema([
                TextInput::make('name')->label('Formun adı')->required()->maxLength(120)->helperText('Yalnız panelde ve bildirim e-postasının konusunda görünür.'),
                Toggle::make('is_open')->label('Form açık')->default(true)->inline(false)->helperText('Kapatınca sitede görünmez.'),
                TextInput::make('title.tr')->label('Başlık')->maxLength(120), TextInput::make('title.en')->label('Başlık (İngilizce)')->maxLength(Translator::limit(120))->helperText(Translator::HINT),
                Textarea::make('text.tr')->label('Başlığın altındaki yazı')->rows(2)->maxLength(600), Textarea::make('text.en')->label('Başlığın altındaki yazı (İngilizce)')->rows(2)->maxLength(Translator::limit(600)),
            ]),
            Section::make('Sorular')->description('Formun altında “18 yaşından büyüğüm” kutusu kendiliğinden durur; çocuklardan bilgi almamak için kaldırılamaz.')->schema([
                Repeater::make('fields')->hiddenLabel()->addActionLabel('Soru ekle')->minItems(1)->maxItems(40)->defaultItems(1)->collapsed(fn (string $operation) => $operation === 'edit')->cloneable()->reorderableWithButtons()->columns(2)
                    ->itemLabel(fn (array $state) => ($state['label']['tr'] ?? null) ? $state['label']['tr'].' ('.Str::before(FormFields::TYPES[$state['type'] ?? ''] ?? '', ' (').')' : 'Yeni soru')
                    ->schema([
                        Hidden::make('id'),
                        TextInput::make('label.tr')->label('Soru')->required()->maxLength(300)->live(onBlur: true), TextInput::make('label.en')->label('Soru (İngilizce)')->maxLength(Translator::limit(300)),
                        Select::make('type')->label('Cevap türü')->options(FormFields::TYPES)->default('metin')->required()->live()->selectablePlaceholder(false),
                        Grid::make(2)->columnSpan(1)->schema([Toggle::make('required')->label('Zorunlu')->inline(false), Toggle::make('half')->label('Yarım genişlik')->inline(false)]),
                        Repeater::make('options')->label('Seçenekler')->visible($choice)->required($choice)->minItems(1)->maxItems(60)->defaultItems(2)->addActionLabel('Seçenek ekle')->columnSpanFull()->compact()->table([TableColumn::make('Seçenek'), TableColumn::make('İngilizcesi'), TableColumn::make('Simge')->width('11rem')])->schema([
                            TextInput::make('tr')->label('Seçenek')->required()->maxLength(160), TextInput::make('en')->label('İngilizcesi')->maxLength(160),
                            Select::make('ikon')->label('Simge')->options(collect(FormFields::ICONS)->map(fn ($name, $key) => Icons::label($key, $name))->all())->allowHtml()->native(false)->placeholder('Konuşma'),
                        ]),
                        TextInput::make('help.tr')->label('Altındaki açıklama')->maxLength(300), TextInput::make('help.en')->label('Altındaki açıklama (İngilizce)')->maxLength(Translator::limit(300)),
                    ]),
            ]),
            Section::make('Gönderince')->columns(2)->schema([
                TextInput::make('button.tr')->label('Düğmenin yazısı')->maxLength(40)->placeholder('Gönder'), TextInput::make('button.en')->label('Düğmenin yazısı (İngilizce)')->maxLength(Translator::limit(40))->placeholder('Send'),
                Textarea::make('success.tr')->label('Teşekkür yazısı')->rows(2)->maxLength(400), Textarea::make('success.en')->label('Teşekkür yazısı (İngilizce)')->rows(2)->maxLength(Translator::limit(400)),
            ]),
            Section::make('Yayınevine bildirim')->schema([
                TagsInput::make('notify')->label('Yeni başvuru gelince kime e-posta gitsin?')->placeholder('Adresi yazıp Enter’a basın')->nestedRecursiveRules(['email', 'max:190'])->trim()
                    ->rule('max:10')->helperText('Birden çok adres yazabilirsiniz. Boşsa mesaj yalnız Gelen mesajlar bölümünde görünür.'),
            ]),
            Section::make('Otomatik cevap')->description('Formu dolduran kişiye hemen giden e-posta. Formda “E-posta” türünde bir soru olmalı.')->columns(2)->schema([
                Toggle::make('reply_on')->label('Otomatik cevap gönder')->live()->columnSpanFull(),
                ...array_map(fn ($field) => $field->visible(fn (Get $get) => (bool) $get('reply_on')), [
                    TextInput::make('reply_subject.tr')->label('Konu')->required()->maxLength(160), TextInput::make('reply_subject.en')->label('Konu (İngilizce)')->maxLength(Translator::limit(160)),
                    Textarea::make('reply_body.tr')->label('Metin')->required()->rows(7)->maxLength(4000)->helperText('{ad} yazdığınız yere kişinin ilk kısa yazı sorusuna verdiği cevap, yani adı gelir.'), Textarea::make('reply_body.en')->label('Metin (İngilizce)')->rows(7)->maxLength(Translator::limit(4000)),
                ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->withCount('submissions'))
            ->columns([
                TextColumn::make('name')->label('Form')->weight('bold')->wrap()->description(fn (Form $r) => self::where($r)),
                TextColumn::make('notify')->label('Bildirim')->state(fn (Form $r) => $r->notify ?: null)->placeholder('Adres yok')->listWithLineBreaks()->limitList(2),
                TextColumn::make('reply_on')->label('Otomatik cevap')->badge()->state(fn (Form $r) => $r->reply_on ? 'Açık' : 'Kapalı')->color(fn (string $state) => $state === 'Açık' ? 'success' : 'gray'),
                TextColumn::make('submissions_count')->label('Başvuru')->url(fn (Form $r) => SubmissionResource::getUrl('index', ['filters' => ['form_id' => ['value' => $r->id]], 'tab' => 'hepsi'])),
                ToggleColumn::make('is_open')->label('Açık'),
            ])
            ->paginated(false)
            ->recordActions([EditAction::make(), ActionGroup::make([self::testAction(), self::deleteAction()])])
            ->emptyStateHeading('Henüz form yok')->emptyStateIcon(self::$navigationIcon);
    }

    /** Formun sitede durduğu yer */
    private static function where(Form $form): string
    {
        return match ($form->id) {
            (int) Settings::get('contact.form') => 'İletişim sayfasında',
            (int) Settings::get('bulk.form') => 'Toplu alım sayfasında',
            default => 'Sayfalara ve blog yazılarına “Form” bölümüyle eklenir',
        };
    }

    public static function testAction(): Action
    {
        return Action::make('denemeCevap')->label('Otomatik cevabı bana gönder')->icon(Heroicon::OutlinedPaperAirplane)->color('gray')->visible(fn (Form $record) => $record->reply_on)
            ->requiresConfirmation()->modalDescription(fn () => 'Kayıtlı hâli '.auth()->user()->email.' adresine gönderilir.')->modalSubmitActionLabel('Gönder')
            ->action(function (Form $record) {
                try {
                    Postman::send(Postman::NOTICE, auth()->user()->email, SendFormMail::autoReply($record, 'tr', auth()->user()->name));
                    Notification::make()->success()->title('Gönderildi')->send();
                } catch (Throwable $e) {
                    report($e);
                    Notification::make()->danger()->title('Gönderilemedi')->body(Postman::explain($e))->persistent()->send();
                }
            });
    }

    public static function deleteAction(): DeleteAction
    {
        return DeleteAction::make()->modalHeading(fn (Form $r) => "“{$r->name}” silinsin mi?")->modalDescription('Sitedeki yerinden kalkar, gelen başvurular durur. Çöp kutusuna taşınır, 30 gün içinde geri yüklenebilir.');
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListForms::route('/'), 'create' => Pages\CreateForm::route('/ekle'), 'edit' => Pages\EditForm::route('/{record}')];
    }
}
