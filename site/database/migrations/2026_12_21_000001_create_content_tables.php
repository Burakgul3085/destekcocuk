<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('people', function (Blueprint $table) {
            $table->foreignId('photo_id')->nullable()->after('slug')->constrained('media')->nullOnDelete();
            $table->json('bio')->nullable()->after('photo_id');
            $table->json('quote')->nullable()->after('bio');          // ana sayfada pencereden söylediği kısa söz
            $table->boolean('has_profile')->default(true)->after('quote');
        });

        Schema::create('post_categories', function (Blueprint $table) {
            $table->id();
            $table->json('name');
            $table->string('slug', 120)->unique();
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
            $table->softDeletes()->index();
        });

        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->json('title');
            $table->string('slug', 220)->unique();
            $table->json('excerpt')->nullable();
            $table->json('body')->nullable();                         // bölümler: App\Support\Blocks
            $table->foreignId('post_category_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('cover_id')->nullable()->constrained('media')->nullOnDelete();
            $table->string('author', 160)->nullable();
            $table->boolean('is_published')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->boolean('comments_open')->default(true);
            $table->timestamps();
            $table->softDeletes()->index();
            $table->index(['is_published', 'published_at']);
        });

        Schema::create('pages', function (Blueprint $table) {
            $table->id();
            $table->json('title');
            $table->string('slug', 220)->unique();
            $table->json('description')->nullable();
            $table->json('body')->nullable();
            $table->boolean('is_published')->default(false);
            $table->timestamps();
            $table->softDeletes()->index();
        });

        // Ziyaretçiden yalnız ad ve yorum alınır; e-posta, IP gibi kişisel bilgi tutulmaz
        Schema::create('comments', function (Blueprint $table) {
            $table->id();
            $table->string('commentable_type', 20);                   // kitap, yazi
            $table->unsignedBigInteger('commentable_id');
            $table->string('name', 60);
            $table->text('body');
            $table->string('locale', 2)->default('tr');
            $table->string('status', 10)->default('pending')->index();
            $table->timestamps();
            $table->softDeletes()->index();
            $table->index(['commentable_type', 'commentable_id', 'status']);
        });

        Schema::create('menu_items', function (Blueprint $table) {
            $table->id();
            $table->string('place', 10);                              // ust, alt, yasal
            $table->json('label')->nullable();                        // boşsa gittiği yerin adı
            $table->string('target', 80);                             // App\Support\Links
            $table->string('url', 500)->nullable();
            $table->boolean('is_visible')->default(true);
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
            $table->softDeletes()->index();
        });

        Schema::create('home_sections', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20);
            $table->json('data')->nullable();
            $table->boolean('is_visible')->default(true);
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
            $table->softDeletes()->index();
        });

        // Her kayıt sahnenin bir sürümüdür; en yenisi sitede görünür, eskilere dönülebilir
        Schema::create('scene_versions', function (Blueprint $table) {
            $table->id();
            $table->json('data');
            $table->string('folder', 26)->nullable();                 // ilk karelerin klasörü
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('user_name')->nullable();
            $table->timestamps();
        });

        $this->defaults();
    }

    /** Site ilk kurulduğunda gelen menü ve ana sayfa; hepsi panelden değişir */
    private function defaults(): void
    {
        $now = now();
        foreach (['ust', 'alt'] as $place) {
            foreach (['books', 'series', 'sets', 'people', 'posts'] as $i => $item) {
                DB::table('menu_items')->insert(['place' => $place, 'target' => "sayfa:{$item}.index", 'sort' => $i + 1, 'created_at' => $now, 'updated_at' => $now]);
            }
        }

        $sections = [
            ['raf', ['baslik' => ['tr' => 'Yeni çıkanlar', 'en' => 'New arrivals'], 'kaynak' => 'yeni', 'sayi' => 12, 'yaslar' => true]],
            ['seri', []],
            ['onizleme', ['baslik' => ['tr' => 'Önce içine bakın', 'en' => 'Take a look inside'], 'metin' => ['tr' => 'Sayfayı köşesinden tutup çevirin. Çizimleri ve yazı boyunu almadan önce görün.', 'en' => 'Grab the corner and turn the page. See the pictures and the text size before you buy.']]],
            ['setler', ['baslik' => ['tr' => 'Birlikte daha güzel', 'en' => 'Better together'], 'sayi' => 3]],
            ['kisiler', ['baslik' => ['tr' => 'Hikâyelerin yaşadığı ev', 'en' => 'The house where stories live'], 'sayi' => 6]],
            ['blog', ['baslik' => ['tr' => 'Okuma köşesi', 'en' => 'Reading corner'], 'sayi' => 3]],
        ];
        foreach ($sections as $i => [$type, $data]) {
            DB::table('home_sections')->insert(['type' => $type, 'data' => json_encode($data, JSON_UNESCAPED_UNICODE), 'sort' => $i + 1, 'created_at' => $now, 'updated_at' => $now]);
        }
    }

    public function down(): void
    {
        foreach (['scene_versions', 'home_sections', 'menu_items', 'comments', 'pages', 'posts', 'post_categories'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('people', function (Blueprint $table) {
            $table->dropConstrainedForeignId('photo_id');
            $table->dropColumn(['bio', 'quote', 'has_profile']);
        });
    }
};
