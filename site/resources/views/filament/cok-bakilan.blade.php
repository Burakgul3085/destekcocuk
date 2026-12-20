@php($number = fn ($n) => number_format($n, 0, ',', '.'))
<x-filament-widgets::widget>
    @vite('resources/css/panel.css')
    <x-filament::section heading="En çok bakılan kitaplar" description="Son 30 gün">
        <x-slot name="afterHeader"><x-filament::link :href="$url">Raporu aç</x-filament::link></x-slot>
        <div class="dc">
            @if ($books->isEmpty())
                <p class="dc-bos" style="padding:0">Henüz ziyaret yok. Kitap sayfaları gezildikçe burada sıralanır.</p>
            @else
                <ul class="dc-paylar dc-genis">
                    @foreach ($books as $b)
                        <li><span>{{ $b['ad'] }}</span><b>{{ $number($b['goruntuleme']) }} bakış</b><em>{{ $number($b['tiklama']) }} Satın Al</em><i><u style="width:{{ round($b['goruntuleme'] / $books[0]['goruntuleme'] * 100, 1) }}%"></u></i></li>
                    @endforeach
                </ul>
            @endif
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
