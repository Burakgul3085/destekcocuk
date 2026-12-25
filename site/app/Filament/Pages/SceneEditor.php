<?php

namespace App\Filament\Pages;

use App\Models\Media;
use App\Models\SceneVersion;
use App\Support\Catalog;
use App\Support\Links;
use App\Support\MediaStore;
use App\Support\Scene;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Components\Attributes\Exposed;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Renderless;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use UnitEnum;

/**
 * Ana sayfadaki açılan kitabın canlı düzenleyicisi (resources/js/panel-sahne.js).
 * Sahne tarayıcıda değişir; kaydedince ilk kareleriyle birlikte tek seferde gelir ve burada baştan denetlenir.
 */
class SceneEditor extends Page
{
    private const MAX_JSON = 400_000;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static string|UnitEnum|null $navigationGroup = 'Sayfalar ve blog';

    protected static ?int $navigationSort = 1;

    protected static ?string $title = 'Ana sayfa: üst sahne';

    protected static ?string $slug = 'sahne';

    protected string $view = 'filament.sahne';

    protected Width|string|null $maxContentWidth = Width::Full;

    public array $kareler = [];

    public mixed $resim = null;

    public function isFileUploadForSchemaComponent(string $name): bool
    {
        return $name === 'resim' || in_array($name, array_map(fn ($p) => "kareler.{$p}", Scene::POSTERS), true);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('ilkHal')->label('Hazır sahneye dön')->color('gray')->icon(Heroicon::OutlinedArrowUturnLeft)->requiresConfirmation()->modalHeading('Siteyle gelen sahneye dönülsün mü?')
                ->modalDescription('Şu anki hâl aşağıdaki listede kalır, isterseniz ona geri dönebilirsiniz.')->modalSubmitActionLabel('Dön')
                ->action(function () {
                    Scene::restoreDefault();
                    $this->reload('Hazır sahne sitede');
                }),
        ];
    }

    /** @return array<string, mixed> Düzenleyicinin ihtiyaç duyduğu her şey */
    public function settings(): array
    {
        $data = Scene::data();
        $pictures = collect(Scene::library())->mapWithKeys(fn ($p, $key) => ["hazir:{$key}" => ['ad' => $p['ad'], 'grup' => $p['grup']] + Scene::picture("hazir:{$key}")]);
        preg_match_all('/"medya:(\d+)"/', json_encode($data), $used);
        $media = Media::whereNotNull('width')->latest('id')->limit(200)->get()->merge(Media::findMany($used[1]));
        $default = json_decode(file_get_contents(resource_path('sahne/varsayilan.json')), true);

        return [
            'veri' => $data, 'surum' => Scene::current()?->id, 'gorseller' => $pictures->union($media->mapWithKeys(fn (Media $m) => ["medya:{$m->id}" => self::describe($m)])->filter())->all(),
            'hedefler' => Links::options(['yas-sira']), 'yaslar' => array_values(Catalog::options()['yas']), 'simgeler' => Scene::ICONS, 'enCok' => ['sayfa' => Scene::MAX_PAGES, 'parca' => Scene::MAX_PIECES],
            'renkler' => [...array_map(fn ($p, $name) => ['ad' => $name] + array_intersect_key($p, ['gece' => 0, 'koyu' => 0, 'renk' => 0]), $default['sayfalar'], ['Yeşil vadi', 'Sonbahar', 'Gece denizi']), ...json_decode(file_get_contents(resource_path('sahne/renkler.json')), true)],
        ];
    }

    /** @return Collection<int, SceneVersion> */
    public function versions(): Collection
    {
        return SceneVersion::latest('id')->limit(20)->get(['id', 'user_name', 'created_at']);
    }

    /** Yüklenen görsel kütüphaneye girer ve sahnede kullanılabilir @return array<string, mixed> */
    #[Exposed, Renderless]
    public function addPicture(): array
    {
        Gate::authorize('create', Media::class);
        $file = $this->resim;
        $this->resim = null;
        if (! $file instanceof TemporaryUploadedFile) {
            return ['hata' => 'Dosya sunucuya ulaşmadı. Yeniden deneyin.'];
        }

        try {
            $media = MediaStore::store($file->getRealPath(), $file->getClientOriginalName());

            return ($picture = self::describe($media)) ? ['g' => "medya:{$media->id}", 'bilgi' => $picture] : ['hata' => 'Bu dosya sahnede kullanılamaz. Saydam zeminli PNG ya da WebP yükleyin.'];
        } catch (ValidationException $e) {
            return ['hata' => $e->validator->errors()->first()];
        } finally {
            rescue(fn () => $file->delete(), report: false);
        }
    }

    /** @return array{hata?: string, surum?: int} */
    #[Exposed]
    public function store(string $json, ?int $base): array
    {
        Gate::authorize('create', SceneVersion::class);
        $files = array_filter($this->kareler, fn ($f) => $f instanceof TemporaryUploadedFile);
        $this->kareler = [];

        try {
            $current = Scene::current();
            if ($current && $current->id !== $base) {
                return ['hata' => 'Siz düzenlerken '.($current->user_name ?: 'başka biri').' sahneyi kaydetti. Üstüne yazmamak için kaydedilmedi; sayfayı yenileyip değişikliğinizi yeniden yapın.'];
            }
            $data = strlen($json) <= self::MAX_JSON ? json_decode($json, true, 12) : null;
            if (! is_array($data)) {
                return ['hata' => 'Sahne okunamadı. Sayfayı yenileyip yeniden deneyin.'];
            }
            $version = Scene::save($data, array_map(fn ($f) => $f->getRealPath(), $files));
            Notification::make()->success()->title('Sahne kaydedildi')->body('Sitede hemen görünür.')->send();

            return ['surum' => $version->id];
        } catch (ValidationException $e) {
            return ['hata' => $e->validator->errors()->first()];
        } finally {
            foreach ($files as $file) {
                rescue(fn () => $file->delete(), report: false);
            }
        }
    }

    public function restoreAction(): Action
    {
        return Action::make('restore')->label('Bu hâle dön')->color('gray')->size('sm')->outlined()->requiresConfirmation()->modalHeading('Sahne bu hâline dönsün mü?')
            ->modalDescription('Şu anki hâl de listede kalır. Kaydetmediğiniz değişiklikler gider.')->modalSubmitActionLabel('Dön')
            ->action(function (array $arguments) {
                Scene::restore(SceneVersion::findOrFail((int) ($arguments['id'] ?? 0)));
                $this->reload('Sahne seçtiğiniz hâline döndü');
            });
    }

    private function reload(string $message): void
    {
        Notification::make()->success()->title($message)->send();
        $this->redirect(self::getUrl());
    }

    private static function describe(Media $media): ?array
    {
        $picture = Scene::picture("medya:{$media->id}", $media);

        return $picture ? ['ad' => $media->name, 'grup' => 'Yüklediklerim'] + $picture : null;
    }
}
