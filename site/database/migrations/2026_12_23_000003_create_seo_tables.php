<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TABLES = ['books', 'posts', 'series', 'book_sets', 'people', 'pages'];

    public function up(): void
    {
        foreach (self::TABLES as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->json('seo')->nullable());
        }

        // Eski adresten yenisine kalıcı yönlendirme. Hedef "kitap:12" gibi tutulur: kaydın adresi yeniden değişse de doğru yere gider.
        Schema::create('redirects', function (Blueprint $table) {
            $table->id();
            $table->string('path', 190)->unique();
            $table->string('target', 40);
            $table->string('url', 500)->nullable();
            $table->boolean('is_auto')->default(false);
            $table->unsignedInteger('hits')->default(0);
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('redirects');
        foreach (self::TABLES as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->dropColumn('seo'));
        }
    }
};
