<?php

use App\Support\PageCache;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // İki gönderim hesabı: bildirim (formlar, şifre) ve bülten. Şifre şifrelenmiş durur (App\Support\Postman)
        Schema::create('mail_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('kind', 10)->unique();
            $table->boolean('use_notice')->default(false);            // bülten ayrı hesap yerine bildirim hesabını kullansın
            $table->string('host', 190)->nullable();
            $table->unsignedSmallInteger('port')->default(465);
            $table->string('encryption', 4)->default('ssl');          // ssl, tls, yok
            $table->string('username', 190)->nullable();
            $table->text('password')->nullable();
            $table->string('from_address', 190)->nullable();
            $table->string('from_name', 120)->nullable();
            $table->string('reply_to', 190)->nullable();
            $table->unsignedInteger('per_hour')->default(100);
            $table->timestamp('last_ok_at')->nullable();
            $table->timestamp('last_error_at')->nullable();
            $table->string('last_error', 500)->nullable();
            $table->timestamps();
        });

        Schema::create('forms', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);                              // yalnız panelde görünür
            $table->json('title')->nullable();
            $table->json('text')->nullable();
            $table->json('fields')->nullable();                       // App\Support\FormFields
            $table->json('button')->nullable();
            $table->json('success')->nullable();
            $table->json('notify')->nullable();                       // bildirim gidecek adresler
            $table->boolean('reply_on')->default(false);
            $table->json('reply_subject')->nullable();
            $table->json('reply_body')->nullable();
            $table->boolean('is_open')->default(true);
            $table->timestamps();
            $table->softDeletes()->index();
        });

        // Cevaplar soru yazılarıyla birlikte saklanır: form sonradan değişse de başvuru okunur kalır
        Schema::create('form_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('form_id')->nullable()->constrained()->nullOnDelete();
            $table->string('form_name', 120);
            $table->string('status', 10)->default('yeni')->index();
            $table->string('sender', 160)->nullable();
            $table->string('email', 190)->nullable();
            $table->json('answers');
            $table->string('locale', 2)->default('tr');
            $table->string('page', 200)->nullable();
            $table->string('folder', 26)->nullable();                 // yüklenen dosyaların gizli klasörü
            $table->string('notice_state', 10)->nullable();           // bekliyor, gitti, hata
            $table->string('reply_state', 10)->nullable();
            $table->string('mail_error', 500)->nullable();
            $table->json('replies')->nullable();                      // panelden yazılan cevaplar
            $table->text('note')->nullable();
            $table->timestamps();
            $table->softDeletes()->index();
            $table->index('created_at');
        });

        Schema::create('subscribers', function (Blueprint $table) {
            $table->id();
            $table->string('email', 190)->unique();
            $table->string('locale', 2)->default('tr');
            $table->string('status', 10)->default('bekliyor')->index(); // bekliyor, uye, cikti
            $table->string('token', 48)->unique();
            $table->string('consent', 500)->nullable();               // izin verirken gördüğü cümle
            $table->string('source', 10)->default('site');
            $table->timestamp('asked_at')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('left_at')->nullable();
            $table->timestamps();
            $table->softDeletes()->index();
        });

        Schema::create('newsletters', function (Blueprint $table) {
            $table->id();
            $table->json('subject');
            $table->json('intro')->nullable();                        // gelen kutusunda konunun yanında görünen cümle
            $table->json('body')->nullable();                         // App\Support\Blocks
            $table->string('audience', 5)->default('hepsi');          // hepsi, tr, en
            $table->string('status', 10)->default('taslak')->index(); // taslak, gidiyor, durdu, gitti
            $table->string('problem', 500)->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
            $table->softDeletes()->index();
        });

        Schema::create('newsletter_deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('newsletter_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subscriber_id')->constrained()->cascadeOnDelete();
            $table->string('status', 10)->default('sirada');          // sirada, gidiyor, gitti, hata, atlandi
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->string('error', 300)->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->unique(['newsletter_id', 'subscriber_id']);
            $table->index(['newsletter_id', 'status', 'attempts', 'id'], 'teslim_sira');
        });

        $this->defaults();
        Cache::forget('ayarlar');                                     // hazır ayar ve sayfa kopyaları yenilensin
        PageCache::flush();
    }

    /** Kurulumla gelen iki form, menü bağlantıları ve ana sayfa bölümleri; hepsi panelden değişir */
    private function defaults(): void
    {
        $now = now();
        $stamp = ['created_at' => $now, 'updated_at' => $now];
        $json = fn ($v) => json_encode($v, JSON_UNESCAPED_UNICODE);
        $field = fn (string $id, string $type, string $tr, string $en, bool $required = false, array $more = []) => ['id' => $id, 'type' => $type, 'label' => ['tr' => $tr, 'en' => $en], 'required' => $required] + $more;
        $options = fn (array $list) => ['options' => collect($list)->map(fn ($en, $tr) => ['tr' => $tr, 'en' => $en])->values()->all()];

        DB::table('mail_accounts')->insert([['kind' => 'bildirim', 'use_notice' => false] + $stamp, ['kind' => 'bulten', 'use_notice' => true] + $stamp]);

        $contact = DB::table('forms')->insertGetId([
            'name' => 'İletişim formu',
            'title' => $json(['tr' => 'Bir mektup bırakın', 'en' => 'Leave us a letter']),
            'fields' => $json([
                $field('ad', 'metin', 'Adınız', 'Your name', true, ['half' => true]),
                $field('eposta', 'eposta', 'E-posta adresiniz', 'Your e-mail', true, ['half' => true]),
                $field('konu', 'secim', 'Konu', 'Topic', true, $options(['Kitaplar hakkında' => 'About the books', 'Dosya göndermek istiyorum (yazar, çizer)' => 'Submitting my work (author, illustrator)', 'Yurt dışı yayın hakları' => 'Foreign rights', 'Basın ve iş birliği' => 'Press and partnerships', 'Başka bir konu' => 'Something else'])),
                $field('mesaj', 'uzun', 'Mesajınız', 'Your message', true),
                $field('dosya', 'dosya', 'Dosya', 'File'),
            ]),
            'button' => $json(['tr' => 'Mektubu gönder', 'en' => 'Send the letter']),
            'success' => $json(['tr' => 'Mektubunuz bize ulaştı. En kısa sürede yanıtlayacağız.', 'en' => 'Your letter has arrived. We will reply as soon as we can.']),
            'reply_on' => true,
            'reply_subject' => $json(['tr' => 'Mektubunuz bize ulaştı', 'en' => 'We have received your letter']),
            'reply_body' => $json(['tr' => "Merhaba {ad},\n\nBize yazdığınız için teşekkür ederiz. Mesajınızı okuyup size bu adresten döneceğiz.", 'en' => "Hello {ad},\n\nThank you for writing to us. We will read your message and reply to this address."]),
        ] + $stamp);

        $bulk = DB::table('forms')->insertGetId([
            'name' => 'Toplu alım formu',
            'title' => $json(['tr' => 'Teklif isteyin', 'en' => 'Ask for a quote']),
            'fields' => $json([
                $field('ad', 'metin', 'Adınız soyadınız', 'Your full name', true, ['half' => true]),
                $field('kurum', 'metin', 'Kurumunuzun adı', 'Your organisation', true, ['half' => true]),
                $field('eposta', 'eposta', 'E-posta adresiniz', 'Your e-mail', true, ['half' => true]),
                $field('telefon', 'telefon', 'Telefonunuz', 'Your phone', true, ['half' => true]),
                $field('tur', 'secim', 'Kurum türü', 'Type of organisation', true, ['half' => true] + $options(['Okul' => 'School', 'Kütüphane' => 'Library', 'Belediye' => 'Municipality', 'Şirket ya da dernek' => 'Company or association', 'Kitabevi' => 'Bookshop', 'Diğer' => 'Other'])),
                $field('adet', 'sayi', 'Toplam kaç kitap?', 'How many books in total?', true, ['half' => true]),
                $field('kitaplar', 'kitap', 'Hangi kitapları istiyorsunuz?', 'Which books would you like?'),
                $field('not', 'uzun', 'Eklemek istedikleriniz', 'Anything to add?'),
            ]),
            'button' => $json(['tr' => 'Teklif iste', 'en' => 'Ask for a quote']),
            'success' => $json(['tr' => 'Talebiniz bize ulaştı. Teklifinizi hazırlayıp size döneceğiz.', 'en' => 'We have received your request. We will prepare a quote and get back to you.']),
            'reply_on' => true,
            'reply_subject' => $json(['tr' => 'Toplu alım talebiniz bize ulaştı', 'en' => 'We have received your bulk order request']),
            'reply_body' => $json(['tr' => "Merhaba {ad},\n\nToplu alım talebinizi aldık. Kitaplara ve adede göre teklifinizi hazırlayıp size döneceğiz.", 'en' => "Hello {ad},\n\nWe have received your bulk order request. We will prepare a quote based on the titles and quantity and get back to you."]),
        ] + $stamp);

        DB::table('settings')->insert([['key' => 'contact.form', 'value' => $json($contact)] + $stamp, ['key' => 'bulk.form', 'value' => $json($bulk)] + $stamp]);

        foreach (['ust' => ['bulk', 'contact'], 'alt' => ['bulk', 'contact', 'newsletter']] as $place => $routes) {
            foreach ($routes as $i => $route) {
                DB::table('menu_items')->insert(['place' => $place, 'target' => "sayfa:{$route}", 'sort' => 50 + $i] + $stamp);
            }
        }

        $sort = (int) DB::table('home_sections')->max('sort');
        foreach ([
            ['toplu', ['baslik' => ['tr' => 'Sınıfınıza bir kamyon hikâye', 'en' => 'A truckload of stories for your class'], 'metin' => ['tr' => 'Okul, kütüphane ve kurumlar için toplu alım. Kitapları ve adedi yazın, size özel teklifi hazırlayalım.', 'en' => 'Bulk orders for schools, libraries and organisations. Tell us the titles and the quantity and we will prepare a quote for you.'], 'dugme' => ['tr' => 'Teklif isteyin', 'en' => 'Ask for a quote']]],
            ['bulten', ['baslik' => ['tr' => 'Şişede mektup var', 'en' => 'A message in a bottle'], 'metin' => ['tr' => 'Yeni kitaplar ve okuma önerileri ayda bir size gelsin.', 'en' => 'New books and reading ideas, once a month.']]],
        ] as $i => [$type, $data]) {
            DB::table('home_sections')->insert(['type' => $type, 'data' => $json($data), 'sort' => $sort + $i + 1] + $stamp);
        }
    }

    public function down(): void
    {
        DB::table('settings')->whereIn('key', ['contact.form', 'bulk.form'])->delete();
        DB::table('menu_items')->whereIn('target', ['sayfa:bulk', 'sayfa:contact', 'sayfa:newsletter'])->delete();
        DB::table('home_sections')->whereIn('type', ['toplu', 'bulten'])->delete();
        foreach (['newsletter_deliveries', 'newsletters', 'subscribers', 'form_submissions', 'forms', 'mail_accounts'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
