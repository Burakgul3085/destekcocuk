# Destek Çocuk – Proje Planı (onaylandı, 2026-12-19)

Kurallar `kararlar.md` dosyasında. Bu dosya neyi, nasıl ve hangi sırayla yapacağımızı anlatır.

## Kullanıcının istekleri
- Çalışmayan buton, yarım özellik, göstermelik alan olmayacak. Güvenlik açığı ve yavaşlık kabul edilmiyor.
- Sitede sabit (koda gömülü) içerik olmayacak, yönetim panelden.
- Bol 3D ve animasyon, geçişli, alışılmış e-ticaret görünümünden uzak. Çocuğa eğlenceli, yetişkine kurumsal ve anlaşılır.

## Tasarım fikri: açılan (pop-up) kitap
- Site bir pop-up kitaptır. Kaydırdıkça yeni sayfa açılır, kâğıttan kesilmiş manzara ve karakterler ayağa kalkar. Ördek sayfadan sayfaya geçerek rehberlik eder.
- Neden: yayınevine özgü; kitap çizimleri doğrudan kullanılabilir; katmanlar panelden yüklenen görsellerdir (dinamik); ağır 3D modellerden çok daha hafiftir.
- Gerçek 3D yalnız iki yerde: ördek ve incelenen kitap.
- Sahne çocuğa, bilgi veliye: fiyat, yaş, açıklama ve Satın Al hareketli alanın dışında, sakin ve hep aynı yerde. Animasyon hiçbir zaman okumayı ve tıklamayı bekletmez.
- "Hareketi durdur" düğmesi; cihazın hareket azaltma ayarına uyum. Klavye ile kullanım, yeterli kontrast.
- Renk ve yazı tipi kimlik kılavuzu gelince kesinleşir; o zamana kadar panelden değişebilen geçici tema.

## Sayfalar
1. Ana sayfa: açılan kitap sahnesi (atlanabilir, ilk ziyarette uzun, sonra kısa) · yaşa göre seçim · yeni çıkanlar (3D raf) · öne çıkan seri · setler · yazar ve çizerler · blog · toplu alım · bülten. Sıra ve görünürlük panelden.
2. Kitaplar: yaş, tür, seri, yazar, dil, stok filtreleri; sıralama; paylaşılabilir filtre adresi.
3. Kitap detayı: 3D kitap, sayfa çevirme, dil baskıları, fiyat, Satın Al, künye (boşlar gizli), yorumlar, benzer kitaplar. Mobilde Satın Al altta sabit.
4. Seriler ve seri detayı. 5. Setler ve set detayı.
6. Yazar, çizer, çevirmen listesi ve profili (açılıp kapanabilir).
7. Blog listesi, yazı, kategori; yazı içine kitap kartı.
8. Toplu alım. 9. Hakkımızda. 10. İletişim. 11. Arama sonuçları. 12. Yasal sayfalar. 13. Ördekli 404 ve bakım sayfası.
14. Panelden oluşturulan serbest sayfalar.

## Yönetim paneli
- Gösterge: ziyaret, Satın Al tıklaması, en çok bakılan kitaplar, onay bekleyen yorum, yeni form, çevirisi eksik içerik, uzun süredir güncellenmeyen fiyat.
- Kitaplar (baskılar, kapaklar, önizleme sayfaları sürükle-bırak), seriler, setler, türler, yaş grupları, kişiler, toplu fiyat güncelleme.
- Blog, sayfalar, ana sayfa düzenleyici, sahne düzenleyici, menüler, buton ve arayüz yazıları (TR/EN), tema, SEO alanları.
- Yorumlar, form oluşturucu, gelen kutusu, otomatik cevaplar, bülten, medya kütüphanesi, çöp kutusu.
- Yalnız süper yönetici: yöneticiler, e-posta ayarları, işlem günlüğü, kalıcı silme.

## Altyapı
- Laravel + Filament, MySQL, Blade, Three.js + GSAP. Arka plan kuyruğu: e-posta, çeviri, görsel ve PDF işleme.
- Dinamik ama hızlı: sayfalar önbellekten sunulur; panelde kayıt yapılınca yalnız ilgili sayfa yenilenir.
- Görseller otomatik küçültülür (WebP/AVIF). 3D yalnız ekrana yaklaşınca yüklenir, ekrandan çıkınca durur. Zayıf cihazda sade görünüm.
- Hedefler (orta seviye telefon): ana içerik 2,5 sn altında; düzen kayması yok; masaüstünde 60, telefonda en az 30 kare/sn.

## Güvenlik
- Yöneticiler: iki adımlı giriş, deneme sınırı, oturum süresi, yetki her işlemde sunucuda denetlenir.
- Tüm girdiler sunucuda doğrulanır; HTML temizlenir (blog, yorum); SQL, XSS, CSRF korumaları; içerik güvenlik politikası (CSP).
- Yüklenen dosyanın gerçek türü denetlenir, yeniden işlenir, çalıştırılabilir dosya kabul edilmez; başvuru dosyaları herkese açık değildir. SVG temizlenir.
- Formlarda bot koruması ve hız sınırı. Gizli bilgiler (SMTP şifresi) şifreli saklanır.
- Satın Al yönlendirmesi yalnız izinli alan adına (destekdukkan.com) gider.
- Sunucu: HTTPS, güvenlik duvarı, yalnız SSH anahtarı, otomatik güvenlik güncellemesi, günlük yedek ve geri yükleme denemesi.

## İş sırası (her adım sonunda kullanıcıya çalışır hali gösterilir)
1. Tasarım denemesi: ana sayfa açılışı + 3D kitap (geçici ördek ve deneme kitabı). Onay alınmadan geçilmez. (Onaylandı, 2026-12-19)
2. Temel: veritabanı, giriş, yetkiler, işlem günlüğü, çöp kutusu, medya, tema, dil. (Yapıldı, 2026-12-20)
3. Kitaplar: baskılar, seri, set, filtre, detay, önizleme, Satın Al raporu. (Yapıldı, 2026-12-20.)
4. İçerik: ana sayfa ve sahne düzenleyici, blog, yorum, kişiler, sayfalar, menüler. (Yapıldı, 2026-12-20. Ana sayfadaki toplu alım ve bülten bölümleri 5. adımda eklendi.)
5. İletişim: formlar, toplu alım, otomatik cevap, bülten, e-posta ayarları. (Yapıldı, 2026-12-20. Panelde şifre sıfırlama da eklendi. Gerçek bir posta hesabıyla gönderim, hesap girilince denenecek.)
6. İstatistik, otomatik çeviri, SEO, blog taşıma. (Yapıldı, 2026-12-21. Onaylanan tek eski yazı taslak olarak taşındı.)
7. Son denetim: güvenlik, hız, telefon/tablet/tarayıcı testleri, gerçek dosyalar. (Yapıldı, 2026-12-21. Gerçek dosyalar henüz gelmedi; yayından önce girilecekler `docs/yayin-oncesi-liste.md` içinde.)
8. Sunucuya kurulum, yedek, yayın.

## "Bitti" sayılma şartı
- Panelden girilen bilgi sitede görünüyor; boş, uzun ve hatalı girişte bozulmuyor.
- Otomatik testi yazıldı ve geçti; telefon, tablet ve masaüstünde gözle bakıldı; TR ve EN çalışıyor.
- Çalışmayan veya denenemeyen şey açıkça söylendi.
