# Destek Çocuk – İç Teknik Kararlar (yayınevine gönderilmez)

Yayınevine sorulmayan, bizim verdiğimiz teknik kararlar. Yayınevinin kesin cevapları: `kararlar.md` (çelişkide o geçerli).

## Altyapı
- Sunucu: Hostinger KVM 2 VPS, Ubuntu 24.04 LTS, Nginx + PHP 8.3-FPM + MySQL 8, Let's Encrypt SSL.
- Lokasyon: Avrupa + Cloudflare (DNS, CDN, koruma).
- Test ortamı: test.<domain>, şifre korumalı.
- Kod: özel GitHub reposu (yayınevi organizasyonu tercih edilir — soru 3 ile bağlantılı).
- Yedek: günlük DB + haftalık dosya, harici depolama, 30 gün.
- E-posta gönderimi: panelden ayarlanan SMTP (sunucu, port, şifreleme, kullanıcı, şifre, gönderen) + test butonu; SPF/DKIM/DMARC.

## Yazılım
- Laravel + Filament (admin), Blade + Vite.
- 3D: Three.js (glTF modeller, lazy load); animasyon: GSAP + ScrollTrigger, Lottie.
- Sayfa çevirme: StPageFlip veya Three.js kâğıt kıvrılma efekti; zayıf cihazda otomatik 2D moda düşüş, prefers-reduced-motion desteği.
- Spam koruması: Cloudflare Turnstile.
- Çerez onayı: kendi sistemimiz, Google Consent Mode v2 uyumlu.
- Bülten: panelden hazırlanır, kuyrukla gönderilir, double opt-in, çıkış linki; bildirimlerden ayrı gönderim profili.
- Panel: iki rol (Süper Yönetici / Yönetici), 2FA, okunur işlem günlüğü (yalnız süper yönetici görür).
- Form verisi saklama: 2 yıl, sonra otomatik silme. Başvuru dosyası: PDF/DOCX/JPG, maks. 20 MB.
- İlk sürümden itibaren Türkçe + İngilizce.

## Destek Dükkan entegrasyonu
- Eşleştirme anahtarı: ISBN, yedek dükkan ürün ID'si. Dükkan URL'si kitap kaydında ayrı alan (slug'lar eşleşmiyor: yol → yol-29).
- Feed varsa saatlik senkron (fiyat, indirimli fiyat, stok); yoksa panel + Excel toplu güncelleme.
- Satın Al linkine UTM (utm_source=destekcocuk&utm_medium=referral&utm_campaign=kitap) + kendi tıklama kaydımız.
- Günlük kırık link kontrolü, panele uyarı.

## URL yapısı ve SEO
- /kitaplar/{slug} · /yazarlar/{slug} · /seriler/{slug} · /blog/{slug}
- Book + Product schema (offers → dükkan URL), sitemap, Open Graph görselleri.
- destekmedyagrubu.com/kitaplar/destek-cocuk-yayinlari/ ve /urun/{slug}/ → yeni siteye 301 (grup tarafında yapılmalı).

## 3D kitap dosya hattı
- Açık kapak PDF'i → ön/sırt/arka doku olarak kesilir, CMYK→RGB, WebP/AVIF.
- Ölçüler (en×boy×sırt mm) → model oranı. Cilt tipine göre model şablonu (karton / sert / board book / yatay).
- İç sayfa PDF'i → taşma payı kesilir, sayfa görselleri, hafif filigran.
