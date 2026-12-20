<?php

namespace Tests\Concerns;

use App\Models\HomeSection;
use App\Models\Page;
use App\Models\Post;
use App\Models\SceneVersion;
use App\Support\Scene;

trait MakesContent
{
    use MakesBooks;

    protected function blogPost(array $data = []): Post
    {
        static $n = 0;

        return Post::create($data + ['title' => ['tr' => 'Deneme yazısı '.++$n, 'en' => null], 'body' => [$this->text('<p>İlk cümle burada.</p>')], 'is_published' => true])->fresh();
    }

    protected function sitePage(array $data = []): Page
    {
        return Page::create($data + ['title' => ['tr' => 'Hakkımızda', 'en' => 'About us'], 'body' => [$this->text('<p>Biz kimiz?</p>')], 'is_published' => true])->fresh();
    }

    protected function text(string $tr, ?string $en = null): array
    {
        return ['type' => 'metin', 'data' => ['metin' => ['tr' => $tr, 'en' => $en]]];
    }

    protected function section(string $type, array $data = []): HomeSection
    {
        return HomeSection::create(['type' => $type, 'data' => $data])->fresh();
    }

    protected function withoutScene(): void
    {
        SceneVersion::create(['data' => ['acik' => false] + Scene::data()]);
        HomeSection::query()->forceDelete();
    }

    /** @return array<string, string> */
    protected function posters(): array
    {
        return collect(Scene::POSTERS)->mapWithKeys(fn ($name) => [$name => $this->picture(168, 72)])->all();
    }
}
