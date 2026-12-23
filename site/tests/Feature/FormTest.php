<?php

namespace Tests\Feature;

use App\Enums\SubmissionStatus;
use App\Mail\SiteMail;
use App\Models\Form;
use App\Models\FormSubmission;
use App\Models\MailAccount;
use App\Support\Settings;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\MakesForms;
use Tests\TestCase;

class FormTest extends TestCase
{
    use MakesForms;

    public function test_contact_page_shows_only_what_was_entered(): void
    {
        $this->get('/iletisim')->assertOk()->assertSee('Mesajınız')->assertDontSee('class="pul"', false)->assertDontSee('WhatsApp');
        Settings::save([
            'contact.phones' => [['no' => '0212 111 22 33', 'ad' => ['tr' => 'Satış', 'en' => 'Sales']]], 'contact.emails' => [['adres' => 'bilgi@example.com', 'ad' => ['tr' => null]]],
            'contact.addresses' => [['adres' => "Deneme Sokak 1\nİstanbul", 'ad' => ['tr' => null], 'harita' => null, 'media_id' => null]], 'contact.whatsapp' => '0532 111 22 33',
        ], 'iletişim');
        $this->get('/iletisim')->assertOk()->assertSee('tel:+902121112233', false)->assertSee('Satış')->assertSee('wa.me/905321112233', false)->assertSee('Deneme Sokak 1')->assertSee('https://www.google.com/maps', false);
        $this->get('/en/contact')->assertOk()->assertSee('Sales');
        $this->get('/')->assertSee('tel:+902121112233', false);
    }

    public function test_message_is_stored_and_mails_go_out(): void
    {
        Mail::fake();
        $form = $this->contactForm(['notify' => ['yayin@example.com', 'ikinci@example.com'], 'reply_on' => true, 'reply_subject' => ['tr' => 'Teşekkürler {ad}'], 'reply_body' => ['tr' => 'Merhaba {ad}, mesajınız geldi.']]);
        $this->postJson("/form/{$form->id}", $this->letter())->assertOk()->assertJsonStructure(['mesaj']);

        $s = FormSubmission::sole();
        $this->assertSame(['Elif Yılmaz', 'elif@example.com', SubmissionStatus::Fresh, '/iletisim', 'gitti', 'gitti'], [$s->sender, $s->email, $s->status, $s->page, $s->fresh()->notice_state, $s->fresh()->reply_state]);
        $this->assertStringNotContainsString('127.0.0.1', json_encode($s->getAttributes()));
        Mail::assertSent(SiteMail::class, 3);
        Mail::assertSent(SiteMail::class, fn (SiteMail $m) => $m->hasTo('yayin@example.com') && $m->hasReplyTo('elif@example.com') && str_contains($m->render(), 'kitabınızı çok sevdik'));
        Mail::assertSent(SiteMail::class, fn (SiteMail $m) => $m->hasTo('elif@example.com') && str_contains($m->render(), 'Merhaba Elif Yılmaz, mesajınız geldi.'));

        // Çift tıklama ikinci kayıt açmaz
        $this->postJson("/form/{$form->id}", $this->letter())->assertOk();
        $this->assertSame(1, FormSubmission::count());
    }

