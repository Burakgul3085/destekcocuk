<?php

namespace Tests\Feature;

use App\Enums\TranslationStatus;
use App\Filament\Pages\Translations;
use App\Models\Person;
use App\Models\Post;
use App\Models\TranslationState;
use App\Support\Settings;
use App\Support\Translation\Engine;
use App\Support\Translation\HtmlText;
use App\Support\Translation\Pronouns;
use App\Support\Translation\Translator;
use Livewire\Livewire;
use RuntimeException;
use Tests\Concerns\MakesContent;
use Tests\TestCase;

/** Sunucudaki çeviri programının yerine geçen, ne istendiğini kaydeden deneme programı */
class FakeEngine implements Engine
{
    public ?string $problem = null;

    public bool $broken = false;

    /** @var array<string, ?string> belirli yazılara verilecek karşılık */
    public array $answers = [];

    /** @var list<array{0: list<string>, 1: array<string, string>}> */
    public array $calls = [];

    public function problem(): ?string
    {
        return $this->problem;
    }

    public function translate(array $texts, array $names): array
    {
        if ($this->broken) {
            throw new RuntimeException('Program çöktü');
        }
        $this->calls[] = [$texts, $names];

        return array_map(fn ($t) => array_key_exists($t, $this->answers) ? $this->answers[$t] : "EN {$t}", $texts);
    }

    public function sent(): array
    {
        return array_merge(...array_map(fn ($c) => $c[0], $this->calls ?: [[[]]]));
    }
}

class TranslationTest extends TestCase
{
    use MakesContent;

    private FakeEngine $engine;

    protected function setUp(): void
    {
        parent::setUp();
        $this->app->instance(Engine::class, $this->engine = new FakeEngine);
    }

    private function state(object $model): ?TranslationState
    {
        return TranslationState::where('type', Translator::type($model))->where('record_id', $model->getKey())->first();
    }

    public function test_empty_english_is_filled_and_hand_written_english_is_kept(): void
    {
        $auto = $this->book(['description' => ['tr' => 'Küçük ördek gölde yüzer.', 'en' => null]]);
        $hand = $this->book(['description' => ['tr' => 'Ayı uyur.', 'en' => 'The bear is sleeping.']]);

        $this->assertSame(TranslationStatus::Waiting, $this->state($auto)->status);
        $this->assertSame(TranslationStatus::Done, $this->state($hand)->status);
        $this->assertGreaterThanOrEqual(1, Translator::run(5));

        $this->assertSame('EN Küçük ördek gölde yüzer.', $auto->fresh()->description['en']);
        $this->assertSame('The bear is sleeping.', $hand->fresh()->description['en']);
        $this->assertNotContains('Ayı uyur.', $this->engine->sent());
        $this->assertSame(TranslationStatus::Done, $this->state($auto)->status);
        $this->get('/en/books/'.$auto->slug)->assertOk()->assertSee('EN Küçük ördek gölde yüzer.');
        // Kitabın adı çevrilmez
        $this->assertNotContains($auto->title, $this->engine->sent());
    }

    public function test_changed_turkish_is_translated_again_unless_english_was_written_by_hand(): void
    {
        $auto = $this->book(['description' => ['tr' => 'Eski tanıtım.', 'en' => null]]);
        $hand = $this->book(['description' => ['tr' => 'Elle yazılan.', 'en' => 'Written by hand.']]);
        Translator::run(5);

        $auto->update(['description' => ['tr' => 'Yeni tanıtım.', 'en' => $auto->description['en']]]);
        $hand->update(['description' => ['tr' => 'Elle yazılan, değişti.', 'en' => 'Written by hand.']]);
        Translator::run(5);

        $this->assertSame('EN Yeni tanıtım.', $auto->fresh()->description['en']);
        $this->assertSame('Written by hand.', $hand->fresh()->description['en'], 'Elle yazılan İngilizcenin üzerine yazılmaz');
        $this->assertSame(TranslationStatus::Review, $this->state($hand)->status);

        Translator::approve($this->state($hand));
        $this->assertSame(TranslationStatus::Done, $this->state($hand)->status);
    }

    public function test_a_broken_program_never_blocks_saving_and_is_retried(): void
    {
        $this->engine->broken = true;
        $book = $this->book(['description' => ['tr' => 'Tanıtım yazısı.', 'en' => null]]);
        $this->assertSame('Tanıtım yazısı.', $book->fresh()->description['tr']);

        $this->assertSame(0, Translator::run(5));
        $state = $this->state($book);
        $this->assertSame(1, $state->attempts);
        $this->assertNotNull($state->retry_at);
        $this->assertStringContainsString('hata verdi', $state->note);
        $this->assertNotNull(Translator::problem());
        // Bu arada İngilizce sitede Türkçesi görünür
        $this->get('/en/books/'.$book->slug)->assertOk()->assertSee('Tanıtım yazısı.');

        $this->engine->broken = false;
        Translator::retry();
        Translator::run(5);
        $this->assertSame('EN Tanıtım yazısı.', $book->fresh()->description['en']);
        $this->assertNull(Translator::problem());
    }

    public function test_a_missing_program_is_reported_and_nothing_runs(): void
    {
        $this->engine->problem = 'Çeviri programı kurulmamış.';
        $book = $this->book(['description' => ['tr' => 'Bir tanıtım.', 'en' => null]]);

        $this->assertSame(0, Translator::run(5));
        $this->assertSame([], $this->engine->calls);
        $this->assertSame('Çeviri programı kurulmamış.', Translator::problem());
        $this->assertSame(TranslationStatus::Waiting, $this->state($book)->status);
    }

