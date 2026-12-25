<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Şüpheli denemelerin saatlik sayısı; kimin yaptığı bilerek tutulmaz */
    public function up(): void
    {
        Schema::create('attack_counts', function (Blueprint $table) {
            $table->date('day');
            $table->unsignedTinyInteger('hour');
            $table->string('kind', 20);
            $table->unsignedInteger('count')->default(0);
            $table->primary(['day', 'hour', 'kind']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attack_counts');
    }
};