    public function test_wrong_answers_are_explained_field_by_field(): void
    {
        $form = $this->contactForm();
        $this->postJson("/form/{$form->id}", ['f_eposta' => 'yok', 'f_konu' => '99', 'f_ad' => str_repeat('a', 201)])->assertUnprocessable()
            ->assertJsonStructure(['mesaj', 'hatalar' => ['f_ad', 'f_eposta', 'f_konu', 'f_mesaj', 'yetiskin']]);
        $this->postJson("/form/{$form->id}", $this->letter(['f_ad' => ['dizi'], 'f_mesaj' => ['x' => ['y' => 1]]]))->assertUnprocessable();
        $this->assertSame(0, FormSubmission::count());

        // JavaScript kapalıyken aynı sayfaya döner, yazılanlar durur
        $this->followingRedirects()->post("/form/{$form->id}", $this->letter(['f_eposta' => 'yok', 'f_mesaj' => 'Yazdığım duruyor']))->assertOk()->assertSee('Yazdığım duruyor')->assertSee('aria-invalid="true"', false);
        $this->post("/form/{$form->id}", $this->letter())->assertRedirect("/iletisim?form=alindi-{$form->id}#form-{$form->id}");
        $this->assertMatchesRegularExpression('~class="tesekkur" role="status" tabindex="-1"\s*>~', $this->get("/iletisim?form=alindi-{$form->id}")->getContent());
        // Başka siteye yönlendirme denemesi
        $this->post("/form/{$form->id}", $this->letter(['f_mesaj' => 'x', 'sayfa' => '//kotu.example/x']))->assertRedirect("/iletisim?form=alindi-{$form->id}#form-{$form->id}");
    }

    public function test_robots_and_floods_are_stopped(): void
    {
        Mail::fake();
        $form = $this->contactForm(['notify' => ['yayin@example.com'], 'reply_on' => true, 'reply_subject' => ['tr' => 'x'], 'reply_body' => ['tr' => 'x']]);
        $this->postJson("/form/{$form->id}", $this->letter(['site' => 'http://robot']))->assertOk();
        $this->assertSame(0, FormSubmission::count());
        $this->postJson("/form/{$form->id}", $this->letter(['f_mesaj' => 'http://a.b http://c.d http://e.f www.g.h']))->assertOk();
        $this->assertSame(SubmissionStatus::Spam, FormSubmission::sole()->status);
        Mail::assertNothingSent();

        foreach (range(1, 6) as $i) {
            $this->postJson("/form/{$form->id}", $this->letter(['f_mesaj' => "Mesaj {$i}"]))->assertOk();
        }
        $this->postJson("/form/{$form->id}", $this->letter(['f_mesaj' => 'Fazlası']))->assertTooManyRequests();
        // Bir adrese günde en çok üç otomatik cevap
        Mail::assertSent(SiteMail::class, 6 + 3);
    }

    public function test_files_are_checked_by_content_and_stay_private(): void
    {
        $this->fakeFiles();
        $form = $this->contactForm();
        $send = fn ($file, $n) => $this->postJson("/form/{$form->id}", $this->letter(['f_dosya' => $file, 'f_mesaj' => "Dosya {$n}"]));

        $send($this->upload('virus.pdf', '<?php echo 1;'), 1)->assertUnprocessable()->assertJsonStructure(['hatalar' => ['f_dosya']]);
        $send($this->zip('makro.docx', ['word/document.xml', '[Content_Types].xml', 'word/vbaProject.bin']), 2)->assertUnprocessable();
        $send($this->zip('arsiv.docx', ['a.txt']), 3)->assertUnprocessable();
        $send($this->upload('buyuk.pdf', '%PDF-1.4')->size(21 * 1024), 4)->assertUnprocessable();
        $this->assertSame([], Storage::disk('local')->allFiles());

        $send($this->upload('../../kötü<b>.php.exe', "%PDF-1.4\n%âãÏÓ\n"), 5)->assertOk();
        $s = FormSubmission::sole();
        $file = collect($s->answers)->firstWhere('type', 'dosya');
        $this->assertStringEndsWith('.pdf', $file['value']);
        $this->assertStringNotContainsString('<', $file['value']);
        Storage::disk('local')->assertExists($path = "basvuru/{$s->folder}/{$file['file']}");

        $url = route('filament.admin.basvuru-dosyasi', [$s->id, $file['id']]);
        $this->get($url)->assertRedirect();
        $this->asAdmin();
        $this->assertStringStartsWith('attachment', $this->get($url)->assertOk()->headers->get('content-disposition'));
        $this->get(route('filament.admin.basvuru-dosyasi', [$s->id, 'olmayan']))->assertNotFound();

        $s->delete();
        Storage::disk('local')->assertExists($path);
        $s->forceDelete();
        Storage::disk('local')->assertMissing($path);
    }

