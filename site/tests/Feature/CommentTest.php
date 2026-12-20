<?php

namespace Tests\Feature;

use App\Enums\CommentStatus;
use App\Filament\Resources\Comments\CommentResource;
use App\Filament\Resources\Comments\Pages\ManageComments;
use App\Models\ActivityLog;
use App\Models\Comment;
use App\Support\Settings;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;
use Tests\Concerns\MakesContent;
use Tests\TestCase;

class CommentTest extends TestCase
{
    use MakesContent;

    private const GOOD = ['ad' => 'Ayşe', 'yorum' => 'Kızım çok sevdi.', 'yetiskin' => '1', 'site' => ''];

    public function test_comment_waits_for_approval_then_appears(): void
    {
        $book = $this->book();
        $this->get("/kitaplar/{$book->slug}")->assertSee('İlk yorumu siz yazın');
        $this->postJson("/yorum/kitap/{$book->id}", self::GOOD)->assertOk()->assertJsonPath('mesaj', 'Yorumunuz bize ulaştı. Okuyup onayladıktan sonra burada görünecek.');
        $this->get("/kitaplar/{$book->slug}")->assertDontSee('Kızım çok sevdi');
        $comment = Comment::sole();
        $this->assertSame([CommentStatus::Pending, 'tr', 'kitap'], [$comment->status, $comment->locale, $comment->commentable_type]);

        $this->asAdmin();
        $this->assertSame('1', CommentResource::getNavigationBadge());
        Livewire::test(ManageComments::class)->assertCanSeeTableRecords([$comment])
            ->callAction(TestAction::make('edit')->table($comment), ['name' => 'Ayşe', 'body' => 'Kızım <b>çok</b> sevdi!'])->assertHasNoFormErrors()
            ->callAction(TestAction::make('approve')->table($comment));
        $this->get("/kitaplar/{$book->slug}")->assertSee('Kızım &lt;b&gt;çok&lt;/b&gt; sevdi!', false);
        $this->assertTrue(ActivityLog::where('user_name', 'Yönetici Ali')->exists());

        Livewire::test(ManageComments::class)->set('activeTab', 'sitede')->callAction(TestAction::make('reject')->table($comment));
        $this->get("/kitaplar/{$book->slug}")->assertDontSee('sevdi!');
        $this->assertNull(CommentResource::getNavigationBadge());
    }

    public function test_bad_comments_are_explained_and_not_saved(): void
    {
        $post = $this->blogPost();
        foreach ([
            [['ad' => ''], 'ad', 'Adınızı yazın'], [['yorum' => 'a'], 'yorum', 'Yorumunuzu yazın'], [['yorum' => str_repeat('a', 1501)], 'yorum', 'Yorumunuzu yazın'], [['yetiskin' => null], 'yetiskin', 'yetişkin kutusunu'],
            [['yorum' => 'Bakın https://kotu.com'], 'yorum', 'internet adresi'], [['yorum' => 'Beni arayın 0532 123 45 67'], 'yorum', 'e-posta ya da telefon'], [['ad' => ['dizi'], 'yorum' => ['dizi']], 'ad', 'Adınızı yazın'],
        ] as [$change, $field, $message]) {
            $answer = $this->postJson("/yorum/yazi/{$post->id}", $change + self::GOOD)->assertStatus(422)->assertJsonPath('alan', $field)->json('mesaj');
            $this->assertStringContainsString($message, $answer);
        }
        $this->assertStringContainsString('Enter your name', $this->postJson("/en/yorum/yazi/{$post->id}", ['ad' => ''] + self::GOOD)->json('mesaj'));
        $this->assertSame(0, Comment::count());
    }

    public function test_robots_repeats_and_floods_are_stopped(): void
    {
        $post = $this->blogPost();
        $this->postJson("/yorum/yazi/{$post->id}", ['site' => 'http://spam'] + self::GOOD)->assertOk();
        $this->assertSame(0, Comment::count(), 'görünmeyen kutuyu dolduran robottur');
        $this->postJson("/yorum/yazi/{$post->id}", self::GOOD)->assertOk();
        $this->postJson("/yorum/yazi/{$post->id}", self::GOOD)->assertOk();
        $this->assertSame(1, Comment::count());

        foreach (range(1, 3) as $i) {
            $this->postJson("/yorum/yazi/{$post->id}", ['yorum' => "Yorum {$i} böyle."] + self::GOOD)->assertOk();
        }
        $this->postJson("/yorum/yazi/{$post->id}", ['yorum' => 'Bir tane daha.'] + self::GOOD)->assertStatus(429);
        $this->travel(61)->minutes();
        $this->postJson("/yorum/yazi/{$post->id}", ['yorum' => 'Bir tane daha.'] + self::GOOD)->assertOk();
    }

    public function test_closed_hidden_or_missing_content_takes_no_comment(): void
    {
        $closed = $this->blogPost(['comments_open' => false]);
        $hidden = $this->book(['is_published' => false]);
        foreach (["yazi/{$closed->id}", "kitap/{$hidden->id}", 'yazi/999', 'kisi/1'] as $target) {
            $this->postJson("/yorum/{$target}", self::GOOD)->assertNotFound();
        }
        $this->get("/blog/{$closed->slug}")->assertDontSee('class="yorumform"', false);

        $book = $this->book();
        Settings::save(['comments.books' => false], 'yorum ayarını');
        $this->get("/kitaplar/{$book->slug}")->assertDontSee('yorumform');
        $this->postJson("/yorum/kitap/{$book->id}", self::GOOD)->assertNotFound();
    }

    public function test_form_works_without_javascript(): void
    {
        $book = $this->book();
        $page = url("/kitaplar/{$book->slug}");
        $this->from($page)->post("/yorum/kitap/{$book->id}", self::GOOD)->assertRedirect("{$page}?yorum=alindi#yorumlar");
        $this->get("{$page}?yorum=alindi")->assertSee('Yorumunuz bize ulaştı');
        $this->from($page)->post("/yorum/kitap/{$book->id}", ['ad' => ''] + self::GOOD)->assertRedirect("{$page}?yorum=hata#yorumlar");
        $this->get("{$page}?yorum=hata")->assertSee('Adınızı yazın')->assertSee('Kızım çok sevdi.');
        $this->assertStringStartsWith(url('/'), $this->from('https://baska-site.com/x')->post("/yorum/kitap/{$book->id}", ['yorum' => 'Başka yorum.'] + self::GOOD)->headers->get('Location'));
    }

    public function test_comments_live_and_die_with_their_content(): void
    {
        $post = $this->blogPost();
        (new Comment(['commentable_type' => 'yazi', 'commentable_id' => $post->id, 'name' => 'A', 'body' => 'Yorum', 'status' => CommentStatus::Approved]))->save();
        $post->delete();
        $this->assertSame(1, Comment::count());
        $this->asAdmin();
        $this->get('/yonetim/yorumlar?tab=hepsi')->assertOk();
        $post->restore();
        $this->get("/blog/{$post->slug}")->assertSee('<strong>A</strong>', false);
        $post->forceDelete();
        $this->assertSame(0, Comment::withTrashed()->count());
    }
}
