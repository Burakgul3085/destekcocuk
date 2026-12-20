@php($tones = $set->tones())
<x-site :title="$set->label()" :description="$set->localized('description')" :image="$set->cover?->url(960)" :seo="$set" :schema="[App\Support\Seo::set($set), App\Support\Seo::breadcrumbs([t('menu.sets') => lroute('sets.index'), $set->label() => lroute('sets.show', $set->slug)])]" class="detay" :style="App\Support\Theme::toneCss($tones)">
    <div class="oyun">
        <x-kontur/>
        <div class="setgorsel buyuk-gorsel">@if ($set->cover)<img src="{{ $set->cover->url(1600) }}" alt="" width="{{ $set->cover->width }}" height="{{ $set->cover->height }}">@elseif ($set->books->isNotEmpty())<x-yelpaze :books="$set->books"/>@endif</div>
        <section class="kunye">
            <p class="yol"><a href="{{ lroute('sets.index') }}">{{ t('menu.sets') }}</a></p>
            <h1>{{ $set->label() }}</h1>
            @if ($set->books->isNotEmpty())<p class="kisi">{{ str_replace(':sayi', $set->books->count(), t('set.sayi')) }}</p>@endif
            @if ($set->price !== null || $set->buyable() || $set->stock === App\Enums\Stock::SoldOut)
                <div class="alis"><x-fiyat :product="$set"/><x-satin-al :product="$set"/>@if ($set->price !== null)<p class="dip">{{ t('fiyat.not') }}</p>@endif</div>
            @endif
            @if ($set->localized('description'))<div class="tanitim"><p>{!! nl2br(e($set->localized('description'))) !!}</p></div>@endif
            @if ($set->isbn)<dl><div><dt>{{ t('kunye.isbn') }}</dt><dd>{{ $set->isbn }}</dd></div></dl>@endif
        </section>
    </div>
    @if ($set->books->isNotEmpty())
        <section class="benzer">
            <x-kesik :colors="['var(--t1)', 'var(--t0)', '#fff']"/>
            <h2>{{ t('set.kitaplar') }}</h2>
            <ul class="kitaplar izgara">@foreach ($set->books as $book)<x-kitap :book="$book"/>@endforeach</ul>
        </section>
    @endif
    <div class="altbar"><x-fiyat :product="$set"/><x-satin-al :product="$set" :short="true"/></div>
</x-site>
