<?php

namespace App\Models;

use App\Models\Concerns\HasLocales;
use App\Models\Concerns\RecordsActivity;
use App\Models\Concerns\Trashable;
use App\Support\MediaStore;
use App\Support\Settings;
use Database\Factories\MediaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

// Dosya yolu ve türü yalnız MediaStore tarafından yazılır
#[Fillable(['name', 'alt'])]
class Media extends Model
{
    /** @use HasFactory<MediaFactory> */
    use HasFactory, HasLocales, RecordsActivity, Trashable;

    protected $casts = ['alt' => 'array', 'sizes' => 'array'];

    protected static function booted(): void
    {
        static::forceDeleted(fn (Media $media) => Storage::disk(MediaStore::DISK)->deleteDirectory("medya/{$media->folder}"));
    }

    /** İstenen genişliğe yeten en küçük boy; yoksa asıl dosya */
    public function url(?int $width = null): string
    {
        $file = $this->file;

        if ($width) {
            foreach ($this->sizes ?? [] as $size => $name) {
                if ($size >= $width) {
                    $file = $name;
                    break;
                }
            }
        }

        return Storage::disk(MediaStore::DISK)->url("medya/{$this->folder}/{$file}");
    }

    /** @return list<string> Görselin kullanıldığı yerler; boş değilse silinemez */
    public function usages(): array
    {
        $settings = array_filter(['site.logo', 'site.favicon', 'preview.watermark_image'], fn ($key) => (int) Settings::get($key) === $this->getKey());
        $id = $this->getKey();
        $editions = Edition::with('book')->where(fn ($q) => $q->where('front_id', $id)->orWhere('back_id', $id)->orWhere('spine_id', $id))->limit(5)->get();

        return [
            ...array_values(array_map(fn ($key) => config('ayarlar')[$key]['label'], $settings)),
            ...$editions->map->activityTitle()->all(),
            ...BookSet::where('cover_id', $id)->limit(5)->pluck('name')->map(fn ($name) => "{$name} (set)")->all(),
        ];
    }

    public static function activityNoun(): string
    {
        return 'görseli';
    }

    public static function activityFields(): array
    {
        return ['name' => 'Ad', 'alt' => 'Açıklama'];
    }

    public static function trashLabel(): string
    {
        return 'Görsel';
    }
}
