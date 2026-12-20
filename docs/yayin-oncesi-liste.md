# Yayından önce yapılacaklar

Son denetimde (7. adım) çıkan, sitenin açılmasından önce tamamlanması gereken işler.

## Yayınevinin vereceği ya da panelden gireceği bilgiler

Bunlar henüz gelmedi. Site bunlar olmadan da çalışıyor ama yerlerinde örnek ya da varsayılan bilgi duruyor.

- Logo ve sekme simgesi (Ayarlar → Site bilgileri). Şu an çizilmiş geçici ördek logosu görünüyor.
- Gerçek ördek çizimi. Ana sayfadaki 3D ördek geçici modeldir.
- Kitaplar: kapak, arka kapak, önizleme sayfaları (PDF), fiyat ve Destek Dükkan adresi.
- Yazar ve çizerler: fotoğraf, kısa tanıtım; "o" yerine kadın/erkek seçimi gerekiyorsa söylenmeli.
- Hakkımızda, iletişim bilgileri, sosyal medya adresleri.
- KVKK aydınlatma metni, çerez politikası, bülten izni metni (avukat bakmalı). İngilizceleri elle girilmeli.
- E-posta hesabı (Ayarlar → E-posta ayarları, Süper yönetici) ve "Deneme e-postası gönder".
- Form bildirimlerinin gideceği adresler.
- Google Analytics ölçüm kimliği (G-…) ve Search Console doğrulama kodu (alan adı alındıktan sonra).
- Taşınan eski blog yazısı: kategori, kısa özet, İngilizce kontrolü, yayına alma.

## Örnek içerik

Bilgisayardaki deneme sitesinde örnek kitaplar, örnek kişiler (Elif Örnek, Can Örnek), örnek yazılar ve deneme yorumları var. Bunlar yalnız yerel bilgisayarda oluşturulur. Sunucudaki site boş bir veritabanıyla kurulacağı için örnek içerik oraya gitmez.

## Sunucuyu kurarken (8. adım)

- `.env`: `APP_ENV=production`, `APP_DEBUG=false`, `LOG_LEVEL=warning`, `APP_URL=https://…`. Hata ayrıntıları açık kalırsa ya da adres https değilse panel ana ekranı uyarı gösterir.
- `php artisan config:cache`, `route:cache`, `view:cache`; PHP'de OPcache açık, `expose_php=Off`.
- Nginx: `/storage` altındaki dosyalara `Content-Security-Policy: default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; sandbox` ve `X-Content-Type-Options: nosniff` başlığı.
- Nginx: aynı adresten çok sık gelen isteklere sınır (sorgu ekli sayfalar önbelleği atlar).
- Cloudflare gibi bir ara katman kullanılırsa güvenilir vekil (trusted proxies) ayarı.
- Zamanlanmış görevler için `* * * * * php artisan schedule:run` ve kuyruk çalışanı.
- Çeviri programının bellek kullanımı gerçek sunucuda yeniden ölçülmeli.
- Yedek: veritabanı ve `storage/app` her gün, sunucu dışına.
- Proje bitince GitHub deposu gizli (private) yapılmalı.
