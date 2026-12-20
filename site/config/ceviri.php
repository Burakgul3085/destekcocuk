<?php

use App\Support\Translation\LocalEngine;

/*
 * Türkçeden İngilizceye otomatik çeviri. Program kendi sunucumuzda çalışır: site/ceviri/kur.py kurar, buraya yazılacak iki satırı söyler.
 * Başka bir programa geçmek için App\Support\Translation\Engine arayüzünü uygulayan yeni bir sınıf yazıp "engine" satırını değiştirmek yeter.
 */
return [
    'engine' => LocalEngine::class,
    'python' => env('CEVIRI_PYTHON'),
    'model' => env('CEVIRI_MODEL'),
    'threads' => (int) env('CEVIRI_ISLEMCI', 1),
    'timeout' => 900,
];
