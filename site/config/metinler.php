<?php

// Sitede görünen sabit yazılar. Panelde "Site yazıları" ekranında TR ve EN ayrı ayrı değiştirilir.
$m = fn (string $group, string $label, string $tr, string $en) => compact('group', 'label', 'tr', 'en');

return [
    'yakinda.baslik' => $m('Açılış öncesi sayfa', 'Başlık', 'Kitabımızı açmak üzereyiz', 'We are about to open our book'),
    'yakinda.metin' => $m('Açılış öncesi sayfa', 'Açıklama', 'Yeni sitemiz çok yakında burada.', 'Our new website will be here very soon.'),
    'hata.404.baslik' => $m('Hata sayfaları', 'Bulunamayan sayfa başlığı', 'Bu sayfa yüzüp gitmiş', 'This page has floated away'),
    'hata.404.metin' => $m('Hata sayfaları', 'Bulunamayan sayfa açıklaması', 'Aradığınız sayfa taşınmış ya da kaldırılmış olabilir.', 'The page you are looking for may have moved or been removed.'),
    'hata.500.baslik' => $m('Hata sayfaları', 'Sunucu hatası başlığı', 'Küçük bir aksilik oldu', 'Something went wrong'),
    'hata.500.metin' => $m('Hata sayfaları', 'Sunucu hatası açıklaması', 'Sorun bizden kaynaklanıyor. Birkaç dakika sonra yeniden deneyin.', 'The problem is on our side. Please try again in a few minutes.'),
    'genel.anasayfa' => $m('Genel', 'Ana sayfa düğmesi', 'Ana sayfaya dön', 'Back to home'),
    'genel.icerige_gec' => $m('Genel', 'Klavye kullanıcıları için atlama bağlantısı', 'İçeriğe geç', 'Skip to content'),
    'genel.dil' => $m('Genel', 'Dil bağlantısının okunuşu', 'Siteyi İngilizce göster', 'Show the site in Turkish'),
];
