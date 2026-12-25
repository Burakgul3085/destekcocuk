<?php

namespace App\Support;

use App\Models\Book;
use App\Models\Form;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use ZipArchive;

/** Form alanlarının türleri: panelde nasıl seçilir, sitede ne sorulur, gelen cevap nasıl denetlenir */
class FormFields
{
    public const DISK = 'local';

    public const MAX_MB = 20;

    private const MAX_BOOKS = 40;

    public const TYPES = [
        'metin' => 'Kısa yazı', 'uzun' => 'Uzun yazı', 'eposta' => 'E-posta', 'telefon' => 'Telefon', 'sayi' => 'Sayı', 'tarih' => 'Tarih',
        'secim' => 'Listeden bir seçim', 'coklu' => 'Birden çok seçim', 'kutu' => 'Onay kutusu', 'kitap' => 'Sitedeki kitaplardan seçim', 'dosya' => 'Dosya (PDF, Word, JPG)',
    ];

    /** Seçeneklerin yanında duran simgeler; seçim iletişim sayfasında düğme olarak görünür */
    public const ICONS = ['kitap' => 'Kitap', 'blog' => 'Kalem', 'sayfa' => 'Belge', 'dunya' => 'Dünya', 'megafon' => 'Megafon', 'sohbet' => 'Konuşma', 'kisi' => 'Kişi', 'kalp' => 'Kalp', 'yildiz' => 'Yıldız', 'kamyon' => 'Kamyon', 'takvim' => 'Takvim', 'telefon' => 'Telefon', 'eposta' => 'Zarf'];

    /** Bundan çok seçenek varsa düğme yerine liste */
    public const MAX_BUTTONS = 8;

    private const LENGTH = ['metin' => 200, 'uzun' => 5000];

    /** Her alanın değişmeyen bir kimliği olur; aynı kimlik iki kez kullanılamaz @return list<array<string, mixed>> */
    public static function tidy(?array $fields): array
    {
        $used = [];

        return collect($fields)->filter(fn ($f) => isset(self::TYPES[$f['type'] ?? '']) && filled($f['label']['tr'] ?? null))->map(function (array $f) use (&$used) {
            $id = (string) ($f['id'] ?? '');
            if (! preg_match('/^[a-z0-9]{2,20}$/', $id) || isset($used[$id])) {
                do {
                    $id = Str::lower(Str::random(8));
                } while (isset($used[$id]));
            }
            $used[$id] = true;
            $choices = in_array($f['type'], ['secim', 'coklu'], true);

            return array_filter([
                'id' => $id, 'type' => $f['type'], 'label' => $f['label'], 'help' => array_filter((array) ($f['help'] ?? [])),
                'required' => (bool) ($f['required'] ?? false), 'half' => (bool) ($f['half'] ?? false),
                'options' => $choices ? array_values(array_filter((array) ($f['options'] ?? []), fn ($o) => filled($o['tr'] ?? null))) : null,
            ], fn ($v) => $v !== null && $v !== []);
        })->values()->all();
    }

    /** {"tr","en"}; İngilizcesi boşsa Türkçesi */
    public static function text(mixed $value, ?string $locale = null): string
    {
        $value = (array) $value;

        return (string) (($value[$locale ?? app()->getLocale()] ?? null) ?: ($value['tr'] ?? ''));
    }

    /** Kitap seçimi için sitedeki kitaplar @return Collection<int, Book> */
    public static function books(): Collection
    {
        return Book::published()->with(Book::CARD)->orderBy('title')->limit(400)->get();
    }

    /**
     * Gelen cevapları denetler. Dosyalar burada yalnız incelenir, saklama store() ile yapılır.
     *
     * @return array{answers: list<array<string, mixed>>, files: array<string, array{file: UploadedFile, ext: string}>, errors: array<string, string>}
     */
    public static function read(Request $request, Form $form): array
    {
        [$answers, $files, $errors] = [[], [], []];

        foreach ($form->fields ?? [] as $f) {
            $name = "f_{$f['id']}";
            $row = ['id' => $f['id'], 'type' => $f['type'], 'label' => self::text($f['label'], 'tr')];

            if ($f['type'] === 'dosya') {
                [$file, $problem] = self::file($request->file($name));
                if ($problem === 'dosya_turu') {
                    Shield::noteOnce($request, 'dosya');
                }
                if ($file) {
                    $files[$f['id']] = $file;
                    $row['value'] = self::fileName($file['file']->getClientOriginalName(), $file['ext']);
                }
            } else {
                [$row['value'], $problem] = self::value($f, $request->input($name), $request->input("n_{$f['id']}"));
            }

            $problem ??= ($f['required'] ?? false) && blank($row['value'] ?? null) ? ($f['type'] === 'kutu' ? 'kutu' : 'zorunlu') : null;
            if ($problem) {
                $errors[$name] = str_replace([':alan', ':mb', ':sayi'], [self::text($f['label']), (string) self::MAX_MB, (string) (self::LENGTH[$f['type']] ?? self::MAX_BOOKS)], t("form.hata_{$problem}"));
            } elseif (filled($row['value'] ?? null)) {
                $answers[] = $row;
            }
        }

        return compact('answers', 'files', 'errors');
    }

