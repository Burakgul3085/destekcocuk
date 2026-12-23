// Kitap sayfası: baskı değiştirme, 3D inceleme, sayfa çevirme, ses
import { $, $$, motionOn, json } from './ortak.js';

const { secili, baskilar, metin } = json('kitap-veri'), kutu = $('.inceleme'), tuval = $('.masa canvas'), kumanda = $('.kumanda'), stil = getComputedStyle(document.documentElement);
let no = kutu.dataset.secili ?? secili, v = null, sira = 0, acik = false, ac = null, arkada = false; const b = () => baskilar[no], kucukEkran = innerWidth < 760, govde = document.body;
// Simgeli düğmede yazı, simgenin yanındaki etikettedir
const etiket = (e, yazi) => { ($('span', e) ?? e).textContent = yazi; };
const dugme = (s) => $(s, kumanda), goster = (s, x) => { const e = dugme(s); if (e) e.hidden = !x; };

/* ---- sayfa sesi dosyasız üretilir, başta kapalıdır ---- */
function ses(tur) {
  if (!acik || !ac) return; const n = ac.sampleRate * (tur === 'kapak' ? .3 : .38) | 0, buf = ac.createBuffer(1, n, ac.sampleRate), d = buf.getChannelData(0);
  for (let i = 0; i < n; i++) { const t = i / n; d[i] = (Math.random() * 2 - 1) * Math.sin(Math.PI * t) ** 2 * (.5 + .5 * Math.sin(t * 34 + Math.random())); }
  const s = ac.createBufferSource(), f = ac.createBiquadFilter(), g = ac.createGain(); s.buffer = buf; f.type = 'bandpass'; f.Q.value = .7; f.frequency.setValueAtTime(tur === 'kapak' ? 500 : 1800, ac.currentTime); f.frequency.linearRampToValueAtTime(tur === 'kapak' ? 250 : 3600, ac.currentTime + .3); g.gain.value = .22; s.connect(f).connect(g).connect(ac.destination); s.start();
}

/* ---- baskı değiştirme: her baskının adı, fiyatı, kapağı ve sayfaları kendine ait ---- */
$$('[data-baski]').forEach((a) => a.addEventListener('click', (e) => {
  if (e.ctrlKey || e.metaKey || e.shiftKey) return; e.preventDefault(); const id = +a.dataset.baski; if (id === +no) return; no = id;
  $$('[data-baski]').forEach((x) => x === a ? x.setAttribute('aria-current', 'true') : x.removeAttribute('aria-current'));
  $$('[data-bilgi]').forEach((x) => { x.hidden = +x.dataset.bilgi !== id; if (!x.hidden && x.dataset.baslik) document.title = document.title.replace(/^.*(?= – )/, () => x.dataset.baslik); });
  b().ton.forEach((c, i) => govde.style.setProperty(`--t${i}`, c)); history.replaceState(null, '', a.href); duzKapak(); kur();
}));
// Set sayfası: masadaki başka bir kitap ele alındı
kutu.addEventListener('sec', (e) => { no = e.detail; duzKapak(); duzOku.ciz?.(); kur(); });
function duzKapak() {
  const k = $('.duz'), e = b(); k.style.setProperty('--or', e.oran);
  if (e.on) k.replaceChildren(Object.assign(new Image(), { src: e.onKucuk, alt: '' })); else { const s = document.createElement('span'); s.className = 'kapaksiz'; s.textContent = e.ad; k.replaceChildren(s); }
}

