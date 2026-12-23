<?php

namespace App\Support;

use App\Models\Media;
use enshrined\svgSanitize\Sanitizer;
use finfo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use Intervention\Image\Interfaces\ImageInterface;
use Throwable;

/**
 * Yüklenen dosya olduğu gibi saklanmaz: gerçek türüne bakılır, resim çözülüp yeniden yazılır.
 * Böylece içine gizlenmiş kod, konum bilgisi gibi fazlalıklar da kaybolur.
 */
class MediaStore
{
    public const DISK = 'public';

    public const MIMES = ['image/jpeg', 'image/png', 'image/webp', 'image/avif', 'image/svg+xml'];

    public const MAX_MB = 25;

    private const MAX_PIXELS = 40_000_000;

    private const LONGEST = 3000;

    private const WIDTHS = [480, 960, 1600];

    private const SPINE = 900;

    public static function store(string $path, string $originalName): Media
    {
        $bytes = @file_get_contents($path);

        if ($bytes === false || $bytes === '') {
            self::fail('Dosya okunamadı. Yeniden yüklemeyi deneyin.');
        }
        if (strlen($bytes) > self::MAX_MB * 1024 * 1024) {
            self::fail('Dosya '.self::MAX_MB.' MB sınırını aşıyor.');
        }

        $hash = hash('sha256', $bytes);
        if ($same = Media::where('hash', $hash)->first()) {
            return $same;
        }

        $mime = (new finfo(FILEINFO_MIME_TYPE))->buffer($bytes);
        $isSvg = in_array($mime, ['image/svg+xml', 'text/xml', 'application/xml', 'text/plain', 'text/html'], true) && preg_match('/<svg[\s>]/i', $bytes);
        $folder = (string) Str::ulid();

        $data = $isSvg ? self::svg($bytes) : self::raster($bytes);

        $disk = Storage::disk(self::DISK);
        try {
            foreach ($data['files'] as $name => $content) {
                if (! $disk->put("medya/{$folder}/{$name}", $content)) {
                    self::fail('Dosya kaydedilemedi. Sunucuda yer kalmamış olabilir.');
                }
            }

            $media = new Media(['name' => Str::limit(pathinfo($originalName, PATHINFO_FILENAME) ?: 'Adsız', 200, '')]);
            $media->forceFill([
                'folder' => $folder, 'file' => $data['file'], 'mime' => $data['mime'], 'size' => strlen($data['files'][$data['file']]),
                'width' => $data['width'], 'height' => $data['height'], 'color' => $data['color'], 'sizes' => $data['sizes'], 'hash' => $hash, 'user_id' => auth()->id(),
            ])->save();

            return $media;
        } catch (Throwable $e) {
            $disk->deleteDirectory("medya/{$folder}");
            throw $e;
        }
    }

    /** Gerçek türüne ve boyutuna bakıp resmi çözer; önizleme sayfaları da bunu kullanır */
    public static function decode(string $bytes, int $longest = self::LONGEST): ImageInterface
    {
        if (! in_array((new finfo(FILEINFO_MIME_TYPE))->buffer($bytes), array_diff(self::MIMES, ['image/svg+xml']), true)) {
            self::fail('Bu dosya türü desteklenmiyor. JPG, PNG, WebP, AVIF ya da SVG yükleyin.');
        }

        $info = @getimagesizefromstring($bytes);
        if (! $info || $info[0] < 1 || $info[1] < 1) {
            self::fail('Dosya bozuk görünüyor, resim olarak açılamadı.');
        }
        if ($info[0] * $info[1] > self::MAX_PIXELS) {
            self::fail("Resim çok büyük ({$info[0]} × {$info[1]}). En fazla 40 megapiksel yükleyebilirsiniz.");
        }

        if (self::memoryLimit() < 768 * 1024 * 1024) {
            ini_set('memory_limit', '768M');
        }

        try {
            return (new ImageManager(Driver::class))->read($bytes)->scaleDown($longest, $longest);
        } catch (Throwable $e) {
            report($e);
            self::fail('Dosya bozuk görünüyor, resim olarak açılamadı.');
        }
    }

    /** E-posta programlarının çoğu WebP açamaz: görselin JPG kopyası ilk istenişte üretilir. SVG için null. */
    public static function forMail(Media $media, int $width = 1064): ?string
    {
        if ($media->mime === 'image/svg+xml') {
            return null;
        }
        $disk = Storage::disk(self::DISK);
        $path = "medya/{$media->folder}/eposta-{$width}.jpg";

        if (! $disk->exists($path)) {
            try {
                $disk->put($path, (string) self::decode((string) $disk->get("medya/{$media->folder}/{$media->file}"))->scaleDown(width: $width)->toJpeg(84));
            } catch (Throwable $e) {
                report($e);

                return null;
            }
        }

        return url($disk->url($path));
    }

    /** Raftaki kitabın sırtı: ince uzun görselin küçük kopyası ilk istenişte üretilir */
    public static function spine(Media $media): string
    {
        if ($media->mime === 'image/svg+xml' || $media->height <= self::SPINE) {
            return $media->url(480);
        }
        $disk = Storage::disk(self::DISK);
        $path = "medya/{$media->folder}/sirt.webp";

        if (! $disk->exists($path)) {
            try {
                $disk->put($path, (string) self::decode((string) $disk->get("medya/{$media->folder}/{$media->file}"))->scaleDown(height: self::SPINE)->toWebp(82));
            } catch (Throwable $e) {
                report($e);

                return $media->url(480);
            }
        }

        return $disk->url($path);
    }

    private static function raster(string $bytes): array
    {
        $image = self::decode($bytes);

        try {
            $files = ['asil.webp' => (string) $image->toWebp(90)];
            $sizes = [];
            foreach (self::WIDTHS as $width) {
                if ($width < $image->width()) {
                    $files["{$width}.webp"] = (string) (clone $image)->scaleDown(width: $width)->toWebp(82);
                    $sizes[$width] = "{$width}.webp";
                }
            }
        } catch (Throwable $e) {
            report($e);
            self::fail('Dosya bozuk görünüyor, resim olarak açılamadı.');
        }

        return ['file' => 'asil.webp', 'mime' => 'image/webp', 'files' => $files, 'sizes' => $sizes, 'width' => $image->width(), 'height' => $image->height(), 'color' => Theme::dominant($image)];
    }

    private static function svg(string $bytes): array
    {
        $sanitizer = new Sanitizer;
        $sanitizer->removeRemoteReferences(true);
        $clean = $sanitizer->sanitize($bytes);

        if (! $clean || ! preg_match('/<svg[\s>]/i', $clean)) {
            self::fail('SVG dosyası bozuk ya da güvenli değil.');
        }

        [$width, $height] = preg_match('/viewBox=["\']\s*[-\d.]+[\s,]+[-\d.]+[\s,]+([\d.]+)[\s,]+([\d.]+)/i', $clean, $m)
            ? [min(65535, (int) round((float) $m[1])), min(65535, (int) round((float) $m[2]))] : [null, null];

        return ['file' => 'asil.svg', 'mime' => 'image/svg+xml', 'files' => ['asil.svg' => $clean], 'sizes' => null, 'width' => $width, 'height' => $height, 'color' => null];
    }

    private static function memoryLimit(): int
    {
        $limit = ini_get('memory_limit');

        return $limit === '-1' ? PHP_INT_MAX : ini_parse_quantity($limit);
    }

    private static function fail(string $message): never
    {
        throw ValidationException::withMessages(['files' => $message]);
    }
}
