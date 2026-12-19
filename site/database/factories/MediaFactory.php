<?php

namespace Database\Factories;

use App\Models\Media;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Media> */
class MediaFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->words(2, true), 'alt' => ['tr' => 'Örnek', 'en' => null], 'folder' => (string) Str::ulid(), 'file' => 'asil.webp',
            'mime' => 'image/webp', 'size' => 1000, 'width' => 800, 'height' => 600, 'hash' => hash('sha256', Str::random()),
        ];
    }
}
