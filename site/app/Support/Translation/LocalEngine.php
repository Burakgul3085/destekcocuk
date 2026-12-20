<?php

namespace App\Support\Translation;

use RuntimeException;
use Symfony\Component\Process\Process;

/** site/ceviri/cevir.py: her iş için açılıp kapanır, arkada bellek tutan bir program kalmaz */
class LocalEngine implements Engine
{
    public function problem(): ?string
    {
        return match (true) {
            blank(config('ceviri.python')) || blank(config('ceviri.model')) => 'Çeviri programı bu sunucuya kurulmamış.',
            ! is_file(config('ceviri.python')) || ! is_file(config('ceviri.model').'/model.bin') => 'Çeviri programının dosyaları yerinde değil.',
            default => null,
        };
    }

    public function translate(array $texts, array $names): array
    {
        if (! $texts) {
            return [];
        }
        $input = json_encode(['metinler' => array_values($texts), 'adlar' => (object) $names], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
        $process = new Process([config('ceviri.python'), base_path('ceviri/cevir.py')], base_path(), [
            'CEVIRI_MODEL' => config('ceviri.model'), 'CEVIRI_ISLEMCI' => (string) config('ceviri.threads'), 'PYTHONDONTWRITEBYTECODE' => '1',
        ], $input, config('ceviri.timeout'));
        $process->mustRun();

        $out = json_decode($process->getOutput(), true)['metinler'] ?? null;
        if (! is_array($out) || count($out) !== count($texts)) {
            throw new RuntimeException('Çeviri programı beklenmeyen bir cevap verdi.');
        }

        return array_map(fn ($t) => is_string($t) && trim($t) !== '' ? $t : null, array_values($out));
    }
}
