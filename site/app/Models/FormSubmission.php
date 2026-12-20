<?php

namespace App\Models;

use App\Enums\SubmissionStatus;
use App\Models\Concerns\RecordsActivity;
use App\Models\Concerns\Trashable;
use App\Support\FormFields;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/** Formdan gelen başvuru. İki yıl sonra dosyalarıyla birlikte kendiliğinden silinir. */
#[Fillable(['form_id', 'form_name', 'status', 'sender', 'email', 'answers', 'locale', 'page', 'folder', 'notice_state', 'reply_state', 'mail_error', 'replies', 'note'])]
class FormSubmission extends Model
{
    use RecordsActivity, Trashable;

    public const KEEP_YEARS = 2;

    protected $casts = ['status' => SubmissionStatus::class, 'answers' => 'array', 'replies' => 'array'];

    protected static function booted(): void
    {
        static::forceDeleted(function (FormSubmission $s) {
            if ($s->folder) {
                Storage::disk(FormFields::DISK)->deleteDirectory("basvuru/{$s->folder}");
            }
        });
    }

    public function form(): BelongsTo
    {
        return $this->belongsTo(Form::class)->withTrashed();
    }

    /** @return array{id: string, label: string, value: string, file: string}|null */
    public function file(string $id): ?array
    {
        return collect($this->answers)->first(fn ($a) => $a['id'] === $id && isset($a['file']));
    }

    /** Günlükte kişi adı yazmaz: başvuru silinince adı da kalmasın */
    public function activityTitle(): string
    {
        return "{$this->form_name} #{$this->getKey()}";
    }

    public function trashTitle(): string
    {
        return $this->activityTitle().($this->sender ? ", {$this->sender}" : '');
    }

    public static function activityNoun(): string
    {
        return 'başvuruyu';
    }

    public static function activityFields(): array
    {
        return ['status' => 'Durum'];
    }

    public static function trashLabel(): string
    {
        return 'Başvuru';
    }

    /** Saklama süresi dolanları çöptekilerle birlikte siler */
    public static function prune(): int
    {
        $count = 0;
        static::withTrashed()->where('created_at', '<', now()->subYears(self::KEEP_YEARS))->eachById(function (FormSubmission $s) use (&$count) {
            $s->forceDelete();
            $count++;
        });

        return $count;
    }
}
