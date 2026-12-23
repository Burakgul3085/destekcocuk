<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pages', function (Blueprint $table) {
            $table->string('legal', 20)->nullable()->after('body');   // yasal sayfa görünümü: kalkan, kilit, kurabiye; boşsa normal sayfa
            $table->json('summary')->nullable()->after('legal');      // "Kısaca" kutusu, her satır bir madde
        });
    }

    public function down(): void
    {
        Schema::table('pages', fn (Blueprint $table) => $table->dropColumn(['legal', 'summary']));
    }
};