    public function test_every_field_type_is_read_correctly(): void
    {
        $book = $this->book(['title' => 'Ayı ile Bal']);
        $hidden = $this->book(['title' => 'Gizli Kitap', 'is_published' => false]);
        $options = [['tr' => 'Okul', 'en' => 'School'], ['tr' => 'Kütüphane', 'en' => 'Library']];
        $form = $this->makeForm([['id' => 'ad', 'type' => 'metin'], ['id' => 'tel', 'type' => 'telefon'], ['id' => 'adet', 'type' => 'sayi'], ['id' => 'gun', 'type' => 'tarih'], ['id' => 'tur', 'type' => 'secim', 'options' => $options],
            ['id' => 'cok', 'type' => 'coklu', 'options' => $options], ['id' => 'izin', 'type' => 'kutu', 'required' => true], ['id' => 'kit', 'type' => 'kitap']]);
        $page = $this->sitePage(['body' => [['type' => 'form', 'data' => ['form_id' => $form->id]]]]);
        $this->get('/hakkimizda')->assertOk()->assertSee('Ayı ile Bal')->assertDontSee('Gizli Kitap')->assertSee('Kütüphane');
        $this->get('/en/hakkimizda')->assertSee('Library');

        $good = ['f_ad' => 'Ali', 'f_tel' => '0212 111 22 33', 'f_adet' => '250', 'f_gun' => '2027-03-05', 'f_tur' => '1', 'f_cok' => ['0', '1', '7'], 'f_izin' => '1', 'f_kit' => [(string) $book->id, (string) $hidden->id], 'yetiskin' => '1', 'sayfa' => '/hakkimizda'];
        $this->postJson("/en/form/{$form->id}", $good)->assertOk();
        $this->assertSame(['Ali', '0212 111 22 33', '250', '05.03.2027', 'Kütüphane', 'Okul, Kütüphane', 'Evet', $book->activityTitle()], array_column(FormSubmission::sole()->answers, 'value'));
        foreach (['f_tel' => 'abc', 'f_adet' => '-5', 'f_gun' => '2027-02-31', 'f_izin' => '', 'f_cok' => 'x', 'f_kit' => range(1, 60)] as $name => $bad) {
            $this->postJson("/form/{$form->id}", [$name => $bad] + $good)->assertUnprocessable()->assertJsonStructure(['hatalar' => [$name]]);
        }

        $form->update(['is_open' => false]);
        $this->get('/hakkimizda')->assertDontSee('formkart');
        $this->postJson("/form/{$form->id}", $good)->assertNotFound();
        $this->assertNotNull($page);
    }

    public function test_bulk_page_follows_its_form(): void
    {
        $this->get('/toplu-alim')->assertOk()->assertSee('Kurumunuzun adı');
        $this->get('/en/bulk-orders')->assertOk();
        Form::findOrFail(Settings::get('bulk.form'))->update(['is_open' => false]);
        $this->get('/toplu-alim')->assertNotFound();
        $this->get('/')->assertOk()->assertDontSee('/toplu-alim');
    }

