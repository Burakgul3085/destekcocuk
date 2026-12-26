<?php

namespace App\Support\Translation;

use App\Enums\TranslationStatus;
use App\Models\AgeGroup;
use App\Models\Book;
use App\Models\BookSet;
use App\Models\Colouring;
use App\Models\Form;
use App\Models\Genre;
use App\Models\HomeSection;
use App\Models\Media;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\Person;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\Series;
use App\Models\TranslationState;
use App\Support\PageCache;
use App\Support\Settings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * Türkçesi girilen içeriğin İngilizcesini arka planda hazırlar (zamanlayıcı: ceviri:calistir, dakikada bir).
 * Elle yazılan İngilizcenin üzerine yazmaz; Türkçesi sonradan değişmişse yalnız "kontrol edin" der.
 * Türkçe kayıt hiçbir durumda beklemez ya da engellenmez.
 */
class Translator
{
    /** @var array<string, array{0: class-string<Model>, 1: string}> kısa ad => [model, panelde görünen tür] */
    public const TYPES = [
        'kitap' => [Book::class, 'Kitap'], 'seri' => [Series::class, 'Seri'], 'set' => [BookSet::class, 'Set'], 'boyama' => [Colouring::class, 'Boyama resmi'], 'kisi' => [Person::class, 'Yazar ya da çizer'],
        'yas' => [AgeGroup::class, 'Yaş grubu'], 'tur' => [Genre::class, 'Tür'], 'yazi' => [Post::class, 'Blog yazısı'], 'kategori' => [PostCategory::class, 'Blog kategorisi'],
        'sayfa' => [Page::class, 'Sayfa'], 'bolum' => [HomeSection::class, 'Ana sayfa bölümü'], 'form' => [Form::class, 'Form'], 'menu' => [MenuItem::class, 'Menü bağlantısı'], 'gorsel' => [Media::class, 'Görsel açıklaması'],
    ];

    /** Formlarda İngilizce alanların altındaki açıklama */
    public const HINT = 'Boş bırakırsanız kendiliğinden çevrilir. Siz yazarsanız sizinki kalır.';

    private const PROBLEM = 'ceviri.sorun';

    /** Dakika: çevrilemeyen kayıt ne zaman yeniden denensin; sonra elle "Tekrar dene" beklenir */
    private const WAITS = [10, 60, 360, 1440];

    public static function type(Model $model): ?string
    {
        return array_find_key(self::TYPES, fn (array $t) => $t[0] === $model::class);
    }

    public static function enabled(): bool
    {
        return (bool) Settings::get('translation.on');
    }

    /** Çevirinin neden durduğu; çalışıyorsa null */
    public static function problem(): ?string
    {
        return app(Engine::class)->problem() ?? Cache::get(self::PROBLEM);
    }

    /** Kayıt her değiştiğinde çağrılır: İngilizcesi hazır mı, çevrilecek mi, bakılacak mı? */
    public static function note(Model $model): ?TranslationState
    {
        if (! $type = self::type($model)) {
            return null;
        }
        $state = TranslationState::firstOrNew(['type' => $type, 'record_id' => $model->getKey()]);
        if ($model->translationOutdated()) {
            $state->pairs = collect($state->pairs)->reject(fn ($p) => isset($p['r']))->mapWithKeys(fn ($p, $key) => $p['a'] ? ["eski-{$p['e']}" => $p] : [$key => $p])->all();
        }
        [$status, $pairs, $note] = self::judge($model, $state->pairs);
        if ($status === TranslationStatus::Waiting && $state->pairs == $pairs && ! $model->wasChanged() && ($state->status === TranslationStatus::Failed || $state->attempts > 0)) {
            return $state; // durmuş ya da bekleyen işi yalnız değişiklik ya da "Tekrar dene" yeniden başlatır
        }
        $state->fill(['status' => $status, 'pairs' => $pairs, 'note' => $note, 'attempts' => 0, 'retry_at' => null])->save();

        return $state;
    }

    public static function forget(Model $model): void
    {
        if ($type = self::type($model)) {
            TranslationState::where('type', $type)->where('record_id', $model->getKey())->delete();
        }
    }

