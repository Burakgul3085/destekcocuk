<x-site :title="$page->label()" :description="$page->localized('description') ?: App\Support\Blocks::plain($page->body)" class="yazisayfa" :index="! $draft" :seo="$page" :style="App\Support\Theme::toneCss(App\Support\Theme::tones(App\Support\Settings::get('theme.sea')))">
    @if ($draft)<p class="taslak">{{ t('blog.taslak') }}</p>@endif
    <article class="yazisi">
        <header><h1 lang="{{ filled($page->title[app()->getLocale()] ?? null) ? app()->getLocale() : 'tr' }}">{{ $page->label() }}</h1></header>
        <x-govde :blocks="$blocks"/>
    </article>
</x-site>