/* ---- dosyası olmayan yüzler çizilir ---- */
const resim = (src) => new Promise((ok, hata) => { const i = new Image(); i.onload = () => ok(i); i.onerror = () => hata(new Error(`Yüklenemedi: ${src}`)); i.src = src; });
const tuvalYap = (w, h, renk, ciz) => { const c = document.createElement('canvas'); c.width = w; c.height = h; const x = c.getContext('2d'); x.fillStyle = renk; x.fillRect(0, 0, w, h); ciz?.(x); return c; };
const font = (px, ad = '--baslik') => `800 ${px}px ${stil.getPropertyValue(ad)}`;
function yaziSar(x, yazi, en, px) { x.font = font(px); const out = []; let s = ''; for (const k of yazi.split(/\s+/)) { const t = s ? `${s} ${k}` : k; if (x.measureText(t).width > en && s) { out.push(s); s = k; } else s = t; } out.push(s); return out; }
function ortala(x, yazi, w, h, px, renk) { let l = yaziSar(x, yazi, w * .78, px); while ((l.length * px * 1.15 > h * .6 || l.some((s) => x.measureText(s).width > w * .86)) && px > 18) { px *= .9; l = yaziSar(x, yazi, w * .78, px); } x.fillStyle = renk; x.textAlign = 'center'; x.textBaseline = 'middle'; l.forEach((s, i) => x.fillText(s, w / 2, h / 2 + (i - (l.length - 1) / 2) * px * 1.15)); return h / 2 + l.length * px * .6; }
const cizimler = (e) => {
  const H = 1024, W = Math.round(H * e.oran), [t0, t1, , t3, t4] = e.ton, sert = e.cilt !== 'paperback' && e.cilt !== 'board';
  return {
    kapak: () => tuvalYap(W, H, t3, (x) => ortala(x, e.ad, W, H, 110, '#fff')),
    arka: () => tuvalYap(W, H, t3),
    sirt: (oran) => { const g = Math.max(24, Math.round(H * oran)); return tuvalYap(g, H, t4, (x) => { if (g < 34) return; x.translate(g / 2, H / 2); x.rotate(Math.PI / 2); let px = Math.min(g * .56, 60); x.font = font(px); const w = x.measureText(e.ad).width; if (w > H * .86) { px *= H * .86 / w; x.font = font(px); } x.fillStyle = '#fff'; x.textAlign = 'center'; x.textBaseline = 'middle'; x.fillText(e.ad, 0, 0); }); },
    icKapak: () => tuvalYap(512, Math.round(512 / e.oran), sert ? t1 : '#FBFAF6', (x) => { if (!sert) return; x.fillStyle = t0; for (let j = 0; j < 26; j++) for (let i = 0; i < 12; i++) { x.beginPath(); x.ellipse(i * 48 + (j % 2) * 24, j * 34 + 12, 9, 6, .3, 0, 7); x.fill(); } }),
    son: () => tuvalYap(W, H, t0, (x) => { const alt = ortala(x, metin.son, W, H, 84, t4); x.font = `400 38px ${stil.getPropertyValue('--metin')}`; x.fillText(metin.son_alt, W / 2, alt + 44, W * .86); }),
  };
};

/* ---- serinin rafı: bakılan kitap görünür yerde dursun ---- */
const simdi = $('.seriraf .simdi'), raf = simdi?.parentElement; if (raf) raf.scrollLeft = simdi.offsetLeft - (raf.clientWidth - simdi.offsetWidth) / 2;

/* ---- düğmelerin durumu ---- */
function durum(st) {
  const s = b().sayfalar.length, o = st.open > .02, l = st.page * 2; goster('.ac', s && !o); goster('.cevir', s && o); goster('.kapat', s && o); goster('.arka', !o); goster('.ses', s > 0); goster('.buyutec', s && o); if (!s || !o) buyutec(false);
  $('.sayfa').textContent = `${[l, l + 1].filter((n) => n > 0 && n <= s).join('-') || s} / ${s}`; $('.ileri').disabled = st.page >= st.n - 1;
  if (o && arkada) { arkada = false; arkaYaz(); }
  kutu.dispatchEvent(new CustomEvent('kitap')); // çevresindeki sahne (okuma.js) sayfayı izler
}
const arkaYaz = () => { etiket(dugme('.arka'), arkada ? metin.on : metin.arka); };

