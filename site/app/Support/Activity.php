<?php

namespace App\Support;

use App\Models\ActivityLog;
use App\Models\Comment;
use App\Models\FormSubmission;
use App\Models\Subscriber;
use App\Models\User;
use BackedEnum;
use DateTimeInterface;
use Filament\Support\Contracts\HasLabel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

/** İşlem günlüğü: teknik kayıt değil, süper yöneticinin okuyacağı cümleler. */
class Activity
{
    private const VERBS = [
        'created' => 'ekledi', 'updated' => 'düzenledi', 'deleted' => 'çöp kutusuna taşıdı',
        'restored' => 'geri yükledi', 'purged' => 'kalıcı olarak sildi',
    ];

    /** Sitede ziyaretçilerin yazdığı kayıtlar: içerikleri günlüğe kopyalanmaz */
    private const BY_VISITORS = [Comment::class, FormSubmission::class, Subscriber::class];

    /** Uzun yazılarda günlüğe değişen yerin çevresi yazılır */
    private const LIMIT = 220;

    public static function record(string $event, Model $model, array $changes = []): void
    {
        $changes = $changes ?: ($event === 'created' ? self::entered($model) : []);
        $title = Str::limit($model->activityTitle(), 120);

        self::write($event, "“{$title}” adlı {$model::activityNoun()} ".self::VERBS[$event], $model, $changes);
    }

    /** @param string $what Öznesiz ve noktasız cümle: "panele giriş yaptı" */
    public static function write(string $event, string $what, ?Model $subject = null, array $changes = [], ?User $by = null): void
    {
        $user = $by ?? auth()->user();
        $console = app()->runningInConsole() && ! app()->runningUnitTests();
        $name = $user?->name ?? (! $console && in_array($subject ? $subject::class : null, self::BY_VISITORS, true) ? 'Ziyaretçi' : 'Sistem');

        ActivityLog::create([
            'user_id' => $user?->getKey(),
            'user_name' => $name,
            'event' => $event,
            'subject_type' => $subject ? Str::snake(class_basename($subject)) : null,
            'subject_id' => $subject?->getKey(),
            'sentence' => Str::limit("{$name}, {$what}.", 490),
            'changes' => $changes ?: null,
            'ip' => $console ? null : request()->ip(),
        ]);
    }

    /** Yeni kayda girilen bilgiler @return list<array{alan: string, eski: string, yeni: string}> */
    private static function entered(Model $model): array
    {
        return in_array($model::class, self::BY_VISITORS, true) ? [] : collect($model::activityFields())
            ->flatMap(fn ($label, $field) => self::compare($label, null, $model->activityValue($field, $model->getAttribute($field))))->values()->all();
    }

    /** @return list<array{alan: string, eski: string, yeni: string}> */
    public static function diff(Model $model): array
    {
        $out = [];

        foreach ($model::activityFields() as $field => $label) {
            if ($model->wasChanged($field)) {
                array_push($out, ...self::compare($label, $model->activityValue($field, $model->getOriginal($field)), $model->activityValue($field, $model->getAttribute($field))));
            }
        }

        return $out;
    }

    public static function compare(string $label, mixed $old, mixed $new): array
    {
        $isLocalized = fn ($v) => is_array($v) && (array_key_exists('tr', $v) || array_key_exists('en', $v));

        // Google görünüşü: başlık ve açıklama ayrı satır
        $isSeo = fn ($v) => is_array($v) && (array_key_exists('title', $v) || array_key_exists('description', $v));
        if ($isSeo($old) || $isSeo($new)) {
            return [...self::compare('Google başlığı', $old['title'] ?? null, $new['title'] ?? null), ...self::compare('Google açıklaması', $old['description'] ?? null, $new['description'] ?? null)];
        }

        if ($isLocalized($old) || $isLocalized($new)) {
            $out = [];
            foreach (['tr' => 'Türkçe', 'en' => 'İngilizce'] as $code => $language) {
                array_push($out, ...self::compare("{$label} ({$language})", $old[$code] ?? null, $new[$code] ?? null));
            }

            return $out;
        }

        // Blog yazısı ve sayfa: iki dil ayrı satır
        if (self::isBlocks($old) || self::isBlocks($new)) {
            $text = fn ($v, $code) => Blocks::plain((array) $v, $code);
            $english = fn ($v) => $text($v, 'en') === $text($v, 'tr') ? null : $text($v, 'en');
            $out = [...self::compare("{$label} (Türkçe)", $text($old, 'tr'), $text($new, 'tr')), ...self::compare("{$label} (İngilizce)", $english($old), $english($new))];

            return $out ?: self::layoutOnly($label, $old, $new);
        }

        [$before, $after] = [self::readable($old), self::readable($new)];
        if ($before === $after) {
            return self::layoutOnly($label, $old, $new);
        }
        [$before, $after] = self::around($before, $after);

        return [['alan' => $label, 'eski' => $before, 'yeni' => $after]];
    }

    private static function isBlocks(mixed $value): bool
    {
        return is_array($value) && is_array($value[0] ?? null) && isset($value[0]['type'], $value[0]['data']);
    }

    /** Yazısı aynı kalıp görseli, düğmesi ya da sırası değişen içerik. Sıra farkı yüzünden eşitlik == ile bakılır. */
    private static function layoutOnly(string $label, mixed $old, mixed $new): array
    {
        return (is_array($old) || is_array($new)) && $old != $new ? [['alan' => $label, 'eski' => 'önceki düzen', 'yeni' => 'Yazısı aynı; görseli, düğmesi ya da ayarı değişti']] : [];
    }

    /** Uzun yazının değişen yeri görünsün: ortak baş kısım atlanır @return array{0: string, 1: string} */
    private static function around(string $old, string $new): array
    {
        $start = 0;
        if (max(mb_strlen($old), mb_strlen($new)) > self::LIMIT) {
            [$a, $b] = [mb_str_split($old), mb_str_split($new)];
            for ($same = 0, $end = min(count($a), count($b)); $same < $end && $a[$same] === $b[$same]; $same++);
            for ($start = max(0, $same - 60); $start > 0 && $start < $same && $a[$start - 1] !== ' '; $start++);
        }
        $cut = fn (string $text) => ($start && $text !== 'boş' ? '…' : '').rtrim(mb_substr($text, $start, self::LIMIT)).(mb_strlen($text) > $start + self::LIMIT ? '…' : '');

        return [$cut($old), $cut($new)];
    }

    private static function readable(mixed $value): string
    {
        return match (true) {
            $value === null, $value === '', $value === [] => 'boş',
            is_bool($value) => $value ? 'açık' : 'kapalı',
            $value instanceof HasLabel => (string) $value->getLabel(),
            $value instanceof BackedEnum => (string) $value->value,
            $value instanceof DateTimeInterface => $value->format('d.m.Y H:i'),
            is_array($value) => collect($value)->map(fn ($row) => collect(Arr::flatten([$row]))->filter(fn ($v) => is_string($v) && trim($v) !== '')->map(self::plain(...))->join(' '))->filter()->join(', ') ?: 'dolu',
            default => self::plain((string) $value) ?: 'boş',
        };
    }

    private static function plain(string $text): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(str_replace('<', ' <', $text)), ENT_QUOTES | ENT_HTML5)));
    }
}
