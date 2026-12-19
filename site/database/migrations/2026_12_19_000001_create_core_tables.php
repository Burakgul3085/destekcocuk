<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->json('alt')->nullable();              // {"tr": "...", "en": "..."}
            $table->string('folder', 26)->unique();       // public disk: medya/{folder}/
            $table->string('file', 40);
            $table->string('mime', 60);
            $table->unsignedInteger('size');
            $table->unsignedSmallInteger('width')->nullable();
            $table->unsignedSmallInteger('height')->nullable();
            $table->json('sizes')->nullable();            // küçük boylar: {"480": "480.webp"}
            $table->char('hash', 64)->index();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->softDeletes()->index();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->string('key', 80)->primary();
            $table->json('value')->nullable();
            $table->timestamps();
        });

        // Yalnız değiştirilen yazılar dolu olur; boşsa config/metinler.php'deki varsayılan görünür
        Schema::create('ui_texts', function (Blueprint $table) {
            $table->id();
            $table->string('key', 80)->unique();
            $table->text('tr')->nullable();
            $table->text('en')->nullable();
            $table->timestamps();
        });

        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('user_name');
            $table->string('event', 30)->index();
            $table->string('subject_type', 40)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->string('sentence', 500);
            $table->json('changes')->nullable();          // [{"alan","eski","yeni"}]
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
            $table->index(['subject_type', 'subject_id']);
        });
    }

    public function down(): void
    {
        foreach (['activity_logs', 'ui_texts', 'settings', 'media'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
