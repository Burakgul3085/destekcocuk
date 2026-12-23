<?php

namespace App\Models\Concerns;

use App\Models\Book;
use Illuminate\Support\Collection;

/** Birden çok kitabı bir araya getiren kayıtlar (seri, set): kitaplarından çıkan ortak bilgiler */
trait BooksTogether
{
    /** Bütün kitapların sayfa sayısı; biri bile girilmemişse bilinmez */
    public function pageCount(): ?int
    {
        $pages = $this->books->map(fn (Book $book) => $book->edition()?->page_count);

        return $pages->isEmpty() || $pages->contains(fn ($n) => ! $n) ? null : $pages->sum();
    }

    /** Kitapların yaşları, küçükten büyüğe @return Collection<int, string> */
    public function ages(): Collection
    {
        return $this->books->flatMap->ageGroups->unique('id')->sortBy('sort')->map->label()->values();
    }
}
