<?php

namespace App\Support;

use App\Models\Edition;
use App\Models\PreviewPage;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use Throwable;

/** Önizleme sayfaları: aslı kapalı klasörde, filigranlı iki boyu sitede */
class PageStore
{
    public const PUBLIC = 'public';

    public const PRIVATE = 'local';

    public const MAX_PAGES = 60;

    private const SIZES = ['buyuk' => 1500, 'kucuk' => 800];

    /** Çift sayfaların bölünmesi ve kırpma yükleme ekranında yapılır; buraya tek sayfa gelir */
    public static function store(Edition $edition, string $path): PreviewPage
    {
        if ($edition->pages()->count() >= self::MAX_PAGES) {
            throw ValidationException::withMessages(['upload' => 'Bir baskıya en fazla '.self::MAX_PAGES.' önizleme sayfası eklenebilir.']);
        }

        $image = MediaStore::decode((string) @file_get_contents($path), 2400);
        $page = new PreviewPage(['sort' => (int) $edition->pages()->max('sort') + 1]);
        $page->forceFill(['edition_id' => $edition->getKey(), 'folder' => (string) Str::ulid(), 'width' => $image->width(), 'height' => $image->height()]);

        try {
            Storage::disk(self::PRIVATE)->put("sayfa/{$page->folder}.webp", (string) $image->toWebp(92));
            self::render($page);
            $page->save();
        } catch (Throwable $e) {
            self::forget($page); // yarım kalan dosya diskte kalmasın
            throw $e;
        }

        return $page;
    }

    /** Filigranlı boyları aslından yeniden üretir (filigran ayarı değişince de çağrılır) */
    public static function render(PreviewPage $page): void
    {
        $manager = new ImageManager(Driver::class);
        $original = $manager->read(Storage::disk(self::PRIVATE)->get("sayfa/{$page->folder}.webp"));

        foreach (self::SIZES as $name => $longest) {
            $image = (clone $original)->scaleDown($longest, $longest);
            Watermark::stamp($image->core()->native());
            Storage::disk(self::PUBLIC)->put("sayfa/{$page->folder}/{$name}.webp", (string) $image->toWebp(82));
        }
    }

    public static function forget(PreviewPage $page): void
    {
        Storage::disk(self::PRIVATE)->delete("sayfa/{$page->folder}.webp");
        Storage::disk(self::PUBLIC)->deleteDirectory("sayfa/{$page->folder}");
    }
}
