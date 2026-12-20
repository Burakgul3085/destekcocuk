<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Yalnız günlük toplamlar tutulur; kimin hangi sayfaya baktığı hiçbir yerde yazmaz
        Schema::create('visit_counts', function (Blueprint $table) {
            $table->date('day');
            $table->string('kind', 10);                   // toplam, sayfa, kaynak, cihaz, dil
            $table->string('name', 120);
            $table->unsignedInteger('views')->default(0);
            $table->unsignedInteger('visitors')->default(0);
            $table->primary(['day', 'kind', 'name']);
        });
        // O günün ziyaretçisini iki kez saymamak için; ertesi gün silinir
        Schema::create('visit_marks', function (Blueprint $table) {
            $table->date('day');
            $table->char('mark', 32);
            $table->primary(['day', 'mark']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visit_counts');
        Schema::dropIfExists('visit_marks');
    }
};
