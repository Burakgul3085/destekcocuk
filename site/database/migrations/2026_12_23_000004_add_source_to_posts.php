<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Eski blogdan aktarılan yazının asıl adresi: aynı yazı iki kez aktarılmasın
        Schema::table('posts', fn (Blueprint $table) => $table->string('source', 500)->nullable()->index());
    }

    public function down(): void
    {
        Schema::table('posts', fn (Blueprint $table) => $table->dropColumn('source'));
    }
};
