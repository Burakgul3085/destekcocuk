<?php

namespace App\Support\Translation;

/** Çeviri programı. Değiştirmek için: config/ceviri.php */
interface Engine
{
    /** Program kullanıma hazır değilse sebebi, hazırsa null */
    public function problem(): ?string;

    /**
     * @param  list<string>  $texts  Düz yazılar
     * @param  array<string, string>  $names  Çevrilmeyecek adlar: yazıldığı gibi => İngilizcede yazılacağı gibi
     * @return list<?string> Aynı sırayla; null: program bu yazıya güvenilir bir karşılık bulamadı
     */
    public function translate(array $texts, array $names): array;
}
