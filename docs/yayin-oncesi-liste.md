# Yayından önce yapılacaklar

Son denetimde (7. adım) çıkan, sitenin açılmasından önce tamamlanması gereken işler.

## Yayınevinin vereceği ya da panelden gireceği bilgiler

Bunlar henüz gelmedi. Site bunlar olmadan da çalışıyor ama yerlerinde örnek ya da varsayılan bilgi duruyor.

- Logo ve sekme simgesi (Site ayarları → Site ve şirket bilgileri). Şu an çizilmiş geçici ördek logosu görünüyor.
- Gerçek ördek çizimi. Ana sayfadaki 3D ördek geçici modeldir.
- Kitaplar: kapak, arka kapak, önizleme sayfaları (PDF), fiyat ve Destek Dükkan adresi.
- Yazar ve çizerler: fotoğraf, kısa tanıtım; "o" yerine kadın/erkek seçimi gerekiyorsa söylenmeli.
- Hakkımızda, iletişim bilgileri, sosyal medya adresleri.
- Yasal sayfalar: KVKK, gizlilik ve çerez metinleri taslak olarak dolu (Türkçe ve İngilizce), **avukat onaylamalı**. Sitede renkli görünen yerler panelden doldurulmalı: şirket unvanı, MERSİS numarası, tebligat adresi, KEP adresi, başvuru e-postası, sunucu sağlayıcısı ve ülkesi, e-posta sağlayıcısı ve ülkesi, sunucu kayıtlarının ve yedeklerin saklama süresi. Boş kaldıkça panelin ana ekranı uyarır.
- Avukata ayrıca sorulacaklar: bülten için İYS kaydı, bülten izin ve çıkış kayıtlarının saklama süresi, VERBİS kaydı gerekip gerekmediği, sunucu ya da e-posta hizmeti yurt dışındaysa aktarım şartları.
- E-posta hesabı (Yönetim → E-posta ayarları, süper yönetici) ve "Deneme e-postası gönder".
- Form bildirimlerinin gideceği adresler.
- Çalışma günleri, saatleri ve resmî tatiller (Site ayarları → İletişim bilgileri → Çalışma saatleri). İletişim sayfasındaki "Şu an açığız" ışığı bunlara göre yanar; tatiller her yıl yeniden girilmeli.
- Google Analytics ölçüm kimliği (G-…) ve Search Console doğrulama kodu (alan adı alındıktan sonra).
- Taşınan eski blog yazısı: kategori, kısa özet, İngilizce kontrolü, yayına alma.

## Örnek içerik

Bilgisayardaki deneme sitesinde örnek kitaplar, örnek kişiler (Elif Örnek, Can Örnek), örnek yazılar ve deneme yorumları var. Bunlar yalnız yerel bilgisayarda oluşturulur. Sunucudaki site boş bir veritabanıyla kurulacağı için örnek içerik oraya gitmez.

## Sunucuyu kurarken (8. adım)

- `.env`: `APP_ENV=production`, `APP_DEBUG=false`, `LOG_LEVEL=warning`, `APP_URL=https://…`. Hata ayrıntıları açık kalırsa ya da adres https değilse panel ana ekranı uyarı gösterir.
- `php artisan config:cache`, `route:cache`, `view:cache`; PHP'de OPcache açık, `expose_php=Off`.
- Nginx: `/storage` altındaki dosyalara `Content-Security-Policy: default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; sandbox` ve `X-Content-Type-Options: nosniff` başlığı.
- Hız için Nginx: `http2 on`; `gzip on` (`text/css text/javascript application/javascript application/json image/svg+xml`, `gzip_vary on`; HTML'i de sıkıştırır). `/build/assets/` dosyalarının adı içerik değişince değişir: `Cache-Control: public, max-age=31536000, immutable`. `/storage/` ve `/gorsel/`: `public, max-age=604800`; `/storage/` için yukarıdaki güvenlik başlıklarıyla aynı `location` içine yazılır (alt konumdaki `add_header` üsttekileri siler).
- `.env`: `PAGE_CACHE=true` (örnek dosyada hazır; bütün sayfa hazır durur, veritabanına gidilmez); yerelde kapalı.
- Nginx: aynı adresten çok sık gelen isteklere sınır (sorgu ekli sayfalar önbelleği atlar).
- Cloudflare gibi bir ara katman kullanılırsa güvenilir vekil (trusted proxies) ayarı.
- `php artisan db:seed` site yazılarını ve yasal sayfaları açar; sonradan eksik kalan yasal sayfa için `php artisan yasal:kur` (var olan yazılara dokunmaz).
- Zamanlanmış görevler için `* * * * * php artisan schedule:run` ve kuyruk çalışanı.
- Çeviri programının bellek kullanımı gerçek sunucuda yeniden ölçülmeli.
- Yedek: veritabanı ve `storage/app` her gün, sunucu dışına.
- Proje bitince GitHub deposu gizli (private) yapılmalı.
