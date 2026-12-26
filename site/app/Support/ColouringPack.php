<?php

namespace App\Support;

use App\Models\Book;
use App\Models\Colouring;

/** Siteyle birlikte gelen boyama resimleri (resources/boyama). Bizim çizimlerimizdir, telif sorunu yoktur. */
class ColouringPack
{
    /** Dosya adı => [Türkçe ad, İngilizce ad, kime göre, güzel gittiği kitabın adresi] */
    private const DRAWINGS = [
        'sevimli-aslan' => ['Sevimli Aslan', 'Friendly Lion', 'kolay', 'yesil-aslan-wanini-1'],
        'denizin-alti' => ['Denizin Altı', 'Under the Sea', 'orta', 'kucuk-karabalik'],
        'sicak-hava-balonlari' => ['Sıcak Hava Balonları', 'Hot Air Balloons', 'orta', 'iyilige-ucanlar'],
        'kelebek-bahcesi' => ['Kelebek Bahçesi', 'Butterfly Garden', 'orta', 'mavi-kelebekler-takimi-bedensel-soz-haklarini-ogreniyor'],
        'balonlu-fil' => ['Balonlu Fil', 'Elephant with Balloons', 'kolay', null],
        'uzay-yolculugu' => ['Uzay Yolculuğu', 'Space Trip', 'kolay', null],
        'dogum-gunu-pastasi' => ['Doğum Günü Pastası', 'Birthday Cake', 'kolay', 'kucuk-pastaci-lila'],
        'uyuyan-kasaba' => ['Uyuyan Kasaba', 'Sleeping Town', 'zor', 'en-uzun-gece'],
        'dinozor-vadisi' => ['Dinozor Vadisi', 'Dinosaur Valley', 'orta', null],
        'neseli-kaplumbaga' => ['Neşeli Kaplumbağa', 'Cheerful Turtle', 'orta', null],
        'gokkusagi-satosu' => ['Gökkuşağı Şatosu', 'Rainbow Castle', 'zor', 'rapunzel-saglikli-bir-hayat-icin-yol-gosteriyor'],
        'cicek-mandalasi' => ['Çiçek Mandalası', 'Flower Mandala', 'zor', null],
    ];

    /** Eksik olanları ekler; panelden değiştirilen, gizlenen ya da silinen resme dokunmaz. @return int eklenen resim sayısı */
    public static function install(): int
    {
        $added = 0;
        foreach (self::DRAWINGS as $file => [$tr, $en, $level, $book]) {
            if (Colouring::withTrashed()->where('slug', $file)->exists()) {
                continue;
            }
            $colouring = new Colouring(['title' => ['tr' => $tr, 'en' => $en], 'slug' => $file, 'level' => $level, 'is_published' => true, 'book_id' => $book ? Book::where('slug', $book)->value('id') : null]);
            ColouringStore::fill($colouring, resource_path("boyama/{$file}-cizgi.webp"), resource_path("boyama/{$file}-renkli.webp"));
            // Bu çizimler tek tek denendi; dar geçitleri açık kalmış çizgi değildir
            $colouring->forceFill(['gaps' => []])->save();
            $added++;
        }

        return $added;
    }
}
