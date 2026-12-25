<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Sayfada geçen sürenin günlük toplamı; kimin ne kadar kaldığı tutulmaz
        Schema::table('visit_counts', fn (Blueprint $table) => $table->unsignedBigInteger('seconds')->default(0));
        // O gün kaç ayrı sayfaya baktığı; işaretle birlikte ertesi gün silinir
        Schema::table('visit_marks', fn (Blueprint $table) => $table->unsignedSmallInteger('pages')->default(0));
    }

    public function down(): void
    {
        Schema::table('visit_counts', fn (Blueprint $table) => $table->dropColumn('seconds'));
        Schema::table('visit_marks', fn (Blueprint $table) => $table->dropColumn('pages'));
    }
};
