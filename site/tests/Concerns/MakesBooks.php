<?php

namespace Tests\Concerns;

use App\Models\Book;
use App\Models\Edition;
use App\Models\Media;
use App\Support\MediaStore;

trait MakesBooks
{
    protected const SHOP = 'https://destekdukkan.com/urun/deneme';

    /** Yayında, tek Türkçe baskılı kitap */
    protected function book(array $book = [], array $edition = []): Book
    {
        static $n = 0;
        $book = Book::create($book + ['title' => 'Deneme Kitabı '.++$n, 'is_published' => true]);
        $this->edition($book, $edition);

        return $book->fresh();
    }

    protected function edition(Book $book, array $data = []): Edition
    {
        return $book->editions()->create($data + ['language' => 'tr', 'price' => 100, 'shop_url' => self::SHOP])->fresh();
    }

    protected function picture(int $w = 300, int $h = 400, array $rgb = [40, 120, 200], string $name = 'resim.jpg'): string
    {
        $image = imagecreatetruecolor($w, $h);
        imagefill($image, 0, 0, imagecolorallocate($image, ...$rgb));
        imagejpeg($image, $path = sys_get_temp_dir().'/'.uniqid('dc').$name);

        return $path;
    }

    protected function cover(array $rgb = [40, 120, 200]): Media
    {
        return MediaStore::store($this->picture(rgb: $rgb), 'kapak.jpg');
    }
}
