<?php

namespace Tests\Feature;

use App\Enums\SubmissionStatus;
use App\Enums\SubscriberStatus;
use App\Filament\Pages\ContactSettings;
use App\Filament\Pages\MailSettings;
use App\Filament\Resources\Forms\Pages\CreateForm;
use App\Filament\Resources\Forms\Pages\EditForm;
use App\Filament\Resources\Forms\Pages\ListForms;
use App\Filament\Resources\Newsletters\Pages\CreateNewsletter;
use App\Filament\Resources\Newsletters\Pages\EditNewsletter;
use App\Filament\Resources\Newsletters\Pages\ListNewsletters;
use App\Filament\Resources\Submissions\Pages\ListSubmissions;
use App\Filament\Resources\Submissions\Pages\ViewSubmission;
use App\Filament\Resources\Subscribers\Pages\ListSubscribers;
use App\Mail\SiteMail;
use App\Models\ActivityLog;
use App\Models\Form;
use App\Models\FormSubmission;
use App\Models\MailAccount;
use App\Models\Newsletter;
use App\Models\Subscriber;
use App\Support\Health;
use App\Support\Hours;
use App\Support\Settings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\Concerns\MakesForms;
use Tests\TestCase;

class ContactPanelTest extends TestCase
{
    use MakesForms;

    private function submission(array $data = []): FormSubmission
    {
        $form = $this->contactForm($data);
        $this->postJson("/form/{$form->id}", $this->letter())->assertOk();

        return FormSubmission::latest('id')->first();
    }

    public function test_every_screen_opens(): void
    {
        $s = $this->submission();
        $n = Newsletter::create(['subject' => ['tr' => 'Bülten'], 'body' => [$this->text('<p>Selam</p>')]]);
        $this->asSuper();
        foreach (['', '/gelen-kutusu', "/gelen-kutusu/{$s->id}", '/formlar', '/formlar/ekle', '/formlar/'.Form::first()->id, '/bultenler', '/bultenler/ekle', "/bultenler/{$n->id}", '/bulten-uyeleri', '/iletisim-bilgileri', '/e-posta-ayarlari', '/cop-kutusu'] as $path) {
            $this->get("/yonetim{$path}")->assertOk();
        }
        $this->get(route('filament.admin.bulten-onizleme', [$n->id, 'dil' => 'tr']))->assertOk()->assertSee('Selam');
    }

    public function test_mail_settings_are_only_for_the_super_admin(): void
    {
        $this->asAdmin();
        $this->get('/yonetim/e-posta-ayarlari')->assertForbidden();
        $this->get('/yonetim/gelen-kutusu')->assertOk();
        Livewire::test(MailSettings::class)->assertForbidden();
    }

    public function test_mail_password_is_hidden_and_kept(): void
    {
        $this->account();
        $this->asSuper();
        $html = $this->get('/yonetim/e-posta-ayarlari')->assertOk()->getContent();
        $this->assertStringNotContainsString('gizli-anahtar', $html);
        $this->assertStringNotContainsString('gizli-anahtar', json_encode(DB::table('mail_accounts')->get()));

        $page = Livewire::test(MailSettings::class)->fillForm(['bildirim.from_name' => 'Yeni Ad', 'own_password' => 'Deneme12345'])->call('save')->assertHasNoFormErrors();
        $this->assertSame(['Yeni Ad', 'gizli-anahtar'], [($a = MailAccount::where('kind', 'bildirim')->first())->from_name, $a->password]);
        // Kayıtlı şifre başka sunucuya taşınamaz
        $page->fillForm(['bildirim.host' => 'smtp.kotu.example', 'own_password' => 'Deneme12345'])->call('save')->assertHasErrors('data.bildirim.password');
        $this->assertSame('smtp.example.com', $a->fresh()->host);
        $page->fillForm(['bildirim.host' => 'smtp.yeni.example', 'bildirim.password' => 'yeni-anahtar', 'own_password' => 'Deneme12345'])->call('save')->assertHasNoErrors();
        $this->assertSame(['smtp.yeni.example', 'yeni-anahtar'], [$a->fresh()->host, $a->fresh()->password]);
        $this->assertNull($page->get('data.bildirim.password'));
        $this->assertStringNotContainsString('anahtar', json_encode(ActivityLog::all()->toArray()));
    }

