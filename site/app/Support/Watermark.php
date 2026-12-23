<?php

namespace App\Support;

use App\Models\Media;
use GdImage;
use Illuminate\Support\Facades\Storage;

/** Önizleme sayfalarına basılan filigran. Zemin açıksa koyu, koyuysa açık basılır; böylece her sayfada görünür. */
class Watermark
{
    private const DARK = [20, 34, 60];

    private const LIGHT = [255, 255, 255];

    /** Bir işarette zemin değişebilir: işaret dilimler hâlinde basılır, dilim yalnız belirgin biçimde ters düşen zeminde renk değiştirir */
    private const SLICES = 12;

    /** 3D kitabın ışığı beyaz sayfayı parlatıp işareti soldurur; beyaza yakın zeminde koyu işaret bu kadar güçlü basılır */
    private const ON_WHITE = 1.55;

    /** Panelde seçilebilen en yüksek belirginlik; güçlendirme bunu aşmaz, yazı okunur kalır */
    private const MAX = 60;

    /** @var array<string, array{0: GdImage, 1: GdImage, 2: GdImage}> aynı boydaki sayfalar için hazır işaretler: [açık, koyu, beyaz zemin için koyu] */
    private static array $marks = [];

    public static function stamp(GdImage $page): void
    {
        if (! Settings::get('preview.watermark')) {
            return;
        }

        [$w, $h] = [imagesx($page), imagesy($page)];
        $marks = self::marks(max(1, (int) round($w * .34)));
        [$mw, $mh] = [imagesx($marks[0]), imagesy($marks[0])];
        imagealphablending($page, true);

        // Kırpılıp kullanılmasın diye sayfaya aralıklı, şaşırtmalı dağıtılır
        $stepX = max(1, (int) round($w * .5));
        $stepY = (int) round($h / 4);
        for ($row = 0; $row < 4; $row++) {
            for ($x = $row % 2 ? -intdiv($stepX, 2) : intdiv($stepX - $mw, 2); $x < $w; $x += $stepX) {
                self::place($page, $marks, $x, $row * $stepY + intdiv($stepY - $mh, 2), $mw, $mh);
            }
        }
    }

    /** @param array{0: GdImage, 1: GdImage, 2: GdImage} $marks */
    private static function place(GdImage $page, array $marks, int $x, int $y, int $mw, int $mh): void
    {
        $whole = self::lightness($page, $x, $y, $mw, $mh);
        if ($whole === null) {
            return;
        }

        // Karar baskıdan önce verilir; basılan dilim yanındakinin ölçümünü etkilemesin
        $slices = [];
        for ($i = 0; $i < self::SLICES; $i++) {
            $from = intdiv($mw * $i, self::SLICES);
            $size = intdiv($mw * ($i + 1), self::SLICES) - $from;
            $here = $size > 0 ? self::lightness($page, $x + $from, $y, $size, $mh) : null;
            if ($here !== null) {
                $slices[] = [$from, $size, match (true) {
                    $here > 175 => $whole > 218 ? 2 : 1, $here < 95 => 0, default => $whole > 135 ? 1 : 0
                }];
            }
        }
        foreach ($slices as [$from, $size, $tone]) {
            imagecopy($page, $marks[$tone], $x + $from, $y, $from, 0, $size, $mh);
        }
    }

    /** Sayfanın o bölgesinin ortalama açıklığı (0 siyah, 255 beyaz); bölge sayfanın dışındaysa null */
    private static function lightness(GdImage $page, int $x, int $y, int $w, int $h): ?float
    {
        [$x2, $y2] = [min(imagesx($page), $x + $w), min(imagesy($page), $y + $h)];
        [$x, $y] = [max(0, $x), max(0, $y)];
        if ($x2 <= $x || $y2 <= $y) {
            return null;
        }

        $sum = $n = 0;
        $step = max(1, intdiv(min($x2 - $x, $y2 - $y), 12));
        for ($j = $y; $j < $y2; $j += $step) {
            for ($i = $x; $i < $x2; $i += $step, $n++) {
                $c = imagecolorat($page, $i, $j);
                $sum += .299 * ($c >> 16 & 255) + .587 * ($c >> 8 & 255) + .114 * ($c & 255);
            }
        }

        return $sum / $n;
    }

