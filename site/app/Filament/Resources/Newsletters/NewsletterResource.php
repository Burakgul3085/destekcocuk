<?php

namespace App\Filament\Resources\Newsletters;

use App\Enums\NewsletterStatus;
use App\Filament\Resources\Subscribers\SubscriberResource;
use App\Filament\Support\BodyBuilder;
use App\Models\Newsletter;
use App\Support\Mailing;
use App\Support\Postman;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Validation\ValidationException;
use Throwable;
use UnitEnum;

class NewsletterResource extends Resource
{
    protected static ?string $model = Newsletter::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPaperAirplane;

    protected static string|UnitEnum|null $navigationGroup = 'Mesajlar ve bülten';

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'bülten';

    protected static ?string $pluralModelLabel = 'bültenler';

    protected static ?string $navigationLabel = 'Bülten';

    protected static ?string $slug = 'bultenler';

    /** Üyeler sekmesindeyken de menüde bu satır seçili görünür */
    public static function getNavigationItemActiveRoutePattern(): array
    {
        return [parent::getNavigationItemActiveRoutePattern(), SubscriberResource::getNavigationItemActiveRoutePattern()];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->disabled(fn (?Newsletter $record) => $record && ! $record->editable())->components([
            Section::make('Bülten')->columns(2)->schema([
                TextInput::make('subject.tr')->label('Konu')->required()->maxLength(160), TextInput::make('subject.en')->label('Konu (İngilizce)')->maxLength(160)->helperText('Boşsa İngilizce üyelere Türkçesi gider.'),
                TextInput::make('intro.tr')->label('Ön yazı')->maxLength(160)->helperText('Gelen kutusunda konunun yanında görünen cümle.'), TextInput::make('intro.en')->label('Ön yazı (İngilizce)')->maxLength(160),
                Select::make('audience')->label('Kime gitsin?')->options(Newsletter::AUDIENCES)->default('hepsi')->required()->selectablePlaceholder(false),
            ]),
            BodyBuilder::make(forMail: true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('subject')->label('Konu')->state(fn (Newsletter $r) => $r->activityTitle())->weight('bold')->wrap()->description(fn (Newsletter $r) => $r->problem),
                TextColumn::make('status')->label('Durum')->badge(),
                TextColumn::make('giden')->label('Giden')->state(fn (Newsletter $r) => $r->editable() ? null : self::progress($r))->placeholder('Gönderilmedi'),
                TextColumn::make('started_at')->label('Gönderim')->dateTime('d.m.Y H:i')->placeholder('Yok')->sortable(),
            ])
            ->defaultSort('id', 'desc')
            ->poll('20s')
            ->recordActions([EditAction::make()->label(fn (Newsletter $r) => $r->editable() ? 'Düzenle' : 'Aç'), ActionGroup::make([self::copyAction(), self::deleteAction()])])
            ->emptyStateHeading('Henüz bülten yok')->emptyStateIcon(self::$navigationIcon)->emptyStateDescription('Bülteni burada hazırlayın, kendinize deneyip onaylı üyelere gönderin.');
    }

    public static function progress(Newsletter $n): string
    {
        $c = Mailing::counts($n);

        return "{$c['gitti']} / {$c['toplam']}".($c['hata'] ? ", {$c['hata']} adrese gidemedi" : '');
    }

    /** @return list<Action> */
    public static function previewActions(): array
    {
        $open = fn (string $code, string $label) => Action::make("onizle-{$code}")->label($label)->icon(Heroicon::OutlinedEye)->url(fn (Newsletter $record) => route('filament.admin.bulten-onizleme', [$record->id, 'dil' => $code]), shouldOpenInNewTab: true);

        return [$open('tr', 'Türkçe önizleme'), $open('en', 'İngilizce önizleme')];
    }

    public static function testAction(): Action
    {
        return Action::make('deneme')->label('Deneme gönder')->icon(Heroicon::OutlinedPaperAirplane)->color('gray')->modalSubmitActionLabel('Gönder')->modalDescription('Kayıtlı hâli gönderilir. Değişiklik yaptıysanız önce kaydedin.')
            ->schema([
                TextInput::make('to')->label('Kime')->email()->required()->maxLength(190)->default(fn () => auth()->user()->email),
                Select::make('locale')->label('Dil')->options(['tr' => 'Türkçe', 'en' => 'İngilizce'])->default('tr')->required()->selectablePlaceholder(false),
            ])
            ->action(function (Newsletter $record, array $data) {
                try {
                    Postman::send(Postman::NEWS, $data['to'], Mailing::mail($record, null, $data['locale']));
                    Postman::pretending(Postman::NEWS) ? Notification::make()->warning()->title('Gerçek e-posta gönderilmedi')->body('Gönderim hesabı girilmediği için yalnız kayıt dosyasına yazıldı.')->send() : Notification::make()->success()->title('Deneme gönderildi')->send();
                } catch (Throwable $e) {
                    report($e);
                    Notification::make()->danger()->title('Gönderilemedi')->body(Postman::explain($e))->persistent()->send();
                }
            });
    }

    public static function sendAction(): Action
    {
        return Action::make('gonder')->label('Üyelere gönder')->icon(Heroicon::OutlinedPaperAirplane)->visible(fn (Newsletter $record) => $record->editable())->requiresConfirmation()
            ->modalHeading(fn (Newsletter $record) => Mailing::audience($record)->count().' üyeye gönderilsin mi?')
            ->modalDescription('Kayıtlı hâli gönderilir ve geri alınamaz. Yalnız e-postasından onay veren üyelere gider, her e-postada çıkış bağlantısı bulunur.')->modalSubmitActionLabel('Gönder')
            ->action(function (Newsletter $record, $livewire) {
                try {
                    $count = Mailing::start($record);
                } catch (ValidationException $e) {
                    Notification::make()->danger()->title('Gönderilemedi')->body($e->validator->errors()->first())->persistent()->send();

                    return;
                }
                Notification::make()->success()->title("{$count} üyeye gönderim başladı")->body('Bu ekranı kapatabilirsiniz, gönderim arka planda sürer.')->send();
                $livewire->redirect(self::getUrl('edit', ['record' => $record]));
            });
    }

    /** @return list<Action> */
    public static function pauseActions(): array
    {
        return [
            Action::make('durdur')->label('Durdur')->icon(Heroicon::OutlinedPause)->color('warning')->visible(fn (Newsletter $record) => $record->status === NewsletterStatus::Sending)->action(fn (Newsletter $record) => Mailing::pause($record, true)),
            Action::make('surdur')->label('Sürdür')->icon(Heroicon::OutlinedPlay)->visible(fn (Newsletter $record) => $record->status === NewsletterStatus::Paused)->action(fn (Newsletter $record) => Mailing::pause($record, false)),
        ];
    }

    public static function copyAction(): Action
    {
        return Action::make('kopyala')->label('Kopyasını çıkar')->icon(Heroicon::OutlinedDocumentDuplicate)->color('gray')->action(function (Newsletter $record, $livewire) {
            $copy = Newsletter::create($record->only(['subject', 'intro', 'body', 'audience']));
            $livewire->redirect(self::getUrl('edit', ['record' => $copy]));
        });
    }

    public static function deleteAction(): DeleteAction
    {
        return DeleteAction::make()->hidden(fn (Newsletter $record) => $record->status === NewsletterStatus::Sending)->modalHeading('Bülten silinsin mi?')->modalDescription('Çöp kutusuna taşınır, 30 gün içinde geri yüklenebilir.');
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListNewsletters::route('/'), 'create' => Pages\CreateNewsletter::route('/ekle'), 'edit' => Pages\EditNewsletter::route('/{record}')];
    }
}
