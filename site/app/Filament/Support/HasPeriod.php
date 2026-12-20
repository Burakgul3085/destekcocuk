<?php

namespace App\Filament\Support;

use Filament\Support\Components\Attributes\Exposed;
use Livewire\Attributes\Url;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Rapor ekranlarının ortak parçası: tarih aralığı ve Excel'e aktarma. Sınıfta hesaplanan bir "report" özelliği bulunmalıdır. */
trait HasPeriod
{
    #[Url(as: 'bas')]
    public ?string $from = null;

    #[Url(as: 'son')]
    public ?string $to = null;

    /** @return array<int, string> */
    public static function presets(): array
    {
        return [7 => 'Son 7 gün', 30 => 'Son 30 gün', 90 => 'Son 90 gün', 365 => 'Son 1 yıl'];
    }

    public function mount(): void
    {
        $this->normalize();
    }

    public function updated(string $name): void
    {
        if (in_array($name, ['from', 'to'], true)) {
            $this->normalize();
            $this->resetPage();
        }
    }

    #[Exposed]
    public function preset(int $days): void
    {
        if (isset(self::presets()[$days])) {
            $this->to = today()->toDateString();
            $this->from = today()->subDays($days - 1)->toDateString();
            $this->normalize();
            $this->resetPage();
        }
    }

    private function normalize(): void
    {
        unset($this->report);
        $this->from = $this->report->from->toDateString();
        $this->to = $this->report->to->toDateString();
    }

    /** @param list<string> $head @param iterable<list<mixed>> $rows */
    private function csv(string $name, array $head, iterable $rows): StreamedResponse
    {
        // Excel "=" ya da "+" ile başlayan adı formül sanıp çalıştırmasın
        $cell = fn (mixed $value) => is_string($value) && preg_match('/^[=+\-@\t\r]/', $value) ? "'{$value}" : (string) $value;

        return response()->streamDownload(function () use ($head, $rows, $cell) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // Excel Türkçe harfleri doğru açsın
            foreach ([$head, ...$rows] as $row) {
                fputcsv($out, array_map($cell, $row), ';', '"', '');
            }
            fclose($out);
        }, "{$name}-{$this->from}-{$this->to}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
