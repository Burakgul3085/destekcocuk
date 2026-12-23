<?php

namespace Tests\Feature;

use App\Models\Person;
use App\Support\Rows;
use Tests\Concerns\MakesContent;
use Tests\TestCase;

class PeopleTest extends TestCase
{
    use MakesContent;

    private function person(string $name, string $role = 'author', int $books = 1, array $data = []): Person
    {
        $person = Person::create($data + ['name' => $name]);
        for ($i = 0; $i < $books; $i++) {
            $this->book()->authors()->attach($person, ['role' => $role]);
        }

        return $person;
    }

    public function test_rows_are_filled_evenly_without_a_lonely_card(): void
    {
        foreach (range(1, 60) as $count) {
            foreach ([2, 3, 4, 5, 6] as $columns) {
                $places = collect(Rows::place($count, $columns));
                $rows = $places->countBy('sira');
                $this->assertCount($count, $places);
                $this->assertLessThanOrEqual(1, $rows->max() - $rows->min(), "{$count}/{$columns}");
                $this->assertLessThanOrEqual($columns, $rows->max());
                $this->assertCount($count, $places->unique(fn ($p) => $p['sira'].'-'.$p['yer']));
                $this->assertTrue($places->every(fn ($p) => $p['yer'] >= 1 && 2 * $columns >= $p['yer'] + 1));
            }
        }
        $this->assertSame([], Rows::place(0, 4));
        $this->assertSame([], Rows::styles(0, [4, 3]));
    }

    public function test_tree_is_empty_but_tidy_without_people(): void
    {
        $this->get('/yazarlar-cizerler')->assertOk()->assertSee(t('agac.bos'))->assertDontSee('class="agacevler"', false)->assertDontSee('data-rol', false);
    }

    public function test_tree_shows_every_person_with_role_buttons_and_counts(): void
    {
        $this->person('Çiğdem Yazar', books: 2, data: ['quote' => ['tr' => 'Bir varmış.', 'en' => null]]);
        $this->get('/yazarlar-cizerler')->assertOk()->assertSee('Bir varmış.')->assertDontSee('class="agacsuz', false); // tek görev varken düğme gereksiz

        $this->person('Can Çizer', 'illustrator');
        $this->person('Deniz Yazar', data: ['photo_id' => $this->cover()->id]);
        $html = $this->get('/yazarlar-cizerler')->assertOk()->getContent();
        $this->assertSame(3, substr_count($html, 'class="evtabela"'));
        $this->assertSame(1, preg_match_all('~class="ev foto"~', $html));
        foreach (['' => 3, 'yazar' => 2, 'cizer' => 1] as $role => $count) {
            $this->assertMatchesRegularExpression('~<button type="button" data-rol="'.$role.'"[^>]*>[^<]+<span>'.$count.'</span>~', $html);
        }
        $this->assertStringNotContainsString('<button type="button" data-rol="cevirmen"', $html);
        $this->assertTrue(strpos($html, 'Can Çizer</h2>') < strpos($html, 'Çiğdem Yazar</h2>') && strpos($html, 'Çiğdem Yazar</h2>') < strpos($html, 'Deniz Yazar</h2>'));
        $this->get('/en/authors')->assertOk()->assertSee('Everyone')->assertDontSee('Hepsi');
    }

    public function test_translator_role_needs_a_visible_book(): void
    {
        $person = $this->person('Ada Yazar');
        $hidden = $this->book(['is_published' => false]);
        $hidden->editions()->first()->translators()->attach($person);
        $this->get('/yazarlar-cizerler/ada-yazar')->assertOk()->assertDontSee('gorev cevirmen', false)->assertDontSee('oda-yazar-cevirmen', false);

        $hidden->update(['is_published' => true]);
        $this->get('/yazarlar-cizerler/ada-yazar')->assertSee('gorev cevirmen', false)->assertSee('/gorsel/agac/oda-yazar-cevirmen.webp', false)->assertSee(t('kisi.cevirdi'));
    }

