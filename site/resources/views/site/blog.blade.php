@php
    $title = $current ? $current->label() : t('menu.posts');
    $first = $posts->onFirstPage() ? $posts->first() : null; // ilk sayfanın en yeni yazısı öne çıkar
    $rest = $first ? $posts->getCollection()->slice(1) : $posts->getCollection();
@endphp
<x-site :title="$title" :description="t('blog.aciklama')" class="blogsayfa">
    <header class="blogust">
        <div class="blogustyazi">
            @if ($current)<p class="ustetiket"><a href="{{ lroute('posts.index') }}">{{ t('menu.posts') }}</a></p>@endif
            <h1>{{ $title }}</h1>
            <p class="blogalt">{{ t('blog.alt') }}</p>
            @if ($categories->count() > 1)
                <nav class="kategoriler" aria-label="{{ t('blog.kategoriler') }}">
                    <a href="{{ lroute('posts.index') }}" @if (! $current) aria-current="page" @endif>{{ t('liste.hepsi') }}<span>{{ $total }}</span></a>
                    @foreach ($categories as $c)<a href="{{ lroute('posts.category', $c->slug) }}" @if ($current?->is($c)) aria-current="page" @endif>{{ $c->label() }}<span>{{ $c->posts_count }}</span></a>@endforeach
                </nav>
            @endif
        </div>
        <div class="blogsahne" aria-hidden="true">
            <img class="bs-gunes" src="/gorsel/sahne/gunes.webp" alt="" width="520" height="520">
            <img class="bs-bulut1" src="/gorsel/sahne/bulut1.webp" alt="" width="640" height="265">
            <img class="bs-bulut2" src="/gorsel/sahne/pembebulut.webp" alt="" width="640" height="265">
            <img class="bs-kus" src="/gorsel/sahne/kus2.webp" alt="" width="300" height="220">
            <img class="bs-yildiz" src="/gorsel/sahne/yildiz.webp" alt="" width="160" height="160">
            <img class="bs-dal" src="/gorsel/sahne/dal1.webp" alt="" width="900" height="834">
            <img class="bs-yigin" src="/gorsel/sahne/yigin.webp" alt="" width="640" height="524">
            <img class="bs-baykus" src="/gorsel/sahne/baykus.webp" alt="" width="400" height="500">
        </div>
    </header>
    <section class="bloglist" aria-label="{{ $title }}">
        <x-kesik :colors="['color-mix(in oklab,var(--deniz) 60%,#fff)', 'color-mix(in oklab,var(--ana) 45%,#fff)', 'var(--lz)']"/>
        @if ($posts->isEmpty())
            <div class="blogbos"><img src="/gorsel/ordek.webp" alt="" width="520" height="440"><p>{{ t('blog.bos') }}</p></div>
        @else
            @if ($first)<x-yazi-karti :post="$first" :lazy="false" level="h2" :featured="true"/>@endif
            @if ($rest->isNotEmpty())
                <div class="ykartlar">@foreach ($rest->values() as $i => $post)<x-yazi-karti :post="$post" :lazy="$i > 2 || $first" level="h2"/>@endforeach</div>
            @endif
            <x-sayfalama :paginator="$posts"/>
        @endif
    </section>
</x-site>
