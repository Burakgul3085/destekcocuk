<?php

namespace Tests\Concerns;

use App\Models\Form;
use App\Models\MailAccount;
use App\Support\Settings;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use ZipArchive;

trait MakesForms
{
    use MakesContent;

    protected function contactForm(array $data = []): Form
    {
        $form = Form::findOrFail(Settings::get('contact.form'));
        $form->update($data);

        return $form->fresh();
    }

    /** @param list<array<string, mixed>> $fields */
    protected function makeForm(array $fields, array $data = []): Form
    {
        return Form::create($data + ['name' => 'Deneme formu', 'title' => ['tr' => 'Deneme'], 'fields' => array_map(fn ($f) => $f + ['label' => ['tr' => ucfirst($f['id'])]], $fields)])->fresh();
    }

    /** @return array<string, mixed> */
    protected function letter(array $data = []): array
    {
        return $data + ['f_ad' => 'Elif Yılmaz', 'f_eposta' => 'elif@example.com', 'f_konu' => '0', 'f_mesaj' => 'Merhaba, kitabınızı çok sevdik.', 'yetiskin' => '1', 'sayfa' => '/iletisim'];
    }

    protected function account(string $kind = 'bildirim', array $data = []): MailAccount
    {
        $account = MailAccount::where('kind', $kind)->firstOrFail();
        $account->forceFill($data + ['use_notice' => false, 'host' => 'smtp.example.com', 'port' => 465, 'encryption' => 'ssl', 'username' => 'bilgi@example.com', 'password' => 'gizli-anahtar', 'from_address' => 'bilgi@example.com', 'from_name' => 'Destek Çocuk', 'per_hour' => 100])->saveQuietly();

        return $account->fresh();
    }

    protected function upload(string $name, string $content): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, $content);
    }

    /** @param list<string> $entries */
    protected function zip(string $name, array $entries): UploadedFile
    {
        $zip = new ZipArchive;
        $zip->open($path = sys_get_temp_dir().'/'.uniqid('dc').'.zip', ZipArchive::CREATE);
        foreach ($entries as $entry) {
            $zip->addFromString($entry, '<x/>');
        }
        $zip->close();

        return $this->upload($name, file_get_contents($path));
    }

    protected function fakeFiles(): void
    {
        Storage::fake('local');
    }
}