    public function test_bulk_form_asks_how_many_of_each_book(): void
    {
        [$bear, $lake] = [$this->book(['title' => 'Ayı ile Bal']), $this->book(['title' => 'Göl Kıyısı'])];
        $form = Form::findOrFail(Settings::get('bulk.form'));
        $this->assertSame(['kitaplar', 'adet', 'tur', 'ad', 'kurum', 'eposta', 'telefon', 'not'], array_column($form->fields, 'id'));
        $this->get('/toplu-alim')->assertOk()->assertSee('data-raf', false)->assertSee("n_kitaplar[{$bear->id}]", false)->assertSee('Kamyona ekle')->assertSee('KİTAP DEPOSU')->assertSee('Yük listesi');
        $this->get('/en/bulk-orders')->assertSee('BOOK DEPOT')->assertSee('Add to truck');

        $good = ['f_kitaplar' => [(string) $lake->id, (string) $bear->id], 'n_kitaplar' => [$bear->id => '25', $lake->id => '40', 999999 => '7'], 'f_adet' => '65', 'f_tur' => '0', 'f_ad' => 'Elif Yılmaz', 'f_kurum' => 'Göl Okulu', 'f_eposta' => 'elif@example.com', 'f_telefon' => '0212 111 22 33', 'yetiskin' => '1', 'sayfa' => '/toplu-alim'];
        $this->postJson("/form/{$form->id}", $good)->assertOk();
        $books = fn () => collect(FormSubmission::latest('id')->first()->answers)->firstWhere('id', 'kitaplar')['value'];
        $this->assertSame("{$bear->activityTitle()}: 25 adet\n{$lake->activityTitle()}: 40 adet\nToplam: 2 çeşit, 65 adet", $books());
        $this->assertSame('Elif Yılmaz', FormSubmission::latest('id')->first()->sender);

        // Adet yazılmamış ya da sıfırsa yalnız kitabın adı; tek kitapta toplam satırı yok
        $this->postJson("/form/{$form->id}", ['f_kitaplar' => [(string) $bear->id], 'n_kitaplar' => [$bear->id => '0']] + $good)->assertOk();
        $this->assertSame($bear->activityTitle(), $books());
        $this->postJson("/form/{$form->id}", ['f_kitaplar' => [(string) $bear->id], 'n_kitaplar' => 'x'] + $good)->assertOk();
        foreach (['-3', '12a', '1234567', ['5']] as $bad) {
            $this->postJson("/form/{$form->id}", ['n_kitaplar' => [$bear->id => $bad]] + $good)->assertUnprocessable()->assertJsonStructure(['hatalar' => ['f_kitaplar']]);
        }

        // Betik kapalıyken hatalı gönderimde seçim ve adet kutularda kalır
        $this->from('/toplu-alim')->followingRedirects()->post("/form/{$form->id}", ['f_eposta' => 'x'] + $good)->assertSee('name="n_kitaplar['.$lake->id.']"  value="40"', false);

        $form->update(['fields' => collect($form->fields)->reject(fn ($f) => $f['type'] === 'kitap')->values()->all()]);
        $this->get('/toplu-alim')->assertOk()->assertSee('teklif yansiz', false)->assertDontSee('data-depo', false);
    }

    public function test_failed_mail_is_kept_and_explained(): void
    {
        $this->account(data: ['host' => '127.0.0.1', 'port' => 1]);
        $form = $this->contactForm(['notify' => ['yayin@example.com']]);
        $this->postJson("/form/{$form->id}", $this->letter())->assertOk();
        $s = FormSubmission::sole();
        $this->assertSame('hata', $s->notice_state);
        $this->assertStringContainsString('Sunucuya ulaşılamadı', $s->mail_error);
        $this->assertNotNull(MailAccount::where('kind', 'bildirim')->value('last_error'));
        $this->assertStringNotContainsString('gizli-anahtar', json_encode([$s->getAttributes(), MailAccount::where('kind', 'bildirim')->first()->getAttributes()]));
    }

    public function test_old_submissions_are_removed(): void
    {
        $this->fakeFiles();
        $form = $this->contactForm();
        $this->postJson("/form/{$form->id}", $this->letter(['f_dosya' => $this->upload('a.pdf', "%PDF-1.4\n")]))->assertOk();
        $this->travel(23)->months();
        $this->artisan('veri:temizle')->assertSuccessful();
        $this->assertSame(1, FormSubmission::count());
        $this->travel(2)->months();
        $this->artisan('veri:temizle')->assertSuccessful();
        $this->assertSame(0, FormSubmission::withTrashed()->count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }
}