    /** Bütün içeriği gözden geçirir; kurulumda ve her gece çalışır @return int çevrilmeyi bekleyen kayıt */
    public static function sync(): int
    {
        foreach (self::TYPES as $type => [$class]) {
            $class::query()->chunkById(200, fn ($models) => $models->each(fn (Model $m) => self::note($m)));
            TranslationState::where('type', $type)->whereNotIn('record_id', $class::withTrashed()->withoutGlobalScope('order')->select('id'))->delete();
        }

        return self::waiting()->count();
    }

    /** Sırada bekleyenleri tek tek çevirir @return int bitirilen kayıt */
    public static function run(int $seconds = 600): int
    {
        if (! self::enabled() || app(Engine::class)->problem()) {
            return 0;
        }
        $lock = Cache::lock('ceviri', $seconds + 1000);
        if (! $lock->get()) {
            return 0;
        }
        $until = time() + $seconds;
        $done = 0;

        try {
            while (time() < $until && ($state = self::waiting()->oldest('updated_at')->oldest('id')->first())) {
                if (! self::process($state)) {
                    break;
                }
                $done++;
            }
        } finally {
            $lock->release();
        }

        return $done;
    }

    /** "Tekrar dene": çevrilemeyenler yeniden sıraya girer @return int sıraya giren kayıt */
    public static function retry(?TranslationState $only = null): int
    {
        Cache::forget(self::PROBLEM);
        $count = 0;
        $states = $only ? collect([$only]) : TranslationState::whereIn('status', [TranslationStatus::Failed, TranslationStatus::Missing])
            ->orWhere(fn ($q) => $q->where('status', TranslationStatus::Waiting)->whereNotNull('retry_at'))->get();
        foreach ($states as $state) {
            $state->fill(['pairs' => array_filter($state->pairs, fn ($p) => ! isset($p['r'])), 'status' => TranslationStatus::Done, 'attempts' => 0])->save();
            if ($record = $state->record()) {
                $count += (int) (self::note($record)?->status === TranslationStatus::Waiting);
            }
        }

        return $count;
    }

    /** "İngilizcesi doğru": Türkçesi değişmiş ama İngilizcesi geçerli kalmış */
    public static function approve(TranslationState $state): void
    {
        if (! $record = $state->record()) {
            return;
        }
        $pairs = $state->pairs;
        foreach (self::leaves($record) as $leaf) {
            if ($leaf['en'] !== '' && $leaf['tr'] !== '') {
                $pairs[self::hash($leaf['tr'])] = ['e' => self::hash($leaf['en']), 'a' => $pairs[self::hash($leaf['tr'])]['a'] ?? 0];
            }
        }
        $state->update(['pairs' => $pairs]);
        self::note($record);
    }

    /** "Yeniden çevir": İngilizcesinin tamamı baştan hazırlanır; elle yazılan da gider */
    public static function redo(TranslationState $state): void
    {
        if (! $record = $state->record()) {
            return;
        }
        $pairs = [];
        foreach (self::leaves($record) as $leaf) {
            if ($leaf['en'] !== '') {
                $e = self::hash($leaf['en']);
                $pairs["eski-{$e}"] = ['e' => $e, 'a' => 1];
            }
        }
        $state->update(['pairs' => $pairs]);
        self::note($record);
    }

    /** @return list<array{path: list<int|string>, tr: string, en: string}> Kaydın bütün iki dilli yazıları; boş olan '' gelir */
    public static function leaves(Model $model): array
    {
        $out = [];
        $walk = function (mixed $value, array $path) use (&$walk, &$out) {
            if (! is_array($value)) {
                return;
            }
            if (array_key_exists('tr', $value) && ! array_diff(array_keys($value), ['tr', 'en'])) {
                [$tr, $en] = [self::text($value['tr']), self::text($value['en'] ?? null)];
                if ($tr !== '' || $en !== '') {
                    $out[] = ['path' => $path, 'tr' => $tr, 'en' => $en];
                }

                return;
            }
            foreach ($value as $key => $inner) {
                $walk($inner, [...$path, $key]);
            }
        };
        foreach ($model::translatable() as $field) {
            $value = $model->getAttribute($field);
            // Formdaki onay cümleleri hukuki metindir, programa bırakılmaz
            if ($model instanceof Form && $field === 'fields') {
                $value = array_filter((array) $value, fn ($f) => ($f['type'] ?? null) !== 'kutu');
            }
            $walk($value, [$field]);
        }

        return $out;
    }

    /** Formlardaki İngilizce alanın sınırı da budur */
    public static function limit(int $turkish): int
    {
        return $turkish * 2 + 20;
    }

