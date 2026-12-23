<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Set gerçekten karton kutusuyla satılıyorsa sitede kutulu görünür; bilinmeden kutulu gösterilmez */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('book_sets', fn (Blueprint $table) => $table->boolean('boxed')->default(false)->after('color'));
    }

    public function down(): void
    {
        Schema::table('book_sets', fn (Blueprint $table) => $table->dropColumn('boxed'));
    }
};