async function kur() {
  if (!v) return; const n = ++sira, e = b(), c = cizimler(e); kutu.classList.add('yukleniyor');
  try {
    await Promise.all([document.fonts.load(font(40), e.ad), document.fonts.load(font(40, '--metin'))]).catch(() => {});
    const boy = (x) => kucukEkran ? e[`${x}Kucuk`] : e[x], [on, arka, sirt] = await Promise.all([e.on ? resim(boy('on')) : c.kapak(), e.arka ? resim(boy('arka')) : c.arka(), e.sirt ? resim(e.sirt) : null]); if (n !== sira) return;
    const sayfalar = e.sayfalar.map((s) => kucukEkran ? s.k : s.b); if (sayfalar.length) { if (sayfalar.length % 2) sayfalar.push(c.icKapak()); sayfalar.push(c.son()); }
    v.build({ front: on, back: arka, spine: sirt, spineDraw: c.sirt, color: e.ton[4], endp: c.icKapak(), pages: sayfalar, ratio: e.oran, heightMm: e.boyMm, thickMm: e.kalinMm, pageCount: e.sayfa, binding: e.cilt });
    arkada = false; arkaYaz(); kumanda.hidden = false;
    // İlk açılışta 3D kitap, düz kapağın üstüne birebir oturur; göz geçişi değil kitabın eğilişini görür
    const ilk = !kutu.classList.contains('hazir'), eg = ilk ? v.giris($('.duz').firstElementChild.getBoundingClientRect(), govde.classList.contains('detay') ? .55 : 0) : null; kutu.classList.add('hazir'); kutu.dispatchEvent(new CustomEvent('hazir')); if (ilk) setTimeout(() => { eg(); ipucu(); }, motionOn() ? 240 : 0); else ipucu();
  } catch (h) { console.error(h); if (n === sira) { kutu.classList.remove('hazir'); kumanda.hidden = true; } } finally { if (n === sira) kutu.classList.remove('yukleniyor'); }
}
const ip = $('.ipucu'); function ipucu() { ip.textContent = b().sayfalar.length ? metin.ipucu_ac : metin.ipucu; ip.hidden = false; }

/* ---- büyüteç: ilk istenişte yüklenir ---- */
let mr = null, isteniyor = false;
async function buyutec(on) {
  isteniyor = on; const d = dugme('.buyutec'); d?.setAttribute('aria-pressed', String(on)); if (!on) return mr?.ac(false);
  try { mr ??= (await import('./mercek.js')).mercek({ masa: $('.masa'), kitap: () => v, sayfa: (i) => b().sayfalar[i]?.b }); if (isteniyor) mr.ac(true); } catch (h) { console.error(h); isteniyor = false; d?.setAttribute('aria-pressed', 'false'); }
}
dugme('.buyutec').addEventListener('click', () => buyutec(!isteniyor));

/* ---- büyütme ---- */
const buyut = (x) => { const d = dugme('.buyut'); govde.classList.toggle('buyuk', x); etiket(d, x ? metin.kucult : metin.buyut); d.setAttribute('aria-pressed', String(x)); kutu.dispatchEvent(new CustomEvent('buyut')); };
dugme('.buyut').addEventListener('click', () => buyut(!govde.classList.contains('buyuk')));
addEventListener('keydown', (e) => {
  if (e.key === 'Escape') { if (isteniyor) return buyutec(false); buyut(false); }
  const ok = e.shiftKey && isteniyor && kutu.contains(document.activeElement) && { ArrowRight: [1, 0], ArrowLeft: [-1, 0], ArrowUp: [0, -1], ArrowDown: [0, 1] }[e.key]; if (ok) { e.preventDefault(); return mr?.kaydir(ok[0] * 30, ok[1] * 30); }
  if (!v || !b().sayfalar.length || !(kutu.contains(document.activeElement) || govde.classList.contains('buyuk'))) return;
  if (e.key === 'ArrowRight') v.turn(1); if (e.key === 'ArrowLeft') v.turn(-1); if (e.key === 'Enter' && document.activeElement === tuval) v.setOpen(!v.state.open);
});
dugme('.ac').addEventListener('click', () => { v.setOpen(true); $('.ileri').focus({ preventScroll: true }); });
dugme('.kapat').addEventListener('click', () => { v.setOpen(false); dugme('.ac').hidden = false; dugme('.ac').focus({ preventScroll: true }); });
$('.geri').addEventListener('click', () => v.turn(-1)); $('.ileri').addEventListener('click', () => v.turn(1));
dugme('.arka').addEventListener('click', () => { arkada = v.showBack(); arkaYaz(); });
dugme('.ses').addEventListener('click', (e) => { acik = !acik; if (acik) { ac ??= new AudioContext(); ac.resume(); ses('sayfa'); } etiket(e.currentTarget, acik ? metin.ses_acik : metin.ses_kapali); e.currentTarget.setAttribute('aria-pressed', String(acik)); });
addEventListener('hareket', (e) => v?.setMotion(e.detail));

