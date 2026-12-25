<?php

namespace App\Filament\Support;

use Filament\GlobalSearch\GlobalSearchResult;
use Filament\GlobalSearch\GlobalSearchResults;
use Filament\GlobalSearch\Providers\Contracts\GlobalSearchProvider;
use Filament\GlobalSearch\Providers\DefaultGlobalSearchProvider;

/** Üstteki "Ara" kutusu: önce panelin ekranları ve işleri, sonra kitap, yazı gibi kayıtlar */
class PanelSearch implements GlobalSearchProvider
{
    private const LIMIT = 6;

    public function getResults(string $query): ?GlobalSearchResults
    {
        $results = GlobalSearchResults::make();
        $places = PanelGuide::search($query)->take(self::LIMIT);
        if ($places->isNotEmpty()) {
            $results->category('Panelde nerede?', $places->map(fn (array $item) => new GlobalSearchResult($item['baslik'], $item['url'], ['Yeri' => $item['yer']]))->all());
        }
        foreach ((new DefaultGlobalSearchProvider)->getResults($query)?->getCategories() ?? [] as $name => $records) {
            $results->category($name, $records);
        }

        return $results;
    }
}