    /** @return array{0: GdImage, 1: GdImage, 2: GdImage} */
    private static function marks(int $width): array
    {
        $custom = Media::where('mime', '!=', 'image/svg+xml')->find(Settings::get('preview.watermark_image'));
        $opacity = max(5, min(self::MAX, (int) Settings::get('preview.watermark_opacity'))) / 100;
        $key = implode('|', [$custom?->folder, $custom?->file, $custom?->updated_at?->timestamp, $width, $opacity]);

        if (! isset(self::$marks[$key])) {
            if (count(self::$marks) > 3) {
                self::$marks = [];
            }
            $source = $custom ? Storage::disk(MediaStore::DISK)->get("medya/{$custom->folder}/{$custom->file}") : file_get_contents(resource_path('gorsel/filigran.png'));
            self::$marks[$key] = self::prepare($source, $width, $opacity);
        }

        return self::$marks[$key];
    }

    /** İşaret açık renkliyse koyusu, koyu renkliyse açığı kendisinden üretilir */
    private static function prepare(string $source, int $width, float $opacity): array
    {
        $raw = imagecreatefromstring($source);
        $height = max(1, (int) round(imagesy($raw) * $width / imagesx($raw)));
        [$own, $other] = [self::blank($width, $height), self::blank($width, $height)];
        imagecopyresampled($own, $raw, 0, 0, 0, 0, $width, $height, imagesx($raw), imagesy($raw));

        $light = $weight = 0;
        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                [$r, $g, $b, $a] = self::pixel($own, $x, $y);
                $light += $a * (.299 * $r + .587 * $g + .114 * $b);
                $weight += $a;
            }
        }
        $isLight = $weight == 0 || $light / $weight >= 128;

        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                [$r, $g, $b, $a] = self::pixel($own, $x, $y);
                $a *= $opacity;
                // Açık işaretin koyu gölgesi ve ayrıntısı koyu hâlinde boşluk olur, biçim bozulmaz
                $lum = $isLight ? (.299 * $r + .587 * $g + .114 * $b) / 255 : 1;
                self::paint($own, $x, $y, [$r, $g, $b], $a);
                self::paint($other, $x, $y, $isLight ? self::DARK : self::LIGHT, $a * $lum);
            }
        }

        [$light, $dark] = $isLight ? [$own, $other] : [$other, $own];
        $strong = self::blank($width, $height);
        $gain = min(self::ON_WHITE, max(1, self::MAX / 100 / $opacity));
        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                [$r, $g, $b, $a] = self::pixel($dark, $x, $y);
                self::paint($strong, $x, $y, [$r, $g, $b], $a * $gain);
            }
        }

        return [$light, $dark, $strong];
    }

    private static function blank(int $w, int $h): GdImage
    {
        $image = imagecreatetruecolor($w, $h);
        imagealphablending($image, false);
        imagefill($image, 0, 0, imagecolorallocatealpha($image, 0, 0, 0, 127));

        return $image;
    }

    /** @return array{0: int, 1: int, 2: int, 3: float} */
    private static function pixel(GdImage $image, int $x, int $y): array
    {
        $c = imagecolorat($image, $x, $y);

        return [$c >> 16 & 255, $c >> 8 & 255, $c & 255, 1 - ($c >> 24 & 127) / 127];
    }

    /** @param array{0: int, 1: int, 2: int} $rgb */
    private static function paint(GdImage $image, int $x, int $y, array $rgb, float $alpha): void
    {
        imagesetpixel($image, $x, $y, (127 - (int) round(127 * $alpha)) << 24 | $rgb[0] << 16 | $rgb[1] << 8 | $rgb[2]);
    }
}