    /** @return array{0: string, 1: ?string} [okunur değer, sorun]; $counts: kitap seçiminde kitap başına adet */
    private static function value(array $f, mixed $input, mixed $counts = null): array
    {
        $many = in_array($f['type'], ['coklu', 'kitap'], true);
        if ($many ? ($input !== null && ! is_array($input)) : ($input !== null && ! is_scalar($input))) {
            return ['', 'gecersiz'];
        }
        $text = $many ? '' : trim(preg_replace('/[^\P{C}\n\t]/u', '', str_replace(["\r\n", "\r"], "\n", (string) $input)) ?? '');
        $options = array_map(fn ($o) => (string) $o['tr'], $f['options'] ?? []);

        if (! $many && $text === '') {
            return ['', null];
        }

        return match ($f['type']) {
            'metin', 'uzun' => [$text, mb_strlen($text) > self::LENGTH[$f['type']] ? 'uzun' : null],
            'eposta' => [$text, mb_strlen($text) > 190 || Validator::make(['e' => $text], ['e' => 'email:rfc,filter'])->fails() ? 'eposta' : null],
            'telefon' => [$text, preg_match('~^\+?[\d\s().\-/]{7,24}$~', $text) && preg_match_all('/\d/', $text) >= 7 ? null : 'telefon'],
            'sayi' => [$text, preg_match('/^\d{1,7}$/', $text) ? null : 'sayi'],
            'tarih' => preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $text, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1]) ? ["{$m[3]}.{$m[2]}.{$m[1]}", null] : ['', 'gecersiz'],
            'secim' => isset($options[$text]) ? [$options[$text], null] : ['', 'gecersiz'],
            'kutu' => ['Evet', null],
            'coklu' => [collect((array) $input)->filter(fn ($i) => is_scalar($i) && isset($options[$i]))->unique()->map(fn ($i) => $options[$i])->join(', '), null],
            'kitap' => self::bookList((array) $input, (array) $counts),
        };
    }

    /**
     * Seçilen kitaplar satır satır; adet yazılmışsa yanında, birden çok kitapta en altta toplam.
     *
     * @return array{0: string, 1: ?string}
     */
    private static function bookList(array $input, array $counts): array
    {
        $ids = array_unique(array_filter($input, fn ($i) => is_scalar($i) && ctype_digit((string) $i)));
        if (count($ids) > self::MAX_BOOKS) {
            return ['', 'cok_kitap'];
        }
        $lines = [];
        $total = 0;
        foreach (Book::published()->whereKey($ids)->orderBy('title')->get() as $book) {
            $count = $counts[$book->id] ?? '';
            if (! is_scalar($count) || ! preg_match('/^\d{0,5}$/', $count = trim((string) $count))) {
                return ['', 'sayi'];
            }
            $total += (int) $count;
            $lines[] = $book->activityTitle().((int) $count ? ': '.(int) $count.' adet' : '');
        }
        if ($total && count($lines) > 1) {
            $lines[] = 'Toplam: '.count($lines)." çeşit, {$total} adet";
        }

        return [implode("\n", $lines), null];
    }

    /** @return array{0: array{file: UploadedFile, ext: string}|null, 1: ?string} */
    private static function file(mixed $file): array
    {
        if ($file === null) {
            return [null, null];
        }
        if (! $file instanceof UploadedFile) {
            return [null, 'gecersiz'];
        }
        if (in_array($file->getError(), [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || ($file->isValid() && $file->getSize() > self::MAX_MB * 1024 * 1024)) {
            return [null, 'dosya_buyuk'];
        }
        if (! $file->isValid()) {
            return [null, 'dosya_gelmedi'];
        }
        $ext = self::kind((string) $file->getRealPath());

        return $ext ? [['file' => $file, 'ext' => $ext], null] : [null, 'dosya_turu'];
    }

    /** Dosyanın adına değil içine bakar */
    private static function kind(string $path): ?string
    {
        // Virüs koruması dosyayı o anda kilitlemiş ya da silmiş olabilir: okunamayan dosya kabul edilmez
        $mime = @(new \finfo(FILEINFO_MIME_TYPE))->file($path);
        if ($mime === false) {
            return null;
        }

        if ($mime === 'application/pdf') {
            return 'pdf';
        }
        if ($mime === 'image/jpeg') {
            return @getimagesize($path) ? 'jpg' : null;
        }
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            return null;
        }
        $word = $zip->locateName('word/document.xml') !== false && $zip->locateName('[Content_Types].xml') !== false;
        $macro = $zip->locateName('vbaProject.bin', ZipArchive::FL_NODIR | ZipArchive::FL_NOCASE) !== false;
        $zip->close();

        return $word && ! $macro ? 'docx' : null;
    }

    /** Uzantı gerçek türden gelir; adın içindeki tehlikeli işaretler atılır */
    private static function fileName(string $original, string $ext): string
    {
        $name = trim(preg_replace('/[^\p{L}\p{N} _().\-]+/u', ' ', pathinfo($original, PATHINFO_FILENAME)) ?? '', ' .');

        return Str::limit($name ?: 'dosya', 100, '').".{$ext}";
    }

    /**
     * Dosyaları dışarıdan erişilemeyen klasöre koyar; diskteki adı rastgeledir.
     *
     * @param  list<array<string, mixed>>  $answers
     * @param  array<string, array{file: UploadedFile, ext: string}>  $files
     * @return array{0: list<array<string, mixed>>, 1: ?string} [dosya adları işlenmiş cevaplar, klasör]
     */
    public static function store(array $answers, array $files): array
    {
        if (! $files) {
            return [$answers, null];
        }
        $folder = (string) Str::ulid();
        foreach ($answers as &$row) {
            if ($file = $files[$row['id']] ?? null) {
                $stored = Str::random(32).".{$file['ext']}";
                if (! Storage::disk(self::DISK)->putFileAs("basvuru/{$folder}", $file['file'], $stored)) {
                    Storage::disk(self::DISK)->deleteDirectory("basvuru/{$folder}");
                    abort(500);
                }
                $row += ['file' => $stored, 'size' => $file['file']->getSize()];
            }
        }

        return [$answers, $folder];
    }
}
