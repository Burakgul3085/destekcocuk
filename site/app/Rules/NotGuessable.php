<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

/**
 * Uzunluğu yetse bile kolay tahmin edilen şifreleri kabul etmez: "Destekcocuk2026", "Qwerty123456", kişinin adı ya da e-postası gibi.
 * Şifre hiçbir dış hizmete gönderilmez, denetim burada yapılır.
 */
class NotGuessable implements DataAwareRule, ValidationRule
{
    /** Saldırı listelerinin başındaki sözler ve siteyle ilgili olduğu için ilk denenecekler */
    private const COMMON = [
        'password', 'passwort', 'passw', 'sifre', 'sifrem', 'parola', 'parolam', 'admin', 'administrator', 'yonetici', 'yonetim', 'kullanici', 'user', 'root', 'test', 'deneme', 'demo', 'guest', 'misafir', 'login', 'giris', 'master', 'gecici', 'yeni',
        'qwerty', 'qwertyuiop', 'asdfgh', 'asdfghjkl', 'zxcvbn', 'zxcvbnm', 'qazwsx', 'abcdef', 'abcdefgh', 'abc', 'abcd', 'iloveyou', 'seniseviyorum', 'askim', 'canim', 'sevgilim', 'welcome', 'merhaba', 'hosgeldin', 'hello', 'letmein', 'dragon', 'monkey', 'sunshine', 'princess', 'football', 'futbol', 'superman', 'batman',
        'galatasaray', 'fenerbahce', 'besiktas', 'trabzonspor', 'istanbul', 'ankara', 'izmir', 'bursa', 'antalya', 'turkiye', 'turkey', 'ataturk', 'cimbom',
        'destek', 'destekcocuk', 'destekcocukyayinlari', 'destekyayinlari', 'destekmedya', 'destekmedyagrubu', 'destekdukkan', 'cocuk', 'yayin', 'yayinevi', 'yayinlari', 'kitap', 'kitaplar', 'cocukkitap', 'cocukkitaplari', 'website', 'internet', 'bilgisayar',
        'ocak', 'subat', 'mart', 'nisan', 'mayis', 'haziran', 'temmuz', 'agustos', 'eylul', 'ekim', 'kasim', 'aralik',
    ];

    private const SEQUENCES = ['01234567890123456789', '98765432109876543210', 'abcdefghijklmnopqrstuvwxyz', 'qwertyuiop', 'asdfghjkl', 'zxcvbnm', '1q2w3e4r5t6y7u8i9o0p', '1qaz2wsx3edc4rfv'];

    /** @var array<string, mixed> */
    private array $data = [];

    public function setData(array $data): static
    {
        $this->data = $data;

        return $this;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $password = self::fold((string) $value);
        // Rakam ve işaretler dışında ne kalıyor? "P4rola!2026" → "parola"
        $plain = preg_replace('/[^a-z]/', '', self::unleet($password));
        $letters = preg_replace('/[^a-z]/', '', $password);
        // Sondaki yıl, sıra sayısı ve ünlemler harf yerine geçmiş sayılmaz: "P4rola123456!" → "p4rola" → "parola"
        $core = preg_replace('/[^a-z]/', '', self::unleet(preg_replace('/^[^a-z]+|[^a-z]+$/', '', $password)));

        if (count(array_unique(mb_str_split($password))) < 6) {
            $fail('Şifre hep aynı birkaç karakterden oluşuyor. Daha karışık bir şifre seçin.');

            return;
        }
        foreach ($this->personal() as $word) {
            if (str_contains($letters, $word) && strlen($letters) - strlen($word) < 6) {
                $fail('Şifrede adınız ya da e-posta adresiniz geçiyor, kolay tahmin edilir. Başka bir şifre seçin.');

                return;
            }
        }
        if (self::weak($letters) || self::weak($plain) || self::weak($core) || self::sequence($password)) {
            $fail('Bu şifre kolay tahmin edilir. Birbiriyle ilgisiz birkaç kelime ve rakam kullanın, örneğin dört ayrı nesnenin adı.');
        }
    }

    /** Bilinen sözler çıkınca geriye pek bir şey kalmıyorsa şifre zayıftır */
    private static function weak(string $letters): bool
    {
        $rest = $letters;
        foreach (collect(self::COMMON)->sortByDesc(fn (string $w) => strlen($w)) as $word) {
            $rest = strlen($word) > 3 ? str_replace($word, '', $rest) : preg_replace("/^{$word}|{$word}$/", '', $rest);
        }

        return strlen($rest) < 4;
    }

    /** Klavyede ya da alfabede yan yana duran uzun dizi: şifrenin yarısından çoğu öyleyse */
    private static function sequence(string $password): bool
    {
        $longest = 0;
        foreach (self::SEQUENCES as $line) {
            for ($i = 0, $n = strlen($password); $i < $n; $i++) {
                for ($size = 4; $i + $size <= $n && str_contains($line, substr($password, $i, $size)); $size++) {
                    $longest = max($longest, $size);
                }
            }
        }

        return $longest * 2 >= strlen($password);
    }

    /** @return list<string> Formdaki ve giriş yapmış kişideki ad ile e-postanın parçaları */
    private function personal(): array
    {
        $data = collect(Arr::dot($this->data))->filter(fn ($v, $k) => is_string($v) && preg_match('/(^|\.)(name|email)$/', (string) $k));
        // Başkasının şifresini belirleyen süper yöneticide formdaki kişi, profilinde kendisi denetlenir
        $values = $data->isEmpty() ? [auth()->user()?->name, auth()->user()?->email] : $data->values()->all();

        return collect($values)->filter()->flatMap(fn (string $v) => preg_split('/[^a-z]+/', self::fold(Str::before($v, '@'))))->filter(fn ($w) => strlen($w) > 3)->unique()->values()->all();
    }

    /** Harf yerine yazılan rakam ve işaretler */
    private static function unleet(string $text): string
    {
        return strtr($text, ['0' => 'o', '1' => 'i', '3' => 'e', '4' => 'a', '5' => 's', '7' => 't', '@' => 'a', '$' => 's', '!' => 'i']);
    }

    private static function fold(string $text): string
    {
        return strtolower(Str::ascii(strtr($text, ['İ' => 'i', 'I' => 'i', 'ı' => 'i'])));
    }
}
