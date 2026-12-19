<?php

use Illuminate\Support\Facades\Route;

// Dil, adresten anlaşılır (SetLocale): Türkçe kökte, İngilizce /en altında
$pages = function () {
    Route::view('/', 'site.yakinda')->name('home');
};

Route::name('tr.')->group($pages);
Route::prefix('en')->name('en.')->group($pages);
