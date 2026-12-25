<?php

namespace App\Filament\Pages;

use App\Filament\Support\OwnPassword;
use App\Mail\SiteMail;
use App\Models\MailAccount;
use App\Support\Activity;
use App\Support\Postman;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Components\Attributes\Exposed;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Throwable;
use UnitEnum;

/** E-posta gönderim hesapları: yalnız süper yönetici. Kayıtlı şifre ekrana hiç gönderilmez. */
class MailSettings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    protected static string|UnitEnum|null $navigationGroup = 'Yönetim';

    protected static ?int $navigationSort = 5;

    protected static ?string $title = 'E-posta ayarları';

    protected static ?string $slug = 'e-posta-ayarlari';

    private const FIELDS = ['host', 'port', 'encryption', 'username', 'from_address', 'from_name', 'reply_to', 'per_hour'];

    /** Bilinen hizmetlerin gönderim adresleri */
    private const PRESETS = [
        'yandex' => ['Yandex Mail (kurumsal)', 'smtp.yandex.com', 465, 'ssl'], 'google' => ['Google Workspace ya da Gmail', 'smtp.gmail.com', 465, 'ssl'],
        'microsoft' => ['Microsoft 365', 'smtp.office365.com', 587, 'tls'], 'hostinger' => ['Hostinger', 'smtp.hostinger.com', 465, 'ssl'],
    ];

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return Gate::allows('super');
    }

    public function mount(): void
    {
        $this->form->fill(MailAccount::all()->mapWithKeys(fn (MailAccount $a) => [$a->kind => $a->only([...self::FIELDS, 'use_notice'])])->all());
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Callout::make('E-postalar şu an gerçekten gönderilmiyor')->warning()->visible(fn () => Postman::pretending(Postman::NOTICE))
                ->description('Bu, geliştirme bilgisayarı. Hesap girilene kadar e-postalar yalnız kayıt dosyasına yazılır. Hesabı girip kaydedince gerçek gönderim başlar.'),
            Section::make('Bildirim hesabı')->description('Form bildirimleri, otomatik cevaplar ve şifre yenileme e-postaları bu hesaptan gider.')->columns(2)->schema($this->fields('bildirim')),
            Section::make('Bülten hesabı')->description('Bülteni ayrı bir hesaptan göndermek, bildirimlerin istenmeyen klasörüne düşmesini önler.')->columns(2)->schema([
                Toggle::make('bulten.use_notice')->label('Bülten de bildirim hesabından gitsin')->live()->columnSpanFull(),
                ...$this->fields('bulten'),
            ]),
            OwnPassword::field(),
        ]);
    }

    /** @return list<mixed> */
    private function fields(string $kind): array
    {
        $shown = fn (Get $get) => $kind !== 'bulten' || ! $get('bulten.use_notice');
        $filled = fn (Get $get) => $shown($get) && filled($get("{$kind}.host"));
        $saved = fn () => filled(MailAccount::where('kind', $kind)->first()?->password);

        return array_map(fn ($field) => $field->visible($shown), [
            Callout::make(fn () => ($a = MailAccount::where('kind', $kind)->first())?->last_error ? 'Son gönderim başarısız oldu' : 'Çalışıyor')
                ->description(fn () => ($a = MailAccount::where('kind', $kind)->first())?->last_error ?: "Son e-posta {$a?->last_ok_at?->timezone(config('app.timezone'))->format('d.m.Y H:i')} tarihinde gitti.")
                ->status(fn () => MailAccount::where('kind', $kind)->value('last_error') ? 'danger' : 'success')->columnSpanFull()
                ->hidden(fn () => ! MailAccount::where('kind', $kind)->where(fn ($q) => $q->whereNotNull('last_error')->orWhereNotNull('last_ok_at'))->exists()),
            Select::make("{$kind}.hazir")->label('E-posta hizmeti')->options(array_map(fn ($p) => $p[0], self::PRESETS))->placeholder('Seçince aşağısı kendiliğinden dolar')->live()->dehydrated(false)->columnSpanFull()
                ->afterStateUpdated(function (?string $state, Set $set) use ($kind) {
                    if ($preset = self::PRESETS[$state] ?? null) {
                        [, $host, $port, $encryption] = $preset;
                        $set("{$kind}.host", $host);
                        $set("{$kind}.port", $port);
                        $set("{$kind}.encryption", $encryption);
                    }
                }),
            TextInput::make("{$kind}.host")->label('Sunucu')->maxLength(190)->regex('/^[a-z0-9.\-]+$/i')->validationMessages(['regex' => 'Yalnız sunucu adını yazın. Örnek: smtp.yandex.com'])->placeholder('smtp.yandex.com')->live(onBlur: true),
            TextInput::make("{$kind}.port")->label('Port')->integer()->minValue(1)->maxValue(65535)->default(465)->required($filled),
            Select::make("{$kind}.encryption")->label('Şifreleme')->options(MailAccount::ENCRYPTIONS)->default('ssl')->selectablePlaceholder(false)->required($filled),
            TextInput::make("{$kind}.username")->label('Kullanıcı adı')->maxLength(190)->autocomplete('off')->helperText('Genelde e-posta adresinin tamamı.'),
            TextInput::make("{$kind}.password")->label('Şifre')->password()->revealable()->maxLength(400)->autocomplete('new-password')
                ->placeholder(fn () => $saved() ? 'Kayıtlı' : null)
                ->helperText(fn () => $saved() ? 'Kayıtlı şifre burada gösterilmez. Değiştirmeyecekseniz boş bırakın.' : 'Yandex ve Google hesabında kendi şifreniz değil, hesap ayarlarından alacağınız “uygulama şifresi” yazılır.'),
            TextInput::make("{$kind}.from_address")->label('Gönderen adresi')->email()->maxLength(190)->required($filled)->placeholder('bilgi@destekcocuk.com')->helperText('Alıcının göreceği adres. Yukarıdaki hesaba ait olmalı.'),
            TextInput::make("{$kind}.from_name")->label('Gönderen adı')->maxLength(120)->helperText('Boşsa sitenin adı yazar.'),
            TextInput::make("{$kind}.reply_to")->label('Yanıtlar nereye gelsin?')->email()->maxLength(190)->helperText('Boşsa gönderen adresine gelir.'),
            ...($kind === 'bulten' ? [TextInput::make('bulten.per_hour')->label('Saatte en çok kaç bülten gitsin?')->integer()->minValue(10)->maxValue(20000)->default(100)->required($filled)->helperText('Hizmetin sınırını aşmayın. Yandex ve Google günde birkaç yüz e-postaya izin verir.')] : []),
        ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])->id('form')->livewireSubmitHandler('save')->footer([
                Actions::make([Action::make('save')->label('Kaydet')->submit('save')->keyBindings(['mod+s'])]),
            ]),
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('deneme')->label('Deneme e-postası gönder')->icon(Heroicon::OutlinedPaperAirplane)->color('gray')
                ->modalDescription('Kayıtlı ayarla gönderilir. Değişiklik yaptıysanız önce kaydedin.')->modalSubmitActionLabel('Gönder')
                ->schema([
                    Select::make('kind')->label('Hangi hesaptan')->options(MailAccount::KINDS)->default('bildirim')->required()->selectablePlaceholder(false),
                    TextInput::make('to')->label('Kime')->email()->required()->maxLength(190)->default(fn () => auth()->user()->email),
                ])
                ->action(fn (array $data) => $this->test($data['kind'], $data['to'])),
        ];
    }

    private function test(string $kind, string $to): void
    {
        Gate::authorize('super');
        if (! RateLimiter::attempt('posta-deneme:'.auth()->id(), 10, fn () => true, 600)) {
            Notification::make()->warning()->title('Çok sık denediniz')->body('On dakika sonra yeniden deneyin.')->send();

            return;
        }

        try {
            Postman::send($kind, $to, new SiteMail('Deneme e-postası', [['baslik', 'E-posta ayarları çalışıyor'], ['yazi', 'Bu e-postayı yönetim panelindeki “Deneme e-postası gönder” düğmesi gönderdi.']]));
        } catch (Throwable $e) {
            report($e);
            Notification::make()->danger()->title('Gönderilemedi')->body(Postman::explain($e))->persistent()->send();

            return;
        }

        Postman::pretending($kind)
            ? Notification::make()->warning()->title('Gerçek e-posta gönderilmedi')->body('Hesap girilmediği için e-posta yalnız kayıt dosyasına yazıldı.')->persistent()->send()
            : Notification::make()->success()->title('Gönderildi')->body("{$to} adresine bakın. Gelmediyse istenmeyen klasörünü de kontrol edin.")->send();
    }

    #[Exposed]
    public function save(): void
    {
        Gate::authorize('super');
        $state = $this->form->getState();

        DB::transaction(function () use ($state) {
            foreach (MailAccount::lockForUpdate()->get() as $account) {
                $values = array_filter($state[$account->kind] ?? [], fn ($key) => in_array($key, [...self::FIELDS, 'use_notice'], true), ARRAY_FILTER_USE_KEY);
                $password = $state[$account->kind]['password'] ?? null;
                $account->fill($values);

                // Kayıtlı şifre, yazılmadan başka bir sunucuya gönderilmesin
                if (blank($password) && filled($account->password) && filled($account->host) && $account->isDirty(['host', 'username'])) {
                    throw ValidationException::withMessages(["data.{$account->kind}.password" => 'Sunucu ya da kullanıcı adı değişince şifreyi de yeniden yazın.']);
                }
                if (blank($account->host) && ! $account->use_notice) {
                    $account->password = null;
                } elseif (filled($password)) {
                    $account->password = $password;
                }

                $changed = $account->isDirty('password') && filled($password);
                if ($account->isDirty()) {
                    $account->forceFill(['last_error' => null, 'last_error_at' => null, 'last_ok_at' => null])->save();
                }
                if ($changed) {
                    Activity::write('updated', "{$account->activityTitle()} şifresini değiştirdi", $account);
                }
            }
        });

        $this->mount();
        Notification::make()->success()->title('Kaydedildi')->body('Çalıştığını görmek için “Deneme e-postası gönder” düğmesini kullanın.')->send();
    }
}
