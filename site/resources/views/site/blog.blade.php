<x-site :title="$current ? $current->label() : t('menu.posts')" :description="t('blog.aciklama')" class="blogsayfa">
    <section class="blog">
        <h1>{{ $current ? $current->label() : t('menu.posts') }}</h1>
        @if ($categories->count() > 1)
            <nav class="suzgec" aria-label="{{ t('menu.posts') }}"><a href="{{ lroute('posts.index') }}" @if (! $current) aria-current="page" @endif>{{ t('liste.hepsi') }}</a>@foreach ($categories as $c)<a href="{{ lroute('posts.category', $c->slug) }}" @if ($current?->is($c)) aria-current="page" @endif>{{ $c->label() }}</a>@endforeach</nav>
        @endif
        @if ($posts->isEmpty())
            <p class="bolumyazi">{{ t('blog.bos') }}</p>
        @else
            <div @class(['yaziizgara', 'liste', 'tek' => $posts->count() === 1])>@foreach ($posts as $i => $post)<x-yazi-karti :post="$post" :lazy="$i > 2" level="h2"/>@endforeach</div>
            <x-sayfalama :paginator="$posts"/>
        @endif
    </section>
</x-site>