    /** @return array{0: TranslationStatus, 1: array<string, array<string, mixed>>, 2: ?string} [durum, eşleşmeler, açıklama] */
    private static function judge(Model $model, array $old): array
    {
        $can = self::enabled() && $model->translatesItself();
        $byEnglish = collect($old)->whereNotNull('e')->keyBy('e');
        $pairs = [];
        $waiting = $missing = $review = 0;
        $note = null;

        foreach (self::leaves($model) as ['tr' => $tr, 'en' => $en]) {
            [$t, $e] = [self::hash($tr), self::hash($en)];
            $pair = $old[$t] ?? null;
            $known = $byEnglish[$e] ?? null;

            if ($en === '') {
                if (isset($pair['r'])) {
                    $missing++;
                    $note = $pair['r'];
                    $pairs[$t] = $pair;
                } elseif ($can) {
                    $waiting++;
                } else {
                    $missing++;
                }
            } elseif ($tr === '') {
                // Türkçesi silinmiş: programın yazdığı da silinir, elle yazılan kalır
                if ($can && ($known['a'] ?? false)) {
                    $waiting++;
                    $pairs["eski-{$e}"] = ['e' => $e, 'a' => 1];
                }
            } elseif ($pair && ! isset($pair['r'])) {
                $pairs[$t] = ['e' => $e, 'a' => $pair['e'] === $e ? $pair['a'] : 0];
            } elseif (! $pair && $known) {
                // Türkçesi değişmiş, İngilizcesi eski
                $known['a'] && $can ? $waiting++ : $review++;
                $pairs["eski-{$e}"] = ['e' => $e, 'a' => $known['a']];
            } else {
                $pairs[$t] = ['e' => $e, 'a' => 0];
            }
        }

        return match (true) {
            $waiting > 0 => [TranslationStatus::Waiting, $pairs, null],
            $missing > 0 => [TranslationStatus::Missing, $pairs, $note ?? (self::enabled() ? 'Bu kayıtta otomatik çeviri kapalı, İngilizcesi girilmemiş.' : 'Otomatik çeviri kapalı, İngilizcesi girilmemiş.')],
            $review > 0 => [TranslationStatus::Review, $pairs, 'Türkçesi değişti, İngilizcesi eski kaldı.'],
            default => [TranslationStatus::Done, $pairs, null],
        };
    }

    /** @return bool Sıradakine geçilebilir mi (program çalışmıyorsa geçilmez) */
    private static function process(TranslationState $state): bool
    {
        $record = $state->record();
        if (! $record) {
            $state->update(['status' => TranslationStatus::Done]); // çöp kutusunda; geri yüklenince yeniden bakılır

            return true;
        }
        $old = $state->pairs;
        $auto = collect($old)->where('a', 1)->pluck('e')->flip();
        $todo = array_values(array_filter(self::leaves($record), fn ($l) => $l['en'] === '' ? ! isset($old[self::hash($l['tr'])]['r']) : (! isset($old[self::hash($l['tr'])]) && $auto->has(self::hash($l['en'])))));

        $texts = [];
        foreach ($todo as $leaf) {
            array_push($texts, ...(HtmlText::isHtml($leaf['tr']) ? HtmlText::texts($leaf['tr']) : [$leaf['tr']]));
        }
        $texts = array_values(array_unique(array_filter($texts, fn ($t) => $t !== '')));

        try {
            $map = array_combine($texts, $texts ? app(Engine::class)->translate($texts, self::names(implode("\n", $texts))) : []);
            Cache::forget(self::PROBLEM);
        } catch (Throwable $e) {
            report($e);
            Cache::put(self::PROBLEM, 'Çeviri programı çalışırken hata verdi.', 86400);
            $wait = self::WAITS[$state->attempts] ?? null;
            $state->update(['attempts' => $state->attempts + 1, 'status' => $wait ? TranslationStatus::Waiting : TranslationStatus::Failed, 'retry_at' => $wait ? now()->addMinutes($wait) : null, 'note' => 'Çeviri programı hata verdi: '.Str::limit(Str::squish($e->getMessage()), 200)]);

            return false;
        }

        self::apply($state, $record, $todo, $map);

        // Hiç ilerleme olmadıysa aynı iş sonsuza kadar dönmesin
        $state->refresh();
        if ($state->status === TranslationStatus::Waiting && $state->pairs == $old) {
            $state->update(['attempts' => 1, 'retry_at' => now()->addMinutes(10)]);
        }

        return true;
    }

