<?php

namespace App\Models;

use App\Models\Concerns\HasLocales;
use App\Models\Concerns\RecordsActivity;
use App\Models\Concerns\Translates;
use App\Models\Concerns\Trashable;
use App\Support\MediaStore;
use App\Support\Scene;
use App\Support\Settings;
use Database\Factories\MediaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

// Dosya yolu ve türü yalnız MediaStore tarafından yazılır
#[Fillable(['name', 'alt', 'credit', 'credit_url'])]
class Media extends Model
{
    /** @use HasFactory<MediaFactory> */
    use HasFactory, HasLocales, RecordsActivity, Translates, Trashable;

    protected $casts = ['alt' => 'array', 'sizes' => 'array'];

    public static function translatable(): array
    {
        return ['alt'];
    }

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

        // Bölümlü içeriklerde görsel numarası kaydın içinde durur
        $inside = fn (string $column) => ["cast({$column} as char) regexp ?", ['"media_id": "?'.$id.'"?[,}]']];
        $titles = fn ($query, string $column, string $kind) => $query->whereRaw(...$inside($column))->limit(5)->get()->map(fn ($m) => "{$m->activityTitle()} ({$kind})")->all();
        $brands = collect(Settings::get('footer.brands'))->contains(fn ($b) => (int) ($b['media_id'] ?? 0) === $id);

        $bulk = (bool) preg_match('/"media_id":"?'.$id.'"?[,}]/', json_encode(Settings::get('bulk.body')));
        $map = collect(Settings::get('contact.addresses'))->contains(fn ($a) => (int) ($a['media_id'] ?? 0) === $id);

        return [
            ...$titles(Newsletter::query(), 'body', 'bülten'), ...($bulk ? ['Toplu alım sayfası'] : []), ...($map ? ['İletişim sayfası'] : []),
            ...$titles(Post::query(), 'body', 'blog yazısı'), ...$titles(Page::query(), 'body', 'sayfa'), ...$titles(HomeSection::query(), 'data', 'ana sayfa'),
            ...Post::where('cover_id', $id)->limit(5)->get()->map(fn ($p) => "{$p->activityTitle()} (blog yazısı)")->all(),
            ...Person::where('photo_id', $id)->limit(5)->pluck('name')->all(),
            ...(str_contains(json_encode(Scene::data(), JSON_UNESCAPED_SLASHES), "\"medya:{$id}\"") ? ['Ana sayfa: üst sahne'] : []),
            ...($brands ? ['Grup markaları'] : []),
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
        return ['name' => 'Ad', 'alt' => 'Açıklama', 'credit' => 'Fotoğrafçı', 'credit_url' => 'Fotoğrafın kaynağı'];
    }

    public static function trashLabel(): string
    {
        return 'Görsel';
    }
}
