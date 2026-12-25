<?php

namespace App\Filament\Resources\Posts\Pages;

use App\Filament\Resources\PostCategories\PostCategoryResource;
use App\Filament\Resources\Posts\PostResource;
use App\Support\BlogImport;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use RuntimeException;

class ListPosts extends ListRecords
{
    protected static string $resource = PostResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('import')->label('Eski blogdan aktar')->icon(Heroicon::OutlinedArrowDownTray)->color('gray')->visible(fn () => PostResource::canCreate())
                ->modalHeading('Eski blogdan yazı aktar')->modalSubmitActionLabel('Aktar')
                ->modalDescription('Destek Dükkan ya da Destek Medya Grubu blogundaki yazının adresini yapıştırın. Yazı başlığı, tarihi, kapak görseli, metni ve görselleriyle birlikte taslak olarak eklenir. Yayınlamadan önce bakıp düzeltebilirsiniz.')
                ->schema([
                    Textarea::make('urls')->label('Yazıların adresleri')->rows(5)->required()->placeholder('https://destekdukkan.com/blog/yazinin-adi')
                        ->helperText('Her satıra bir adres. Bir seferde en çok 10 yazı.')
                        ->rule(fn () => function (string $attribute, $value, $fail) {
                            $lines = $this->lines((string) $value);
                            if (count($lines) > 10) {
                                $fail('Bir seferde en çok 10 adres yazın.');
                            } elseif ($wrong = array_filter($lines, fn ($l) => ! BlogImport::allowed($l))) {
                                $fail('Yalnız '.implode(' ve ', BlogImport::HOSTS).' adresleri aktarılabilir: '.reset($wrong));
                            }
                        }),
                ])
                ->action(function (array $data) {
                    [$done, $errors, $warnings] = [[], [], []];
                    foreach ($this->lines($data['urls']) as $url) {
                        $import = new BlogImport;
                        try {
                            $done[] = '“'.$import->import($url)->activityTitle().'”';
                            $warnings = [...$warnings, ...$import->warnings];
                        } catch (RuntimeException $e) {
                            $errors[] = $url.': '.$e->getMessage();
                        }
                    }
                    if ($done) {
                        Notification::make()->success()->title(count($done).' yazı taslak olarak eklendi')->persistent()
                            ->body(implode(', ', $done).'. Listede “Taslak” olarak görünürler; açıp bakın, uygunsa yayınlayın.'.($warnings ? ' İndirilemeyen görsel: '.implode(', ', array_unique($warnings)).'.' : ''))->send();
                    }
                    if ($errors) {
                        Notification::make()->danger()->title(count($errors).' adres aktarılamadı')->body(implode("\n", $errors))->persistent()->send();
                    }
                }),
            Action::make('categories')->label('Kategoriler')->icon(Heroicon::OutlinedTag)->color('gray')->url(PostCategoryResource::getUrl()),
            CreateAction::make()->label('Yazı ekle'),
        ];
    }

    /** @return list<string> */
    private function lines(string $value): array
    {
        return array_values(array_unique(array_filter(array_map('trim', preg_split('/\R/', $value)))));
    }
}
