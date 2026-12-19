<?php

namespace App\Filament\Resources\Media\Pages;

use App\Filament\Resources\Media\MediaResource;
use App\Models\Media;
use App\Support\MediaStore;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Validation\ValidationException;

class ManageMedia extends ManageRecords
{
    protected static string $resource = MediaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('upload')->label('Görsel yükle')->icon(Heroicon::OutlinedArrowUpTray)->visible(fn () => auth()->user()->can('create', Media::class))
                ->modalSubmitActionLabel('Yükle')
                ->schema([
                    FileUpload::make('files')->label('Görseller')->multiple()->maxFiles(20)->panelLayout('grid')->imagePreviewHeight('120')->storeFiles(false)->required()
                        ->acceptedFileTypes(MediaStore::MIMES)->maxSize(MediaStore::MAX_MB * 1024)
                        ->helperText('JPG, PNG, WebP, AVIF ya da SVG. Dosya başına en fazla '.MediaStore::MAX_MB.' MB. Boyutlar otomatik küçültülür.'),
                ])
                ->action(function (array $data) {
                    $added = $same = 0;
                    $errors = [];

                    foreach ($data['files'] as $file) {
                        try {
                            $media = MediaStore::store($file->getRealPath(), $file->getClientOriginalName());
                            $media->wasRecentlyCreated ? $added++ : $same++;
                        } catch (ValidationException $e) {
                            $errors[] = e($file->getClientOriginalName().': '.$e->validator->errors()->first());
                        }
                    }

                    $body = collect([$same ? "{$same} görsel zaten kayıtlıydı." : null, ...$errors])->filter()->implode('<br>');
                    $note = Notification::make()->title($added ? "{$added} görsel eklendi" : 'Yeni görsel eklenmedi')->body($body ?: null);
                    ($errors ? $note->danger()->persistent() : $note->success())->send();
                }),
        ];
    }
}
