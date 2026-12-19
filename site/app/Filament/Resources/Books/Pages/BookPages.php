<?php

namespace App\Filament\Resources\Books\Pages;

use App\Filament\Resources\Books\BookResource;
use App\Models\Edition;
use App\Models\PreviewPage;
use App\Support\Activity;
use App\Support\MediaStore;
use App\Support\PageStore;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Support\Components\Attributes\Exposed;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Renderless;
use Livewire\Attributes\Url;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/** Baskının kapakları ve sitede çevrilen iç sayfaları. PDF tarayıcıda resme çevrilir, sunucuya yalnız resim gelir. */
class BookPages extends Page
{
    use InteractsWithRecord;

    private const SIDES = ['front' => 'ön kapak', 'spine' => 'sırt', 'back' => 'arka kapak'];

    protected static string $resource = BookResource::class;

    protected string $view = 'filament.kapak-sayfa';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $navigationLabel = 'Kapak ve sayfalar';

    protected static ?string $breadcrumb = 'Kapak ve sayfalar';

    #[Url(as: 'baski')]
    public ?int $editionId = null;

    public mixed $upload = null;

    #[Locked]
    public int $added = 0;

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        Gate::authorize('update', $this->record);
    }

    public function getTitle(): string
    {
        return $this->getRecord()->title;
    }

    protected function getHeaderActions(): array
    {
        return [BookResource::openAction()->record($this->getRecord())];
    }

    /** Adres çubuğundan başka kitabın baskısı seçilemez */
    #[Computed]
    public function edition(): ?Edition
    {
        $all = $this->getRecord()->editions()->with(['front', 'back', 'spine', 'pages'])->get();

        return $all->firstWhere('id', $this->editionId) ?? $all->first();
    }

    public function isFileUploadForSchemaComponent(string $name): bool
    {
        return $name === 'upload';
    }

    /** @return array{hata?: string} */
    #[Exposed, Renderless]
    public function addPage(): array
    {
        return $this->receive(function (Edition $edition, TemporaryUploadedFile $file) {
            PageStore::store($edition, $file->getRealPath());
            $this->added++;
        });
    }

    /** @return array{hata?: string} */
    #[Exposed, Renderless]
    public function setCover(string $side): array
    {
        abort_unless(isset(self::SIDES[$side]), 404);

        return $this->receive(function (Edition $edition, TemporaryUploadedFile $file) use ($side) {
            $edition->update(["{$side}_id" => MediaStore::store($file->getRealPath(), $edition->activityTitle().' ('.self::SIDES[$side].').webp')->getKey()]);
        });
    }

    /** Yükleme bitince: günlüğe tek cümle yazılır, ekran yenilenir */
    #[Exposed]
    public function finish(): void
    {
        if ($this->added && $this->edition) {
            Activity::write('updated', "“{$this->edition->activityTitle()}” baskısına {$this->added} önizleme sayfası ekledi", $this->edition);
            Notification::make()->success()->title("{$this->added} sayfa eklendi")->send();
        }
        $this->added = 0;
    }

    /** @param array<int|string> $ids */
    #[Exposed]
    public function sortPages(array $ids): void
    {
        $edition = $this->editable();
        $pages = $edition->pages->keyBy('id');
        $order = array_values(array_intersect(array_map(intval(...), $ids), $pages->keys()->all()));

        // Listede olmayan sayfa (başka pencerede eklenmiş olabilir) sona kalır
        DB::transaction(function () use ($pages, $order) {
            foreach ([...$order, ...$pages->keys()->diff($order)] as $i => $id) {
                $pages[$id]->update(['sort' => $i + 1]);
            }
        });
        unset($this->edition);
    }

    #[Exposed]
    public function movePage(int $id, int $by): void
    {
        $ids = $this->editable()->pages->modelKeys();
        $from = array_search($id, $ids, true);
        $to = $from === false ? null : $from + ($by < 0 ? -1 : 1);

        if ($to !== null && isset($ids[$to])) {
            [$ids[$from], $ids[$to]] = [$ids[$to], $ids[$from]];
            $this->sortPages($ids);
        }
    }

    #[Exposed]
    public function togglePreview(): void
    {
        $edition = $this->editable();
        $edition->update(['preview_enabled' => ! $edition->preview_enabled]);
    }

    public function deletePageAction(): Action
    {
        return Action::make('deletePage')->label('Sayfayı sil')->icon(Heroicon::OutlinedTrash)->iconButton()->color('danger')->size('sm')
            ->requiresConfirmation()->modalSubmitActionLabel('Sil')->modalHeading('Bu sayfa silinsin mi?')->modalDescription('Önizleme sayfaları çöp kutusuna gitmez, geri getirmek için yeniden yüklemeniz gerekir.')
            ->action(function (array $arguments) {
                $this->editable()->pages->find((int) ($arguments['id'] ?? 0))?->delete();
                $this->logRemoval(1);
            });
    }

    public function clearPagesAction(): Action
    {
        return Action::make('clearPages')->label('Bütün sayfaları sil')->icon(Heroicon::OutlinedTrash)->color('danger')->outlined()
            ->requiresConfirmation()->modalSubmitActionLabel('Hepsini sil')->modalHeading('Bütün önizleme sayfaları silinsin mi?')->modalDescription('Çöp kutusuna gitmez, geri getirmek için yeniden yüklemeniz gerekir.')
            ->action(function () {
                $pages = $this->editable()->pages;
                $pages->each(fn (PreviewPage $page) => $page->delete());
                $this->logRemoval($pages->count());
            });
    }

    private function logRemoval(int $count): void
    {
        Activity::write('updated', "“{$this->edition->activityTitle()}” baskısından {$count} önizleme sayfası sildi", $this->edition);
        unset($this->edition);
        Notification::make()->success()->title("{$count} sayfa silindi")->send();
    }

    private function editable(): Edition
    {
        $edition = $this->edition;
        abort_unless((bool) $edition, 404);
        Gate::authorize('update', $edition);

        return $edition;
    }

    /** Hata, yükleme penceresinde gösterilmek üzere yazı olarak döner */
    private function receive(callable $save): array
    {
        $edition = $this->editable();
        $file = $this->upload;
        $this->upload = null;

        if (! $file instanceof TemporaryUploadedFile) {
            return ['hata' => 'Dosya sunucuya ulaşmadı. Yeniden deneyin.'];
        }

        try {
            $save($edition, $file);

            return [];
        } catch (ValidationException $e) {
            return ['hata' => $e->validator->errors()->first()];
        } finally {
            rescue(fn () => $file->delete(), report: false);
            unset($this->edition);
        }
    }
}
