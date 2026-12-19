// İki sayfada ortak parçalar: üst menü, arama, alt bilgi, hareket ayarı, kitap kartı, kâğıt kenarlar
import '@fontsource-variable/grandstander'; import '@fontsource/andika/400.css'; import '@fontsource/andika/700.css';
import './style.css';
import { duckFlat, wrap, ridge, blob, T } from './art.js';
import { books, tl } from './veri.js';

const duckSvg = wrap(duckFlat()).replace('<svg', '<svg aria-hidden="true"'), KEY = 'hareket';
const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
export const motionOn = () => { let v = null; try { v = localStorage.getItem(KEY); } catch { /* özel pencere */ } return v === null ? !reduced : v === '1'; };
export const $ = (s, r = document) => r.querySelector(s), $$ = (s, r = document) => [...r.querySelectorAll(s)];

export function toast(msg) {
  const t = $('.not') || document.body.appendChild(Object.assign(document.createElement('div'), { className: 'not' })); t.setAttribute('role', 'status');
  t.textContent = msg; t.classList.add('acik'); clearTimeout(toast.t); toast.t = setTimeout(() => t.classList.remove('acik'), 3600);
}

/* ---- kitap kartı ---- */
const etiket = { var: '', on: 'Ön siparişte', yok: 'Tükendi' };
export const kart = (b) => `
  <li data-yas="${b.age}" style="view-transition-name:k-${b.slug}"><a href="/kitap.html?k=${b.slug}" style="--sirt:${b.ton[4]}">
    <span class="k3"><span class="govde"><span class="on"><img src="/kapak/${b.slug}.webp" alt="" width="900" height="1200" loading="lazy" decoding="async"></span><span class="sirt"><i>${b.title}</i></span><span class="kenar"></span><span class="ustk"></span></span></span>
    <span class="bilgi"><strong>${b.title}</strong><span>${b.author}</span><span class="fiyat"><b>${tl(b.price)}</b>${b.old ? `<s>${tl(b.old)}</s>` : ''}</span><span class="etk">${b.age} yaş${etiket[b.stock] ? ` · <em>${etiket[b.stock]}</em>` : ''}</span></span>
  </a></li>`;

/* ---- kâğıt kesik kenar: bölümler birbirinin üstüne katman katman biner ---- */
const kenarlar = { raf: ['#FFD95C', '#FFC72E', '#FFB900'], seri: ['#3DA5B8', '#1F7A94', '#135871'], icine: ['#80CDD2', '#C5EAE7', '#E6F5F2'], kisiler: ['#5670B7', '#364B86', '#1D2B5C'], blog: ['#8FA3DB', '#DCE5F5', '#FFFFFF'], toplu: ['#FFE3D3', '#FFC9B2', '#FFB99D'], bulten: ['#C5EAE7', '#80CDD2', '#3DA5B8'] };
export function kesikler() {
  $$('.kesik').forEach((k, n) => { const c = kenarlar[k.dataset.renk]; k.innerHTML = `<svg viewBox="0 0 1600 220" preserveAspectRatio="none" aria-hidden="true">${c.map((f, i) => `<path d="${ridge(1600, 320, 66 + i * 52, 46 - i * 8, 20 + n * 7 + i * 3, 3 + i)}" fill="${f}"/>`).join('')}</svg>`; });
}
// İç içe kâğıt halkalar: kitap sayfasının zemini
export const kontur = (c, seed = 3) => `<svg viewBox="0 0 1600 1000" preserveAspectRatio="xMidYMid slice" aria-hidden="true"><rect width="1600" height="1000" fill="${c[0]}"/>${c.slice(1).map((f, i) => `<path d="${blob(560, 520, 900 - i * 170, 640 - i * 125, { seed: seed + i * 2, n: 16, amp: .08 })}" fill="${f}"/>`).join('')}</svg>`;

/* ---- kaydırdıkça ilerleyen parçalar: --p 0'dan 1'e ---- */
export function ilerleme() {
  const el = $$('[data-ilerle]'); let bek = false;
  const f = () => { bek = false; for (const e of el) { const r = e.getBoundingClientRect(), p = motionOn() ? Math.min(1, Math.max(0, (innerHeight * .98 - r.top) / (innerHeight * .55 + r.height * .3))) : 1; e.style.setProperty('--p', p.toFixed(3)); } };
  addEventListener('scroll', () => { if (!bek) { bek = true; requestAnimationFrame(f); } }, { passive: true }); addEventListener('resize', f); f(); return f;
}
export function gorunce(sel) { const io = new IntersectionObserver((l) => l.forEach((e) => { if (e.isIntersecting) { e.target.classList.add('gor'); io.unobserve(e.target); } }), { threshold: .35 }); $$(sel).forEach((e) => io.observe(e)); }

