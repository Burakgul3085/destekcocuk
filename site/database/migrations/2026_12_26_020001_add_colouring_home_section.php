<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Ana sayfaya "Boyama atölyesi" bölümü: sayfaları çevrilen kitabın hemen altına. Resim eklenene kadar sitede çıkmaz. */
return new class extends Migration
{
    public function up(): void
    {
        $after = (int) (DB::table('home_sections')->where('type', 'onizleme')->min('sort') ?? DB::table('home_sections')->max('sort'));
        DB::table('home_sections')->where('sort', '>', $after)->increment('sort');
        $data = [
            'baslik' => ['tr' => 'Bu sayfanın renkleri eksik', 'en' => 'This page is missing its colours'],
            'metin' => ['tr' => 'Dokun ve boya. Renkler senden, hikâye bizden.', 'en' => 'Touch it and paint. You bring the colours, we bring the stories.'],
            'dugme' => ['tr' => 'Boyamaya başla', 'en' => 'Start colouring'],
        ];
        DB::table('home_sections')->insert(['type' => 'boyama', 'data' => json_encode($data, JSON_UNESCAPED_UNICODE), 'sort' => $after + 1, 'created_at' => now(), 'updated_at' => now()]);
    }

    public function down(): void
    {
        DB::table('home_sections')->where('type', 'boyama')->delete();
    }
};
