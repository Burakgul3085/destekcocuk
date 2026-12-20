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
- Ana sayfa sahnesi `SceneVersion` içinde JSON olarak durur; tek denetim yeri `App\Support\Scene`. Panelde kaydedilirken ilk kareleri tarayıcıda çizilip birlikte gelir (`resources/js/ilk-kare.js`); sayfa açılırken 3D yüklenene kadar bu kareler görünür.
- Siteyle gelen sahne `resources/sahne/varsayilan.json`. O dosya ya da `resources/js/stage.js` değişirse: `npm run build`, sonra `tasarim-denemesi` içinde `node tools/site-ilk-kare.mjs` (hazır sahnenin ilk karelerini yeniler).
- Bağlantı hedefleri (menü, düğme, sahne parçası) adres olarak değil "tür:numara" olarak saklanır ve `App\Support\Links` ile çözülür.
- Blog ve sayfa gövdesi bloklardan oluşur, yalnız `App\Support\Blocks` üzerinden temizlenip basılır.
- Panelden açılan sayfaların adresi kökte durur (`/hakkimizda`); sitenin kendi adresleri `Page::RESERVED` ile korunur. Yeni kök adres ekleyince oraya da yaz.
- Model olaylarında (`creating`, `forceDeleting`...) kapalı fonksiyon değer döndürmemeli; döndürürse sonraki dinleyiciler çalışmaz.
- Örnek kitap ve içerik (yalnız yerel): `php artisan db:seed --class=OrnekKitaplar`, sonra `--class=OrnekIcerik`.
- E-posta yalnız `App\Support\Postman` ile gönderilir; hesap panelden girilir (E-posta ayarları), şifresi veritabanında şifreli durur. Yerelde hesap yokken e-postalar kayıt dosyasına yazılır.
- Form alanı türleri, cevapların ve dosyaların denetimi `App\Support\FormFields` içinde. Gelen dosyalar `storage/app/private/basvuru` altında durur, yalnız panelden iner.
- Bülten gönderimi `App\Support\Mailing`: `bulten:gonder` her dakika sıradakileri saatlik sınıra göre yollar, kimseye iki kez gitmez.
- Başvurular iki yıl, onaylanmayan bülten kayıtları otuz gün sonra silinir (`veri:temizle`).
- Sunucuda kuyruk çalışmalı (`php artisan queue:work`): form bildirimi, otomatik cevap, şifre yenileme e-postası ve filigran yenileme buradan gider.
- Sunucuda `php artisan schedule:run` her dakika çalışmalı (bülten gönderimi, çöp kutusu ve eski başvuru temizliği).
- İki adımlı giriş varsayılan olarak zorunludur; yalnız yerelde `PANEL_2FA_REQUIRED=false`.