    public function test_room_partners_and_neighbours(): void
    {
        $writer = $this->person('Bora Yazar', books: 3, data: ['quote' => ['tr' => 'Söz "tırnaklı" </script><b>', 'en' => null]]);
        $partner = Person::create(['name' => 'Ela Çizer']);
        $writer->books()->get()->each(fn ($b) => $b->authors()->attach($partner, ['role' => 'illustrator']));
        $once = Person::create(['name' => 'Ferit Çevirmen']);
        $writer->books()->first()->editions()->first()->translators()->attach($once);
        $this->person('Zeki Uzak');

        $response = $this->get('/yazarlar-cizerler/bora-yazar')->assertOk()->assertDontSee('</script><b>', false);
        $html = $response->getContent();
        $this->assertSame(1, preg_match('~data-oda="([^"]+)"~', $html, $m));
        $room = json_decode(html_entity_decode($m[1], ENT_QUOTES), true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame([['yazar'], 'Söz "tırnaklı" </script><b>', null, 3], [$room['roller'], $room['yazi'], $room['foto'], count($room['kitaplar'])]);
        $this->assertSame(1, substr_count($html, 'class="yenikitap"'));

        $with = substr($html, strpos($html, 'class="birlikte"'), strpos($html, 'class="komsular"') - strpos($html, 'class="birlikte"'));
        $this->assertTrue(strpos($with, 'Ela Çizer') < strpos($with, 'Ferit Çevirmen')); // en çok birlikte çalıştığı önde
        $this->assertStringContainsString('+1', $with);
        $this->assertStringNotContainsString('Zeki Uzak', $with);
        $next = substr($html, strpos($html, 'class="komsular"'));
        $this->assertTrue(str_contains($next, 'Ela Çizer') && str_contains($next, 'Zeki Uzak')); // ilk kişinin öncesi listenin sonu
    }

    public function test_photographer_is_named_only_when_known(): void
    {
        $photo = $this->cover();
        $this->person('Foto Kişi', data: ['photo_id' => $photo->id]);
        $this->get('/yazarlar-cizerler/foto-kisi')->assertOk()->assertDontSee('class="fotograf"', false);

        $photo->update(['credit' => 'Ada <b>Işık</b>, CC BY 4.0']);
        $this->get('/yazarlar-cizerler/foto-kisi')->assertSee('Fotoğraf: Ada <b>Işık</b>, CC BY 4.0')->assertDontSee('<b>Işık</b>', false);

        $photo->update(['credit_url' => 'https://ornek.test/foto']);
        $this->get('/yazarlar-cizerler/foto-kisi')->assertSee('<a href="https://ornek.test/foto" target="_blank" rel="noopener nofollow">Fotoğraf: Ada', false);
        $this->get('/en/authors/foto-kisi')->assertOk()->assertSee('Photo: Ada');
    }

    public function test_only_person_has_no_neighbours_and_no_partners(): void
    {
        $this->person('Tek Kişi');
        $this->get('/yazarlar-cizerler/tek-kisi')->assertOk()->assertDontSee('class="komsuiki"', false)->assertDontSee('class="birlikte"', false)->assertDontSee('class="odasoz"', false)->assertSee(t('kisi.bir_kitap'))->assertSee(t('kisi.agaca_don'));
    }

    public function test_every_picture_of_the_tree_exists(): void
    {
        foreach (range(1, 16) as $id) {
            $this->assertFileExists(public_path((new Person)->forceFill(['id' => $id])->resident()['resim']));
        }
        foreach (['yazar', 'cizer', 'cevirmen'] as $role) {
            foreach (range(0, 3) as $n) {
                $this->assertFileExists(public_path("gorsel/agac/{$role}{$n}.webp"));
            }
        }
        foreach (['yazar', 'cizer', 'cevirmen', 'yazar-cizer', 'yazar-cevirmen', 'cizer-cevirmen', 'yazar-cizer-cevirmen'] as $roles) {
            $this->assertFileExists(public_path("gorsel/agac/oda-{$roles}.webp"));
        }
        $this->assertSame(19, (new Person(['name' => 'Ali Kocabıyık-Hacıhasanefendioğlu']))->longestWord());
    }
}
