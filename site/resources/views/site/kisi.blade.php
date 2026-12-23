@php
    use App\Support\Icons;
    use App\Support\Theme;
    use Illuminate\Support\Str;
    $latest = $books->first();
    $tones = Theme::tones($person->photo?->color ?: $latest->tones()[2]);
    $bio = $person->localized('bio');
    $quote = $person->localized('quote');
    $roles = $person->roles();
    $names = $roles->map(fn ($r) => t("kisi.{$r}"))->join(', ');
    $resident = $person->resident();
    $ages = $books->flatMap->ageGroups->unique('id')->sortBy('sort')->map->label();
    $room = ['roller' => $roles, 'sakin' => $resident, 'foto' => $person->photo?->url(960), 'yazi' => $quote ?: str_replace(':ad', $person->name, t('ev.merhaba')),
        'kitaplar' => $books->take(7)->map(fn ($b) => ['ton' => $b->tones()[3], 'resim' => $b->edition()?->front?->url(480)])->values()];
    $things = ['yazar' => 'daktilo', 'cizer' => 'resim', 'cevirmen' => 'kure'];
@endphp
<x-site :title="$person->name" :description="$bio ?: $person->name.', '.$names" :image="$person->photo?->url(960)" :seo="$person" type="profile" :schema="[App\Support\Seo::person($person), App\Support\Seo::breadcrumbs([t('menu.people') => lroute('people.index'), $person->name => lroute('people.show', $person->slug)])]" class="kisisayfa" script="resources/js/kisiler.js" :style="Theme::toneCss($tones)">
    <section class="odaust">
        <div class="oda3" data-oda="{{ json_encode($room, JSON_UNESCAPED_UNICODE) }}">
            <div @class(['odaresim', 'foto' => $person->photo]) data-sakin="{{ $resident['ad'] }}">
                <img class="odakisi" src="{{ $person->photo?->url(960) ?? $resident['resim'] }}" alt="{{ $person->photo ? $person->name : '' }}" fetchpriority="high">
                <img class="odaon" src="/gorsel/agac/oda-{{ $roles->join('-') }}.webp" alt="" width="1440" height="1152" fetchpriority="high">
            </div>
            <canvas aria-hidden="true"></canvas>
            <div class="odadugme" hidden>
                @foreach ($roles as $role)<button type="button" data-esya="{{ $things[$role] }}" aria-label="{{ t("oda.{$things[$role]}") }}" title="{{ t("oda.{$things[$role]}") }}"></button>@endforeach
                <button type="button" data-esya="lamba" aria-label="{{ t('oda.lamba') }}" title="{{ t('oda.lamba') }}"></button>
            </div>
            <p class="odaipucu" hidden>{{ t('oda.ipucu') }}</p>
        </div>
        <div class="odayazi">
            <p class="odayol"><a href="{{ lroute('people.index') }}">{!! Icons::svg('agac') !!}{{ t('menu.people') }}</a></p>
            <h1 style="--uz:{{ $person->longestWord() }}">{{ $person->name }}</h1>
            <ul class="odabilgi">
                @foreach ($roles as $role)<li class="gorev {{ $role }}">{{ t("kisi.{$role}") }}</li>@endforeach
                <li>{!! Icons::svg('kitap') !!}{{ $books->count() === 1 ? t('kisi.bir_kitap') : str_replace(':sayi', $books->count(), t('kisi.kac_kitap')) }}</li>
                @if ($ages->isNotEmpty())<li>{!! Icons::svg('yas') !!}{{ $ages->join(' · ') }}</li>@endif
            </ul>
            @if ($quote)<blockquote class="odasoz">{{ $quote }}</blockquote>@endif
            @if ($bio)<div class="tanitim" lang="{{ filled($person->bio[app()->getLocale()] ?? null) ? app()->getLocale() : 'tr' }}">@foreach (preg_split('/\R{2,}/', trim($bio)) as $part)<p>{!! nl2br(e($part)) !!}</p>@endforeach</div>@endif
            @if ($credit = $person->photo?->credit)<p class="fotograf">@if ($person->photo->credit_url)<a href="{{ $person->photo->credit_url }}" target="_blank" rel="noopener nofollow">{{ str_replace(':ad', $credit, t('kisi.fotograf')) }}</a>@else{{ str_replace(':ad', $credit, t('kisi.fotograf')) }}@endif</p>@endif
        </div>
    </section>

    <div class="kisikitap">
        @foreach ($shelves as $key => $shelf)
            @php $rest = $shelf->reject(fn ($b) => $loop->first && $b->is($latest)); @endphp
            <section>
                <h2>{{ t("kisi.{$key}") }}</h2>
                @if ($loop->first)
                    @php
                        $edition = $latest->edition();
                        $text = $latest->localized('description');
                        $with = $latest->authors->concat($latest->illustrators)->unique('id')->reject(fn ($p) => $p->is($person))->pluck('name');
                    @endphp
                    <article class="yenikitap" style="{{ Theme::toneCss($latest->tones()) }}">
                        <a class="yk-kapak" href="{{ lroute('books.show', $latest->slug) }}" tabindex="-1" aria-hidden="true"><x-kapak :edition="$edition" :title="$latest->label()" :width="960"/></a>
                        <div>
                            @if ($books->count() > 1)<p class="yk-etiket">{{ t('kisi.en_yeni') }}</p>@endif
                            <h3><a href="{{ lroute('books.show', $latest->slug) }}">{{ $latest->label() }}</a></h3>
                            <p class="yk-bilgi">{{ $with->merge($latest->ageGroups->map->label())->join(' · ') }}@if ($edition->stock !== App\Enums\Stock::InStock) <em>{{ t("durum.{$edition->stock->value}") }}</em>@endif</p>
                            @if ($text)<p class="yk-metin" lang="{{ filled($latest->description[app()->getLocale()] ?? null) ? app()->getLocale() : 'tr' }}">{{ Str::limit(trim(preg_replace('/\s+/u', ' ', strip_tags($text))), 260) }}</p>@endif
                            <div class="yk-alt"><x-fiyat :product="$edition"/><a class="dugme" href="{{ lroute('books.show', $latest->slug) }}" aria-label="{{ $latest->label() }}: {{ t('kisi.kitaba_git') }}">{{ t('kisi.kitaba_git') }}</a></div>
                        </div>
                    </article>
                @endif
                @if ($rest->isNotEmpty())<x-raf-sirasi :books="$rest"/>@endif
            </section>
        @endforeach
    </div>

    @if ($partners->isNotEmpty())
        <section class="birlikte">
            <h2>{{ t('kisi.birlikte') }}</h2>
            <ul data-adet="{{ $partners->count() }}">
                @foreach ($partners as $row)
                    <li><a href="{{ $row['kisi']->url() }}">
                        <span @class(['yuvarlak', 'foto' => $row['kisi']->photo])><img src="{{ $row['kisi']->photo?->url(480) ?? $row['kisi']->resident()['resim'] }}" alt="" loading="lazy"></span>
                        <span><strong>{{ $row['kisi']->name }}</strong><small>{{ $row['kitaplar']->take(2)->map->label()->join(', ') }}@if ($row['kitaplar']->count() > 2) +{{ $row['kitaplar']->count() - 2 }}@endif</small></span>
                    </a></li>
                @endforeach
            </ul>
        </section>
    @endif

    <section class="komsular">
        @if ($neighbours->isNotEmpty())
            <h2>{{ t('kisi.komsular') }}</h2>
            <div class="komsuiki">
                @foreach ($neighbours as $key => $other)<x-agac-ev :person="$other" :renk="$other->id % 4" :soz="false" level="h3" :class="'komsu '.$key"/>@endforeach
            </div>
        @endif
        <a class="dugme" href="{{ lroute('people.index') }}">{{ t('kisi.agaca_don') }}</a>
    </section>
</x-site>
