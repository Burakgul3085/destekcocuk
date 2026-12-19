<?php

namespace App\Filament\Pages;

use App\Support\Settings;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Schema;
use Filament\Support\Components\Attributes\Exposed;
use Illuminate\Support\Arr;

/** Ayar ekranlarının ortak parçası. Alt sınıf yalnız alanları ve hangi ayarları kaydettiğini söyler. */
abstract class SettingsPage extends Page
{
    /** @var array<string, mixed>|null */
    public ?array $data = [];

    /** @return list<string> config/ayarlar.php anahtarları */
    abstract protected static function keys(): array;

    /** Günlük cümlesi: "Ayşe, {tema ayarlarını} güncelledi." */
    abstract protected static function activityName(): string;

    /** @param array<string, mixed> $state */
    protected function beforeSave(array $state): array
    {
        return $state;
    }

    /** @return string Kaydedildi bildiriminin altındaki cümle */
    protected function afterSave(): string
    {
        return 'Değişiklik sitede hemen görünür.';
    }

    public function mount(): void
    {
        $this->form->fill(Arr::undot(array_map(fn ($key) => Settings::get($key), array_combine(static::keys(), static::keys()))));
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])->id('form')->livewireSubmitHandler('save')->footer([
                Actions::make([Action::make('save')->label('Kaydet')->submit('save')->keyBindings(['mod+s'])]),
            ]),
        ]);
    }

    #[Exposed]
    public function save(): void
    {
        $state = $this->beforeSave($this->form->getState());

        Settings::save(array_map(fn ($key) => data_get($state, $key), array_combine(static::keys(), static::keys())), static::activityName());
        Notification::make()->success()->title('Kaydedildi')->body($this->afterSave())->send();
    }
}
