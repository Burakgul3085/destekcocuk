{{-- KVKK, gizlilik, çerez gibi yasal sayfalar (App\Support\Legal) --}}
@php
    use App\Support\Icons;
    use App\Support\Legal;
    use App\Support\Theme;
    [, $color, $width, $height] = Legal::LOOKS[$page->legal];
    $locale = app()->getLocale();
    $lang = fn (?array $value) => filled($value[$locale] ?? null) ? $locale : 'tr';
@endphp
<x-site :title="$page->label()" :description="App\Support\Company::fill($page->localized('description') ?: App\Support\Showcase::summary($page))" class="yasalsayfa" :index="! $draft" :seo="$page" :style="Theme::toneCss(Theme::tones(Theme::color($color)))">
    @if ($draft)<p class="taslak">{{ t('blog.taslak') }}</p>@endif
    <article class="yasal">
        <header class="yasalbas">
            <div>
                <p class="yasalust">{{ t('yasal.ust') }}</p>
                <h1 lang="{{ $lang($page->title) }}">{{ $page->label() }}</h1>
                <p class="kunyesi">
                    <span>{!! Icons::svg('takvim') !!}<time datetime="{{ $page->updated_at->toDateString() }}">{{ str_replace(':tarih', $page->updated_at->translatedFormat('j F Y'), t('yasal.guncel')) }}</time></span>
                    <span>{!! Icons::svg('saat') !!}{{ str_replace(':sayi', App\Support\Blocks::minutes($page->body), t('blog.dakika')) }}</span>
                    <button type="button" class="yazdir jsli">{!! Icons::svg('yazici') !!}{{ t('yasal.yazdir') }}</button>
                </p>
            </div>
            <img class="yasalresim" src="/gorsel/yasal/{{ $page->legal }}.webp" alt="" width="{{ $width }}" height="{{ $height }}">
        </header>
        <div @class(['yasalgovde', 'listesiz' => count($toc) < 2])>
            @if ($pages->count() > 1)
                <nav class="sekmeler" aria-label="{{ t('yasal.ust') }}">
                    @foreach ($pages as $other)
                        <a href="{{ lroute('pages.show', $other->slug) }}" @if ($other->is($page)) aria-current="page" @endif><img src="/gorsel/yasal/{{ $other->legal }}.webp" alt="" width="{{ Legal::LOOKS[$other->legal][2] }}" height="{{ Legal::LOOKS[$other->legal][3] }}"><span lang="{{ $lang($other->title) }}">{{ $other->label() }}</span></a>
                    @endforeach
                </nav>
            @endif
            @if (count($toc) > 1)
                <aside class="icindekiler">
                    <details>
                        <summary>{{ t('yasal.icindekiler') }}{!! Icons::svg('asagi') !!}</summary>
                        <nav aria-label="{{ t('yasal.icindekiler') }}"><ol>@foreach ($toc as $item)<li><a href="#{{ $item['id'] }}">{{ $item['ad'] }}</a></li>@endforeach</ol></nav>
                    </details>
                </aside>
            @endif
            <div class="belge">
                @if ($summary)
                    <section class="kisaca" aria-labelledby="kisaca-baslik" lang="{{ $lang($page->summary) }}">
                        <h2 id="kisaca-baslik" lang="{{ $locale }}">{{ t('yasal.kisaca') }}</h2>
                        <ul>@foreach ($summary as $line)<li>{!! Icons::svg('tamam') !!}<span>{{ $line }}</span></li>@endforeach</ul>
                        <p lang="{{ $locale }}">{{ t('yasal.kisaca_not') }}</p>
                    </section>
                @endif
                <x-govde :blocks="$blocks"/>
            </div>
        </div>
    </article>
</x-site>
