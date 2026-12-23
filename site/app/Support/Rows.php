<?php

namespace App\Support;

class Rows
{
    /**
     * Ayakta dizilen 3D kitapların yeri: sıralara eşit dağılır, artan kitaplar alt sıralara gider, okuma sırası üstten başlar.
     *
     * @return list<array{0: float|int, 1: int, 2: int}> sütun (ortası 0), alttan kaçıncı sıra (0'dan), en kalabalık sıradaki kitap sayısı
     */
    public static function stand(int $count, int $rows): array
    {
        $places = [];

        for ($row = 0; $row < $rows; $row++) {
            $size = intdiv($count, $rows) + ($row >= $rows - $count % $rows ? 1 : 0);

            for ($i = 0; $i < $size; $i++) {
                $places[] = [$i - ($size - 1) / 2, $rows - 1 - $row, (int) ceil($count / $rows)];
            }
        }

        return $places;
    }

    /**
     * Kartların sırası ve yeri: son sırada tek kart kalmasın diye sayılar sıralara eşit dağılır, az olan sıra üste gelir.
     * Her sütun iki yarım sütundur; böylece eksik sıra tam ortada durur.
     *
     * @return list<array{sira: int, yer: int, adet: int, no: int}> yer: başladığı yarım sütun (1'den)
     */
    public static function place(int $count, int $columns): array
    {
        $places = [];
        $rows = (int) ceil($count / $columns);

        for ($row = 0; $row < $rows; $row++) {
            $size = intdiv($count, $rows) + ($row >= $rows - $count % $rows ? 1 : 0);

            for ($i = 0; $i < $size; $i++) {
                $places[] = ['sira' => $row + 1, 'yer' => $columns - $size + 2 * $i + 1, 'adet' => $size, 'no' => $i];
            }
        }

        return $places;
    }

    /**
     * Her ekran genişliği için yerler, CSS değişkeni olarak: --s4 (sıra) ve --y4 (yer), --s3 ...
     *
     * @param  list<int>  $columns
     * @return list<string>
     */
    public static function styles(int $count, array $columns): array
    {
        $styles = array_fill(0, $count, '');

        foreach ($columns as $column) {
            foreach (self::place($count, $column) as $i => $p) {
                $styles[$i] .= "--s{$column}:{$p['sira']};--y{$column}:{$p['yer']};";
            }
        }

        return $styles;
    }
}
