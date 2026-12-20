<?php

namespace App\Models\Concerns;

/** Google'da görünen başlık ve açıklama; boşsa sayfanın kendi başlığı ve tanıtımı kullanılır */
trait HasSeo
{
    protected function initializeHasSeo(): void
    {
        $this->mergeFillable(['seo']);
        $this->mergeCasts(['seo' => 'array']);
    }

    /** Boş alanlar saklanmaz; hepsi boşsa sütun boş kalır, böylece değişmemiş kayıt "değişti" görünmez */
    protected static function bootHasSeo(): void
    {
        static::saving(function ($model) {
            $clean = [];
            foreach ((array) $model->seo as $key => $values) {
                foreach (['tr', 'en'] as $locale) {
                    if (in_array($key, ['title', 'description'], true) && filled($value = trim((string) ($values[$locale] ?? '')))) {
                        $clean[$key][$locale] = $value;
                    }
                }
            }
            $model->seo = $clean ?: null;
        });
    }

    /** @param 'title'|'description' $key */
    public function seo(string $key): ?string
    {
        $value = (array) ($this->seo[$key] ?? []);

        return trim((string) (($value[app()->getLocale()] ?? null) ?: ($value['tr'] ?? ''))) ?: null;
    }
}
