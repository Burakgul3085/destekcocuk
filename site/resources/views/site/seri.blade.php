{{-- Seri sayfası: kitaplar sırayla dizilir, kumaş ayraç şeridi birinciden sonuncuya hepsine uğrar (resources/js/seriler.js, dizi.js) --}}
@php
    use App\Enums\Stock;
    use App\Support\Icons;
    use App\Support\Rows;
    use App\Support\Theme;
    use App\Support\Viewer;
    use Illuminate\Support\Str;
    $books = $series->books;
    $first = $books->first();
    $count = $books->count();
    $texts = Viewer::texts();
    [$wideRows, $phoneRows] = [$count > 12 ? 3 : ($count > 5 ? 2 : 1), $count > 6 ? 3 : ($count > 2 ? 2 : 1)];
    [$wide, $phone] = [Rows::stand($count, $wideRows), Rows::stand($count, $phoneRows)];
    $facts = array_filter([$series->countLabel(), $series->ages()->join(', '), $series->pageCount() ? str_replace(':sayi', $series->pageCount(), t('set.toplam_sayfa')) : null]);
    $names = fn ($people) => $people->unique('id')->map(fn ($p) => '<a href="'.e($p->url()).'">'.e($p->name).'</a>')->join(', ');
    $credits = array_filter([t('kitap.yazan') => $names($books->flatMap->authors), t('kitap.cizen') => $names($books->flatMap->illustrators)]);
    $summary = $series->localized('description');
    $long = mb_strlen($summary ?? '') > 420; // uzun tanıtım kitapların yanına sığmaz, okuma yolunun başında durur
    $summaryLang = filled($series->description[app()->getLocale()] ?? null) ? app()->getLocale() : 'tr';