    public function test_an_untrusted_result_asks_for_english_by_hand(): void
    {
        $this->engine->answers['Garip bir cümle.'] = null;
        $book = $this->book(['description' => ['tr' => 'Garip bir cümle.', 'en' => null]]);
        Translator::run(5);

        $state = $this->state($book);
        $this->assertSame(TranslationStatus::Missing, $state->status);
        $this->assertStringContainsString('güvenilir', $state->note);
        $this->assertNull($book->fresh()->description['en'] ?? null);

        // Elle yazılınca tamamlanır
        $book->update(['description' => ['tr' => 'Garip bir cümle.', 'en' => 'A strange sentence.']]);
        $this->assertSame(TranslationStatus::Done, $this->state($book)->status);
    }

    public function test_he_or_she_comes_from_the_persons_page(): void
    {
        $this->engine->answers['O resim yapmayı çok sever.'] = 'He loves to paint.';
        $person = Person::create(['name' => 'Deniz Yıldız', 'bio' => ['tr' => 'O resim yapmayı çok sever.', 'en' => null]]);
        Translator::run(5);
        $this->assertSame(TranslationStatus::Missing, $this->state($person)->status);
        $this->assertStringContainsString('he', $this->state($person)->note);

        $person->update(['pronoun' => 'she']);
        Translator::run(5);
        $this->assertSame('She loves to paint.', $person->fresh()->bio['en']);

        $this->assertSame('His book and him.', Pronouns::fit('Her book and her.', 'he'));
        $this->assertSame('A sunny day.', Pronouns::fit('A sunny day.', null));
    }

    public function test_names_and_glossary_words_are_passed_to_the_program(): void
    {
        Person::create(['name' => 'Elif Örnek']);
        Settings::save(['translation.words' => [['tr' => 'Koca Yürek', 'en' => 'Big Heart']]], 'sözlük');
        $this->book(['description' => ['tr' => 'Elif Örnek yazdı, Koca Yürek dizisinden.', 'en' => null]]);
        Translator::run(5);

        $names = $this->engine->calls[0][1];
        $this->assertSame('Elif Örnek', $names['Elif Örnek']);
        $this->assertSame('Big Heart', $names['Koca Yürek']);
    }

    public function test_blog_body_keeps_its_formatting(): void
    {
        $this->engine->answers += ['Bir güzel gün.' => 'A lovely day.', 'güzel' => 'lovely', 'Şu kitabı okuyun.' => 'Read this one.'];
        $post = $this->blogPost(['body' => [$this->text('<p>Bir <strong>güzel</strong> gün.</p><ul><li>Elma</li></ul><p>Şu <a href="/kitaplar">kitabı</a> okuyun.</p>')]]);
        Translator::run(5);

        $en = $post->fresh()->body[0]['data']['metin']['en'];
        $this->assertStringContainsString('<p>A <strong>lovely</strong> day.</p>', $en);
        // Bağlantının yazısı çeviride bulunamazsa cümle parça parça çevrilir, bağlantı kaybolmaz
        $this->assertStringContainsString('<a href="/kitaplar">EN kitabı</a>', $en);
        $this->assertStringContainsString('<li>EN Elma</li>', $en);
        $this->assertSame(['Bir güzel gün.', 'Bir', 'güzel', 'gün.', 'Elma'], HtmlText::texts('<p>Bir <strong>güzel</strong> gün.</p><ul><li>Elma</li></ul>'));
    }

    public function test_legal_pages_are_not_translated_unless_switched_on(): void
    {
        $page = $this->sitePage(['title' => ['tr' => 'KVKK', 'en' => null], 'body' => [$this->text('<p>Kişisel veriler.</p>')]]);
        Translator::run(5);
        $this->assertNotContains('Kişisel veriler.', $this->engine->sent());
        $this->assertSame(TranslationStatus::Missing, $this->state($page)->status);

        $page->update(['auto_translate' => true]);
        Translator::run(5);
        $this->assertSame('EN KVKK', $page->fresh()->title['en']);
    }

    public function test_panel_lists_what_needs_attention_and_retries(): void
    {
        $this->asAdmin();
        $this->engine->answers['Zor cümle.'] = null;
        $book = $this->book(['description' => ['tr' => 'Zor cümle.', 'en' => null]]);
        Translator::run(5);

        $this->get('/yonetim/ceviriler')->assertOk()->assertSee($book->title);
        unset($this->engine->answers['Zor cümle.']);
        Livewire::test(Translations::class)->callAction('retry');
        Translator::run(5);
        $this->assertSame('EN Zor cümle.', $book->fresh()->description['en']);

        Livewire::test(Translations::class)->callAction('settings', ['on' => false, 'words' => []]);
        $this->assertFalse(Translator::enabled());
        $this->book(['description' => ['tr' => 'Kapalıyken.', 'en' => null]]);
        $this->assertSame(0, Translator::run(5));
    }

    public function test_deleting_a_record_removes_its_state_and_long_inputs_do_not_break(): void
    {
        $post = $this->blogPost(['title' => ['tr' => str_repeat('Uzun başlık ', 15), 'en' => null]]);
        $this->assertNotNull($this->state($post));
        Translator::run(5);
        $this->assertNotNull($post->fresh()->title['en']);

        $post->forceDelete();
        $this->assertNull($this->state($post));
        $this->assertSame(0, Post::count());
        $this->assertSame(Translator::limit(100), 220);
    }
}
