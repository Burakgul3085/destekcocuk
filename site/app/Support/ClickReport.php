<?php

namespace App\Support;

use App\Models\BookSet;
use App\Models\Edition;
use App\Models\ShopClick;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** Satın Al tıklamalarının özeti. Satış sayısı değildir: kaç kez Dükkan'a gidildiğini söyler. */
class ClickReport extends PeriodReport
{
    /** @return array{toplam: int, onceki: int, onsiparis: int, ingilizce: int} */
    public function totals(): array
    {
        $row = $this->query()->selectRaw("count(*) as toplam, coalesce(sum(stock = 'preorder'), 0) as onsiparis, coalesce(sum(locale = 'en'), 0) as ingilizce")->toBase()->first();

        return ['toplam' => (int) $row->toplam, 'onsiparis' => (int) $row->onsiparis, 'ingilizce' => (int) $row->ingilizce, 'onceki' => $this->previous()->query()->count()];
    }

    /** @return Collection<int, array{ad: string, kisa: string, sayi: int}> Tıklama olmayan günler de sıfırla yer alır */
    public function series(): Collection
    {
        return $this->fill($this->query()->selectRaw($this->daily() ? 'date(created_at) as d, count(*) as n' : "date_format(created_at, '%Y-%m') as d, count(*) as n")->groupBy('d')->toBase()->pluck('n', 'd'));
    }

    /** @return Collection<string, array<string, mixed>> Çok tıklanandan aza; ürün silinmişse tıklandığı günkü adıyla */
    public function products(): Collection
    {
        $rows = $this->query()->selectRaw('product_type, product_id, max(id) as son, count(*) as n')->groupBy('product_type', 'product_id')->orderByDesc('n')->orderBy('product_id')->toBase()->get();
        $titles = ShopClick::whereKey($rows->pluck('son'))->pluck('title', 'id');
        $editions = Edition::with('book')->whereHas('book', fn ($q) => $q->withoutTrashed())->findMany($rows->where('product_type', 'baski')->pluck('product_id'))->keyBy('id');
        $sets = BookSet::findMany($rows->where('product_type', 'set')->pluck('product_id'))->keyBy('id');
        $total = max(1, $rows->sum('n'));

        return $rows->mapWithKeys(function ($row) use ($titles, $editions, $sets, $total) {
            $product = ($row->product_type === 'set' ? $sets : $editions)->get($row->product_id);

            return ["{$row->product_type}-{$row->product_id}" => [
                'ad' => $product?->shopTitle() ?? $titles[$row->son], 'tur' => $row->product_type === 'set' ? 'Set' : 'Kitap', 'sayi' => (int) $row->n, 'pay' => round($row->n / $total * 100, 1),
                'silindi' => $product === null, 'kitap' => $product instanceof Edition ? $product->book_id : null, 'set' => $product instanceof BookSet ? $product->id : null,
            ]];
        });
    }

    private function query(): Builder
    {
        return ShopClick::query()->where('created_at', '>=', $this->from->startOfDay())->where('created_at', '<', $this->to->addDay()->startOfDay());
    }
}
