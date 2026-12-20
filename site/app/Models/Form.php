<?php

namespace App\Models;

use App\Models\Concerns\HasLocales;
use App\Models\Concerns\RecordsActivity;
use App\Models\Concerns\Translates;
use App\Models\Concerns\Trashable;
use App\Support\FormFields;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Panelde hazırlanan form. Alan türleri ve kuralları: App\Support\FormFields */
#[Fillable(['name', 'title', 'text', 'fields', 'button', 'success', 'notify', 'reply_on', 'reply_subject', 'reply_body', 'is_open'])]
class Form extends Model
{
    use HasLocales, RecordsActivity, Translates, Trashable;

    protected $attributes = ['is_open' => true, 'reply_on' => false];

    protected $casts = ['title' => 'array', 'text' => 'array', 'fields' => 'array', 'button' => 'array', 'success' => 'array', 'notify' => 'array', 'reply_on' => 'boolean', 'reply_subject' => 'array', 'reply_body' => 'array', 'is_open' => 'boolean'];

    public static function translatable(): array
    {
        return ['title', 'text', 'fields', 'button', 'success', 'reply_subject', 'reply_body'];
    }

    protected static function booted(): void
    {
        static::saving(function (Form $form) {
            $form->fields = FormFields::tidy($form->fields);
        });
    }

    #[Scope]
    protected function open(Builder $query): void
    {
        $query->where('is_open', true);
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(FormSubmission::class);
    }

    public static function activityNoun(): string
    {
        return 'formu';
    }

    public static function activityFields(): array
    {
        return ['name' => 'Ad', 'title' => 'Başlık', 'text' => 'Açıklama', 'fields' => 'Alanlar', 'button' => 'Düğme', 'success' => 'Teşekkür yazısı', 'notify' => 'Bildirim adresleri', 'reply_on' => 'Otomatik cevap', 'reply_subject' => 'Cevabın konusu', 'reply_body' => 'Cevabın metni', 'is_open' => 'Açık'];
    }

    public function activityValue(string $field, mixed $value): mixed
    {
        return match ($field) {
            'fields' => collect((array) $value)->map(fn ($f) => ($f['label']['tr'] ?? '').(($f['required'] ?? false) ? '*' : ''))->join(', '),
            'notify' => implode(', ', (array) $value),
            default => $value,
        };
    }

    public static function trashLabel(): string
    {
        return 'Form';
    }
}
