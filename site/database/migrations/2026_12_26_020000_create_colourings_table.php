<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Boyama resimleri: çizgi resmi, kapalı alanları ve istenirse gittiği kitap */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('colourings', function (Blueprint $table) {
            $table->id();
            $table->json('title');
            $table->string('slug', 120)->unique();
            $table->foreignId('book_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('from_book')->default(false);
            $table->string('level', 10)->default('orta');
            $table->char('folder', 26);
            $table->unsignedSmallInteger('width');
            $table->unsignedSmallInteger('height');
            $table->json('areas');
            $table->json('gaps')->nullable();
            $table->boolean('has_sample')->default(false);
            $table->unsignedInteger('finished')->default(0);
            $table->json('seo')->nullable();
            $table->boolean('is_published')->default(false);
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('colourings');
    }
};
