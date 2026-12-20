@php
    use App\Support\Theme;
    $tones = Theme::tones($person->photo?->color ?: $shelves->first()->first()->tones()[2]);
    $bio = $person->localized('bio');
    $roles = $shelves->keys()->map(fn ($k) => t(['yazdi' => 'kisi.yazar', 'cizdi' => 'kisi.cizer', 'cevirdi' => 'kisi.cevirmen'][$k]))->join(', ');
@endphp
<x-site :title="$person->name" :description="$bio ?: $person->name.', '.$roles" :image="$person->photo?->url(960)" :seo="$person" type="profile" :schema="[App\Support\Seo::person($person), App\Support\Seo::breadcrumbs([t('menu.people') => lroute('people.index'), $person->name => lroute('people.show', $person->slug)])]" class="kisisayfa" :style="Theme::toneCss($tones)">
    <section class="kisibas">
        <div @class(['pencere', 'foto' => $person->photo])>@if ($person->photo)<img src="{{ $person->photo->url(960) }}" alt="{{ $person->name }}" width="{{ $person->photo->width }}" height="{{ $person->photo->height }}">@else<img src="/gorsel/sahne/{{ ['ordek', 'tilki', 'ayi', 'baykus'][$person->id % 4] }}.webp" alt="" width="460" height="560">@endif</div>
        <div>
            <p class="yol"><a href="{{ lroute('people.index') }}">{{ t('menu.people') }}</a></p>
            <h1>{{ $person->name }}</h1>
            <p class="gorev">{{ $roles }}</p>
            @if ($person->localized('quote'))<p class="kisisoz">“{{ $person->localized('quote') }}”</p>@endif
            @if ($bio)<div class="tanitim" lang="{{ filled($person->bio[app()->getLocale()] ?? null) ? app()->getLocale() : 'tr' }}">@foreach (preg_split('/\R{2,}/', trim($bio)) as $part)<p>{!! nl2br(e($part)) !!}</p>@endforeach</div>@endif
        </div>
    </section>
    <section class="raf">
        <x-kesik :colors="['color-mix(in oklab,var(--ana) 62%,#fff)', 'color-mix(in oklab,var(--ana) 82%,#fff)', 'var(--ana)']"/>
        @foreach ($shelves as $key => $books)
            <h2>{{ t("kisi.{$key}") }}</h2>
            <ul class="kitaplar izgara">@foreach ($books as $book)<x-kitap :book="$book" :transition="false"/>@endforeach</ul>
        @endforeach
    </section>
</x-site>
