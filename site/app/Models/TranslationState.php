<?php

namespace App\Models;

use App\Enums\TranslationStatus;
use App\Support\Translation\Translator;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Bir kaydın İngilizcesinin durumu. "pairs" hangi Türkçenin hangi İngilizceyle eşleştiğini ve onu programın mı insanın mı yazdığını tutar:
 * {türkçenin özeti: {"e": ingilizcenin özeti, "a": program yazdıysa 1, "r": çevrilememe sebebi}}
 */
#[Fillable(['type', 'record_id', 'status', 'pairs', 'note', 'attempts', 'retry_at'])]
class TranslationState extends Model
{
    protected $attributes = ['status' => 'hazir', 'pairs' => '[]', 'note' => null, 'attempts' => 0, 'retry_at' => null];

    protected $casts = ['status' => TranslationStatus::class, 'pairs' => 'array', 'retry_at' => 'datetime'];

    /** Çöp kutusundaki kayıt gelmez */
    public function record(): ?Model
    {
        $class = Translator::TYPES[$this->type][0] ?? null;

        return $class ? $class::find($this->record_id) : null;
    }
}
