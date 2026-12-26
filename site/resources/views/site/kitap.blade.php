@php
    $title = $chosen->title ?: $book->label();
    $tones = $book->tones($chosen);
    $languages = $book->visibleEditions->countBy('language');
    $has3d = $book->visibleEditions->contains(fn ($e) => $e->front_id !== null);
    $person = fn ($p) => '<a href="'.e($p->url()).'">'.e($p->name).'</a>';
    $mm = fn ($v) => rtrim(rtrim(number_format($v / 10, 1, app()->getLocale() === 'en' ? '.' : ',', ''), '0'), ',.');
    $texts = App\Support\Viewer::texts();
    $icons = ['yas' => 'yas', 'tur' => 'tur', 'dil' => 'dunya', 'sayfa' => 'sayfa', 'boyut' => 'buyut', 'cilt' => 'kitap', 'cevirmen' => 'kisi', 'ozgun' => 'blog', 'baski' => 'yazici', 'isbn' => 'barkod'];
    $colouring = $draft ? null : $book->colourings()->published()->first();
    $inside = $book->visibleEditions->filter(fn ($e) => $viewer[$e->id]['sayfalar']);
@endphp
<x-site :title="$title" :description="$chosen->description ?: $book->localized('description')" :image="$chosen->front?->url(960)" class="detay" script="resources/js/kitap.js" :index="! $draft" :seo="$book" type="book" :schema="[App\Support\Seo::book($book, $chosen), App\Support\Seo::breadcrumbs([t('menu.books') => lroute('books.index'), $title => lroute('books.show', $book->slug)])]"
    :style="App\Support\Theme::toneCss($tones)">
    @if ($draft)<p class="taslak">{{ t('kitap.taslak') }}</p>@endif
    <div class="oyun">
        <x-kontur/>
        <x-inceleme :chosen="$chosen" :viewer="$viewer" :title="$title" :texts="$texts" :has3d="$has3d"/>
        <section class="kunye">
            <p class="yol"><a href="{{ lroute('books.index') }}">{{ t('menu.books') }}</a>@if ($book->series?->is_published) / <a href="{{ lroute('series.show', $book->series->slug) }}">{{ $book->series->name }}</a>@if ($book->series_no), {{ str_replace(':no', $book->series_no, t('seri.kacinci')) }}@endif @endif</p>
            @if ($book->visibleEditions->count() > 1)
                <nav class="baski" aria-label="{{ t('kitap.baskilar') }}">
                    @foreach ($book->visibleEditions as $e)
                        <a href="{{ lroute('books.show', ['slug' => $book->slug, 'baski' => $e->id]) }}" data-baski="{{ $e->id }}" rel="nofollow" @if ($e->is($chosen)) aria-current="true" @endif>{{ $e->languageLabel() }}@if ($languages[$e->language] > 1 && $e->binding), {{ t("cilt.{$e->binding->value}") }}@endif</a>
                    @endforeach
                </nav>
            @endif
            @foreach ($book->visibleEditions as $e)
                @php
                    $text = $e->description ?: $book->localized('description');
                    $textLang = $e->description ? $e->language : (filled($book->description[app()->getLocale()] ?? null) ? app()->getLocale() : 'tr');
                    $rows = array_filter([
                        'yas' => $book->ageGroups->map(fn ($a) => '<a href="'.e(lroute('books.index', ['yas' => $a->slug])).'">'.e($a->label()).'</a>')->join(', '),
                        'tur' => $book->genres->map(fn ($g) => '<a href="'.e(lroute('books.index', ['tur' => $g->slug])).'">'.e($g->label()).'</a>')->join(', '),
                        'dil' => e($e->languageLabel()), 'sayfa' => e($e->page_count),
                        'boyut' => $e->width_mm && $e->height_mm ? e($mm($e->width_mm).' × '.$mm($e->height_mm).' cm') : null,
                        'cilt' => $e->binding ? e(t("cilt.{$e->binding->value}")) : null, 'cevirmen' => $e->translators->map($person)->join(', '),
                        'ozgun' => e($e->original_title), 'baski' => e($e->printing()), 'isbn' => e($e->isbn),
                    ], filled(...));
                @endphp
                <div class="bilgiler" data-bilgi="{{ $e->id }}" data-baslik="{{ $e->title ?: $book->label() }}" @if (! $e->is($chosen)) hidden @endif>
                    <h1 @if ($e->title) lang="{{ $e->language }}" @endif>{{ $e->title ?: $book->label() }}</h1>
                    @if ($book->authors->isNotEmpty() || $book->illustrators->isNotEmpty())
                        <p class="kisi">@if ($book->authors->isNotEmpty())<span>{{ t('kitap.yazan') }} {!! $book->authors->map($person)->join(', ') !!}</span>@endif @if ($book->illustrators->isNotEmpty())<span>{{ t('kitap.cizen') }} {!! $book->illustrators->map($person)->join(', ') !!}</span>@endif</p>
                    @endif
                    @if ($e->price !== null || $e->buyable() || $e->stock === App\Enums\Stock::SoldOut)
                        <div class="alis">
                            <x-fiyat :product="$e"/>
                            <x-satin-al :product="$e"/>
                            @if ($e->price !== null)<p class="altnot">{{ t('fiyat.not') }}</p>@endif
                        </div>
                    @endif
                    @if ($colouring)
                        <a class="boyalink" href="{{ lroute('colouring.show', $colouring->slug) }}"><img src="{{ $colouring->url('kucuk') }}" alt="" width="{{ $colouring->width }}" height="{{ $colouring->height }}" loading="lazy" decoding="async"><span>{{ t($colouring->from_book ? 'boyama.kitap_dugme' : 'boyama.kitap_dugme_yakin') }}</span>{!! App\Support\Icons::svg('ok') !!}</a>
                    @endif
                    @if ($text)
                        <div class="tanitim" lang="{{ $textLang }}">@foreach (preg_split('/\R{2,}/', trim($text)) as $part)<p>{!! nl2br(e($part)) !!}</p>@endforeach</div>
                    @endif
                    <dl>@foreach ($rows as $key => $value)<div @class(['genis' => $key === 'isbn', 'tek' => in_array($key, ['boyut', 'baski']), 'yas' => $key === 'yas'])>{!! App\Support\Icons::svg($icons[$key]) !!}<dt>{{ t("kunye.{$key}") }}</dt><dd>{!! $value !!}</dd></div>@endforeach</dl>
                    @if ($rows['boyut'] ?? null)<x-olcek :edition="$e" :title="$e->title ?: $book->label()" :size="$rows['boyut']"/>@endif
                </div>
            @endforeach
        </section>
    </div>
    @if ($inside->isNotEmpty() || $family->isNotEmpty() || $sets->isNotEmpty())
        <div class="devami">
            @foreach ($inside as $e)
                {{-- Açık sayfalar: ilk sayfa tek, sonrakiler ikişer; dokununca 3D kitap o sayfadan açılır (kitap.js) --}}
                <section class="icinden" data-bilgi="{{ $e->id }}" @if (! $e->is($chosen)) hidden @endif>
                    <h2>{{ t('kitap.icinden') }}</h2>
                    <ul class="acilanlar" tabindex="0" aria-label="{{ t('kitap.icinden') }}">
                        @foreach ($e->pages->values()->groupBy(fn ($page, $i) => intdiv($i + 1, 2)) as $k => $pair)
                            @php $no = $k === 0 ? '1' : ($pair->count() > 1 ? (2 * $k).'-'.(2 * $k + 1) : (string) (2 * $k)); @endphp
                            <li style="--s:{{ $pair->count() }}"><button type="button" data-yaprak="{{ $k }}" aria-label="{{ str_replace(':no', $no, t('kitap.sayfadan_ac')) }}">@foreach ($pair as $page)<img src="{{ $page->url('kucuk') }}" alt="" width="{{ $page->width }}" height="{{ $page->height }}" loading="lazy" decoding="async">@endforeach</button><span aria-hidden="true">{{ $no }}</span></li>
                        @endforeach
                    </ul>
                </section>
            @endforeach
            @if ($family->isNotEmpty() || $sets->isNotEmpty())
                <div class="yanyana">
                    @if ($family->isNotEmpty())
                        <section class="serisi">
                            <h2><a href="{{ lroute('series.show', $book->series->slug) }}">{{ $book->series->name }}</a></h2>
                            <ul class="kitaplar seriraf">@foreach ($family as $other)<x-kitap :book="$other" :no="$other->series_no" :transition="false" :isaret="$other->is($book) ? t('kitap.bu') : null"/>@endforeach</ul>
                        </section>
                    @endif
                    @if ($sets->isNotEmpty())
                        <section class="setleri">
                            <h2>{{ t('kitap.sette') }}</h2>
                            @foreach ($sets as $set)
                                <a class="setkart" href="{{ lroute('sets.show', $set->slug) }}" style="{{ App\Support\Theme::toneCss($set->tones()) }}">
                                    <span class="setkapak" aria-hidden="true">@foreach ($set->books->take(4) as $other)<span style="--or:{{ App\Support\Viewer::shelf($other, $other->edition())['oran'] }};--ton:{{ $other->tones()[3] }}"><x-kapak :edition="$other->edition()" :title="$other->label()"/></span>@endforeach</span>
                                    <strong>{{ $set->label() }}</strong>
                                    <span>{{ str_replace(':sayi', $set->books->count(), t('set.sayi')) }}</span>
                                    <span class="setfiyat"><x-fiyat :product="$set"/>@if ($set->gain())<b class="setkazanc">{{ tl($set->gain()) }} {{ t('set.kazanc') }}</b>@endif</span>
                                </a>
                            @endforeach
                        </section>
                    @endif
                </div>
            @endif
        </div>
    @endif
    @if (! $draft)<x-yorumlar :subject="$book" :kapak="$chosen"/>@endif
    @if ($similar->isNotEmpty())
        <section class="benzer">
            <x-kesik :colors="['var(--t1)', 'var(--t0)', '#fff']"/>
            <h2>{{ t('kitap.benzer') }}</h2>
            <ul class="kitaplar izgara">@foreach ($similar as $other)<x-kitap :book="$other" :ayrac="true"/>@endforeach</ul>
        </section>
    @endif
    @foreach ($book->visibleEditions as $e)
        <div class="altbar" data-bilgi="{{ $e->id }}" @if (! $e->is($chosen)) hidden @endif><x-fiyat :product="$e"/><x-satin-al :product="$e" :short="true"/></div>
    @endforeach
    <script type="application/json" id="kitap-veri">{!! Js::encode(['secili' => $chosen->id, 'baskilar' => $viewer, 'metin' => $texts]) !!}</script>
</x-site>
