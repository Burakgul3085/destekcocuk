<?php

namespace App\Support;

use App\Models\Colouring;
use GdImage;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/** Yüklenen çizimi boyamaya hazırlar: çizgileri temizler, kapalı alanları bulur, sitedeki boylarını üretir */
class ColouringStore
{
    public const DISK = 'public';

    public const MIMES = ['image/jpeg', 'image/png', 'image/webp'];

    private const SHORTEST = 900;

    private const THUMB = 720;

    /**
     * Resmi kayda yerleştirir; kaydetmek çağırana kalır.
     *
     * @param  string  $lines  çizgi resminin yolu
     * @param  string|null  $sample  aynı resmin boyanmış hâli
     */
    public static function fill(Colouring $colouring, string $lines, ?string $sample = null): void
    {
        $image = self::clean(self::read($lines, 'cizgi'));
        [$w, $h] = [imagesx($image), imagesy($image)];
        if (max($w, $h) < self::SHORTEST) {
            self::fail('cizgi', "Resim çok küçük ({$w} × {$h}). Uzun kenarı en az ".self::SHORTEST.' nokta olmalı.');
        }
        if (max($w, $h) / min($w, $h) > 2.2) {
            self::fail('cizgi', 'Resim çok ince uzun. Boyama kâğıdına yakın bir resim yükleyin.');
        }

        $map = new ColouringMap($image);
        if (count($map->areas) < 2) {
            self::fail('cizgi', 'Bu resimde boyanacak kapalı alan bulunamadı. Beyaz kâğıtta koyu çizgili bir resim yükleyin.');
        }

        $colours = [];
        $coloured = null;
        if ($sample) {
            $coloured = self::read($sample, 'renkli');
            if (abs(imagesx($coloured) / imagesy($coloured) - $w / $h) > .03) {
                self::fail('renkli', 'Boyalı örnek, çizgi resmiyle aynı biçimde değil. İkisi aynı resmin iki hâli olmalı.');
            }
            $colours = $map->colours($coloured);
        }

        $folder = (string) Str::ulid();
        $files = ['cizgi.webp' => self::webp($image, IMG_WEBP_LOSSLESS), 'alan.png' => $map->image(), 'kucuk.webp' => self::webp(self::small($image), 82)];
        if ($coloured) {
            $files += ['renkli.webp' => self::webp($coloured, 84), 'kucuk-renkli.webp' => self::webp(self::small(self::multiply($coloured, $image)), 80)];
        }
        try {
            foreach ($files as $name => $bytes) {
                if (! Storage::disk(self::DISK)->put("boyama/{$folder}/{$name}", $bytes)) {
                    self::fail('cizgi', 'Dosya kaydedilemedi. Sunucuda yer kalmamış olabilir.');
                }
            }
        } catch (Throwable $e) {
            self::forget($folder);
            throw $e;
        }

        $colouring->forceFill(['folder' => $folder, 'width' => $w, 'height' => $h, 'has_sample' => (bool) $coloured, 'gaps' => $map->gaps,
            'areas' => array_map(fn (array $a) => [...$a, $colours[$a[0]] ?? null], $map->areas)]);
    }

    /** Panelden gelen kayıt: yeni resim yüklendiyse eskisinin dosyaları kayıttan sonra silinir */
    public static function save(Colouring $colouring, ?string $lines, ?string $sample = null): Colouring
    {
        $old = $colouring->folder;
        if ($lines === null && $sample !== null && $old) {
            // Yalnız boyalı örnek yüklendi: çizgi resmi elimizde
            $lines = Storage::disk(self::DISK)->path("boyama/{$old}/cizgi.webp");
        }
        if ($lines !== null) {
            self::fill($colouring, $lines, $sample);
        }
        try {
            $colouring->save();
        } catch (Throwable $e) {
            $colouring->folder !== $old && self::forget($colouring->folder);
            throw $e;
        }
        if ($old && $old !== $colouring->folder) {
            self::forget($old);
        }

        return $colouring;
    }

    public static function forget(?string $folder): void
    {
        if ($folder && preg_match('/^[0-9A-Za-z]{26}$/', $folder)) {
            Storage::disk(self::DISK)->deleteDirectory("boyama/{$folder}");
        }
    }

    private static function read(string $path, string $field): GdImage
    {
        try {
            $image = MediaStore::decode((string) @file_get_contents($path), ColouringMap::PAPER)->core()->native();
        } catch (ValidationException $e) {
            self::fail($field, collect($e->errors())->flatten()->first());
        }
        // Saydam zemin beyaz kâğıt sayılır
        $paper = imagecreatetruecolor(imagesx($image), imagesy($image));
        imagefill($paper, 0, 0, 0xFFFFFF);
        imagealphablending($paper, true);
        imagecopy($paper, $image, 0, 0, 0, 0, imagesx($image), imagesy($image));

        return $paper;
    }

    /** Gri kâğıdı beyaza, soluk çizgiyi siyaha çeker; renkli çizgi de siyah olur */
    private static function clean(GdImage $image): GdImage
    {
        imagefilter($image, IMG_FILTER_GRAYSCALE);
        [$w, $h] = [imagesx($image), imagesy($image)];
        $tones = array_fill(0, 256, 0);
        for ($y = 0; $y < $h; $y += 4) {
            for ($x = 0; $x < $w; $x += 4) {
                $tones[imagecolorat($image, $x, $y) & 255]++;
            }
        }
        // Kâğıdın tonu, en çok görülen açık tondur
        $paper = array_search(max(array_slice($tones, 120)), $tones, true);
        $white = max(140, $paper - 18);
        $black = 45;
        $table = [];
        for ($i = 0; $i < 256; $i++) {
            $v = (int) round(max(0, min(1, ($i - $black) / ($white - $black))) * 255);
            $table[$i] = $v << 16 | $v << 8 | $v;
        }
        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                imagesetpixel($image, $x, $y, $table[imagecolorat($image, $x, $y) & 255]);
            }
        }

        return $image;
    }

    private static function small(GdImage $image): GdImage
    {
        $k = min(1, self::THUMB / max(imagesx($image), imagesy($image)));
        [$w, $h] = [max(1, (int) round(imagesx($image) * $k)), max(1, (int) round(imagesy($image) * $k))];
        $small = imagecreatetruecolor($w, $h);
        imagecopyresampled($small, $image, 0, 0, 0, 0, $w, $h, imagesx($image), imagesy($image));

        return $small;
    }

    /** Boyalı örnekte çizgi yoksa üstüne çizgiler basılır */
    private static function multiply(GdImage $coloured, GdImage $lines): GdImage
    {
        $out = imagecreatetruecolor(imagesx($lines), imagesy($lines));
        imagecopyresampled($out, $coloured, 0, 0, 0, 0, imagesx($lines), imagesy($lines), imagesx($coloured), imagesy($coloured));
        imagelayereffect($out, IMG_EFFECT_MULTIPLY);
        imagecopy($out, $lines, 0, 0, 0, 0, imagesx($lines), imagesy($lines));

        return $out;
    }

    private static function webp(GdImage $image, int $quality): string
    {
        ob_start();
        imagewebp($image, null, $quality);

        return (string) ob_get_clean();
    }

    private static function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages(["data.{$field}" => $message]);
    }
}
