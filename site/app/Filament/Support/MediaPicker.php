<?php

namespace App\Filament\Support;

use App\Models\Media;
use App\Support\MediaStore;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rules\Exists;

/** Görsel kütüphanesinden seçtiren, gerekirse yerinde yükleten alan. Değeri görselin numarasıdır. */
class MediaPicker
{
    public static function make(string $name): Select
    {
        return Select::make($name)
            ->allowHtml()
            ->searchable()
            ->searchPrompt('Görselin adını yazın')
            ->noSearchResultsMessage('Bu adla görsel yok')
            ->placeholder('Görsel seçin')
            ->exists(Media::class, 'id', fn (Exists $rule) => $rule->withoutTrashed())
            ->options(fn () => self::list(Media::query()))
            ->getSearchResultsUsing(fn (string $search) => self::list(Media::where('name', 'like', '%'.addcslashes($search, '%_\\').'%')))
            ->getOptionLabelUsing(fn ($value) => ($media = Media::find($value)) ? self::label($media) : null)
            ->createOptionForm([
                FileUpload::make('file')->label('Yeni görsel')->imagePreviewHeight('160')->storeFiles(false)->required()->acceptedFileTypes(MediaStore::MIMES)->maxSize(MediaStore::MAX_MB * 1024),
            ])
            ->createOptionUsing(fn (array $data) => MediaStore::store($data['file']->getRealPath(), $data['file']->getClientOriginalName())->getKey());
    }

    private static function list(Builder $query): array
    {
        return $query->latest('id')->limit(30)->get()->mapWithKeys(fn (Media $m) => [$m->getKey() => self::label($m)])->all();
    }

    private static function label(Media $media): string
    {
        return '<span style="display:flex;align-items:center;gap:.6rem"><img src="'.e($media->url(480)).'" alt="" style="width:44px;height:44px;object-fit:contain;flex:none"><span>'.e($media->name).'</span></span>';
    }
}