    public function test_mail_test_button_tells_the_truth(): void
    {
        $this->asSuper();
        Livewire::test(MailSettings::class)->callAction('deneme', ['kind' => 'bildirim', 'to' => 'a@example.com'])->assertNotified('Gerçek e-posta gönderilmedi');
        $this->account(data: ['host' => '127.0.0.1', 'port' => 1]);
        Livewire::test(MailSettings::class)->callAction('deneme', ['kind' => 'bildirim', 'to' => 'a@example.com'])->assertNotified('Gönderilemedi');
        $this->assertStringContainsString('Sunucuya ulaşılamadı', collect(Health::problems(auth()->user()))->flatten()->join(' '));
    }

    public function test_form_builder_keeps_question_ids(): void
    {
        $this->asAdmin();
        Livewire::test(CreateForm::class)->fillForm(['name' => 'Yazar başvurusu', 'title' => ['tr' => 'Bize yazın'], 'notify' => ['a@example.com'],
            'fields' => [['label' => ['tr' => 'Adınız'], 'type' => 'metin', 'required' => true], ['label' => ['tr' => 'Tür'], 'type' => 'secim', 'options' => [['tr' => 'Roman'], ['tr' => 'Masal']]]]])
            ->call('create')->assertHasNoFormErrors();
        $form = Form::where('name', 'Yazar başvurusu')->sole();
        $ids = array_column($form->fields, 'id');
        $this->assertCount(2, array_unique($ids));

        $edit = Livewire::test(EditForm::class, ['record' => $form->id])->assertOk();
        $edit->set('data.name', 'Yazar formu')->call('save')->assertHasNoFormErrors();
        $this->assertSame($ids, array_column($form->fresh()->fields, 'id'));
        $edit->set('data.notify', ['bozuk adres'])->call('save')->assertHasFormErrors();
        Livewire::test(ListForms::class)->assertOk()->assertCanSeeTableRecords([$form]);
    }

    public function test_inbox_marks_read_answers_and_filters(): void
    {
        Mail::fake();
        $s = $this->submission();
        $this->asAdmin();
        Livewire::test(ListSubmissions::class)->assertCanSeeTableRecords([$s]);
        $view = Livewire::test(ViewSubmission::class, ['record' => $s->id])->assertOk()->assertSee('kitabınızı çok sevdik');
        $this->assertSame(SubmissionStatus::Read, $s->fresh()->status);

        $view->callAction('cevapla', ['subject' => 'Teşekkürler', 'body' => "Merhaba Elif,\n\nSağ olun."])->assertHasNoActionErrors();
        Mail::assertSent(SiteMail::class, fn (SiteMail $m) => $m->hasTo('elif@example.com') && str_contains($m->render(), 'Sağ olun.'));
        $this->assertSame([SubmissionStatus::Answered, 'Teşekkürler'], [$s->fresh()->status, $s->fresh()->replies[0]['subject']]);
        $this->assertStringNotContainsString('elif@', json_encode(ActivityLog::all()->toArray()));

        Livewire::test(ViewSubmission::class, ['record' => $s->id])->callAction('istenmeyen');
        Livewire::test(ListSubmissions::class)->assertCanNotSeeTableRecords([$s])->set('activeTab', 'istenmeyen')->assertCanSeeTableRecords([$s]);
    }

    public function test_failed_reply_keeps_the_text_on_screen(): void
    {
        $s = $this->submission();
        $this->account(data: ['host' => '127.0.0.1', 'port' => 1]);
        $this->asAdmin();
        Livewire::test(ViewSubmission::class, ['record' => $s->id])->callAction('cevapla', ['subject' => 'x', 'body' => 'y'])->assertNotified('Cevap gönderilemedi');
        $this->assertNull($s->fresh()->replies);
        $this->assertNotSame(SubmissionStatus::Answered, $s->fresh()->status);
    }