@endphp
<x-site :title="$series->name" :description="$series->localized('description')" :image="$first->edition()->front?->url(960)" :seo="$series" :schema="[App\Support\Seo::series($series), App\Support\Seo::breadcrumbs([t('menu.series') => lroute('series.index'), $series->name => lroute('series.show', $series->slug)])]" class="seridetay" script="resources/js/seriler.js" :style="Theme::toneCss($series->tones())">
    <section class="seriac" data-dizi="{{ json_encode($series->shelf(), JSON_UNESCAPED_UNICODE) }}">
        <canvas aria-hidden="true"></canvas>
        <div @class(['seriacyazi', 'uzunad' => mb_strlen($series->name) > 34])>
            <p class="yol"><a href="{{ lroute('series.index') }}">{{ t('menu.series') }}</a></p>
            <h1>{{ $series->name }}</h1>
            @if ($summary && ! $long)<p class="seriactanitim" lang="{{ $summaryLang }}">{!! nl2br(e($summary)) !!}</p>@endif
            <p class="seriacbilgi">{{ join(' · ', $facts) }}</p>
            @if ($credits)<p class="kisi">@foreach ($credits as $label => $people)<span>{{ $label }} {!! $people !!}</span> @endforeach</p>@endif
            <a class="dugme" href="#durak-1">{{ $first->series_no ? str_replace(':no', $first->series_no, t('seri.basla')) : t('seri.basla_ilk') }}</a>
        </div>
        <ul class="dizi" style="--gn:{{ $wide[0][2] }};--gs:{{ $wideRows }};--dn:{{ $phone[0][2] }};--ds:{{ $phoneRows }}">
            @foreach ($books as $i => $book)
                <li style="--gx:{{ $wide[$i][0] }};--gy:{{ $wide[$i][1] }};--dx:{{ $phone[$i][0] }};--dy:{{ $phone[$i][1] }};--or:{{ $viewer[$book->edition()->id]['oran'] }};--ton:{{ $viewer[$book->edition()->id]['ton'][3] }}"><a href="{{ lroute('books.show', $book->slug) }}" aria-label="{{ $book->series_no ? str_replace(':no', $book->series_no, t('seri.kacinci')).': ' : '' }}{{ $book->label() }}"><x-kapak :edition="$book->edition()" :title="$book->label()" :width="960" :lazy="false"/></a>@if ($book->series_no)<b aria-hidden="true">{{ $book->series_no }}</b>@endif</li>
            @endforeach
        </ul>
    </section>

    <section class="siraliyol">
        <h2>{{ t('seri.sirayla') }}</h2>
        @if ($long)<p class="settanitim" lang="{{ $summaryLang }}">{!! nl2br(e($summary)) !!}</p>@endif
        <svg class="kurdele" aria-hidden="true"></svg>
        <ol>
            @foreach ($books as $book)
                @php
                    $edition = $book->edition();
                    $text = $edition->description ?: $book->localized('description');
                    $lang = $edition->description ? $edition->language : (filled($book->description[app()->getLocale()] ?? null) ? app()->getLocale() : 'tr');
                    $about = array_filter([$book->ageGroups->map->label()->join(', '), $edition->page_count ? str_replace(':sayi', $edition->page_count, t('set.sayfa')) : null]);
                @endphp
                <li class="durak" id="durak-{{ $loop->iteration }}" data-ilerle style="{{ Theme::toneCss($book->tones($edition)) }}">
                    <div class="durakkitap">
                        <a href="{{ lroute('books.show', $book->slug) }}" tabindex="-1" aria-hidden="true" style="--or:{{ $viewer[$edition->id]['oran'] }}"><x-kapak :edition="$edition" :title="$book->label()" :width="960"/></a>
                        @if ($book->series_no)<b class="durakno" aria-hidden="true">{{ $book->series_no }}</b>@endif
                    </div>
                    <div class="durakyazi">
                        @if ($book->series_no)<p class="durakkac">{{ str_replace(':no', $book->series_no, t('seri.kacinci')) }}</p>@endif
                        <h3><a href="{{ lroute('books.show', $book->slug) }}">{{ $book->label() }}</a></h3>
                        @if ($text)<p class="ak-metin" lang="{{ $lang }}">{{ Str::limit(trim(preg_replace('/\s+/u', ' ', strip_tags($text))), 420, '…', true) }}</p>@endif
                        @if ($about)<p class="ak-bilgi">{{ join(' · ', $about) }}</p>@endif
                        <div class="ak-alt"><x-fiyat :product="$edition"/>@if ($edition->stock !== Stock::InStock)<em>{{ t("durum.{$edition->stock->value}") }}</em>@endif</div>
                        <div class="ak-dugme"><a class="dugme" href="{{ lroute('books.show', $book->slug) }}" aria-label="{{ $book->label() }}: {{ t('kisi.kitaba_git') }}">{{ t('kisi.kitaba_git') }}</a>@if ($viewer[$edition->id]['sayfalar'])<button type="button" class="icinebak jsli" data-yerinde="{{ $edition->id }}">{!! Icons::svg('kitap') !!}{{ t('set.icine_bak') }}</button>@endif</div>
                    </div>
                </li>
            @endforeach
        </ol>
        {{-- "İçine bak" denince 3D kitap buradan alınıp o kitabın kapağının yerine konur --}}
        <div class="incelemeyeri" hidden><x-inceleme :chosen="$first->edition()" :viewer="$viewer" :title="$first->label()" :texts="$texts" :lazy="true"/></div>
    </section>

    @if ($set)
        <section class="kitapci digersetler">
            <h2>{{ t('seri.seti') }}</h2>
            <x-vitrin :sets="collect([$set])" :columns="3" level="h3"/>
        </section>
    @endif
    @if ($others->isNotEmpty())
        <section class="digerseriler">
            <h2>{{ t('seri.diger') }}</h2>
            <ul>@foreach ($others as $s)<li style="{{ Theme::toneCss($s->tones()) }}"><a href="{{ lroute('series.show', $s->slug) }}"><span class="dskapak" aria-hidden="true">@foreach ($s->books->take(3) as $book)<span style="--or:{{ $book->edition()->front?->height ? round($book->edition()->front->width / $book->edition()->front->height, 4) : .75 }};--ton:{{ $book->tones()[3] }}"><x-kapak :edition="$book->edition()" :title="$book->label()"/></span>@endforeach</span><strong>{{ $s->name }}</strong><span>{{ $s->countLabel() }}</span></a></li>@endforeach</ul>
        </section>
    @endif
    <script type="application/json" id="kitap-veri">{!! Js::encode(['secili' => $first->edition()->id, 'baskilar' => $viewer, 'metin' => $texts]) !!}</script>
</x-site>
