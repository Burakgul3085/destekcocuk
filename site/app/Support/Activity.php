<?php

namespace App\Support;

use App\Models\ActivityLog;
use App\Models\User;
use BackedEnum;
use DateTimeInterface;
use Filament\Support\Contracts\HasLabel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** İşlem günlüğü: teknik kayıt değil, süper yöneticinin okuyacağı cümleler. */
class Activity
{
    private const VERBS = [
        'created' => 'ekledi', 'updated' => 'düzenledi', 'deleted' => 'çöp kutusuna taşıdı',
        'restored' => 'geri yükledi', 'purged' => 'kalıcı olarak sildi',
    ];

    public static function record(string $event, Model $model, array $changes = []): void
    {
        $title = Str::limit($model->activityTitle(), 120);

        self::write($event, "“{$title}” adlı {$model::activityNoun()} ".self::VERBS[$event], $model, $changes);
    }

    /** @param string $what Öznesiz ve noktasız cümle: "panele giriş yaptı" */
    public static function write(string $event, string $what, ?Model $subject = null, array $changes = [], ?User $by = null): void
    {
        $user = $by ?? auth()->user();
        $name = $user?->name ?? 'Sistem';

        ActivityLog::create([
            'user_id' => $user?->getKey(),
            'user_name' => $name,
            'event' => $event,
            'subject_type' => $subject ? Str::snake(class_basename($subject)) : null,
            'subject_id' => $subject?->getKey(),
            'sentence' => Str::limit("{$name}, {$what}.", 490),
            'changes' => $changes ?: null,
            'ip' => app()->runningInConsole() && ! app()->runningUnitTests() ? null : request()->ip(),
        ]);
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

        [$old, $new] = [self::readable($old), self::readable($new)];

        return $old === $new ? [] : [['alan' => $label, 'eski' => $old, 'yeni' => $new]];
    }

    private static function readable(mixed $value): string
    {
        return match (true) {
            $value === null, $value === '', $value === [] => 'boş',
            is_bool($value) => $value ? 'açık' : 'kapalı',
            $value instanceof HasLabel => (string) $value->getLabel(),
            $value instanceof BackedEnum => (string) $value->value,
            $value instanceof DateTimeInterface => $value->format('d.m.Y H:i'),
            is_array($value) && is_array($value[0] ?? null) => Str::limit(collect($value)->map(fn ($row) => implode(' ', array_filter($row, is_string(...))))->join(', '), 160),
            is_array($value) => Str::limit(json_encode($value, JSON_UNESCAPED_UNICODE), 160),
            default => Str::limit(trim(strip_tags((string) $value)), 160),
        };
    }
}
