<?php

return [
    // Yazılmazsa açıktır. Yalnız yerel geliştirmede kapatılır.
    'two_factor_required' => (bool) env('PANEL_2FA_REQUIRED', true),

    // Hazır sayfa kopyaları. Yerelde kapatmak tasarım değişikliklerini hemen gösterir.
    'page_cache' => (bool) env('PAGE_CACHE', true),

    // Satın Al yalnız bu adreslere gidebilir
    'shop_hosts' => ['destekdukkan.com', 'www.destekdukkan.com'],
];
