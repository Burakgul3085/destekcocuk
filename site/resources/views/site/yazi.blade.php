@php
    use App\Support\Theme;
    $tones = Theme::tones($post->cover?->color);
@endphp
<x-site :title="$post->label()" :description="$post->summary()" :image="$post->cover?->url(960)" class="yazisayfa" :index="! $draft" :seo="$post" type="article" :schema="[App\Support\Seo::post($post), App\Support\Seo::breadcrumbs(array_filter([t('menu.posts') => lroute('posts.index'), $post->category?->label() => $post->category ? lroute('posts.category', $post->category->slug) : null, $post->label() => lroute('posts.show', $post->slug)]))]" :style="Theme::toneCss($tones)">
    @if ($draft)<p class="taslak">{{ t('blog.taslak') }}</p>@endif
    <article class="yazisi">
        <header>
            <p class="yol"><a href="{{ lroute('posts.index') }}">{{ t('menu.posts') }}</a>@if ($post->category) / <a href="{{ lroute('posts.category', $post->category->slug) }}">{{ $post->category->label() }}</a>@endif</p>
            <h1 lang="{{ filled($post->title[app()->getLocale()] ?? null) ? app()->getLocale() : 'tr' }}">{{ $post->label() }}</h1>
            <p class="kunyesi">@if ($post->author)<span>{{ $post->author }}</span>@endif @if ($post->published_at)<time datetime="{{ $post->published_at->toDateString() }}">{{ $post->published_at->translatedFormat('j F Y') }}</time>@endif <span>{{ str_replace(':sayi', $post->minutes(), t('blog.dakika')) }}</span></p>
        </header>
        @if ($post->cover)<img class="yazikapak" src="{{ $post->cover->url(1600) }}" alt="{{ $post->cover->localized('alt') }}" width="{{ $post->cover->width }}" height="{{ $post->cover->height }}" fetchpriority="high">@endif
        <x-govde :blocks="$blocks"/>
    </article>
    @if (! $draft)<x-yorumlar :subject="$post"/>@endif
    @if ($others->isNotEmpty())
        <section class="blog diger"><h2>{{ t('blog.diger') }}</h2><div class="yaziizgara uclu">@foreach ($others as $other)<x-yazi-karti :post="$other"/>@endforeach</div></section>
    @endif
</x-site>
