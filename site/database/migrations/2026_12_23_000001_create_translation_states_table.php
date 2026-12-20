<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('translation_states', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20);
            $table->unsignedBigInteger('record_id');
            $table->string('status', 20)->index();
            $table->json('pairs');
            $table->string('note', 300)->nullable();
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('retry_at')->nullable();
            $table->timestamps();
            $table->unique(['type', 'record_id']);
        });
        Schema::table('people', fn (Blueprint $table) => $table->string('pronoun', 3)->nullable()->after('quote'));
        Schema::table('pages', fn (Blueprint $table) => $table->boolean('auto_translate')->default(false)->after('is_published'));
    }

    public function down(): void
    {
        Schema::dropIfExists('translation_states');
        Schema::table('people', fn (Blueprint $table) => $table->dropColumn('pronoun'));
        Schema::table('pages', fn (Blueprint $table) => $table->dropColumn('auto_translate'));
    }
};
