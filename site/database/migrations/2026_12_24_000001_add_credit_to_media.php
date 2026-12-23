<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Bazı fotoğrafların izni, çekenin adının yazılmasına bağlıdır */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('media', function (Blueprint $table) {
            $table->string('credit', 200)->nullable()->after('alt');
            $table->string('credit_url', 500)->nullable()->after('credit');
        });
    }

    public function down(): void
    {
        Schema::table('media', fn (Blueprint $table) => $table->dropColumn(['credit', 'credit_url']));
    }
};