    public function test_subscriber_list_invites_and_exports_safely(): void
    {
        Mail::fake();
        $this->asAdmin();
        Livewire::test(ListSubscribers::class)->callAction('ekle', ['email' => 'Yeni@example.com', 'locale' => 'tr'])->assertNotified('Davet gönderildi');
        $this->assertSame(SubscriberStatus::Waiting, Subscriber::sole()->status);
        Subscriber::create(['email' => '=cmd@example.com', 'locale' => 'tr', 'status' => SubscriberStatus::Active, 'source' => 'site']);
        $csv = base64_decode(data_get(Livewire::test(ListSubscribers::class)->callAction('indir')->effects, 'download.content'));
        $this->assertStringContainsString("'=cmd@example.com", $csv);
    }

    public function test_newsletter_is_prepared_tried_and_locked_after_sending(): void
    {
        Mail::fake();
        $this->asAdmin();
        Livewire::test(CreateNewsletter::class)->fillForm(['subject' => ['tr' => 'Bahar'], 'audience' => 'hepsi', 'body' => [$this->text('<p>Selam</p>')]])->call('create')->assertHasNoFormErrors();
        $n = Newsletter::sole();
        $edit = Livewire::test(EditNewsletter::class, ['record' => $n->id])->callAction('deneme', ['to' => 'a@example.com', 'locale' => 'tr']);
        Mail::assertSent(SiteMail::class, 1);
        $edit->callAction('gonder')->assertNotified('Gönderilemedi');

        Subscriber::create(['email' => 'uye@example.com', 'locale' => 'tr', 'status' => SubscriberStatus::Active, 'source' => 'site']);
        $edit->callAction('gonder')->assertNotified('1 üyeye gönderim başladı');
        $edit->call('save')->assertForbidden();
        Livewire::test(EditNewsletter::class, ['record' => $n->id])->assertOk()->assertActionHidden('gonder')->assertActionVisible('durdur');
        Livewire::test(ListNewsletters::class)->assertCanSeeTableRecords([$n]);
    }

    public function test_contact_page_shows_cards_social_icons_and_a_map_on_request(): void
    {
        $this->asAdmin();
        Livewire::test(ContactSettings::class)
            ->set('data.contact.phones', [['no' => '0545 573 99 44', 'ad' => ['tr' => null, 'en' => null]]])
            ->set('data.contact.emails', [['adres' => 'bilgi@example.com', 'ad' => ['tr' => 'Genel', 'en' => 'General']]])
            ->set('data.contact.addresses', [['adres' => "Halkalı Cad. No: 253\nKüçükçekmece", 'ad' => ['tr' => 'Merkez', 'en' => 'Head office'], 'konum' => 'Destek Medya Küçükçekmece', 'harita' => null, 'media_id' => null]])
            ->set('data.contact.hours', ['tr' => 'Hafta içi 09.00 – 18.00', 'en' => 'Weekdays'])
            ->call('save')->assertHasNoFormErrors();
        Settings::save(['footer.social' => [['tur' => 'instagram', 'adres' => 'https://www.instagram.com/ornek'], ['tur' => 'linkedin', 'adres' => 'https://www.linkedin.com/company/ornek']]], 'deneme');

        $response = $this->get('/iletisim')->assertOk();
        $response->assertSee('href="tel:+905455739944"', false)->assertSee('mailto:bilgi@example.com', false)->assertSee('Genel')->assertSee('Hafta içi 09.00 – 18.00')
            ->assertSee('Bizi takip edin')->assertSee('data-tur="instagram"', false)->assertSee('aria-label="LinkedIn"', false)
            ->assertSee('Bizi ziyaret edin')->assertSee('data-harita="https://www.google.com/maps?q=Destek%20Medya%20K%C3%BC%C3%A7%C3%BCk%C3%A7ekmece&amp;output=embed&amp;hl=tr"', false)
            ->assertSee('https://www.google.com/maps/dir/?api=1&amp;destination=Destek%20Medya%20K%C3%BC%C3%A7%C3%BCk%C3%A7ekmece', false)
            ->assertDontSee('<iframe', false);
        $this->assertStringContainsString('frame-src https://www.google.com', $response->headers->get('Content-Security-Policy'));
        $this->get('/en/contact')->assertSee('Follow us')->assertSee('Head office')->assertSee('hl=en', false);

        Livewire::test(ContactSettings::class)->set('data.contact.map', false)->call('save')->assertHasNoFormErrors();
        $this->get('/iletisim')->assertDontSee('data-harita', false)->assertDontSee('Haritayı göster')->assertSee('Yol tarifi al');

        Livewire::test(ContactSettings::class)->set('data.contact.phones', [])->set('data.contact.emails', [])->set('data.contact.addresses', [])->set('data.contact.hours', ['tr' => null, 'en' => null])->call('save');
        Settings::save(['footer.social' => []], 'deneme');
        $this->get('/iletisim')->assertOk()->assertDontSee('class="pul"', false)->assertDontSee('Bizi takip edin')->assertDontSee('Bizi ziyaret edin');
    }

