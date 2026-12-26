<?php

namespace App\Support;

use GdImage;

/**
 * Çizgi resmindeki kapalı alanları bulur: hangi nokta hangi alana ait, sayı nereye yazılır, çizgi nerede açık kalmış olabilir.
 * Hesap resim yüklenirken bir kez yapılır; boyama sırasında tarayıcı yalnız hazır haritaya bakar.
 */
class ColouringMap
{
    /** Tarayıcıdaki kâğıdın uzun kenarı (boya-motor.js ile aynı) */
    public const PAPER = 2048;

    private const LONGEST = 1024;

    /** Bundan koyu nokta çizgi sayılır */
    private const INK = 150;

    /** Bundan küçük kapalı yer alan sayılmaz, komşusuna katılır */
    private const SMALLEST = 60;

    /** Bu genişliğe kadar olan boğaz, açık kalmış çizgi olabilir */
    private const NECK = 5;

    private int $w;

    private int $h;

    /** @var array<int, int> */
    private array $labels;

    /** @var array<int, int> çizgiye uzaklığın üç katı */
    private array $distance;

    /** @var list<array{0:int,1:int,2:int,3:int,4:int,5:int,6:int,7:int}> */
    public array $areas = [];

    /** @var list<array{0:int,1:int}> */
    public array $gaps = [];

    public function __construct(private readonly GdImage $lines)
    {
        $step = max(1, (int) ceil(max(imagesx($lines), imagesy($lines)) / self::LONGEST));
        $this->w = max(1, intdiv(imagesx($lines), $step));
        $this->h = max(1, intdiv(imagesy($lines), $step));

        $open = $this->paper($step);
        $this->measure($open);
        $this->labels = $this->components($open);
        $this->keepLargest();
        $this->findGaps();
        $this->grow();
    }

    /** Alan numaraları kırmızı (küçük) ve yeşil (büyük) kanalda durur */
    public function image(): string
    {
        $image = imagecreatetruecolor($this->w, $this->h);
        foreach ($this->labels as $i => $no) {
            imagesetpixel($image, $i % $this->w, intdiv($i, $this->w), (($no & 255) << 16) | (($no >> 8) << 8));
        }
        ob_start();
        imagepng($image, null, 9);

        return (string) ob_get_clean();
    }

    /**
     * Boyalı örnekten her alanın rengi (alan numarası => #rrggbb)
     *
     * @return array<int, string>
     */
    public function colours(GdImage $sample): array
    {
        $sums = [];
        [$sw, $sh] = [imagesx($sample), imagesy($sample)];
        // Çizgiye yakın noktalar karışık renklidir; alanın ortasına yakın olanlar sayılır
        $limit = array_column(array_map(fn ($a) => [$a[0], max(1, min(9, (int) ($a[3] / $this->scale() * 1.5)))], $this->areas), 1, 0);

        for ($y = 0, $i = 0; $y < $this->h; $y++) {
            for ($x = 0; $x < $this->w; $x++, $i++) {
                $no = $this->labels[$i];
                if (! $no || $this->distance[$i] < $limit[$no]) {
                    continue;
                }
                $c = imagecolorat($sample, min($sw - 1, (int) (($x + .5) / $this->w * $sw)), min($sh - 1, (int) (($y + .5) / $this->h * $sh)));
                $key = (($c >> 20) & 15) << 8 | (($c >> 12) & 15) << 4 | (($c >> 4) & 15);
                $s = &$sums[$no][$key];
                $s = [($s[0] ?? 0) + 1, ($s[1] ?? 0) + (($c >> 16) & 255), ($s[2] ?? 0) + (($c >> 8) & 255), ($s[3] ?? 0) + ($c & 255)];
                unset($s);
            }
        }

        return array_map(function (array $groups) {
            usort($groups, fn ($a, $b) => $b[0] <=> $a[0]);
            [$n, $r, $g, $b] = $groups[0];

            return sprintf('#%02x%02x%02x', round($r / $n), round($g / $n), round($b / $n));
        }, $sums);
    }

    private function scale(): float
    {
        return self::PAPER / max($this->w, $this->h);
    }

    /** @return array<int, bool> Kâğıt olan yerler; küçültürken en koyu nokta alınır ki ince çizgi kopmasın */
    private function paper(int $step): array
    {
        $open = array_fill(0, $this->w * $this->h, true);
        for ($y = 0; $y < $this->h * $step; $y++) {
            $row = intdiv($y, $step) * $this->w;
            for ($x = 0; $x < $this->w * $step; $x++) {
                $c = imagecolorat($this->lines, $x, $y);
                if ((($c >> 16) & 255) * 3 + (($c >> 8) & 255) * 6 + ($c & 255) < self::INK * 10) {
                    $open[$row + intdiv($x, $step)] = false;
                }
            }
        }

        return $open;
    }

