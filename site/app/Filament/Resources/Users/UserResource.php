<?php

namespace App\Filament\Resources\Users;

use App\Enums\Role;
use App\Filament\Support\OwnPassword;
use App\Models\User;
use App\Support\Activity;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use SensitiveParameter;
use UnitEnum;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|UnitEnum|null $navigationGroup = 'Yönetim';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'yönetici';

    protected static ?string $pluralModelLabel = 'yöneticiler';

    protected static ?string $navigationLabel = 'Yöneticiler';

    protected static ?string $slug = 'yoneticiler';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Ad soyad')->required()->maxLength(120),
            TextInput::make('email')->label('E-posta')->email()->required()->maxLength(190)->unique(ignoreRecord: true)
                ->validationMessages(['unique' => 'Bu e-posta başka bir yöneticide kayıtlı. Çöp kutusuna da bakın.']),
            Select::make('role')->label('Yetki')->options(Role::class)->default(Role::Admin)->required()->selectablePlaceholder(false)
                ->helperText('Süper yönetici ayrıca yöneticileri, işlem günlüğünü ve kalıcı silmeyi yönetir.'),
            Toggle::make('is_active')->label('Hesap açık')->default(true)->inline(false)->helperText('Kapatınca bu kişi panele hemen giremez olur.'),
            TextInput::make('password')->label(fn (string $operation) => $operation === 'create' ? 'Geçici şifre' : 'Yeni geçici şifre')
                ->password()->revealable()->autocomplete('new-password')->rule(Password::default())->required(fn (string $operation) => $operation === 'create')
                ->dehydrated(fn (?string $state) => filled($state))->columnSpanFull()
                ->helperText(fn (string $operation) => ($operation === 'create' ? '' : 'Değiştirmek istemiyorsanız boş bırakın. ').'En az 12 karakter, harf ve rakam; ad, e-posta ve kolay tahmin edilen sözler olmaz. Kişi ilk girişinde kendi şifresini belirler.'),
            OwnPassword::field(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Ad soyad')->searchable()->sortable()->weight('bold'),
                TextColumn::make('email')->label('E-posta')->searchable(),
                TextColumn::make('role')->label('Yetki')->badge(),
                IconColumn::make('is_active')->label('Hesap')->boolean(),
                IconColumn::make('two_factor')->label('İki adımlı giriş')->boolean()->state(fn (User $record) => filled($record->app_authentication_secret)),
                TextColumn::make('last_login_at')->label('Son giriş')->since()->dateTimeTooltip('d.m.Y H:i')->placeholder('Henüz girmedi')->sortable(),
            ])
            ->defaultSort('name')
            ->recordActions([
                EditAction::make()->using(fn (User $record, array $data) => self::persist($record, $data)),
                ActionGroup::make([
                    Action::make('resetTwoFactor')->label('İki adımlı girişi sıfırla')->icon(Heroicon::OutlinedDevicePhoneMobile)
                        ->visible(fn (User $record) => filled($record->app_authentication_secret))->authorize('update')
                        ->requiresConfirmation()->modalDescription('Kişi telefonunu kaybettiyse kullanın. Yeniden kurana kadar hesabı yalnız şifreyle korunur.')->schema([OwnPassword::field()])
                        ->action(function (User $record) {
                            $record->forceFill(['app_authentication_secret' => null, 'app_authentication_recovery_codes' => null, 'remember_token' => Str::random(60)])->save();
                            Activity::write('updated', "“{$record->name}” adlı yöneticinin iki adımlı girişini sıfırladı", $record);
                            Notification::make()->success()->title('İki adımlı giriş sıfırlandı')->send();
                        }),
                    DeleteAction::make()->modalHeading(fn ($record) => '“'.$record->name.'” silinsin mi?')->modalDescription('Hesap çöp kutusuna taşınır, 30 gün içinde geri yüklenebilir.')->schema([OwnPassword::field()])
                        ->using(fn (User $record) => self::guarded(fn () => $record->delete())),
                ]),
            ]);
    }

    /** @param array<string, mixed> $data */
    public static function persist(User $user, #[SensitiveParameter] array $data): User
    {
        $user->fill(['name' => $data['name'], 'email' => $data['email']]);
        $user->forceFill(['role' => $data['role'], 'is_active' => $data['is_active']]);

        if (filled($data['password'] ?? null)) {
            $user->forceFill(['password' => $data['password'], 'must_change_password' => ! $user->is(auth()->user()), 'remember_token' => Str::random(60)]);
        }

        $passwordChanged = $user->exists && $user->isDirty('password');
        self::guarded(fn () => $user->save());

        if ($passwordChanged) {
            Activity::write('updated', "“{$user->name}” adlı yöneticinin şifresini yeniledi", $user);
        }

        return $user;
    }

    /** Modeldeki "son süper yönetici" kuralına takılınca okunur uyarı gösterir. */
    private static function guarded(callable $work): mixed
    {
        try {
            return $work();
        } catch (ValidationException $e) {
            Notification::make()->danger()->title($e->validator->errors()->first())->send();
            throw $e;
        }
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageUsers::route('/')];
    }
}
