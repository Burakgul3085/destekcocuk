{{-- Okuma köşesi: en yeni yazı büyük, sonraki ikisi yanında, kalanı altta. Lamba ile baykuş süstür. --}}
@props(['b'])
@php
    use App\Support\Icons;
    $posts = $b['posts'];
@endphp
<div class="okukose" data-kose>
    <div class="kosebas">
        <div>
            <h2>{{ $b['bolum']->text('baslik') ?: t('menu.posts') }}</h2>
            @if ($b['bolum']->text('metin'))<p class="bolumyazi">{{ $b['bolum']->text('metin') }}</p>@endif
        </div>
        <div class="kosesus" aria-hidden="true">
            <svg class="lamba" viewBox="0 0 170 220">
                <path class="huzme" d="M14 84 74 58 96 220H-60z"/>
                <path d="M132 212V74c0-44-62-56-78-14" fill="none" stroke="#1D2B5C" stroke-width="7" stroke-linecap="round"/>
                <path d="M96 220c0-12 16-17 36-17s36 5 36 17z" fill="#1D2B5C"/>
                <ellipse cx="45" cy="75" rx="31" ry="9" transform="rotate(-23 45 75)" fill="#FFE9A8"/>
                <path d="M41 37 62 28c5-2 9 0 11 4l5 27c-14-2-52 14-63 26L36 45c0-4 1-6 5-8z" fill="#E4572E"/>
                <path d="M41 37 62 28c5-2 9 0 11 4l1 5c-9 0-29 8-39 15l1-7c0-4 1-6 5-8z" fill="#F47B52"/>
            </svg>
            <span class="koseyigin">
                <img src="/gorsel/sahne/yigin.webp" alt="" width="640" height="524" loading="lazy">
                <span class="kosebaykus"><img src="/gorsel/sahne/baykus.webp" alt="" width="400" height="500" loading="lazy"><i></i><i></i></span>
            </span>
        </div>
    </div>
    <div @class(['kosekart', 'tek' => $posts->count() === 1])>
        <x-yazi-karti :post="$posts->first()" :featured="true" :icons="true"/>
        @if ($posts->count() > 1)
            <div @class(['koseyan', 'bir' => $posts->count() === 2])>@foreach ($posts->slice(1, 2) as $post)<x-yazi-karti :post="$post" :icons="true"/>@endforeach</div>
        @endif
    </div>
    @if ($posts->count() > 3)<div class="kosealt">@foreach ($posts->slice(3) as $post)<x-yazi-karti :post="$post" :icons="true"/>@endforeach</div>@endif
    <p class="kosebuton"><a class="sdugme" href="{{ lroute('posts.index') }}"><span>{{ t('ana.tum_yazilar') }}</span><i>{!! Icons::svg('ok') !!}</i></a></p>
</div>
