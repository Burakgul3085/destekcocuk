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
- `php artisan db:seed` site yazılarını ve yasal sayfaları açar; sonradan eksik kalan yasal sayfa için `php artisan yasal:kur` (var olan yazılara dokunmaz).
- `php artisan boyama:kur` hazır boyama resimlerini ekler (var olanlara ve silinenlere dokunmaz, ~1 dakika).
- Zamanlanmış görevler için `* * * * * php artisan schedule:run` ve kuyruk çalışanı.
- Çeviri programının bellek kullanımı gerçek sunucuda yeniden ölçülmeli.
- Yedek: veritabanı ve `storage/app` her gün, sunucu dışına.
- Proje bitince GitHub deposu gizli (private) yapılmalı.

## Sunucu güvenliği (8. adım)

Sitenin kendi engelleri (istek sınırları, yalnız bu siteden form kabulü, şifre kuralları, onay şifresi, saldırı sayımı) koddadır ve testlidir. Aşağıdakiler sunucuda yapılır; site bunların yerini tutamaz.

**Bağlantı ve erişim**
- SSL (Let's Encrypt) ve kendiliğinden yenileme; http istekleri https'ye yönlenir. Yalnız TLS 1.2 ve 1.3.
- Güvenlik duvarı (ufw): dışarıya yalnız 80, 443 ve SSH açık. MySQL yalnız `127.0.0.1` dinler.
- SSH yalnız anahtarla: `PasswordAuthentication no`, `PermitRootLogin no`. `fail2ban` SSH için açık.
- Güvenlik güncellemeleri kendiliğinden (`unattended-upgrades`).
- Hostinger, alan adı, GitHub ve e-posta hesaplarında iki adımlı giriş açık. Alan adında transfer kilidi.
- Yoğun saldırıya (DDoS) karşı Cloudflare ya da Hostinger koruması. Kullanılırsa sitede güvenilir vekil (trusted proxies) yalnız onun adreslerine açılır; yoksa bütün ziyaretçiler tek adres sayılır ve istek sınırları yanlış çalışır.

**Nginx**
- Kök klasör `site/public`. Başka hiçbir klasör dışarı açılmaz.
- Yalnız `index.php` çalışır: `location = /index.php { … }`, öteki bütün `\.php` adresleri 404. `/storage` ve `/gorsel` altında PHP hiç çalışmaz.
- Nokta ile başlayan dosyalar kapalı: `location ~ /\.(?!well-known/acme-challenge/) { return 404; }`.
- `server_tokens off`; `client_max_body_size 30m`; `client_body_timeout 15s; client_header_timeout 10s; send_timeout 15s; keepalive_timeout 20s; large_client_header_buffers 4 8k` (yavaş bağlantıyla sunucuyu meşgul etmeye karşı).
- İstek sınırı: `limit_req_zone $binary_remote_addr zone=php:10m rate=10r/s;` ve `index.php` konumunda `limit_req zone=php burst=60 nodelay; limit_req_status 429;`. Bağlantı sınırı: `limit_conn` adres başına 40.
- Bilinmeyen alan adıyla ya da doğrudan IP ile gelen istek için ayrı `default_server`: `return 444`.

**PHP ve dosyalar**
- `expose_php=Off`, `display_errors=Off`, `allow_url_include=Off`, `upload_max_filesize=26M`, `post_max_size=30M`, `max_file_uploads=10`, `max_input_vars=3000`, `memory_limit=256M`, `open_basedir` site klasörü ve `/tmp`.
- PHP ayrı bir kullanıcıyla çalışır; kod dosyalarına yazamaz, yalnız `storage` ve `bootstrap/cache` yazılabilir. `.env` izni `600`.
- `composer install --no-dev`. `storage/logs` günlük döner ve dışarı kapalıdır.

**Veritabanı ve `.env`**
- Site veritabanına `root` ile değil, yalnız kendi veritabanında yetkili ayrı bir kullanıcıyla ve uzun rastgele şifreyle bağlanır.
- Sunucuda yeni `APP_KEY` üretilir (`php artisan key:generate`) ve kopyası kasada saklanır: kaybolursa kayıtlı e-posta şifresi ve iki adımlı giriş bilgileri okunamaz.
- `SESSION_ENCRYPT=true`, `PANEL_2FA_REQUIRED=true`, `PAGE_CACHE=true`.
- İlk yönetici `php artisan yonetici:olustur` ile açılır; bilgisayardaki deneme hesabı ve şifresi sunucuya taşınmaz.

**Sürekli bakım**
- Ayda bir `composer audit` ve `npm audit`; açık bildirilen parça güncellenir.
- Yedekten geri dönme en az bir kez denenir. Yedek dosyaları şifreli durur.
- Yönetim → Güvenlik ekranı: kontrol listesinde uyarı kalmamalı.
- Yayından sonra dışarıdan denetim: SSL Labs, securityheaders.com ve Mozilla Observatory.
