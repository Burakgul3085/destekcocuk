<?php

namespace App\Models;

use App\Models\Concerns\RecordsActivity;
use App\Support\Links;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['path', 'target', 'url', 'is_auto'])]
class Redirect extends Model
{
    use RecordsActivity;

    protected $attributes = ['is_auto' => false, 'hits' => 0];

    protected $casts = ['is_auto' => 'boolean', 'last_used_at' => 'datetime'];

    public function activityTitle(): string
    {
        return $this->path;
    }

    public static function activityNoun(): string
    {
        return 'yönlendirmeyi';
    }

    public static function activityFields(): array
    {
        return ['path' => 'Eski adres', 'target' => 'Gittiği yer', 'url' => 'Adres'];
    }

    public function activityValue(string $field, mixed $value): mixed
    {
        return $field === 'target' ? Links::name((string) $value, $this->url) : $value;
    }
}
