<?php

namespace App\Support;

use App\Models\Book;
use App\Models\Edition;

/** 3D kitabın tarayıcıya giden bilgileri; kitap sayfası ve ana sayfadaki önizleme kullanır */
class Viewer
{
    /** @return array<string, mixed> */
    public static function edition(Book $book, Edition $e): array
    {
        return [
            'ad' => $e->title ?: $book->label(), 'dil' => $e->language,
            'on' => $e->front?->url(1600), 'onKucuk' => $e->front?->url(960), 'arka' => $e->back?->url(1600), 'arkaKucuk' => $e->back?->url(960), 'sirt' => $e->spine?->url(960),
            'oran' => self::ratio($e), 'boyMm' => $e->height_mm, 'kalinMm' => $e->thickness_mm, 'sayfa' => $e->page_count, 'cilt' => $e->binding?->value,
            'ton' => $book->tones($e),
            'sayfalar' => $e->preview_enabled ? $e->pages->map(fn ($p) => ['b' => $p->url(), 'k' => $p->url('kucuk')])->all() : [],
        ];
    }

    /** Raftaki küçük kitap için yetenler (setler) @return array<string, mixed> */
    public static function shelf(Book $book, Edition $e): array
    {
        return ['id' => $e->id, 'ad' => $e->title ?: $book->label(), 'ton' => $book->tones($e), 'on' => $e->front?->url(960), 'arka' => $e->back?->url(480), 'sirt' => $e->spine?->url(960),
            'oran' => self::ratio($e), 'boyMm' => $e->height_mm, 'kalinMm' => $e->thickness_mm, 'sayfa' => $e->page_count];
    }

    /** @return array<string, string> */
    public static function texts(): array
    {
        return collect(['ac', 'kapat', 'onceki', 'sonraki', 'arka', 'on', 'ses_acik', 'ses_kapali', 'buyutec', 'buyut', 'kucult', 'ipucu', 'ipucu_ac', 'son', 'son_alt', 'hata'])->mapWithKeys(fn ($k) => [$k => t("onizleme.{$k}")])->all();
    }

    /** Kitabın en/boy oranı: önce kapak görseli, yoksa girilen ölçüler */
    private static function ratio(Edition $e): float
    {
        $ratio = match (true) {
            (bool) $e->front?->height => $e->front->width / $e->front->height,
            $e->width_mm && $e->height_mm => $e->width_mm / $e->height_mm,
            default => .75,
        };

        return round(max(.45, min(2, $ratio)), 4);
    }
}