/* ---- kitabın içinden: dokunulan sayfa 3D kitapta açılır ---- */
$$('[data-yaprak]').forEach((d) => d.addEventListener('click', () => {
  const k = +d.dataset.yaprak; scrollTo({ top: Math.max(0, scrollY + kutu.getBoundingClientRect().top - ($('.ust')?.offsetHeight ?? 0) - 12), behavior: motionOn() ? 'smooth' : 'instant' });
  if (kutu.classList.contains('duzgor')) { const a = dugme('.ac'); if (!a.hidden) a.click(); $$('.serit img')[Math.max(0, k * 2 - 1)]?.scrollIntoView({ inline: 'center', block: 'nearest' }); return; }
  const ac = () => { v.sayfaya(k); tuval.focus({ preventScroll: true }); }; if (kutu.classList.contains('hazir')) ac(); else kutu.addEventListener('hazir', () => setTimeout(ac, 300), { once: true });
}));

/* ---- 3D açılamayan cihazda kapak düz durur, sayfalar yana kaydırılarak okunur ---- */
function duzOku() {
  kutu.classList.add('duzgor');
  const ciz = () => { $('.serit')?.remove(); const s = b().sayfalar; goster('.ac', s.length > 0); goster('.kapat', false); kumanda.hidden = !s.length; $('.duz').hidden = false; };
  for (const s of ['.arka', '.ses', '.buyut', '.cevir']) dugme(s)?.replaceWith(dugme(s).cloneNode(true)), goster(s, false);
  const a = dugme('.ac').cloneNode(true), k = dugme('.kapat').cloneNode(true); dugme('.ac').replaceWith(a); dugme('.kapat').replaceWith(k);
  a.addEventListener('click', () => { const d = document.createElement('div'); d.className = 'serit'; d.tabIndex = 0; d.append(...b().sayfalar.map((s, i) => Object.assign(new Image(), { src: s.k, loading: i > 2 ? 'lazy' : 'eager', alt: `${i + 1} / ${b().sayfalar.length}` }))); $('.masa').append(d); $('.duz').hidden = true; a.hidden = true; k.hidden = false; k.focus({ preventScroll: true }); });
  k.addEventListener('click', () => { ciz(); a.focus({ preventScroll: true }); }); ciz(); duzOku.ciz = ciz; $$('[data-baski]').forEach((x) => x.addEventListener('click', () => setTimeout(ciz)));
}

const gl = tuval && (() => { try { return !!document.createElement('canvas').getContext('webgl2'); } catch { return false; } })();
if (gl) import('./viewer.js').then(({ createViewer }) => { v = createViewer(tuval, { motion: motionOn(), small: kucukEkran, onChange: durum, onHint: () => ip.classList.add('gitti'), sound: ses }); window.__kitap = kutu.kitap = v; return kur(); }).catch((h) => { console.error(h); duzOku(); });
else { tuval?.remove(); duzOku(); }
