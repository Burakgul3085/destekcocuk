<?php

namespace Database\Seeders;

use App\Enums\Binding;
use App\Enums\Stock;
use App\Models\AgeGroup;
use App\Models\Book;
use App\Models\BookSet;
use App\Models\Genre;
use App\Models\Person;
use App\Models\Series;
use App\Support\MediaStore;
use App\Support\PageStore;
use Illuminate\Database\Seeder;
use RuntimeException;

/** Yalnız yerelde denemek için uydurma kitaplar: php artisan db:seed --class=OrnekKitaplar */
class OrnekKitaplar extends Seeder
{
    public function run(): void
    {
        $from = base_path('../tasarim-denemesi/public');
        if (! app()->isLocal() || ! is_dir($from)) {
            throw new RuntimeException('Örnek kitaplar yalnız yerel bilgisayarda kurulur.');
        }
        if (Book::withTrashed()->exists()) {
            $this->command?->warn('Kitap kaydı var, örnekler eklenmedi.');

            return;
        }

        $cover = fn (string $name) => is_file($file = "{$from}/kapak/{$name}.webp") ? MediaStore::store($file, "Kapak - {$name}.webp")->id : null;
        $ages = collect(['0-3', '3-5', '6-8', '9-12'])->mapWithKeys(fn ($a) => [$a => AgeGroup::create(['name' => ['tr' => "{$a} yaş", 'en' => "Ages {$a}"]])]);
        $genre = fn (string $tr, string $en) => Genre::where('slug', str($tr)->slug('-', 'tr'))->first() ?? Genre::create(['name' => ['tr' => $tr, 'en' => $en]]);
        $person = fn (string $name) => Person::where('name', $name)->first() ?? Person::create(['name' => $name]);
        $series = Series::create(['name' => 'Vakvak’ın Maceraları', 'color' => '#3DA5B8', 'description' => ['tr' => 'Küçük ördek Vakvak her kitapta göletten biraz daha uzağa yüzer. Cesaret, merak ve dostluk üzerine dört kitap.', 'en' => 'In every book Quackers the little duck swims a little further from the pond.']]);

        $rows = [
            ['goletin-en-cesur-ordegi', 'Göletin En Cesur Ördeği', 'The Bravest Duck on the Pond', 'Elif Örnek', 'Can Örnek', '3-5', ['Resimli Kitap', 'Picture Book'], 180, 240, Stock::InStock, 48, Binding::Hardcover, 1, "Küçük ördek Vakvak, gölün öbür ucuna hiç gitmemiştir. Ta ki bir gece gökten suya parlak bir şey düşene kadar…\n\nKorkuyla merakın yarıştığı, dostlukla biten sıcacık bir yolculuk."],
            ['tilkinin-kayip-atkisi', 'Tilkinin Kayıp Atkısı', null, 'Deniz Örnek', 'Ada Örnek', '3-5', ['Hikâye', 'Story'], 165, 220, Stock::InStock, 40, Binding::Paperback, null, 'Sonbaharın en rüzgârlı gününde tilkinin atkısı uçup gider. Atkının peşinde bütün orman birbirini yeniden tanır.'],
            ['ay-dede-uyuyakalinca', 'Ay Dede Uyuyakalınca', null, 'Selin Örnek', 'Can Örnek', '0-3', ['Masal', 'Fairy Tale'], 150, null, Stock::InStock, 16, Binding::Board, null, 'Ay Dede bir gece nöbette uyuyakalır. Yıldızlar onu uyandırmadan geceyi aydınlatmanın bir yolunu bulmalıdır.'],
            ['balinanin-sarkisi', 'Balinanın Şarkısı', null, 'Mert Örnek', 'Ada Örnek', '6-8', ['İlk Okuma', 'Early Reader'], 190, 250, Stock::Preorder, 64, Binding::Paperback, null, 'Denizin en derininden gelen şarkıyı yalnızca bir çocuk duyar. Peki balina kime sesleniyor?'],
            ['bulutlara-giden-balon', 'Bulutlara Giden Balon', null, 'Elif Örnek', 'Deniz Örnek', '6-8', ['Hikâye', 'Story'], 175, null, Stock::InStock, 56, Binding::Hardcover, null, 'Çatı katında bulunan eski bir balon, iki kardeşi bulutların üstündeki komşularla tanıştırır.'],
            ['baykus-dedektif', 'Baykuş Dedektif: Gece Nöbeti', null, 'Kerem Örnek', 'Ada Örnek', '9-12', ['Roman', 'Novel'], 210, 280, Stock::InStock, 176, Binding::Paperback, null, 'Şehrin bütün sokak lambaları aynı gece söner. Baykuş Dedektif’in elinde yalnızca bir tüy ve yarım bir not vardır.'],
            ['ayi-ile-bal-kavanozu', 'Ayı ile Bal Kavanozu', null, 'Deniz Örnek', 'Can Örnek', '0-3', ['Resimli Kitap', 'Picture Book'], 140, null, Stock::SoldOut, 28, Binding::Board, null, 'Paylaşmak bazen bir kavanoz baldan, bazen de son kaşıktan vazgeçmektir.'],
            ['deniz-fenerinin-sirri', 'Deniz Fenerinin Sırrı', null, 'Selin Örnek', 'Deniz Örnek', '9-12', ['Roman', 'Novel'], 220, 290, Stock::InStock, 192, Binding::Paperback, null, 'Kimsenin yaşamadığı fenerde her gece ışık yanar. Yaz tatili, dört arkadaş için bir sırra dönüşür.'],
            ['vakvak-ormanda', 'Vakvak Ormanda', null, 'Elif Örnek', 'Can Örnek', '3-5', ['Resimli Kitap', 'Picture Book'], 180, 240, Stock::InStock, 48, Binding::Hardcover, 2, 'Vakvak bu kez suyun bittiği yerde başlayan ormanı merak eder.'],
            ['vakvak-denizde', 'Vakvak Denizde', null, 'Elif Örnek', 'Can Örnek', '3-5', ['Resimli Kitap', 'Picture Book'], 180, 240, Stock::InStock, 48, Binding::Hardcover, 3, 'Gölet küçük gelince ne yapılır? Elbette denize açılınır.'],
            ['vakvak-gokyuzunde', 'Vakvak Gökyüzünde', null, 'Elif Örnek', 'Can Örnek', '3-5', ['Resimli Kitap', 'Picture Book'], 195, null, Stock::Preorder, 48, Binding::Hardcover, 4, 'Kanatları olan herkes uçabilir mi? Vakvak ilk kez göğe bakar.'],
        ];

        foreach ($rows as $i => [$slug, $title, $titleEn, $author, $artist, $age, $kind, $price, $list, $stock, $count, $binding, $no, $text]) {
            $book = Book::create(['title' => $title, 'title_en' => $titleEn, 'slug' => $slug, 'description' => ['tr' => $text, 'en' => null], 'series_id' => $no ? $series->id : null, 'series_no' => $no, 'released_on' => now()->subDays($i * 9), 'is_published' => true]);
            $book->authors()->attach($person($author));
            $book->illustrators()->attach($person($artist));
            $book->ageGroups()->attach($ages[$age]);
            $book->genres()->attach($genre(...$kind));
            $edition = $book->editions()->create([
                'language' => 'tr', 'price' => $price, 'list_price' => $list, 'stock' => $stock, 'shop_url' => 'https://destekdukkan.com/magaza', 'page_count' => $count, 'binding' => $binding,
                'width_mm' => 210, 'height_mm' => 280, 'front_id' => $cover($slug), 'back_id' => $cover("arka-{$slug}"), 'print_no' => '1. baskı', 'print_year' => 2026,
            ]);
            if ($i === 0) {
                $en = $book->editions()->create(['language' => 'en', 'title' => $titleEn, 'description' => 'Quackers the little duck has never crossed the pond. Until one night, when something bright falls from the sky into the water… A warm journey where fear races curiosity and friendship wins.', 'price' => 210, 'list_price' => 260, 'stock' => Stock::Preorder, 'shop_url' => 'https://destekdukkan.com/magaza', 'page_count' => 48, 'binding' => Binding::Hardcover, 'width_mm' => 210, 'height_mm' => 280, 'front_id' => $cover("{$slug}-en"), 'back_id' => $cover("arka-{$slug}-en"), 'sort' => 2]);
                $en->translators()->attach($person('Ada Örnek'));
                foreach (['tr' => $edition, 'en' => $en] as $code => $target) {
                    foreach (range(1, 8) as $n) {
                        PageStore::store($target, "{$from}/sayfa/{$code}-{$n}.webp");
                    }
                }
            }
        }

        $set = BookSet::create(['name' => 'Vakvak’ın Maceraları Seti', 'name_en' => 'Quackers Box Set', 'description' => ['tr' => 'Serinin dört kitabı bir arada.', 'en' => 'All four books of the series together.'], 'price' => 640, 'list_price' => 900, 'shop_url' => 'https://destekdukkan.com/magaza', 'is_published' => true]);
        $set->books()->attach($series->books()->pluck('id'));
        $set = BookSet::create(['name' => 'Uyku Öncesi Seti', 'description' => ['tr' => 'Yatağa girince okunacak iki kısa masal.', 'en' => null], 'price' => 260, 'shop_url' => 'https://destekdukkan.com/magaza', 'is_published' => true]);
        $set->books()->attach(Book::whereIn('slug', ['ay-dede-uyuyakalinca', 'ayi-ile-bal-kavanozu'])->pluck('id'));
    }
}