    public function test_opening_hours_come_from_the_panel_day_by_day(): void
    {
        $this->asAdmin();
        $open = ['acik' => true, 'ac' => '09:00', 'kapa' => '18:00'];
        $week = collect(range(1, 7))->mapWithKeys(fn ($d) => [$d => $d < 6 ? $open : ['acik' => false]])->all();
        $page = fn (string $path = '/iletisim') => html_entity_decode($this->get($path)->assertOk()->getContent());
        $this->travelTo('2026-12-23 12:00');

        // gün girilmediyse elle yazılan saat görünür, ışık yok
        Settings::save(['contact.hours' => ['tr' => 'Randevuyla', 'en' => null]], 'deneme');
        $this->assertStringContainsString('Randevuyla', $page());
        $this->assertStringNotContainsString('data-saat', $page());

        Livewire::test(ContactSettings::class)->assertOk()->set('data.contact.week', $week)->set('data.contact.closed', [
            ['tarih' => '2026-10-29', 'bitis' => null, 'ad' => ['tr' => 'Geçmiş tatil', 'en' => null]],
            ['tarih' => '2026-12-31', 'bitis' => '2027-01-01', 'ad' => ['tr' => 'Yılbaşı <b>', 'en' => 'New Year']],
        ])->call('save')->assertHasNoFormErrors();
        $html = $page();
        $this->assertStringContainsString('Hafta içi 09.00 – 18.00', $html);
        $this->assertStringNotContainsString('Randevuyla', $html);
        $this->assertStringContainsString('"gunler":{"1":["09:00","18:00"],', $html);
        $this->assertStringContainsString('["2026-12-31","2027-01-01","', $html);
        $this->assertStringNotContainsString('Geçmiş tatil', $html);
        $this->get('/iletisim')->assertDontSee('Yılbaşı <b>', false);
        $english = $page('/en/contact');
        $this->assertStringContainsString('Weekdays 09:00 – 18:00', $english);
        $this->assertStringContainsString('New Year', $english);

        // farklı günler ayrı satırda; yanlış saat kaydedilmez
        $week[6] = ['acik' => true, 'ac' => '10:00', 'kapa' => '14:15'];
        $week[3] = ['acik' => false];
        Livewire::test(ContactSettings::class)->set('data.contact.week', $week)->call('save')->assertHasNoFormErrors();
        app()->setLocale('tr');
        $this->assertSame("Pazartesi – Salı 09.00 – 18.00\nPerşembe – Cuma 09.00 – 18.00\nCumartesi 10.00 – 14.15", Hours::text());
        Livewire::test(ContactSettings::class)->set('data.contact.week.1.kapa', '08:00')->call('save')->assertHasFormErrors(['contact.week.1.kapa']);
        Livewire::test(ContactSettings::class)->set('data.contact.week.1.ac', null)->call('save')->assertHasFormErrors(['contact.week.1.ac']);
        Livewire::test(ContactSettings::class)->set('data.contact.closed', [['tarih' => '2027-05-02', 'bitis' => '2027-05-01', 'ad' => ['tr' => null, 'en' => null]]])->call('save')->assertHasFormErrors();

        // bozuk veri sayfayı düşürmez
        Settings::save(['contact.week' => ['1' => ['acik' => true, 'ac' => 'x', 'kapa' => '18:00'], '9' => $open, '2' => null], 'contact.closed' => [['tarih' => null]]], 'deneme');
        $this->assertStringContainsString('Randevuyla', $page());
    }

