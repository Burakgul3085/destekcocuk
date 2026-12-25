<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/** Panelden değişen ayarlar. Tanınan anahtarlar, okunur adları ve varsayılanları: config/ayarlar.php */
class Settings
{
    private const CACHE = 'ayarlar';

    /** @return array<string, mixed> */
    public static function all(): array
    {
        $saved = Cache::rememberForever(self::CACHE, fn () => Setting::all()->pluck('value', 'key')->all());

        return array_intersect_key($saved, config('ayarlar')) + array_map(fn ($s) => $s['default'], config('ayarlar'));
    }

    public static function get(string $key): mixed
    {
        return self::all()[$key] ?? null;
    }

    /** {"tr","en"} tutan ayarlar için; İngilizcesi boşsa Türkçesi */
    public static function text(string $key): string
    {
        $value = (array) self::get($key);

        return (string) (($value[app()->getLocale()] ?? null) ?: ($value['tr'] ?? ''));
    }

    /** @param array<string, mixed> $values */
    public static function save(array $values, string $what): void
    {
        if ($unknown = array_diff_key($values, config('ayarlar'))) {
            throw new InvalidArgumentException('Tanımsız ayar: '.implode(', ', array_keys($unknown)));
        }

        DB::transaction(function () use ($values, $what) {
            $old = self::all();
            $changes = [];

            foreach ($values as $key => $value) {
                $model = config('ayarlar')[$key]['model'] ?? null; // günlükte numara yerine kaydın adı yazsın
                $read = fn ($v) => match (true) {
                    $model && $v => $model::withTrashed()->find($v)?->activityTitle() ?? $v,
                    $key === 'contact.week' => Hours::lines((array) $v),
                    default => $v,
                };
                $diff = Activity::compare(config('ayarlar')[$key]['label'], $read($old[$key]), $read($value));
                if ($diff || $old[$key] !== $value) {
                    Setting::updateOrCreate(['key' => $key], ['value' => $value]);
                    array_push($changes, ...$diff);
                }
            }

            if ($changes) {
                Activity::write('updated', "{$what} güncelledi", changes: $changes);
            }
        });

        Cache::forget(self::CACHE);
    }
}
