<?php

namespace App\Models\Concerns;

/** {"tr": "...", "en": "..."} biçimindeki alanlar için. İngilizcesi boşsa Türkçesi görünür. */
trait HasLocales
{
    public function localized(string $field, ?string $locale = null): string
    {
        $values = (array) $this->getAttribute($field);

        return (string) (($values[$locale ?? app()->getLocale()] ?? null) ?: ($values['tr'] ?? ''));
    }
}
