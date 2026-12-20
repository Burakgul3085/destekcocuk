import { shell, motionOn, kart, kesikler, kontur, $, $$ } from './ui.js';
import { books, find, tl } from './veri.js';

let viewer = null; shell({ onMotion: (on) => viewer?.setMotion(on) });
const b = find(new URLSearchParams(location.search).get('k')), sayfali = !!b.en;
// Her dil baskısının kendi adı, kapağı, fiyatı, ISBN'i ve bağlantısı olur
const baskilar = [{ lang: 'Türkçe', kod: 'tr', ...b }, ...(b.en ? [{ lang: 'İngilizce', kod: 'en', pages: b.pages, ...b.en }] : [])];
const al = { var: ['Destek Dükkan’dan satın al', 'Satın al'], on: ['Destek Dükkan’dan ön sipariş ver', 'Ön sipariş ver'], yok: ['Tükendi', 'Tükendi'] };
document.documentElement.style.setProperty('--ton', b.ton[2]);

$('main').innerHTML = `
  <div class="oyun">
    <div class="zemin">${kontur([b.ton[2], b.ton[1], b.ton[0], '#FFF9E8'], b.slug.length)}</div>
    <section class="inceleme" aria-label="Kitabı inceleyin">
      <div class="masa"><div class="bekleyen"><img class="bekle" src="/kapak/${b.slug}.webp" alt="" width="900" height="1200" decoding="sync" fetchpriority="high"></div><canvas tabindex="0" role="img" aria-label="${b.title} kitabının üç boyutlu görünümü"></canvas><p class="ipucu">Kitabı tutup çevirin${sayfali ? ', açmak için dokunun' : ''}</p></div>
      <div class="kumanda">
        ${sayfali ? `<button type="button" class="dugme ac">Kitabı aç</button>
        <span class="cevir" hidden><button type="button" class="yon geri" aria-label="Önceki sayfa"><svg viewBox="0 0 24 24"><path d="M15 5l-7 7 7 7"/></svg></button><output class="sayfa" aria-live="polite"></output><button type="button" class="yon ileri" aria-label="Sonraki sayfa"><svg viewBox="0 0 24 24"><path d="M9 5l7 7-7 7"/></svg></button></span>` : ''}
        <button type="button" class="kucuk arka">Arkasını çevir</button>
        ${sayfali ? '<button type="button" class="kucuk kapat" hidden>Kitabı kapat</button><button type="button" class="kucuk ses" aria-pressed="false">Ses kapalı</button>' : ''}
        <button type="button" class="kucuk buyut" aria-pressed="false">Büyüt</button>
      </div>
    </section>
    <section class="kunye">
      <p class="yol"><a href="/">Ana sayfa</a> / <a href="/#yeni">Kitaplar</a></p>
      <h1></h1>
      <p class="kisi">Yazan <b>${b.author}</b>${b.artist ? `, çizen <b>${b.artist}</b>` : ''}</p>
      ${baskilar.length > 1 ? `<div class="baski" role="group" aria-label="Baskı dili">${baskilar.map((e, i) => `<button type="button" data-b="${i}">${e.lang}</button>`).join('')}</div>` : ''}
      <div class="alis"><p class="fiyat"></p><a class="dugme al" target="_blank" rel="noopener"></a><p class="dip">Fiyatlar Destek Dükkan satış fiyatıdır. Ödeme Destek Dükkan’da yapılır.</p></div>
      <p class="tanitim"></p>
      <dl></dl>
    </section>
  </div>
  <section class="benzer"><div class="kesik" data-renk="blog"></div><h2>Bunları da sevebilir</h2><ul class="kitaplar"></ul></section>
  <div class="altbar"><span class="fiyat"></span><a class="dugme al" target="_blank" rel="noopener"></a></div>`;
kesikler(); $('.benzer .kesik path').setAttribute('fill', b.ton[1]); $('.benzer .kesik path:nth-child(2)').setAttribute('fill', b.ton[0]);
$('.benzer .kitaplar').innerHTML = books.filter((o) => o !== b).sort((x, y) => (y.age === b.age) - (x.age === b.age)).slice(0, 4).map(kart).join('');

let ed = 0;
function bilgi() {
  const e = baskilar[ed], yok = e.stock === 'yok'; document.title = `${e.title} – Destek Çocuk`; $('h1').textContent = e.title; $('.tanitim').textContent = e.desc; $('.tanitim').lang = $('h1').lang = e.kod;
  $$('.alis .fiyat, .altbar .fiyat').forEach((p) => { p.innerHTML = `<b>${tl(e.price)}</b>${e.old ? `<s>${tl(e.old)}</s>` : ''}`; });
  $$('.al').forEach((a) => { a.textContent = al[e.stock][a.closest('.altbar') ? 1 : 0]; if (yok) { a.removeAttribute('href'); a.setAttribute('aria-disabled', 'true'); } else { a.href = 'https://destekdukkan.com/'; a.removeAttribute('aria-disabled'); } });
  // Boş alanlar listeye girmez
  $('dl').innerHTML = Object.entries({ 'Yaş': b.age + ' yaş', 'Tür': b.kind, 'Dil': e.lang, 'Sayfa': e.pages, 'Çevirmen': '', 'ISBN': e.isbn }).filter(([, v]) => v).map(([k, v]) => `<div><dt>${k}</dt><dd>${v}</dd></div>`).join('');
  $$('.baski button').forEach((x, i) => x.setAttribute('aria-pressed', String(i === ed)));
}
bilgi(); $$('.baski button').forEach((x) => x.addEventListener('click', () => { if (+x.dataset.b === ed) return; ed = +x.dataset.b; bilgi(); viewer?.kur(baskilar[ed].kod); }));

const big = (v) => { const x = $('.buyut'); document.body.classList.toggle('buyuk', v); if (x) { x.textContent = v ? 'Küçült' : 'Büyüt'; x.setAttribute('aria-pressed', String(v)); } };
$('.buyut').addEventListener('click', () => big(!document.body.classList.contains('buyuk'))); addEventListener('keydown', (e) => e.key === 'Escape' && big(false));
(async () => {
  const gl = (() => { try { return !!document.createElement('canvas').getContext('webgl2'); } catch { return false; } })();
  if (gl) { const { onizleme } = await import('./onizleme.js'); viewer = await onizleme($('.oyun'), b); viewer.setMotion(motionOn()); window.__viewer = viewer; } else { $('.masa').innerHTML = `<img class="duz" src="/kapak/${b.slug}.webp" alt="${b.title} kapağı">`; $('.kumanda').remove(); }
})();
