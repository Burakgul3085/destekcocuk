# Destek Çocuk – site ve yönetim paneli

Laravel 13 + Filament 5, PHP 8.3+, MySQL 8.

## Kurulum
```
composer install && npm install && npm run build
cp .env.example .env && php artisan key:generate   # veritabanı bilgilerini doldur
php artisan migrate --seed && php artisan storage:link
php artisan yonetici:olustur                        # ilk süper yönetici
```
Site `/` (Türkçe) ve `/en`; panel `/yonetim`. Testler: `php artisan test` (`destekcocuk_test` veritabanı).

## Bilinmesi gerekenler
- Ayarlar `config/ayarlar.php`, arayüz yazıları `config/metinler.php`. Yeni yazı ekleyince `php artisan yazilar:esitle`; paneldeki değişiklikler korunur.
- Yeni içerik türü: modele `RecordsActivity` (günlük) ve `Trashable` (çöp kutusu) ekle, `Trash::TYPES` listesine yaz.
- Görseller yalnız `MediaStore` üzerinden kaydedilir (yeniden kodlanır, SVG temizlenir).
- Kitap (`Book`) bütün dillerde ortak bilgiyi, baskı (`Edition`) bir dilin fiyatını, kapağını ve sayfalarını tutar. Sitede görünme kuralı `Book::published()`.
- Önizleme sayfaları yalnız `PageStore` üzerinden kaydedilir; filigransız aslı `storage/app/private/sayfa` içinde kalır. PDF, yöneticinin tarayıcısında resme çevrilir (`resources/js/panel-kapak.js`), sunucuya ek program gerekmez.
- Satın Al `/git/{tür}/{no}` üzerinden gider: yalnız `config/panel.php` içindeki dükkan adreslerine izin verilir, tıklama sayılır, ziyaretçi bilgisi tutulmaz.
- Herkese açık sayfaların hazır kopyası saklanır (`CachePage`), kayıt değişince kendiliğinden yenilenir. Model olayı üretmeyen toplu güncellemeden sonra `PageCache::flush()` çağrılmalı.
- Örnek kitaplar (yalnız yerel): `php artisan db:seed --class=OrnekKitaplar`.
- Sunucuda kuyruk çalışmalı (`php artisan queue:work`): filigran ayarı değişince sayfalar arka planda yenilenir.
- Sunucuda `php artisan schedule:run` her dakika çalışmalı (çöp kutusu 30 gün sonunda temizlenir).
- İki adımlı giriş varsayılan olarak zorunludur; yalnız yerelde `PANEL_2FA_REQUIRED=false`.
