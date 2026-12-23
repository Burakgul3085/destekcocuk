@php
    use App\Enums\Stock;
    use App\Support\Icons;
    use App\Support\Theme;
    use App\Support\Viewer;
    use Illuminate\Support\Str;
    $books = $set->books;
    $first = $books->first();
    $texts = Viewer::texts();
    $facts = array_filter([$books->isNotEmpty() ? str_replace(':sayi', $books->count(), t('set.sayi')) : null, $set->ages()->join(', '), $set->pageCount() ? str_replace(':sayi', $set->pageCount(), t('set.toplam_sayfa')) : null]);
    $summary = $set->localized('description');
    $long = $first && mb_strlen($summary ?? '') > 360; // uzun tanıtım masanın yanına sığmaz, kitapların üstünde durur
    // Kitapların masadaki yeri [sütun, sıra]: beşten çok kitap iki sıra durur, telefonda üçten sonrası
    $place = function (int $i, int $limit) use ($books) {
        $count = $books->count();
        $below = $count > $limit ? (int) ceil($count / 2) : $count;
        $above = $count - $below;

        return $i < $above ? [$i - ($above - 1) / 2, 1, $below, 2] : [$i - $above - ($below - 1) / 2, 0, $below, $above ? 2 : 1];
    };
@endphp
<x-site :title="$set->label()" :description="$set->localized('description')" :image="$set->cover?->url(960)" :seo="$set" :schema="[App\Support\Seo::set($set), App\Support\Seo::breadcrumbs([t('menu.sets') => lroute('sets.index'), $set->label() => lroute('sets.show', $set->slug)])]" class="setdetay" script="resources/js/setler.js" :style="Theme::toneCss($set->tones())">
    <section class="setmasa" @if ($first) data-takim="{{ json_encode($set->shelf(), JSON_UNESCAPED_UNICODE) }}" @endif>
        <canvas class="takimtuval" aria-hidden="true"></canvas>
        <div class="setsol">
            @if ($first)
                <ul class="takim" style="--gn:{{ $place(0, 5)[2] }};--gs:{{ $place(0, 5)[3] }};--dn:{{ $place(0, 2)[2] }};--ds:{{ $place(0, 2)[3] }}">
                    @foreach ($books as $i => $book)
                        @php $edition = $viewer[$book->edition()->id]; @endphp
                        <li style="--gx:{{ $place($i, 5)[0] }};--gy:{{ $place($i, 5)[1] }};--dx:{{ $place($i, 2)[0] }};--dy:{{ $place($i, 2)[1] }}"><a href="{{ lroute('books.show', $book->slug) }}" data-kitap="{{ $book->edition()->id }}" title="{{ $book->label() }}" aria-label="{{ str_replace(':ad', $book->label(), t('set.eline_al')) }}" style="--or:{{ $edition['oran'] }};--ton:{{ $edition['ton'][3] }}"><x-kapak :edition="$book->edition()" :title="$book->label()" :width="960" :lazy="false"/></a></li>
                    @endforeach
                </ul>
                <x-inceleme :chosen="$first->edition()" :viewer="$viewer" :title="$first->label()" :texts="$texts" :lazy="true"/>
                <p class="takimipucu jsli"><span>{{ t('set.ipucu') }}</span></p>
                <div class="setserit" hidden>
                    <button type="button" class="sethepsi">{!! Icons::svg('set') !!}<span>{{ t('set.hepsi') }}</span></button>
                    <ul>@foreach ($books as $book)<li><button type="button" data-kitap="{{ $book->edition()->id }}" aria-label="{{ $book->label() }}" title="{{ $book->label() }}" style="--or:{{ $viewer[$book->edition()->id]['oran'] }}"><x-kapak :edition="$book->edition()" :title="$book->label()"/></button></li>@endforeach</ul>
                </div>
            @elseif ($set->cover)
                <img class="setfoto" src="{{ $set->cover->url(1600) }}" alt="" width="{{ $set->cover->width }}" height="{{ $set->cover->height }}">
            @endif
        </div>
        <section class="kunye">
            <p class="yol"><a href="{{ lroute('sets.index') }}">{{ t('menu.sets') }}</a></p>
            <h1>{{ $set->label() }}</h1>
            @if ($facts)<p class="kisi">{{ join(' · ', $facts) }}</p>@endif
            @if ($set->price !== null || $set->buyable() || $set->stock === Stock::SoldOut)
                <div class="alis"><x-fiyat :product="$set"/><x-satin-al :product="$set"/>
                    @if ($saving = $set->gain())
                        <dl class="hesap">
                            <div><dt>{{ t('set.tektek') }}</dt><dd>{{ tl($set->separately()) }}</dd></div>
                            <div><dt>{{ t('set.setle') }}</dt><dd>{{ tl($set->price) }}</dd></div>
                            <div class="fark"><dt>{{ t('set.kazancin') }}</dt><dd>{{ tl($saving) }}</dd></div>
                        </dl>
                    @endif
                    @if ($set->price !== null)<p class="altnot">{{ t('fiyat.not') }}</p>@endif
                </div>
            @endif
            @if ($summary && ! $long)<div class="tanitim" lang="{{ filled($set->description[app()->getLocale()] ?? null) ? app()->getLocale() : 'tr' }}"><p>{!! nl2br(e($summary)) !!}</p></div>@endif
            @if ($set->isbn)<p class="altnot">ISBN {{ $set->isbn }}</p>@endif
        </section>
    </section>

    @if ($first)
        <section class="seticinden">
            <h2>{{ t('set.icinden') }}</h2>
            @if ($long)<div class="settanitim" lang="{{ filled($set->description[app()->getLocale()] ?? null) ? app()->getLocale() : 'tr' }}"><p>{!! nl2br(e($summary)) !!}</p></div>@endif
            @if ($set->cover)<img class="setfoto" src="{{ $set->cover->url(1600) }}" alt="" width="{{ $set->cover->width }}" height="{{ $set->cover->height }}" loading="lazy">@endif
            @foreach ($books as $book)
                @php
                    $edition = $book->edition();
                    $text = $edition->description ?: $book->localized('description');
                    $lang = $edition->description ? $edition->language : (filled($book->description[app()->getLocale()] ?? null) ? app()->getLocale() : 'tr');
                    $people = $book->authors->concat($book->illustrators)->unique('id')->pluck('name')->join(', ');
                    $about = array_filter([$book->ageGroups->map->label()->join(', '), $edition->page_count ? str_replace(':sayi', $edition->page_count, t('set.sayfa')) : null]);
                @endphp
                <article class="acikkitap" data-ilerle style="{{ Theme::toneCss($book->tones($edition)) }}">
                    <a class="solsayfa" href="{{ lroute('books.show', $book->slug) }}" tabindex="-1" aria-hidden="true"><span style="--or:{{ $viewer[$edition->id]['oran'] }}"><x-kapak :edition="$edition" :title="$book->label()" :width="960"/></span></a>
                    <div class="sagsayfa">
                        <h3><a href="{{ lroute('books.show', $book->slug) }}">{{ $book->label() }}</a></h3>
                        @if ($people)<p class="ak-kisi">{{ $people }}</p>@endif
                        @if ($text)<p class="ak-metin" lang="{{ $lang }}">{{ Str::limit(trim(preg_replace('/\s+/u', ' ', strip_tags($text))), 420) }}</p>@endif
                        @if ($about)<p class="ak-bilgi">{{ join(' · ', $about) }}</p>@endif
                        <div class="ak-alt"><x-fiyat :product="$edition"/>@if ($edition->stock !== Stock::InStock)<em>{{ t("durum.{$edition->stock->value}") }}</em>@endif</div>
                        <div class="ak-dugme"><a class="dugme" href="{{ lroute('books.show', $book->slug) }}" aria-label="{{ $book->label() }}: {{ t('kisi.kitaba_git') }}">{{ t('kisi.kitaba_git') }}</a>@if ($viewer[$edition->id]['sayfalar'])<button type="button" class="icinebak jsli" data-ac="{{ $edition->id }}">{!! Icons::svg('kitap') !!}{{ t('set.icine_bak') }}</button>@endif</div>
                        <span class="ak-no" aria-hidden="true">{{ $loop->iteration }}</span>
                    </div>
                </article>
            @endforeach
        </section>
    @endif

    @if ($others->isNotEmpty())
        <section class="kitapci digersetler">
            <h2>{{ t('set.diger') }}</h2>
            <x-vitrin :sets="$others" :columns="3" level="h3"/>
        </section>
    @endif
    <div class="altbar"><x-fiyat :product="$set"/><x-satin-al :product="$set" :short="true"/></div>
    @if ($first)<script type="application/json" id="kitap-veri">{!! Js::encode(['secili' => $first->edition()->id, 'baskilar' => $viewer, 'metin' => $texts]) !!}</script>@endif
</x-site>
