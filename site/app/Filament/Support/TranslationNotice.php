<?php

namespace App\Filament\Support;

use App\Enums\TranslationStatus;
use App\Models\TranslationState;
use App\Support\Translation\Translator;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Contracts\View\View;
use Livewire\Livewire;

/** Düzenleme sayfasının başında, İngilizcesine bakılması gerekiyorsa çıkan uyarı */
class TranslationNotice
{
    public static function show(): View|string
    {
        $page = Livewire::current();
        $type = $page instanceof EditRecord ? Translator::type($page->getRecord()) : null;
        $state = $type ? TranslationState::where('type', $type)->where('record_id', $page->getRecord()->getKey())->first() : null;

        return match ($state?->status) {
            TranslationStatus::Review, TranslationStatus::Missing, TranslationStatus::Failed => view('filament.ceviri-uyari', ['state' => $state]),
            default => '',
        };
    }
}