    /** Çeviri sürerken kayıt değiştirilmiş olabilir: yalnız Türkçesi ve İngilizcesi aynı kalan yazılar doldurulur */
    private static function apply(TranslationState $state, Model $record, array $todo, array $map): void
    {
        $fresh = DB::transaction(function () use ($state, $record, $todo, $map) {
            $fresh = $record->newQuery()->lockForUpdate()->find($record->getKey());
            if (! $fresh) {
                return null;
            }
            $pairs = $state->refresh()->pairs;
            $now = collect(self::leaves($fresh))->keyBy(fn ($l) => json_encode($l['path']));

            foreach ($todo as $leaf) {
                $same = $now[json_encode($leaf['path'])] ?? null;
                if (! $same || $same['tr'] !== $leaf['tr'] || $same['en'] !== $leaf['en']) {
                    continue;
                }
                [$english, $why] = self::english($fresh, $leaf['tr'], $map);
                $pairs[self::hash($leaf['tr'])] = $english === null ? ['r' => $why] : ['e' => self::hash($english), 'a' => 1];

                [$field, $inner] = [$leaf['path'][0], array_slice($leaf['path'], 1)];
                $value = $fresh->getAttribute($field);
                data_set($value, [...$inner, 'en'], $english);
                $fresh->setAttribute($field, $value);
            }
            if ($fresh->isDirty()) {
                $fresh->timestamps = false;
                $fresh->saveQuietly();
            }
            $state->update(['pairs' => $pairs]);

            return $fresh;
        });

        if ($fresh) {
            PageCache::flush();
            self::note($fresh);
        }
    }

    /** @return array{0: ?string, 1: ?string} [İngilizce, yoksa sebebi] */
    private static function english(Model $record, string $tr, array $map): array
    {
        if ($tr === '') {
            return ['', null];
        }
        $english = HtmlText::isHtml($tr) ? HtmlText::fill($tr, $map) : ($map[$tr] ?? null);
        // Beklenenden çok uzun çeviri, programın tekrara düştüğünü gösterir; formdaki alana da sığmaz
        if ($english === null || mb_strlen(strip_tags($english)) > self::limit(mb_strlen(strip_tags($tr)))) {
            return [null, 'Program bu yazıya güvenilir bir İngilizce bulamadı.'];
        }

        return $record->adaptTranslation($english);
    }

    /** @return array<string, string> Metinde geçen ve çevrilmeyecek adlar */
    private static function names(string $text): array
    {
        $words = collect(Settings::get('translation.words'))->filter(fn ($w) => filled($w['tr'] ?? null))->mapWithKeys(fn ($w) => [$w['tr'] => ($w['en'] ?? null) ?: $w['tr']]);
        // Tek sözcüklük adlar atlanır: "Deniz" kişi de olabilir, denizin kendisi de
        $known = collect()
            ->merge(Person::pluck('name', 'name'))->merge(Series::pluck('name', 'name'))
            ->merge(BookSet::get(['name', 'name_en'])->mapWithKeys(fn ($s) => [$s->name => $s->name_en ?: $s->name]))
            ->merge(Book::get(['title', 'title_en'])->mapWithKeys(fn ($b) => [$b->title => $b->title_en ?: $b->title]))
            ->filter(fn ($en, $tr) => str_contains(trim((string) $tr), ' '));

        // Büyük harfle yazılmış metinde de tanınsın
        $upper = mb_strtoupper(str_replace('i', 'İ', $text));

        return $known->merge($words)->filter(fn ($en, $tr) => str_contains($text, (string) $tr) || str_contains($upper, mb_strtoupper(str_replace('i', 'İ', (string) $tr))))->all();
    }

    private static function waiting(): Builder
    {
        return TranslationState::where('status', TranslationStatus::Waiting)->where(fn ($q) => $q->whereNull('retry_at')->orWhere('retry_at', '<=', now()));
    }

    /** Yalnız boşluk ya da boş paragraf olan yazı, boş sayılır */
    private static function text(mixed $value): string
    {
        return is_string($value) && trim(html_entity_decode(strip_tags($value)), " \t\n\r\0\x0B\u{A0}") !== '' ? $value : '';
    }

    private static function hash(string $text): string
    {
        return substr(sha1(trim($text)), 0, 16);
    }
}
