<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('media', fn (Blueprint $table) => $table->char('color', 7)->nullable()->after('height')); // resmin baskın rengi

        foreach (['age_groups', 'genres'] as $name) {
            Schema::create($name, function (Blueprint $table) {
                $table->id();
                $table->json('name');                     // {"tr": "...", "en": "..."}
                $table->string('slug', 120)->unique();
                $table->unsignedInteger('sort')->default(0);
                $table->timestamps();
                $table->softDeletes()->index();
            });
        }

        Schema::create('people', function (Blueprint $table) {
            $table->id();
            $table->string('name', 160);
            $table->string('slug', 180)->unique();
            $table->timestamps();
            $table->softDeletes()->index();
        });

        Schema::create('series', function (Blueprint $table) {
            $table->id();
            $table->string('name', 200);
            $table->string('slug', 220)->unique();
            $table->json('description')->nullable();
            $table->char('color', 7)->nullable();
            $table->boolean('is_published')->default(true);
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
            $table->softDeletes()->index();
        });

        // Kitap: bütün dillerde ortak olan bilgiler. Fiyat, kapak, ISBN gibi bilgiler baskıdadır.
        Schema::create('books', function (Blueprint $table) {
            $table->id();
            $table->string('title', 250);
            $table->string('title_en', 250)->nullable();
            $table->string('slug', 270)->unique();
            $table->json('description')->nullable();
            $table->foreignId('series_id')->nullable()->constrained('series')->nullOnDelete();
            $table->unsignedSmallInteger('series_no')->nullable();
            $table->char('color', 7)->nullable();
            $table->date('released_on')->nullable()->index();
            $table->boolean('is_published')->default(false)->index();
            $table->timestamps();
            $table->softDeletes()->index();
        });

        Schema::create('age_group_book', function (Blueprint $table) {
            $table->foreignId('age_group_id')->constrained()->cascadeOnDelete();
            $table->foreignId('book_id')->constrained()->cascadeOnDelete();
            $table->primary(['age_group_id', 'book_id']);
        });

        Schema::create('book_genre', function (Blueprint $table) {
            $table->foreignId('book_id')->constrained()->cascadeOnDelete();
            $table->foreignId('genre_id')->constrained()->cascadeOnDelete();
            $table->primary(['book_id', 'genre_id']);
        });

        Schema::create('book_person', function (Blueprint $table) {
            $table->id();
            $table->foreignId('book_id')->constrained()->cascadeOnDelete();
            $table->foreignId('person_id')->constrained()->cascadeOnDelete();
            $table->string('role', 20);                   // author, illustrator
            $table->unique(['book_id', 'person_id', 'role']);
        });

        $shop = function (Blueprint $table) {
            $table->string('isbn', 20)->nullable()->index();
            $table->decimal('price', 10, 2)->unsigned()->nullable();       // Dükkan'ın satış fiyatı
            $table->decimal('list_price', 10, 2)->unsigned()->nullable();  // üstü çizili eski fiyat
            $table->timestamp('price_updated_at')->nullable();
            $table->string('stock', 20)->default('in_stock');
            $table->string('shop_url', 500)->nullable();
        };

        Schema::create('editions', function (Blueprint $table) use ($shop) {
            $table->id();
            $table->foreignId('book_id')->constrained()->cascadeOnDelete();
            $table->string('language', 8);
            $table->string('title', 250)->nullable();     // boşsa kitabın adı
            $table->text('description')->nullable();      // boşsa kitabın tanıtımı
            $shop($table);
            foreach (['front_id', 'back_id', 'spine_id'] as $cover) {
                $table->foreignId($cover)->nullable()->constrained('media')->nullOnDelete();
            }
            $table->unsignedSmallInteger('page_count')->nullable();
            $table->string('binding', 20)->nullable();
            $table->decimal('width_mm', 5, 1)->unsigned()->nullable();
            $table->decimal('height_mm', 5, 1)->unsigned()->nullable();
            $table->decimal('thickness_mm', 5, 1)->unsigned()->nullable();
            $table->string('print_no', 60)->nullable();
            $table->unsignedSmallInteger('print_year')->nullable();
            $table->string('original_title', 250)->nullable();
            $table->boolean('preview_enabled')->default(true);
            $table->boolean('is_published')->default(true);
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
            $table->softDeletes()->index();
            $table->index(['book_id', 'is_published', 'sort']);
        });

        Schema::create('edition_person', function (Blueprint $table) { // çevirmenler
            $table->foreignId('edition_id')->constrained()->cascadeOnDelete();
            $table->foreignId('person_id')->constrained()->cascadeOnDelete();
            $table->primary(['edition_id', 'person_id']);
        });

        Schema::create('preview_pages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('edition_id')->constrained()->cascadeOnDelete();
            $table->string('folder', 26)->unique();
            $table->unsignedSmallInteger('width');
            $table->unsignedSmallInteger('height');
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
            $table->index(['edition_id', 'sort']);
        });

        Schema::create('book_sets', function (Blueprint $table) use ($shop) {
            $table->id();
            $table->string('name', 200);
            $table->string('name_en', 200)->nullable();
            $table->string('slug', 220)->unique();
            $table->json('description')->nullable();
            $shop($table);
            $table->foreignId('cover_id')->nullable()->constrained('media')->nullOnDelete();
            $table->char('color', 7)->nullable();
            $table->boolean('is_published')->default(false);
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
            $table->softDeletes()->index();
        });

        Schema::create('book_book_set', function (Blueprint $table) {
            $table->id();
            $table->foreignId('book_set_id')->constrained()->cascadeOnDelete();
            $table->foreignId('book_id')->constrained()->cascadeOnDelete();
            $table->unique(['book_set_id', 'book_id']);
        });

        // Satın Al tıklamaları: ziyaretçiye ait hiçbir bilgi tutulmaz
        Schema::create('shop_clicks', function (Blueprint $table) {
            $table->id();
            $table->string('product_type', 10);           // baski, set
            $table->unsignedBigInteger('product_id');
            $table->string('title', 300);                 // ürün silinse de raporda adı kalır
            $table->string('stock', 20);
            $table->string('locale', 2);
            $table->timestamp('created_at')->useCurrent()->index();
            $table->index(['product_type', 'product_id', 'created_at']);
        });
    }

    public function down(): void
    {
        foreach (['shop_clicks', 'book_book_set', 'book_sets', 'preview_pages', 'edition_person', 'editions', 'book_person', 'book_genre', 'age_group_book', 'books', 'series', 'people', 'genres', 'age_groups'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('media', fn (Blueprint $table) => $table->dropColumn('color'));
    }
};