    public function test_topics_are_buttons_with_icons_on_the_contact_page(): void
    {
        $this->asAdmin();
        $form = Form::find(Settings::get('contact.form'));
        $icons = fn () => collect($form->fresh()->fields)->firstWhere('type', 'secim')['options'];
        $this->assertSame(['kitap', 'blog', 'dunya', 'megafon', 'sohbet'], array_column($icons(), 'ikon'));
        $this->get('/iletisim')->assertOk()->assertSee('class="konular"', false)->assertSee('<input type="radio" name="f_konu" value="0" required', false)->assertDontSee('<select', false);

        // panelde kaydedince simgeler kaybolmaz
        Livewire::test(EditForm::class, ['record' => $form->id])->assertOk()->call('save')->assertHasNoFormErrors();
        $this->assertSame('kitap', $icons()[0]['ikon']);

        // çok seçenek listeye döner; tanınmayan simge sayfayı bozmaz
        $fields = $form->fields;
        $i = array_search('secim', array_column($fields, 'type'));
        $fields[$i]['options'] = [['tr' => 'Bir', 'ikon' => '<script>'], ['tr' => 'İki']];
        $form->update(['fields' => $fields]);
        $this->get('/iletisim')->assertOk()->assertSee('class="konular"', false)->assertDontSee('<script>"', false);
        $fields[$i]['options'] = array_map(fn ($n) => ['tr' => "Seçenek {$n}"], range(1, 9));
        $form->update(['fields' => $fields]);
        $this->get('/iletisim')->assertOk()->assertDontSee('class="konular"', false)->assertSee('<select', false);

        // form yokken sayfa ve posta kutusu yine durur
        Settings::save(['contact.form' => null, 'contact.phones' => [['no' => '0212 111 22 33', 'ad' => ['tr' => null]]]], 'deneme');
        $this->get('/iletisim')->assertOk()->assertSee('formsuz', false)->assertSee('data-kopya="0212 111 22 33"', false)->assertSee(t('iletisim.vakvak_formsuz'));
    }

    public function test_contact_settings_reach_the_site(): void
    {
        $this->asAdmin();
        $media = $this->cover();
        Livewire::test(ContactSettings::class)->assertOk()
            ->set('data.contact.phones', [['no' => '0212 111 22 33', 'ad' => ['tr' => 'Satış', 'en' => null]]])
            ->set('data.contact.addresses', [['adres' => 'Deneme Sokak', 'ad' => ['tr' => 'Merkez', 'en' => null], 'harita' => null, 'media_id' => $media->id]])
            ->set('data.bulk.body', [$this->text('<p>En az elli kitap</p>')])->set('data.contact.title.tr', 'Bize ulaşın')
            ->call('save')->assertHasNoFormErrors();
        $this->get('/iletisim')->assertSee('Bize ulaşın')->assertSee('0212 111 22 33')->assertSee('class="harita"', false)->assertDontSee('kasaba-harita');
        $this->get('/toplu-alim')->assertSee('En az elli kitap')->assertSee('Nasıl işler?')->assertSee('Teklifinizi alın')->assertSee('Sorunuz mu var?')->assertSee('0212 111 22 33');

        Livewire::test(ContactSettings::class)->set('data.bulk.steps', [['baslik' => ['tr' => 'Tek adım', 'en' => 'One step'], 'metin' => ['tr' => null, 'en' => null]]])->call('save')->assertHasNoFormErrors();
        $this->get('/toplu-alim')->assertSee('Tek adım')->assertDontSee('Teklifinizi alın');
        $this->get('/en/bulk-orders')->assertSee('One step')->assertSee('How it works');
        Livewire::test(ContactSettings::class)->set('data.bulk.steps', [])->set('data.contact.phones', [])->call('save')->assertHasNoFormErrors();
        $this->get('/toplu-alim')->assertOk()->assertDontSee('Nasıl işler?')->assertDontSee('Sorunuz mu var?')->assertSee('data-depo', false);
        $this->assertNotEmpty($media->fresh()->usages());

        Livewire::test(ContactSettings::class)->set('data.contact.whatsapp', 'abc')->call('save')->assertHasFormErrors();
        $this->assertNotNull(Settings::get('contact.form'));
    }
}
