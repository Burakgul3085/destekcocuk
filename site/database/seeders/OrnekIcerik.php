<?php

namespace Database\Seeders;

use App\Enums\CommentStatus;
use App\Models\Book;
use App\Models\Comment;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\Person;
use App\Models\Post;
use App\Models\PostCategory;
use App\Support\MediaStore;
use Illuminate\Database\Seeder;
use RuntimeException;

/** Yalnız yerelde denemek için uydurma blog, sayfa, kişi ve yorumlar: php artisan db:seed --class=OrnekIcerik (önce OrnekKitaplar) */
class OrnekIcerik extends Seeder
{
    public function run(): void
    {
        $from = base_path('../tasarim-denemesi/public/blog');
        if (! app()->isLocal() || ! is_dir($from)) {
            throw new RuntimeException('Örnek içerik yalnız yerel bilgisayarda kurulur.');
        }
        if (Post::withTrashed()->exists() || Page::withTrashed()->exists()) {
            $this->command?->warn('Blog ya da sayfa kaydı var, örnekler eklenmedi.');

            return;
        }

        foreach ([
            'Elif Örnek' => ['Önce ördeği duydum, sonra yazdım.', 'I heard the duck first, then I wrote.', "Elif Örnek gölet kenarında büyüdü. İlk hikâyesini yedi yaşında, evdeki buzdolabının kapısına yazdı.\n\nVakvak’ın Maceraları dizisini, kızına her gece anlattığı uydurma ördek hikâyelerinden derledi."],
            'Can Örnek' => ['Her kitaba bir salyangoz saklarım.', 'I hide a snail in every book.', 'Can Örnek kâğıt keserek resim yapar. Çizdiği her kitabın bir sayfasında küçük bir salyangoz gizlidir.'],
            'Ada Örnek' => ['Kırmızı hep önce biter.', 'Red always runs out first.', 'Ada Örnek çizer ve çevirir. Boya kutusunda en çok kırmızı eksilir.'],
            'Deniz Örnek' => ['Tilkiler atkı takmalı.', 'Foxes should wear scarves.', null], 'Selin Örnek' => ['Ay Dede gerçekten horluyor.', null, null], 'Kerem Örnek' => ['İyi bir dedektif çok soru sorar.', null, null],
        ] as $name => [$tr, $en, $bio]) {
            Person::where('name', $name)->first()?->update(['quote' => ['tr' => $tr, 'en' => $en], 'bio' => ['tr' => $bio, 'en' => null]]);
        }

        $media = fn (string $n) => MediaStore::store("{$from}/{$n}.webp", "Blog - {$n}.webp")->id;
        $text = fn (string $tr, ?string $en = null) => ['type' => 'metin', 'data' => ['metin' => ['tr' => $tr, 'en' => $en]]];
        $parents = PostCategory::create(['name' => ['tr' => 'Ebeveynlere', 'en' => 'For parents']]);
        $kitchen = PostCategory::create(['name' => ['tr' => 'Kitabın mutfağı', 'en' => 'Behind the book']]);
        $books = Book::whereIn('slug', ['ay-dede-uyuyakalinca', 'ayi-ile-bal-kavanozu'])->pluck('id')->all();

        Post::create([
            'title' => ['tr' => 'Uykudan önce on dakika: okuma alışkanlığı nasıl başlar?', 'en' => 'Ten minutes before bed: how a reading habit begins'], 'excerpt' => ['tr' => 'Her gece aynı saatte, aynı köşede. Küçük bir ritüelin büyük etkisi.', 'en' => 'The same time, the same corner, every night.'],
            'post_category_id' => $parents->id, 'cover_id' => $media('uyku'), 'author' => 'Elif Örnek', 'is_published' => true, 'published_at' => now()->subDays(2),
            'body' => [
                $text('<p>Okuma alışkanlığı uzun saatlerle değil, kısa ve düzenli anlarla başlar. Günde on dakika, haftada bir saatten daha çok iş görür.</p><h2>Köşeyi birlikte seçin</h2><p>Bir minder, bir lamba ve çocuğun uzanabileceği alçak bir raf yeter. Kitabı onun seçmesine izin verin; aynı kitabı onuncu kez seçse bile.</p>', '<p>A reading habit starts with short, regular moments, not long hours.</p><h2>Choose the corner together</h2><p>A cushion, a lamp and a low shelf are enough. Let them pick the book, even for the tenth time.</p>'),
                ['type' => 'alinti', 'data' => ['soz' => ['tr' => 'Çocuk aynı kitabı yeniden istiyorsa, o kitap işini yapıyor demektir.', 'en' => null], 'kim' => 'Elif Örnek']],
                $text('<h2>Üç küçük kural</h2><ol><li>Telefonlar odanın dışında kalsın.</li><li>Sayfayı çocuk çevirsin.</li><li>Yarıda kesilen hikâye yarın sürsün.</li></ol>'),
                ['type' => 'kitap', 'data' => ['books' => $books]],
            ],
        ]);
        Post::create([
            'title' => ['tr' => 'Bir resimli kitap nasıl doğar?', 'en' => null], 'post_category_id' => $kitchen->id, 'cover_id' => $media('resim'), 'author' => 'Can Örnek', 'is_published' => true, 'published_at' => now()->subDays(9),
            'body' => [$text('<p>Her şey bir karalama ile başlar. Vakvak’ın ilk çizimi bir market fişinin arkasındaydı.</p><h2>Önce ışık, sonra renk</h2><p>Kâğıtları kesip üst üste dizerim, yanından lamba tutarım. Gölge doğru düşerse sayfa da doğrudur.</p>'), ['type' => 'gorsel', 'data' => ['media_id' => $media('yolculuk'), 'yazi' => ['tr' => 'Kesilmiş kâğıtlardan bir deneme.', 'en' => null], 'genis' => true]]],
        ]);
        Post::create([
            'title' => ['tr' => 'Uzun yolda çocukla ne okunur?', 'en' => null], 'excerpt' => ['tr' => 'Araba, otobüs ya da uçak: yanınıza alabileceğiniz kısa hikâyeler.', 'en' => null], 'post_category_id' => $parents->id, 'cover_id' => $media('yolculuk'), 'is_published' => true, 'published_at' => now()->subDays(20),
            'body' => [$text('<p>Yolda dikkat çabuk dağılır; kısa bölümlü kitaplar seçin. Sesli okumak mide bulantısına da iyi gelir, çünkü çocuk dışarıya bakarak dinler.</p>')],
        ]);
        Post::create(['title' => ['tr' => 'Taslak: yaz okuma listesi', 'en' => null], 'is_published' => false, 'body' => [$text('<p>Henüz yazılıyor.</p>')]]);

        $about = Page::create(['title' => ['tr' => 'Hakkımızda', 'en' => 'About us'], 'is_published' => true, 'body' => [
            $text('<p>Bu sayfa örnektir. Gerçek tanıtım yazısı yayınevinden gelecek ve panelden buraya yazılacak.</p><h2>Ne yapıyoruz?</h2><p>0-12 yaş için resimli kitaplar, ilk okuma kitapları ve romanlar yayımlıyoruz.</p>', '<p>This is a sample page. The real text will come from the publisher.</p>'),
            ['type' => 'dugme', 'data' => ['target' => 'sayfa:books.index', 'yazi' => ['tr' => 'Kitaplara bakın', 'en' => 'See the books']]],
        ]]);
        $legal = Page::create(['title' => ['tr' => 'KVKK aydınlatma metni', 'en' => 'Privacy notice'], 'slug' => 'kvkk', 'is_published' => true, 'body' => [$text('<p>Örnek metin. Yayınevinin hukuk birimi onaylı metni panelden buraya yapıştırılacak.</p>')]]);
        MenuItem::create(['place' => 'alt', 'target' => "icerik:{$about->id}"]);
        MenuItem::create(['place' => 'yasal', 'target' => "icerik:{$legal->id}"]);

        $book = Book::where('slug', 'goletin-en-cesur-ordegi')->first();
        $post = Post::latest('published_at')->first();
        foreach ([
            [$book, 'Ayşe', 'Kızım üç gecedir aynı sayfada durup yıldızı arıyor. Çizimler çok güzel.', CommentStatus::Approved], [$book, 'Murat', 'Kâğıdı kalın, küçük ellere dayanıyor. Sonunu biraz hızlı bulduk.', CommentStatus::Approved],
            [$book, 'Derya', 'Serinin ikinci kitabını da aldık, sırayla okumak şart değilmiş.', CommentStatus::Pending], [$post, 'Zeynep', 'Telefonları odanın dışında bırakma kuralı bizde de işe yaradı.', CommentStatus::Approved],
        ] as $i => [$subject, $name, $body, $status]) {
            $subject && (new Comment(['commentable_type' => $subject::commentType(), 'commentable_id' => $subject->id, 'name' => $name, 'body' => $body, 'locale' => 'tr', 'status' => $status]))->forceFill(['created_at' => now()->subDays(6 - $i)])->save();
        }
    }
}
