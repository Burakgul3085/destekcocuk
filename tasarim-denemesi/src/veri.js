// ÖRNEK içerik: kitaplar, kişiler, yazılar hepsi uydurmadır, yalnız tasarımı denemek için.
// Gerçek sitede bu dosyanın yerini yönetim paneli alacak.
import { T } from './art.js';

export const books = [
  { slug: 'goletin-en-cesur-ordegi', title: 'Göletin En Cesur Ördeği', author: 'Elif Örnek', artist: 'Can Örnek', age: '3-5', kind: 'Resimli Kitap', price: 180, old: 240, stock: 'var', pages: 48, ton: T.teal, forza: 'teal', isbn: '000-000-0000-00-0',
    desc: 'Küçük ördek Vakvak, gölün öbür ucuna hiç gitmemiştir. Ta ki bir gece gökten suya parlak bir şey düşene kadar… Korkuyla merakın yarıştığı, dostlukla biten sıcacık bir yolculuk.',
    en: { title: 'The Bravest Duck on the Pond', price: 210, old: 260, stock: 'on', isbn: '000-000-0000-00-1', desc: 'Quackers the little duck has never crossed the pond. Until one night, when something bright falls from the sky into the water… A warm journey where fear races curiosity and friendship wins.' } },
  { slug: 'tilkinin-kayip-atkisi', title: 'Tilkinin Kayıp Atkısı', author: 'Deniz Örnek', artist: 'Ada Örnek', age: '3-5', kind: 'Hikâye', price: 165, old: 220, stock: 'var', pages: 40, ton: T.coral, forza: 'coral', isbn: '000-000-0000-00-2', desc: 'Sonbaharın en rüzgârlı gününde tilkinin atkısı uçup gider. Atkının peşinde bütün orman birbirini yeniden tanır.' },
  { slug: 'ay-dede-uyuyakalinca', title: 'Ay Dede Uyuyakalınca', author: 'Selin Örnek', artist: 'Can Örnek', age: '0-3', kind: 'Masal', price: 150, stock: 'var', pages: 32, ton: T.night, forza: 'night', isbn: '000-000-0000-00-3', desc: 'Ay Dede bir gece nöbette uyuyakalır. Yıldızlar onu uyandırmadan geceyi aydınlatmanın bir yolunu bulmalıdır.' },
  { slug: 'balinanin-sarkisi', title: 'Balinanın Şarkısı', author: 'Mert Örnek', artist: 'Ada Örnek', age: '6-8', kind: 'İlk Okuma', price: 190, old: 250, stock: 'on', pages: 64, ton: T.night, forza: 'night', isbn: '000-000-0000-00-4', desc: 'Denizin en derininden gelen şarkıyı yalnızca bir çocuk duyar. Peki balina kime sesleniyor?' },
  { slug: 'bulutlara-giden-balon', title: 'Bulutlara Giden Balon', author: 'Elif Örnek', artist: 'Deniz Örnek', age: '6-8', kind: 'Hikâye', price: 175, stock: 'var', pages: 56, ton: T.coral, forza: 'coral', isbn: '000-000-0000-00-5', desc: 'Çatı katında bulunan eski bir balon, iki kardeşi bulutların üstündeki komşularla tanıştırır.' },
  { slug: 'baykus-dedektif', title: 'Baykuş Dedektif: Gece Nöbeti', author: 'Kerem Örnek', artist: 'Ada Örnek', age: '9-12', kind: 'Roman', price: 210, old: 280, stock: 'var', pages: 176, ton: T.plum, forza: 'plum', isbn: '000-000-0000-00-6', desc: 'Şehrin bütün sokak lambaları aynı gece söner. Baykuş Dedektif’in elinde yalnızca bir tüy ve yarım bir not vardır.' },
  { slug: 'ayi-ile-bal-kavanozu', title: 'Ayı ile Bal Kavanozu', author: 'Deniz Örnek', artist: 'Can Örnek', age: '0-3', kind: 'Resimli Kitap', price: 140, stock: 'yok', pages: 28, ton: T.green, forza: 'green', isbn: '000-000-0000-00-7', desc: 'Paylaşmak bazen bir kavanoz baldan, bazen de son kaşıktan vazgeçmektir.' },
  { slug: 'deniz-fenerinin-sirri', title: 'Deniz Fenerinin Sırrı', author: 'Selin Örnek', artist: 'Deniz Örnek', age: '9-12', kind: 'Roman', price: 220, old: 290, stock: 'var', pages: 192, ton: T.coral, forza: 'coral', isbn: '000-000-0000-00-8', desc: 'Kimsenin yaşamadığı fenerde her gece ışık yanar. Yaz tatili, dört arkadaş için bir sırra dönüşür.' },
];
export const seri = [
  { slug: 'vakvak-ormanda', title: 'Vakvak Ormanda', ton: T.green, no: 2 }, { slug: 'vakvak-denizde', title: 'Vakvak Denizde', ton: T.night, no: 3 }, { slug: 'vakvak-gokyuzunde', title: 'Vakvak Gökyüzünde', ton: T.coral, no: 4 },
];
export const kisiler = [
  { ad: 'Elif Örnek', is: 'Yazar', img: 'kisi1', soz: 'Önce ördeği duydum, sonra yazdım.', n: 2 }, { ad: 'Kerem Örnek', is: 'Yazar', img: 'kisi2', soz: 'İyi bir dedektif çok soru sorar.', n: 1 }, { ad: 'Ada Örnek', is: 'Çizer', img: 'kisi3', soz: 'Kırmızı hep önce biter.', n: 3 },
  { ad: 'Selin Örnek', is: 'Yazar', img: 'kisi4', soz: 'Ay Dede gerçekten horluyor.', n: 2 }, { ad: 'Can Örnek', is: 'Çizer', img: 'kisi5', soz: 'Her kitaba bir salyangoz saklarım.', n: 3 }, { ad: 'Deniz Örnek', is: 'Yazar ve çizer', img: 'kisi6', soz: 'Tilkiler atkı takmalı.', n: 4 },
];
export const yazilar = [
  { img: 'uyku', tur: 'Ebeveynlere', baslik: 'Uykudan önce on dakika: okuma alışkanlığı nasıl başlar?', ozet: 'Her gece aynı saatte, aynı köşede. Küçük bir ritüelin büyük etkisi.', sure: '4 dakika' },
  { img: 'resim', tur: 'Kitapların mutfağı', baslik: 'Bir tilkinin atkısı kaç kez çizilir?', ozet: 'İlk eskizden baskıya bir resimli kitabın yolculuğu.', sure: '6 dakika' },
  { img: 'yolculuk', tur: 'Etkinlik', baslik: 'Evde kâğıttan kayık, sonra kocaman bir deniz', ozet: 'Kitabı bitirdikten sonra birlikte yapılacak beş şey.', sure: '3 dakika' },
];
export const hikaye = {
  tr: ['Göletin kıyısında, sazların arasında küçük sarı bir ördek yaşardı.', 'Adı Vakvak’tı. Her şeyi merak ederdi ama gölün öbür ucuna hiç gitmemişti.', 'Bir gece gökten parlak bir şey düştü. “Ay suya mı düştü?” dedi Vakvak.', 'Korkuyordu. Ama merakı, korkusundan birazcık daha büyüktü.', 'Yolda tilkiye rastladı. “Nereye böyle?” diye sordu tilki.', '“Ay’ı kurtarmaya!” dedi Vakvak. “Öyleyse ben de geliyorum,” dedi ayı.', 'Kâğıttan bir kayık yaptılar. Rüzgâr hafif, yürekleri kocamandı.', 'Gölün ortasında kocaman bir gölge belirdi. Vakvak derin bir nefes aldı…'],
  en: ['At the edge of the pond, among the reeds, lived a little yellow duck.', 'His name was Quackers. He was curious about everything, but he had never crossed the pond.', 'One night something bright fell from the sky. “Did the moon fall in?” said Quackers.', 'He was scared. But his curiosity was just a little bit bigger than his fear.', 'On the way he met the fox. “Where are you off to?” asked the fox.', '“To rescue the moon!” said Quackers. “Then I am coming too,” said the bear.', 'They built a paper boat. The wind was light and their hearts were huge.', 'A huge shadow rose in the middle of the pond. Quackers took a deep breath…'],
};
export const find = (slug) => books.find((b) => b.slug === slug) || books[0];
export const tl = (n) => n.toLocaleString('tr-TR') + ' TL';