const menu = [['Kitaplar', '/#yeni'], ['Seriler', '/#seri'], ['Yazarlar', '/#kisiler'], ['Blog', '/#blog'], ['Toplu Alım', '/#toplu'], ['İletişim', null]];
const markalar = ['Destek Yayınları', 'Kara Karga', 'Beyaz Baykuş', 'Genç Destek', 'Athica', 'Nox'];
export function shell({ onMotion = () => {} } = {}) {
  const kok = document.documentElement; kok.classList.toggle('hareketsiz', !motionOn());
  const link = ([m, h]) => `<a href="${h || '#'}" ${h ? '' : `data-sonra="${m}"`}>${m}</a>`;
  $('header').innerHTML = `
    <a class="logo" href="/" aria-label="Destek Çocuk ana sayfa">${duckSvg}<span><b>DESTEK</b><i>çocuk</i></span></a>
    <nav id="menu" aria-label="Ana menü">${menu.map(link).join('')}</nav>
    <div class="arac">
      <button type="button" class="ara" aria-label="Kitap ara"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10.500 4a6.500 6.500 0 1 0 0 13a6.500 6.500 0 1 0 0-13M15.500 15.500L20 20"/></svg></button>
      <button type="button" class="dil" data-sonra="İngilizce sayfalar" aria-label="English">EN</button>
      <button type="button" class="hareket" aria-pressed="${!motionOn()}"><svg viewBox="0 0 24 24" aria-hidden="true"><path class="dur" d="M8 5v14M16 5v14"/><path class="oyna" d="M8 5l11 7-11 7z"/></svg></button>
      <button type="button" class="menuac" aria-expanded="false" aria-controls="menu"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg><span class="gizli">Menü</span></button>
    </div>`;
  const hb = $('.hareket'), yaz = () => { const on = motionOn(); hb.title = on ? 'Hareketi durdur' : 'Hareketi başlat'; hb.setAttribute('aria-label', hb.title); hb.setAttribute('aria-pressed', String(!on)); };
  yaz(); hb.addEventListener('click', () => { const on = !motionOn(); try { localStorage.setItem(KEY, on ? '1' : '0'); } catch { /* özel pencere */ } kok.classList.toggle('hareketsiz', !on); yaz(); onMotion(on); dispatchEvent(new Event('resize')); });
  const mb = $('.menuac'), setM = (o) => { document.body.classList.toggle('menu-acik', o); mb.setAttribute('aria-expanded', String(o)); };
  mb.addEventListener('click', () => setM(!document.body.classList.contains('menu-acik'))); addEventListener('keydown', (e) => e.key === 'Escape' && setM(false));

  /* arama: örnek kitaplar içinde gerçekten arar */
  const d = document.body.appendChild(document.createElement('dialog')); d.className = 'arama'; d.setAttribute('aria-label', 'Kitap ara');
  d.innerHTML = `<form method="dialog"><label class="gizli" for="q">Kitap, yazar ya da yaş yazın</label><input id="q" type="search" placeholder="Kitap, yazar ya da yaş yazın" autocomplete="off"><button class="kucuk">Kapat</button></form><ul></ul><p hidden>Bu aramaya uyan kitap yok. Başka bir kelime deneyin.</p>`;
  const sade = (s) => s.toLocaleLowerCase('tr').normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/ı/g, 'i');
  const bul = () => { const q = sade($('#q').value.trim()), l = books.filter((b) => sade(`${b.title} ${b.author} ${b.artist} ${b.age} yaş ${b.kind}`).includes(q)); $('ul', d).innerHTML = l.map((b) => `<li><a href="/kitap.html?k=${b.slug}"><img src="/kapak/${b.slug}.webp" alt="" width="54" height="72"><span><strong>${b.title}</strong>${b.author} · ${b.age} yaş</span><b>${tl(b.price)}</b></a></li>`).join(''); $('p', d).hidden = l.length > 0; };
  $('#q').addEventListener('input', bul); $('form', d).addEventListener('keydown', (e) => { if (e.key === 'Escape') { e.preventDefault(); d.close(); } if (e.key === 'Enter' && e.target.id === 'q') { e.preventDefault(); $('ul a', d)?.click(); } });
  $('.ara').addEventListener('click', () => { setM(false); $('#q').value = ''; bul(); d.showModal(); $('#q').focus(); }); d.addEventListener('click', (e) => { if (e.target === d) d.close(); });

  $('footer').innerHTML = `
    <div class="dalgalar" aria-hidden="true">${[T.teal[3], T.teal[4]].map((f, i) => `<svg viewBox="0 0 1600 120" preserveAspectRatio="none"><path d="${ridge(1600, 122, 48 + i * 26, 24, 5 + i * 4, 7)}" fill="${f}"/></svg>`).join(`<div class="yuzen">${duckSvg}</div>`)}</div>
    <div class="alt">
      <div class="altlogo"><p class="slogan">Küçük kalpler için büyük hikâyeler</p><p>Destek Çocuk, bir Destek Medya Grubu markasıdır.</p></div>
      <nav aria-label="Alt menü">${menu.map(link).join('')}</nav>
      <div><p class="altbaslik">Grubun diğer markaları</p><p class="markalar">${markalar.map((m) => `<span>${m}</span>`).join('')}</p></div>
      <p class="uyari">Bu bir tasarım denemesidir. Kitaplar, kişiler, yazılar ve fiyatlar örnektir.</p>
    </div>`;
  document.addEventListener('click', (e) => { const a = e.target.closest('[data-sonra]'); if (a) { e.preventDefault(); setM(false); toast(`${a.dataset.sonra} sonraki adımlarda yapılacak.`); } else if (e.target.closest('#menu a')) setM(false); });
}
