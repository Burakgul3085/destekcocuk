{{-- Sitenin altı: her şey panelden. Girilmeyen bilgi yer tutmaz --}}
@props(['name', 'brands', 'legal', 'social', 'contact', 'analytics'])
@php
    use App\Support\Contact;
    use App\Support\Icons;
    use App\Support\Menus;
    use App\Support\Settings;
    $menu = Menus::items('alt');
    $address = $contact['adresler'][0] ?? null;
    $reach = $contact['telefonlar'] || $contact['epostalar'] || $contact['whatsapp'] || $address;
    $credit = Settings::get('credit.show') && filled(Settings::get('credit.name'));
    $creditPhone = $credit ? Contact::dial((string) Settings::get('credit.phone')) : '';
@endphp
<footer>
    <x-dalgalar/>
    <div class="alt">
        <div @class(['altust', 'menusuz' => ! $menu, 'iletisimsiz' => ! $reach])>
            <div class="altmarka">
                <p class="altslogan">{{ Settings::text('site.slogan') }}</p>
                @if (Settings::text('site.company'))<p class="altkurum">{!! nl2br(e(Settings::text('site.company'))) !!}</p>@endif
                @if ($social)
                    <div class="alttakip"><p class="altbaslik">{{ t('alt.takip') }}</p><x-sosyal :links="$social" class="altsosyal"/></div>
                @endif
            </div>
            @if ($menu)
                <nav class="altmenu" aria-label="{{ t('menu.alt') }}">
                    <p class="altbaslik">{{ t('alt.kesfet') }}</p>
                    <ul>@foreach ($menu as $item)<li><a href="{{ $item['adres'] }}" @if ($item['dis']) target="_blank" rel="noopener" @endif>{{ $item['ad'] }}</a></li>@endforeach</ul>
                </nav>
            @endif
            @if ($reach)
                <div class="altiletisim">
                    <p class="altbaslik">{{ t('alt.iletisim') }}</p>
                    <ul>
                        @foreach ($contact['telefonlar'] as $p)<li><a href="{{ $p['adres'] }}">{!! Icons::svg('telefon') !!}<span>{{ $p['no'] }}</span></a></li>@endforeach
                        @foreach ($contact['epostalar'] as $e)<li><a href="mailto:{{ $e['adres'] }}">{!! Icons::svg('eposta') !!}<span>{!! str_replace('@', '<wbr>@', e($e['adres'])) !!}</span></a></li>@endforeach
                        @if ($contact['whatsapp'])<li><a href="{{ $contact['whatsapp'] }}" target="_blank" rel="noopener">{!! Icons::svg('whatsapp') !!}<span>WhatsApp</span></a></li>@endif
                        @if ($address)<li><a href="{{ Contact::hasPage() ? lroute('contact').'#harita' : $address['harita'] }}" @unless (Contact::hasPage()) target="_blank" rel="noopener" @endunless>{!! Icons::svg('konum') !!}<span>{{ preg_replace('/\s*\R\s*/u', ', ', trim($address['adres'])) }}</span></a></li>@endif
                    </ul>
                </div>
            @endif
        </div>
        @if ($brands->isNotEmpty())
            <div class="markalar">
                <p class="markabaslik"><span>{{ t('menu.markalar') }}</span></p>
                <ul>
                    @foreach ($brands as $b)
                        <li>
                            @if ($b['adres'])<a href="{{ $b['adres'] }}" target="_blank" rel="noopener" @if ($b['logo']) aria-label="{{ $b['ad'] }}" title="{{ $b['ad'] }}" @endif>@endif
                            @if ($b['logo'])<img src="{{ $b['logo']->url(480) }}" alt="{{ $b['adres'] ? '' : $b['ad'] }}" width="{{ $b['logo']->width }}" height="{{ $b['logo']->height }}" loading="lazy">@else<span class="markaad">{{ $b['ad'] }}</span>@endif
                            @if ($b['adres'])</a>@endif
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
        <div class="hak">
            <p>© {{ now()->year }} {{ $name }}. {{ t('alt.hak') }}</p>
            @if ($legal || $analytics)<nav aria-label="{{ t('menu.yasal') }}">@foreach ($legal as $item)<a href="{{ $item['adres'] }}" @if ($item['dis']) target="_blank" rel="noopener" @endif>{{ $item['ad'] }}</a>@endforeach @if ($analytics)<button type="button" class="cerezac" hidden>{{ t('cerez.ayar') }}</button>@endif</nav>@endif
            @if ($credit)
                <div class="imza">
                    <span class="imzaikon">{!! Icons::svg('kod') !!}</span>
                    <span class="imzaad">@if (Settings::text('credit.title'))<small>{{ Settings::text('credit.title') }}</small>@endif<b>{{ Settings::get('credit.name') }}</b></span>
                    <span class="imzabag">
                        @if ($creditPhone)<a href="tel:{{ $creditPhone }}" aria-label="{{ t('iletisim.telefon') }}: {{ Settings::get('credit.phone') }}" title="{{ Settings::get('credit.phone') }}">{!! Icons::svg('telefon') !!}</a>@endif
                        @if (Settings::get('credit.email'))<a href="mailto:{{ Settings::get('credit.email') }}" aria-label="{{ t('iletisim.eposta') }}: {{ Settings::get('credit.email') }}" title="{{ Settings::get('credit.email') }}">{!! Icons::svg('eposta') !!}</a>@endif
                        @if (Settings::get('credit.linkedin'))<a href="{{ Settings::get('credit.linkedin') }}" target="_blank" rel="noopener" aria-label="LinkedIn: {{ Settings::get('credit.name') }}" title="LinkedIn">{!! Icons::svg('linkedin') !!}</a>@endif
                    </span>
                </div>
            @endif
        </div>
    </div>
</footer>