    /** @param array<int, bool> $open */
    private function measure(array $open): void
    {
        [$w, $h] = [$this->w, $this->h];
        $d = [];
        for ($y = 0, $i = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++, $i++) {
                // Kâğıdın kenarı çizgi gibidir
                $d[$i] = $open[$i] ? min(3 * (min($x, $w - 1 - $x, $y, $h - 1 - $y) + 1), $x ? $d[$i - 1] + 3 : 3, $y ? $d[$i - $w] + 3 : 3, $x && $y ? $d[$i - $w - 1] + 4 : 3, $y && $x < $w - 1 ? $d[$i - $w + 1] + 4 : 3) : 0;
            }
        }
        for ($y = $h - 2, $i = $w * ($h - 1) - 1; $y >= 0; $y--) {
            for ($x = $w - 1; $x >= 0; $x--, $i--) {
                if ($d[$i] > 3) {
                    $d[$i] = min($d[$i], $x < $w - 1 ? $d[$i + 1] + 3 : 3, $d[$i + $w] + 3, $x < $w - 1 ? $d[$i + $w + 1] + 4 : 3, $x ? $d[$i + $w - 1] + 4 : 3);
                }
            }
        }
        $this->distance = $d;
    }

    /**
     * Birbirine değen noktaları aynı numarada toplar
     *
     * @param  array<int, bool>  $open
     * @return array<int, int>
     */
    private function components(array $open): array
    {
        [$w, $total] = [$this->w, $this->w * $this->h];
        $labels = array_fill(0, $total, 0);
        $no = 0;
        for ($start = 0; $start < $total; $start++) {
            if (! $open[$start] || $labels[$start]) {
                continue;
            }
            $labels[$start] = ++$no;
            $stack = [$start];
            while ($stack) {
                $i = array_pop($stack);
                $x = $i % $w;
                foreach ([$x ? $i - 1 : -1, $x < $w - 1 ? $i + 1 : -1, $i - $w, $i + $w] as $n) {
                    if ($n >= 0 && $n < $total && $open[$n] && ! $labels[$n]) {
                        $labels[$n] = $no;
                        $stack[] = $n;
                    }
                }
            }
        }

        return $labels;
    }

    private function keepLargest(): void
    {
        $sizes = array_count_values($this->labels);
        unset($sizes[0]);
        $sizes = array_filter($sizes, fn ($n) => $n >= self::SMALLEST);
        arsort($sizes);
        $new = array_flip(array_slice(array_keys($sizes), 0, 60000));

        $box = [];
        foreach ($this->labels as $i => $old) {
            $no = isset($new[$old]) ? $new[$old] + 1 : 0;
            $this->labels[$i] = $no;
            if (! $no) {
                continue;
            }
            $x = $i % $this->w;
            $y = intdiv($i, $this->w);
            if (! isset($box[$no])) {
                $box[$no] = [$x, $y, $x, $y, 0, $i];
            }
            $b = &$box[$no];
            $x < $b[0] && $b[0] = $x;
            $x > $b[2] && $b[2] = $x;
            $b[3] = $y;
            if ($this->distance[$i] > $b[4]) {
                [$b[4], $b[5]] = [$this->distance[$i], $i];
            }
            unset($b);
        }

        // En geniş yer alanın ortasıdır: sayı oraya yazılır. Kutu, çizginin altına uzayacağı için biraz geniş tutulur
        $k = $this->scale();
        ksort($box);
        foreach ($box as $no => [$x0, $y0, $x1, $y1, $d, $at]) {
            $this->areas[] = [$no, (int) round(($at % $this->w + .5) * $k), (int) round((intdiv($at, $this->w) + .5) * $k), (int) round($d / 3 * $k), (int) floor(($x0 - 14) * $k), (int) floor(($y0 - 14) * $k), (int) ceil(($x1 + 15) * $k), (int) ceil(($y1 + 15) * $k)];
        }
    }

    /** Dar bir boğazla birbirine bağlanan iki büyük yer: çizgi orada açık kalmış olabilir */
    private function findGaps(): void
    {
        $limit = self::NECK * 3;
        $cores = $this->components(array_map(fn ($d) => $d > $limit, $this->distance));
        $sizes = array_count_values($cores);
        $big = array_filter($sizes, fn ($n, $no) => $no && $n > 500, ARRAY_FILTER_USE_BOTH);
        $front = array_keys(array_filter($cores, fn ($no) => isset($big[$no])));
        foreach ($cores as $i => $no) {
            $no && ! isset($big[$no]) && $cores[$i] = 0;
        }

        $meet = [];
        while ($front) {
            $next = [];
            foreach ($front as $i) {
                $x = $i % $this->w;
                foreach ([$x ? $i - 1 : -1, $x < $this->w - 1 ? $i + 1 : -1, $i - $this->w, $i + $this->w] as $n) {
                    if ($n < 0 || ! isset($this->labels[$n]) || $this->labels[$n] !== $this->labels[$i]) {
                        continue;
                    }
                    if (! $cores[$n]) {
                        $cores[$n] = $cores[$i];
                        $next[] = $n;
                    } elseif ($cores[$n] !== $cores[$i]) {
                        $pair = min($cores[$n], $cores[$i]).'-'.max($cores[$n], $cores[$i]);
                        if ($this->distance[$n] > ($meet[$pair][0] ?? 0)) {
                            $meet[$pair] = [$this->distance[$n], $n];
                        }
                    }
                }
            }
            $front = $next;
        }

        $k = $this->scale();
        foreach (array_slice($meet, 0, 20) as [, $at]) {
            $this->gaps[] = [(int) round(($at % $this->w + .5) * $k), (int) round((intdiv($at, $this->w) + .5) * $k)];
        }
    }

    /** Alanlar çizginin altına doğru büyür: boyayla çizgi arasında beyaz sızıntı kalmaz */
    private function grow(): void
    {
        [$w, $total] = [$this->w, $this->w * $this->h];
        $front = array_keys(array_filter($this->labels));
        while ($front) {
            $next = [];
            foreach ($front as $i) {
                $x = $i % $w;
                foreach ([$x ? $i - 1 : -1, $x < $w - 1 ? $i + 1 : -1, $i - $w, $i + $w] as $n) {
                    if ($n >= 0 && $n < $total && ! $this->labels[$n]) {
                        $this->labels[$n] = $this->labels[$i];
                        $next[] = $n;
                    }
                }
            }
            $front = $next;
        }
    }
}
