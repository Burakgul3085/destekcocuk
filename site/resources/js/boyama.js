// Boyama masası: dokunma, boya kutusu, renkler, sayılarla boyama ve kendiliğinden kayıt. Boyayı süren motor boya-motor.js'dedir.
import { $, $$, json, motionOn, uc3 } from './ortak.js';
import { createMotor, ARACLAR } from './boya-motor.js';
import { damgaDokusu } from './boya-gl.js';
import * as R from './boya-renk.js';
import * as K from './boya-kayit.js';

const veri = json('boyama-veri'), m = veri.metin, atolye = $('[data-atolye]'), masa = $('.atmasa'), sayilar = $('.atsayilar'), imlec = $('.atimlec'), kok = document.documentElement; let tuval = $('.atkagit');
const dug = (ad) => $(`[data-is="${ad}"]`, atolye), sinir = (x, a, b) => Math.max(a, Math.min(b, x)), bekle = (ms) => new Promise((r) => setTimeout(r, ms));
const hafiza = (ad, v) => { try { if (v === undefined) return JSON.parse(localStorage.getItem(`boyama-${ad}`)); localStorage.setItem(`boyama-${ad}`, JSON.stringify(v)); } catch { /* özel pencere */ } return null; };

/* ---- söylenenler ---- */
const soyle_ = $('.atsoyle'); let soyleT = 0; const soyle = (s, ms = 2200) => { soyle_.textContent = s; soyle_.classList.add('var'); clearTimeout(soyleT); soyleT = setTimeout(() => soyle_.classList.remove('var'), ms); };

/* ---- motor ---- */
let motor = null, dosya = null, hafif = (navigator.deviceMemory ?? 8) <= 3 || (navigator.hardwareConcurrency ?? 8) <= 3, kayip = 0, kip = 'serbest';
const resimAl = async (u, o) => { const c = await fetch(u); if (!c.ok) throw new Error(`${c.status} ${u}`); const b = await c.blob(); try { return await createImageBitmap(b, o); } catch { return createImageBitmap(b); } };
async function motorKur() {
  const eski = kayitta?.k; if (eski) hafif = !!eski.hafif;
  motor = await createMotor(tuval, { ...dosya, alanlar: veri.alanlar, hafif, onDegis: degisti, onKayip: async () => {
    if (++kayip > 3) return soyle(m.hata, 9000); soyle(m.kayip, 4000); motor = null; const y = tuval.cloneNode(); tuval.replaceWith(y); tuval = y; dinle(); await bekle(400); try { await motorKur(); gorunum(false); } catch (h) { console.error(h); soyle(m.hata, 9000); }
  } });
  if (eski) motor.yukle(eski); araclaUygula(); isikIste(); degisti(true);
}

/* ---- kendiliğinden kayıt ---- */
let kayitta = null, kayitT = 0, sonKayit = performance.now(), degisik = false, kayitOlmuyor = false, suruyor = null;
const bosMu = () => !motor || motor.bos || !!motor.sonIs?.sil;
function degisti(ilk = false) {
  if (!motor) return; dug('geri').disabled = !motor.geriVar; dug('yinele').disabled = !motor.ileriVar; if (kip === 'sayi') sayiDurum();
  if (ilk === true || motor.filmde) return; degisik = true; clearTimeout(kayitT); kayitT = setTimeout(sakla, performance.now() - sonKayit > 15000 ? 60 : 2200);
}
async function sakla() {
  if (!motor || !degisik || motor.filmde) return; if (suruyor) return suruyor; if (motor.boyaniyor || motor.islak) { clearTimeout(kayitT); kayitT = setTimeout(sakla, 1200); return; }
  return suruyor = (async () => {
    degisik = false; const mt = motor;
    try {
      if (bosMu()) { kayitta = null; await K.sil(veri.no); } else {
        const k = await mt.kaydet(); if (!k) { degisik = true; kayitT = setTimeout(sakla, 1200); return; }
        const kk = !mt.boyaniyor && !mt.islak ? await mt.resim(veri.en > veri.boy ? 420 : 420 * veri.en / veri.boy) : null; kayitta = { k: { ...k, hafif } }; await K.yaz({ ...k, no: veri.no, surum: veri.surum, hafif }, kk?.toDataURL('image/webp', .75) ?? '');
        if (!sakla.dendi) { sakla.dendi = true; soyle(m.kaydedildi, 1500); }
      }
    } catch (h) { if (!kayitOlmuyor) { kayitOlmuyor = true; console.warn(h); soyle(m.kaydedilemedi, 6000); } }
    sonKayit = performance.now();
  })().finally(() => { suruyor = null; });
}
document.addEventListener('visibilitychange', () => { if (document.hidden && motor && degisik && !motor.filmde) { motor.kurut(); sakla(); } });
addEventListener('pagehide', () => { if (motor && degisik && !motor.filmde) { motor.kurut(); sakla(); } });

/* ---- görünüm: yakınlaştırma ve kaydırma ---- */
let bak = { o: 1, x: 0, y: 0 }, tamO = 1, elle = false; const kutu = () => masa.getBoundingClientRect();
function yerlestir(o, x, y) {
  const r = kutu(), W = motor.W, H = motor.H; o = sinir(o, tamO * .7, Math.max(tamO * 14, 3)); const pay = Math.min(90, r.width * .25), w = W * o, h = H * o; bak = { o, x: w < r.width ? sinir(x, -w * .3, r.width - w * .7) : sinir(x, r.width - w - pay, pay), y: h < r.height ? sinir(y, -h * .3, r.height - h * .7) : sinir(y, r.height - h - pay, pay) };
  motor.goster(bak.o, bak.x, bak.y); imlecCiz(); if (kip === 'sayi') sayiCiz();
}
function gorunum(sifirla = true) {
  if (!motor) return; const r = kutu(), p = Math.min(r.width, r.height) < 520 ? 10 : 26, eski = tamO, orta = motor.noktaya(r.width / 2, r.height / 2); tamO = Math.min((r.width - p * 2) / motor.W, (r.height - p * 2) / motor.H);
  if (sifirla || !elle) { elle = false; yerlestir(tamO, (r.width - motor.W * tamO) / 2, (r.height - motor.H * tamO) / 2); } else { const o = bak.o * tamO / eski; yerlestir(o, r.width / 2 - orta[0] * o, r.height / 2 - orta[1] * o); }
}
const yakinlas = (k, px, py) => { const r = kutu(), x = px ?? r.width / 2, y = py ?? r.height / 2, [a, b] = motor.noktaya(x, y), o = sinir(bak.o * k, tamO * .7, Math.max(tamO * 14, 3)); elle = true; yerlestir(o, x - a * o, y - b * o); };
new ResizeObserver(() => gorunum(false)).observe(masa);

/* ---- araçlar ---- */
const VARSAYILAN = { kuru: [.35, .75], pastel: [.42, .75], tebesir: [.45, .7], keceli: [.35, .85], fosfor: [.4, .7], sulu: [.42, .6], guaj: [.4, 1], parmak: [.4, .95], sprey: [.42, .6], sim: [.38, .9], gokkusagi: [.4, .95], damga: [.35, 1], dagit: [.4, .7], silgi: [.35, 1] };
const AYAR = { dolgu: ['desen'], damlalik: [], damga: ['boy', 'damga'], silgi: ['boy', 'kilit'] }, IKINCI = ['gecis', 'puan', 'yildiz', 'kalp', 'cicek', 'cizgi', 'ekose'];
const benim = { boy: {}, yogun: {}, kilit: true, desen: 'duz', damga: 0, renk: '#e8352e', renk2: '#fdc82f', palet: 'canli', son: [], ...hafiza('ayar') }; let arac = benim.arac ?? atolye.dataset.arac, onceki = 'dolgu', ikinciSec = false;
if (!(arac in ARACLAR) && arac !== 'dolgu') arac = 'dolgu';
const ayarSakla = () => hafiza('ayar', { ...benim, arac: arac === 'damlalik' ? onceki : arac });
const deger = (a) => [benim.boy[a] ?? VARSAYILAN[a]?.[0] ?? .4, benim.yogun[a] ?? VARSAYILAN[a]?.[1] ?? .7];
function araclaUygula() {
  const [boy, yogun] = deger(arac), renk = R.oku(benim.renk); if (motor) Object.assign(motor.ayar, { arac: arac in ARACLAR ? arac : 'keceli', renk, renk2: R.oku(benim.renk2), boy, yogun, kilit: benim.kilit, desen: benim.desen, damga: benim.damga }); imlecCiz();
  atolye.style.setProperty('--c', benim.renk); atolye.style.setProperty('--c2', benim.renk2); atolye.style.setProperty('--cu', R.ustu(renk));
}
function aracSec(a, sus = false) {
  if (a === 'sulu' && motor && !motor.suOlur) return soyle(m.suluboya_yok); if (a === 'damlalik' && arac !== 'damlalik') onceki = arac; arac = a;
  $$('.atkutu [data-arac]').forEach((b) => b.setAttribute('aria-pressed', String(b.dataset.arac === a))); const b = $(`.atkutu [data-arac="${a}"]`), ad = $('span', b).textContent; $('.atsimdi').textContent = ad; $('.atarad').textContent = ad; $('.atnot').textContent = veri.aracnot[a] ?? '';
  const goster = AYAR[a] ?? ['boy', 'yogun', 'kilit']; $$('[data-icin]').forEach((e) => { e.hidden = e.dataset.icin === 'ikinci' ? !(a === 'dolgu' && IKINCI.includes(benim.desen)) : !goster.includes(e.dataset.icin); }); const [boy, yogun] = deger(a); $('[data-ayar="boy"]').value = boy * 100; $('[data-ayar="yogun"]').value = yogun * 100;
  if (!sus) { const k = $('.atkutu'); if (k.scrollWidth > k.clientWidth + 4) k.scrollTo({ left: b.offsetLeft - k.clientWidth / 2 + b.offsetWidth / 2, behavior: motionOn() ? 'smooth' : 'instant' }); ayarSakla(); }
  ikinciAc(false); araclaUygula(); masa.dataset.arac = a;
}
$$('.atkutu [data-arac]').forEach((b) => b.addEventListener('click', () => aracSec(b.dataset.arac)));
$$('[data-ayar]').forEach((e) => { const a = e.dataset.ayar; if (a === 'kilit') e.checked = benim.kilit; e.addEventListener('input', () => { if (a === 'kilit') benim.kilit = e.checked; else benim[a][arac] = e.value / 100; araclaUygula(); if (a === 'boy') imlecGoster(); }); e.addEventListener('change', ayarSakla); });
const desenSec = (d) => { benim.desen = d; $$('[data-desen]').forEach((b) => b.setAttribute('aria-pressed', String(b.dataset.desen === d))); $('[data-icin="ikinci"]').hidden = !(arac === 'dolgu' && IKINCI.includes(d)); if (!IKINCI.includes(d)) ikinciAc(false); araclaUygula(); ayarSakla(); };
$$('[data-desen]').forEach((b) => b.addEventListener('click', () => desenSec(b.dataset.desen)));
const damgaSec = (i) => { benim.damga = i; $$('[data-damga]').forEach((b) => b.setAttribute('aria-pressed', String(+b.dataset.damga === i))); araclaUygula(); ayarSakla(); };
{ // damga şekilleri düğmede, basılacağı gibi görünür
  const t = damgaDokusu(), h = t.height; $$('[data-damga]').forEach((b) => { const x = $('canvas', b).getContext('2d', { willReadFrequently: true }); x.drawImage(t, +b.dataset.damga * h, 0, h, h, 0, 0, 80, 80); const d = x.getImageData(0, 0, 80, 80); for (let i = 0; i < d.data.length; i += 4) { const v = d.data[i] / 255; d.data[i] = 255 - 228 * v; d.data[i + 1] = 255 - 219 * v; d.data[i + 2] = 255 - 204 * v; } x.putImageData(d, 0, 0); b.addEventListener('click', () => damgaSec(+b.dataset.damga)); });
}
const ikinciAc = (v) => { ikinciSec = v; $('.atikincirenk').setAttribute('aria-pressed', String(v)); };

/* ---- renkler ---- */
let palet = benim.palet, yap = 'sec', kaplar = ['#fdc82f', '#2268c9'], kap = 0, cark = R.hsl(R.oku(benim.renk)); const benimkiler = hafiza('renk') ?? [], paletler = { ...R.PALET }, renkKutu = $('.atrenkler'), carkT = $('.atcark');
const renkDugme = (h) => { const b = document.createElement('button'); b.type = 'button'; b.dataset.renk = h; b.style.setProperty('--r', h); b.setAttribute('aria-label', R.adi(R.oku(h), m)); b.title = b.getAttribute('aria-label'); return b; };
const isaretle = () => $$('.atrenkler button,.atsonlar button').forEach((b) => b.setAttribute('aria-pressed', String(b.dataset.renk === (yap === 'karistir' ? kaplar[kap] : ikinciSec ? benim.renk2 : benim.renk))));
async function paletAc(p) {
  if (p === 'kitap' && !paletler.kitap) { try { paletler.kitap = await R.kapaktan(veri.kapak); } catch { p = 'canli'; } }
  if (p !== 'benim' && !paletler[p]) p = 'canli'; palet = benim.palet = p; $$('[data-palet]').forEach((b) => b.setAttribute('aria-pressed', String(b.dataset.palet === p))); const l = p === 'benim' ? benimkiler : paletler[p]; renkKutu.replaceChildren(...l.map(renkDugme)); $('.atbos').hidden = l.length > 0; isaretle(); ayarSakla();
}
function sonlar() { const k = $('.atsonlar'), l = benim.son.slice(0, 8); k.hidden = l.length < 2; k.replaceChildren(...l.map(renkDugme)); isaretle(); }
function renkSec(h, { carktan = false } = {}) {
  if (yap === 'karistir' && !carktan) { kaplar[kap] = h; return karisim(); }
  if (ikinciSec) benim.renk2 = h; else benim.renk = h; if (!carktan) { cark = R.hsl(R.oku(h)); carkCiz(); }
  if (['silgi', 'dagit', 'gokkusagi'].includes(arac) && !ikinciSec) aracSec(motor ? 'keceli' : arac, true); $('.atbuyuk').style.background = h; isaretle(); araclaUygula(); clearTimeout(renkSec.t); renkSec.t = setTimeout(ayarSakla, 300);
}
/** Kullanılan renk "son kullandıkların" sırasına girer */
const kullan = () => { if (benim.son[0] === benim.renk || ['silgi', 'dagit', 'gokkusagi', 'damlalik'].includes(arac)) return; benim.son = [benim.renk, ...benim.son.filter((h) => h !== benim.renk)].slice(0, 8); sonlar(); ayarSakla(); };
$('.atrenk').addEventListener('click', (e) => { const b = e.target.closest('button[data-renk]'); if (b) renkSec(b.dataset.renk); });
$$('[data-palet]').forEach((b) => b.addEventListener('click', () => paletAc(b.dataset.palet)));
$$('[data-yap]').forEach((b) => b.addEventListener('click', () => { yap = b.dataset.yap; $$('[data-yap]').forEach((x) => x.setAttribute('aria-pressed', String(x === b))); $$('[data-yapim]').forEach((x) => { x.hidden = x.dataset.yapim !== yap; }); if (yap === 'karistir') karisim(); else { cark = R.hsl(R.oku(benim.renk)); carkCiz(); isaretle(); } }));
/* çark: açı renk, merkezden uzaklık canlılık */
let carkZemin = null;
function carkCiz() {
  const n = carkT.width, r = n / 2, x = carkT.getContext('2d');
  if (!carkZemin || carkZemin.l !== cark[2]) { carkZemin ??= Object.assign(document.createElement('canvas'), { width: 120, height: 120 }); const z = carkZemin.getContext('2d'), d = z.createImageData(120, 120); for (let j = 0; j < 120; j++) for (let i = 0; i < 120; i++) { const a = i - 59.5, b = j - 59.5, u = Math.hypot(a, b) / 59, c = R.rgb([(Math.atan2(b, a) / 6.28318 + 1) % 1, Math.min(1, u), cark[2]]), k = (j * 120 + i) * 4; d.data[k] = c[0] * 255; d.data[k + 1] = c[1] * 255; d.data[k + 2] = c[2] * 255; d.data[k + 3] = 255; } z.putImageData(d, 0, 0); carkZemin.l = cark[2]; }
  x.clearRect(0, 0, n, n); x.save(); x.beginPath(); x.arc(r, r, r - 14, 0, 7); x.clip(); x.imageSmoothingQuality = 'high'; x.drawImage(carkZemin, 14, 14, n - 28, n - 28); x.restore(); const a = cark[0] * 6.28318, u = cark[1] * (r - 14), cx = r + Math.cos(a) * u, cy = r + Math.sin(a) * u; x.beginPath(); x.arc(cx, cy, 13, 0, 7); x.fillStyle = R.yaz(R.rgb(cark)); x.fill(); x.lineWidth = 6; x.strokeStyle = '#fff'; x.stroke(); x.lineWidth = 2; x.strokeStyle = '#1b2433'; x.beginPath(); x.arc(cx, cy, 16, 0, 7); x.stroke();
  $('[data-renk="acik"]').value = cark[2] * 100; $('[data-renk="canli"]').value = cark[1] * 100; $('[data-renk="acik"]').style.setProperty('--or', R.yaz(R.rgb([cark[0], cark[1], .5]))); $('[data-renk="canli"]').style.setProperty('--or', R.yaz(R.rgb([cark[0], 1, cark[2]])));
}
const carktan = () => { carkCiz(); renkSec(R.yaz(R.rgb(cark)), { carktan: true }); }, carkNokta = (e) => { const r = carkT.getBoundingClientRect(), a = (e.clientX - r.left) / r.width * 2 - 1, b = (e.clientY - r.top) / r.height * 2 - 1; cark = [(Math.atan2(b, a) / 6.28318 + 1) % 1, Math.min(1, Math.hypot(a, b) / .92), cark[2] < .06 || cark[2] > .97 ? .5 : cark[2]]; carktan(); };
carkT.addEventListener('pointerdown', (e) => { e.preventDefault(); carkT.setPointerCapture(e.pointerId); carkNokta(e); }); carkT.addEventListener('pointermove', (e) => { if (carkT.hasPointerCapture(e.pointerId)) carkNokta(e); });
carkT.addEventListener('keydown', (e) => { const k = { ArrowLeft: [-.02, 0], ArrowRight: [.02, 0], ArrowUp: [0, .05], ArrowDown: [0, -.05] }[e.key]; if (!k) return; e.preventDefault(); cark = [(cark[0] + k[0] + 1) % 1, sinir(cark[1] + k[1], 0, 1), cark[2]]; carktan(); });
$('[data-renk="acik"]').addEventListener('input', (e) => { cark = [cark[0], cark[1], e.target.value / 100]; carktan(); }); $('[data-renk="canli"]').addEventListener('input', (e) => { cark = [cark[0], e.target.value / 100, cark[2]]; carktan(); });
/* iki kaptan karıştırma */
function karisim() { const o = $('[data-renk="oran"]').value / 100, h = R.yaz(R.karistir(R.oku(kaplar[0]), R.oku(kaplar[1]), o)); $$('[data-kap]').forEach((b, i) => { b.style.setProperty('--r', kaplar[i]); b.setAttribute('aria-pressed', String(i === kap)); }); $('.atsonuc').style.background = `radial-gradient(circle at 50% 50%, ${h} 45%, transparent 46%), linear-gradient(90deg, ${kaplar[0]} 50%, ${kaplar[1]} 50%)`; renkSec(h, { carktan: true }); }
$$('[data-kap]').forEach((b, i) => b.addEventListener('click', () => { kap = i; karisim(); })); $('[data-renk="oran"]').addEventListener('input', karisim);

/* ---- sayılarla boyama ---- */
let gruplar = [], secili = 0; const sayiNo = new Map();
function sayiHazirla() {
  if (gruplar.length) return; const l = veri.alanlar.filter((a) => a[8]).map((a) => [R.oku(a[8]), a[3] * a[3], a[0], a]).filter(([c]) => R.lab(c)[0] < .975);
  gruplar = R.kume(l, 14, .055).map((g) => ({ renk: R.yaz(g.renk), alan: g.uye.map((i) => l[i][3]) })).map((g) => { const buyuk = g.alan.filter((a) => a[3] >= 8); return { ...g, buyuk: buyuk.length ? buyuk : g.alan.slice(0, 1) }; }); gruplar.forEach((g, i) => { g.kucuk = g.alan.filter((a) => !g.buyuk.includes(a)); g.alan.forEach((a) => sayiNo.set(a[0], i)); });
}
function sayiDurum() {
  const dolu = motor.sayilanlar(); let kalan = 0; $$('.atnumaralar button').forEach((b, i) => { const n = gruplar[i].buyuk.filter((a) => !dolu.has(a[0])).length; kalan += n; b.classList.toggle('tamam', !n); $('small', b).textContent = n || '✓'; b.setAttribute('aria-pressed', String(i === secili)); }); const e = $('.atkalan'); e.textContent = m.kalan.replace(':n', kalan); e.hidden = !kalan; sayiCiz(dolu); return kalan;
}
function sayiCiz(dolu = motor.sayilanlar()) {
  const r = kutu(), d = Math.min(devicePixelRatio || 1, 2), w = Math.round(r.width * d), h = Math.round(r.height * d); if (sayilar.width !== w || sayilar.height !== h) { sayilar.width = w; sayilar.height = h; } const x = sayilar.getContext('2d'); x.setTransform(d, 0, 0, d, 0, 0); x.clearRect(0, 0, r.width, r.height); x.textAlign = 'center'; x.textBaseline = 'middle'; const f = getComputedStyle(kok).getPropertyValue('--metin');
  gruplar.forEach((g, i) => { for (const a of g.buyuk) { if (dolu.has(a[0])) continue; const rr = a[3] * bak.o, px = a[1] * bak.o + bak.x, py = a[2] * bak.o + bak.y, sec = i === secili; if (px < -20 || py < -20 || px > r.width + 20 || py > r.height + 20) continue; const s = Math.min(sec ? 17 : 15, rr * 1.15); if (s < 6) { if (sec) { x.fillStyle = g.renk; x.beginPath(); x.arc(px, py, Math.max(2.2, rr * .6), 0, 7); x.fill(); } continue; } if (sec) { x.fillStyle = g.renk; x.beginPath(); x.arc(px, py, Math.min(rr * .95, s * .95), 0, 7); x.fill(); x.lineWidth = 1.5; x.strokeStyle = '#0c173340'; x.stroke(); } x.fillStyle = sec ? R.ustu(R.oku(g.renk)) : '#6b7484'; x.font = `800 ${s}px ${f}`; x.fillText(i + 1, px, py + s * .04); } });
}
const siradakiSayi = () => { const dolu = motor.sayilanlar(), n = gruplar.length; for (let i = 1; i <= n; i++) { const k = (secili + i) % n; if (gruplar[k].buyuk.some((a) => !dolu.has(a[0]))) return k; } return secili; };
function sayiBoya(no, x, y, sus) {
  const i = sayiNo.get(no); if (i === undefined) return; motor.kurut(); const dolu = motor.sayilanlar(); if (dolu.has(no)) return; // önceki alan hâlâ doluyorsa önce o biter if (i !== secili) { if (!sus) soyle(m.sayi_yanlis.replace(':no', i + 1), 1400); return; }
  const g = gruplar[i], a = (sayi) => ({ ...motor.ayar, arac: 'dolgu', desen: 'duz', renk: R.oku(g.renk), sayi }); if (g.buyuk.every((k) => k[0] === no || dolu.has(k[0]))) for (const k of g.kucuk) motor.doldur(k[1], k[2], { no: k[0], hizli: true, a: a('k') });
  motor.doldur(x, y, { no, a: a(1) }); const kalan = gruplar.reduce((t, q) => t + q.buyuk.filter((k) => k[0] !== no && !dolu.has(k[0])).length, 0); if (!kalan) { soyle(m.sayi_bitti, 3000); setTimeout(bitti, 1300); }
  else if (g.buyuk.every((k) => k[0] === no || dolu.has(k[0]))) setTimeout(() => { if (kip === 'sayi' && secili === i) { secili = siradakiSayi(); sayiDurum(); $$('.atnumaralar button')[secili]?.scrollIntoView({ block: 'nearest', inline: 'center' }); } }, 500);
}
function kipSec(k) {
  kip = k; const s = k === 'sayi'; atolye.classList.toggle('sayili', s); $('.atserbestdon').hidden = !s; $('.atserbest').hidden = s; $('.atnumaralar').hidden = !s; sayilar.hidden = !s; $('.atkalan').hidden = true; panelAc(null);
  if (s) { sayiHazirla(); const l = $('.atnumaralar'); if (!l.children.length) l.append(...gruplar.map((g, i) => { const b = document.createElement('button'); b.type = 'button'; b.style.setProperty('--r', g.renk); b.style.setProperty('--u', R.ustu(R.oku(g.renk))); b.setAttribute('aria-label', `${m.renk_no.replace(':no', i + 1)}, ${R.adi(R.oku(g.renk), m)}`); b.append(Object.assign(document.createElement('b'), { textContent: i + 1 }), document.createElement('small')); b.addEventListener('click', () => { secili = i; sayiDurum(); }); return b; })); sayiDurum(); }
  gorunum(true); imlecCiz();
}

/* ---- dokunma: tek parmak boyar, iki parmak yakınlaştırır; kalem varken avuç içi sayılmaz ---- */
const parmak = new Map(); let ciz = null, iki = null, kay = null, kalemT = -1e9, bosluk = false, birakana = false; const basinclar = new Set();
const yer = (e) => { const r = kutu(); return [e.clientX - r.left, e.clientY - r.top]; };
/** Kalemin gerçek bastırması; parmakta ve farede hız: yavaş iz dolgun, hızlı iz ince olur */
function basinc(e, x, y) {
  if (e.pointerType === 'pen' && e.pressure > 0) return sinir(e.pressure ** .8, .05, 1); if (e.pointerType === 'touch' && e.pressure > 0 && e.pressure < 1) { basinclar.add(Math.round(e.pressure * 50)); if (basinclar.size > 5) return sinir(e.pressure * 1.25, .1, 1); }
  const c = ciz; if (!c) return .55; const dt = Math.max(1, e.timeStamp - c.t), h = Math.hypot(x - c.x, y - c.y) / dt; c.t = e.timeStamp; c.x = x; c.y = y; c.h += (h - c.h) * .25; return c.b += (sinir(.86 - c.h * .22, .28, .86) - c.b) * .18;
}
const surt = (x, y) => { // kovayla sürüklenince geçilen her alan dolar
  const [a, b] = motor.noktaya(x, y), no = motor.alanBul(a, b); if (no < 1 || ciz.dolan.has(no)) return; ciz.dolan.add(no); if (kip === 'sayi') sayiBoya(no, a, b, true); else motor.doldur(a, b); };
function basladi(e) {
  if (!motor || motor.filmde || !atolye.dataset.hazir) return; e.preventDefault(); tuval.focus({ preventScroll: true }); panelAc(null); menuAc(false); const [x, y] = yer(e), dok = e.pointerType === 'touch'; imlec.classList.toggle('elle', dok);
  if (e.pointerType === 'pen') { kalemT = e.timeStamp; if (ciz?.dok) { motor.vazgec(); ciz = null; } parmak.clear(); iki = null; } else if (dok && (e.timeStamp - kalemT < 1500 || (ciz && !ciz.dok) || (kalemT > 0 && e.width > 60))) return;
  try { tuval.setPointerCapture(e.pointerId); } catch { /* parmak çoktan kalktı */ } parmak.set(e.pointerId, [x, y]);
  if (dok && parmak.size > 1) { if (ciz) { if (e.timeStamp - ciz.bas0 > 500 && !ciz.kova) motor.bitir(); else motor.vazgec(); ciz = null; } birakana = true; const [a, b] = [...parmak.values()], ort = [(a[0] + b[0]) / 2, (a[1] + b[1]) / 2]; iki = { d: Math.max(12, Math.hypot(a[0] - b[0], a[1] - b[1])), o: bak.o, p: motor.noktaya(...ort) }; return; }
  if (birakana) return; if (e.button === 1 || bosluk) { kay = [x - bak.x, y - bak.y]; tuval.style.cursor = 'grabbing'; return; } if (e.button) return;
  const kova = kip === 'sayi' || arac === 'dolgu' || arac === 'damlalik'; ciz = { id: e.pointerId, dok, kova, t: e.timeStamp, bas0: e.timeStamp, x, y, x0: x, y0: y, h: 0, b: .5, dolan: new Set() }; const [a, b] = motor.noktaya(x, y); if (kova) return;
  motor.basla(a, b, basinc(e, x, y), { egik: e.pointerType === 'pen' ? sinir(Math.hypot(e.tiltX || 0, e.tiltY || 0) / 60, 0, 1) : 0 });
}
function surdu(e) {
  if (!motor) return; const [x, y] = yer(e); if (e.pointerType !== 'touch') { imlecYer = [x, y]; imlecCiz(); if (e.pointerType === 'pen') kalemT = e.timeStamp; } if (motor.simVar()) motor.isikla(x / masa.clientWidth, y / masa.clientHeight);
  if (kay) return elle = true, yerlestir(bak.o, x - kay[0], y - kay[1]); if (!parmak.has(e.pointerId)) return; parmak.set(e.pointerId, [x, y]);
  if (iki && parmak.size > 1) { const [a, b] = [...parmak.values()], o = sinir(iki.o * Math.hypot(a[0] - b[0], a[1] - b[1]) / iki.d, tamO * .7, Math.max(tamO * 14, 3)); elle = true; return yerlestir(o, (a[0] + b[0]) / 2 - iki.p[0] * o, (a[1] + b[1]) / 2 - iki.p[1] * o); }
  if (ciz?.id !== e.pointerId) return; if (ciz.kova) { if (arac !== 'damlalik' || kip === 'sayi') { if (ciz.dolan.size) surt(x, y); else if (Math.hypot(x - ciz.x0, y - ciz.y0) > 24) { surt(ciz.x0, ciz.y0); surt(x, y); } } return; }
  const l = e.getCoalescedEvents?.() ?? []; for (const q of l.length ? l : [e]) { const [i, j] = yer(q), [a, b] = motor.noktaya(i, j); motor.sur(a, b, basinc(q, i, j)); }
}
function kalkti(e) {
  parmak.delete(e.pointerId); if (!parmak.size) birakana = false; if (parmak.size < 2) iki = null; if (kay) { kay = null; tuval.style.cursor = ''; return; } if (!motor || ciz?.id !== e.pointerId) return; const c = ciz; ciz = null; const iptal = e.type === 'pointercancel';
  if (!c.kova) { if (iptal && e.timeStamp - c.bas0 < 300) motor.vazgec(); else motor.bitir(); return kullan(); } if (iptal || c.dolan.size) return kullan(); dokun(c.x0, c.y0);
}
/** Parmak ince bir alanı ya da çizgiyi az farkla kaçırdıysa yanındaki uygun alan */
function yakinda(x, y, olur, en = 13) { for (let r = 3; r <= en; r += 3.3) for (let i = 0; i < 12; i++) { const [a, b] = motor.noktaya(x + Math.cos(i * .5236) * r, y + Math.sin(i * .5236) * r), no = motor.alanBul(a, b); if (no > 0 && olur(no)) return [a, b, no]; } return null; }
function dokun(x, y) {
  let [a, b] = motor.noktaya(x, y), no = motor.alanBul(a, b); if (no < 0) return;
  if (kip === 'sayi') { motor.kurut(); if (sayiNo.get(no) !== secili || motor.sayilanlar().has(no)) { const dolu = motor.sayilanlar(), y_ = yakinda(x, y, (n) => sayiNo.get(n) === secili && !dolu.has(n)); if (y_) [a, b, no] = y_; } } else if (no < 1 && arac === 'dolgu') { const y_ = yakinda(x, y, () => true, 8); if (y_) [a, b, no] = y_; } if (arac === 'damlalik' && kip !== 'sayi') { const r = motor.renkAl(a, b); if (Math.min(...r) > .985) return soyle(m.damlalik_ipucu); yap === 'karistir' && $('[data-yap="sec"]').click(); aracSec(onceki); return renkSec(R.yaz(r)); }
  if (no < 1) return soyle(m.alan_bos, 1500); if (kip === 'sayi') return sayiBoya(no, a, b); motor.doldur(a, b); kullan();
}
function dinle() {
  tuval.addEventListener('pointerdown', basladi); tuval.addEventListener('pointermove', surdu); for (const t of ['pointerup', 'pointercancel']) tuval.addEventListener(t, kalkti); tuval.addEventListener('contextmenu', (e) => e.preventDefault());
  tuval.addEventListener('pointerenter', (e) => { if (e.pointerType !== 'touch') { imlecYer = yer(e); imlecCiz(); } }); tuval.addEventListener('pointerleave', () => { if (!ciz) { imlecYer = null; imlecCiz(); } });
  tuval.addEventListener('wheel', (e) => { if (!motor || motor.filmde) return; e.preventDefault(); if (!e.ctrlKey && (e.shiftKey || Math.abs(e.deltaX) > Math.abs(e.deltaY))) { elle = true; return yerlestir(bak.o, bak.x - (e.deltaX || e.deltaY), bak.y); } yakinlas(Math.exp(-sinir(e.deltaY * (e.deltaMode ? 24 : 1), -160, 160) * (e.ctrlKey ? .01 : .0022)), ...yer(e)); }, { passive: false });
}
/* iPad'de iki parmakla sayfanın kendisi büyümesin */
for (const t of ['gesturestart', 'gesturechange']) atolye.addEventListener(t, (e) => e.preventDefault());

/* ---- imleç: fırçanın kâğıttaki gerçek boyu ---- */
let imlecYer = null, imlecT = 0;
function imlecCiz() { const firca = kip !== 'sayi' && arac in ARACLAR, y = imlecYer; imlec.classList.toggle('var', !!y && firca && !!motor && !bosluk); if (!y || !motor || !firca) return; const c = Math.max(4, motor.cap() * 2 * bak.o); imlec.style.width = imlec.style.height = `${c}px`; imlec.style.transform = `translate(${y[0] - c / 2}px,${y[1] - c / 2}px)`; }
const imlecGoster = () => { const r = kutu(); if (!r.width) return; imlecYer = [r.width / 2, r.height / 2]; imlecCiz(); clearTimeout(imlecT); imlecT = setTimeout(() => { imlecYer = null; imlecCiz(); }, 900); };
/* simli boya, telefon eğildikçe de parlar */
function isikIste() { if (isikIste.oldu) return; isikIste.oldu = true; addEventListener('deviceorientation', (e) => { if (e.gamma !== null && motor?.simVar() && !document.hidden) motor.isikla(sinir(.5 + e.gamma / 60, 0, 1), sinir(.5 + (e.beta - 40) / 60, 0, 1)); }); }

/* ---- klavye ---- */
addEventListener('keydown', () => { atolye.dataset.klavye = ''; }, true); addEventListener('pointerdown', () => { delete atolye.dataset.klavye; }, true);
atolye.addEventListener('keydown', (e) => {
  if (!motor || motor.filmde) return; const yazida = e.target.matches('input[type="text"]'), c = e.ctrlKey || e.metaKey; if (e.key === 'Escape') { if (!son.hidden) return sonKapat(); menuAc(false); return panelAc(null); } if (yazida || !son.hidden) return;
  if (c && e.key.toLowerCase() === 'z') { e.preventDefault(); return e.shiftKey ? motor.yinele() : geriAl(); } if (c && e.key.toLowerCase() === 'y') { e.preventDefault(); return motor.yinele(); } if (c || e.altKey) return;
  if (e.target !== tuval) return; const ok = { ArrowLeft: [-1, 0], ArrowRight: [1, 0], ArrowUp: [0, -1], ArrowDown: [0, 1] }[e.key]; const r = kutu();
  if (ok) { e.preventDefault(); if (e.shiftKey) { elle = true; return yerlestir(bak.o, bak.x - ok[0] * 60, bak.y - ok[1] * 60); } clearTimeout(imlecT); const y = imlecYer ?? [r.width / 2, r.height / 2]; imlecYer = [sinir(y[0] + ok[0] * 14, 0, r.width), sinir(y[1] + ok[1] * 14, 0, r.height)]; imlecCiz(); imlec.classList.add('var'); }
  else if (e.key === 'Enter') { e.preventDefault(); const [x, y] = imlecYer ?? [r.width / 2, r.height / 2]; if (kip === 'sayi' || !(arac in ARACLAR)) dokun(x, y); else { const [a, b] = motor.noktaya(x, y); motor.basla(a, b, .6); motor.sur(a + 1, b + 1, .6); motor.bitir(); kullan(); } }
  else if (e.key === ' ') { e.preventDefault(); bosluk = true; tuval.style.cursor = 'grab'; imlecCiz(); } else if (e.key === '+' || e.key === '=') yakinlas(1.25); else if (e.key === '-') yakinlas(.8); else if (e.key === '0') gorunum(true);
});
addEventListener('keyup', (e) => { if (e.key === ' ' && bosluk) { bosluk = false; tuval.style.cursor = ''; imlecCiz(); } });

/* ---- paneller (telefonda alttan açılır) ve menü ---- */
const panelAc = (p) => { atolye.dataset.panel = p ?? ''; $$('.atsekme [data-panel]').forEach((b) => b.setAttribute('aria-expanded', String(b.dataset.panel === p))); };
$$('.atsekme [data-panel]').forEach((b) => b.addEventListener('click', () => { menuAc(false); panelAc(atolye.dataset.panel === b.dataset.panel ? null : b.dataset.panel); }));
const menu = $('#atmenu'), menuAc = (v) => { menu.hidden = !v; dug('menu').setAttribute('aria-expanded', String(v)); }; document.addEventListener('pointerdown', (e) => { if (!menu.hidden && !e.target.closest('.atmenu,[data-is="menu"]')) menuAc(false); });
const geriAl = () => { do motor.geriAl(); while (motor.geriVar && motor.sonIs?.a?.sayi === 'k'); };

/* ---- bitirdim ---- */
const son = $('.atson'), isim = $('.atisim input'); let bitis = null, kitap = null, resim = null, sayildi = false, odak = null;
const bilgi = () => ({ ad: veri.ad, isim: isim.value.trim(), site: veri.site, metin: m, dil: veri.dil }), bitisAl = () => bitis ??= import('./boya-bitis.js').catch((h) => { bitis = null; throw h; });
async function bitti() {
  if (!motor || motor.filmde || !son.hidden || bitti.surer) return; if (bosMu()) return soyle(m.once_boya); bitti.surer = true; menuAc(false); panelAc(null); atolye.classList.add('mesgul');
  try {
    motor.kurut(); sakla(); const [B, r] = await Promise.all([bitisAl(), motor.resim(2048 * Math.min(1, veri.en / veri.boy))]); if (!r) throw new Error('resim okunamadı'); resim = r; odak = document.activeElement; dug('filmac').hidden = !motor.filmVar; const p = $('.atcerceve'), duz = Object.assign(new Image(), { alt: veri.ad, src: B.cerceve(r, bilgi()).toDataURL('image/jpeg', .85) }); p.replaceChildren(duz);
    son.hidden = false; atolye.classList.add('sonda'); dug('indir').focus({ preventScroll: true }); if (!isim.value) isim.value = hafiza('isim') ?? '';
    try { kitap ??= B.kitapcik($('.atsahne canvas')); await kitap.kur(kucult(r, 1400), bilgi()); son.classList.add('kitapli'); kitap.ac(); } catch (h) { console.warn(h); son.classList.remove('kitapli'); } // 3D açılamazsa çerçeveli resim durur
    if (!sayildi) { sayildi = true; fetch(veri.bitti, { method: 'POST', body: new URLSearchParams({ no: veri.no }), keepalive: true }).catch(() => {}); }
  } catch (h) { console.error(h); soyle(m.hata, 4000); } finally { bitti.surer = false; atolye.classList.remove('mesgul'); }
}
const kucult = (r, en) => { const k = Math.min(1, en / Math.max(r.width, r.height)), c = document.createElement('canvas'); c.width = r.width * k; c.height = r.height * k; const x = c.getContext('2d'); x.imageSmoothingQuality = 'high'; x.drawImage(r, 0, 0, c.width, c.height); return c; };
function sonKapat() { son.hidden = true; son.classList.remove('kitapli'); atolye.classList.remove('sonda'); kitap?.kapat(); (odak?.isConnected ? odak : tuval).focus({ preventScroll: true }); }
let isimT = 0; isim.addEventListener('input', () => { clearTimeout(isimT); isimT = setTimeout(async () => { hafiza('isim', isim.value.trim()); if (son.hidden || !resim) return; const B = await bitisAl(); $('.atcerceve img').src = B.cerceve(resim, bilgi()).toDataURL('image/jpeg', .85); if (son.classList.contains('kitapli')) await kitap.kur(kucult(resim, 1400), bilgi()).catch(() => {}); }, 700); });
son.addEventListener('keydown', (e) => { if (e.key !== 'Tab') return; const l = $$('button,a,input', son).filter((x) => x.offsetParent), i = l.indexOf(document.activeElement); if (e.shiftKey ? i <= 0 : i === l.length - 1) { e.preventDefault(); l.at(e.shiftKey ? -1 : 0).focus(); } });
const dosyaYap = async () => { const c = (await bitisAl()).cerceve(resim, bilgi()), b = await new Promise((r) => c.toBlob(r, 'image/jpeg', .93)); return new File([b], `${veri.dosya}.jpg`, { type: 'image/jpeg' }); };
if (navigator.canShare?.({ files: [new File([''], 'a.jpg', { type: 'image/jpeg' })] })) dug('paylas').hidden = false;

/* ---- boş resim: ad satırı, resim, kitap ve site adı ---- */
async function bosYazdir() { const c = document.createElement('canvas'); c.width = dosya.cizgi.width; c.height = dosya.cizgi.height; const x = c.getContext('2d'); x.fillStyle = '#fff'; x.fillRect(0, 0, c.width, c.height); x.drawImage(dosya.cizgi, 0, 0); (await bitisAl()).yazdir(c, { ustyazi: `${m.ad_satiri} ..............................................`, altyazi: [veri.ad, veri.kitaptan ? veri.kitap : null, `${veri.site} · ${veri.adres}`].filter(Boolean).join(' · ') }); }

/* ---- düğmeler ---- */
let filmDur = false; const sor = $('.atsor');
const ISLER = {
  geri: () => geriAl(), yinele: () => motor.yinele(), menu: () => { panelAc(null); menuAc(menu.hidden); }, bitti, yakin: () => yakinlas(1.35), uzak: () => yakinlas(.74), sigdir: () => gorunum(true), sayi: () => kipSec(kip === 'sayi' ? 'serbest' : 'sayi'),
  tamekran: () => (document.fullscreenElement ? document.exitFullscreen() : atolye.requestFullscreen?.())?.catch(() => {}), bosyazdir: () => bosYazdir().catch((h) => { console.error(h); soyle(m.hata); }), temizle: () => { if (!bosMu()) sor.showModal(); }, 'sil-evet': () => { sor.close(); motor.temizle(); }, 'sil-hayir': () => sor.close(),
  ikinci: () => { ikinciAc(!ikinciSec); if (ikinciSec && getComputedStyle($('.atsekme')).display !== 'none') panelAc('renk'); isaretle(); }, sakla: () => { const h = benim.renk, i = benimkiler.indexOf(h); if (i >= 0) benimkiler.splice(i, 1); benimkiler.unshift(h); benimkiler.splice(32); hafiza('renk', benimkiler); soyle(m.renk_eklendi, 1800); if (palet === 'benim') paletAc('benim'); },
  devam: sonKapat, indir: async () => { const d = await dosyaYap(), a = Object.assign(document.createElement('a'), { href: URL.createObjectURL(d), download: d.name }); document.body.append(a); a.click(); a.remove(); setTimeout(() => URL.revokeObjectURL(a.href), 60000); soyle(m.indirildi); }, yazdir: async () => (await bitisAl()).yazdir((await bitisAl()).cerceve(resim, bilgi())),
  paylas: async () => { try { await navigator.share({ files: [await dosyaYap()], title: veri.ad }); } catch (h) { if (h.name !== 'AbortError') console.warn(h); } },
  filmac: async () => { son.hidden = true; atolye.classList.remove('sonda'); atolye.classList.add('filmde'); kipSec('serbest'); gorunum(true); dug('filmdur').hidden = false; dug('filmdur').focus(); soyle(m.film, 2600); filmDur = false; await motor.film(9000, () => filmDur); await bekle(filmDur ? 0 : 900); dug('filmdur').hidden = true; atolye.classList.remove('filmde'); son.hidden = false; atolye.classList.add('sonda'); dug('filmac').focus(); },
  filmdur: () => { filmDur = true; },
};
atolye.addEventListener('click', (e) => { const b = e.target.closest('[data-is]'); if (!b || !motor) return; if (b.closest('.atmenu')) menuAc(false); ISLER[b.dataset.is]?.(); });
if (!document.fullscreenEnabled) dug('tamekran').hidden = true;

/* ---- açılış ---- */
async function baslat() {
  if (!uc3() || !('createImageBitmap' in window)) throw new Error('WebGL2 yok'); atolye.hidden = false; document.body.classList.add('atolyede');
  if (veri.renkli) { const l = veri.alanlar.filter((a) => a[8]).map((a) => [R.oku(a[8]), a[3] * a[3]]); paletler.resim = R.kume(l, 16, .05).map((g) => R.yaz(g.renk)); }
  aracSec(arac, true); desenSec(benim.desen); damgaSec(benim.damga); paletAc(palet); sonlar(); carkCiz(); $('.atbuyuk').style.background = benim.renk;
  const [cizgi, alan, eski] = await Promise.all([resimAl(veri.cizgi), resimAl(veri.alan, { colorSpaceConversion: 'none', premultiplyAlpha: 'none' }), K.oku(veri.no).catch(() => null)]); dosya = { cizgi, alan }; if (eski?.surum === veri.surum) kayitta = { k: eski };
  dinle(); await motorKur(); gorunum(true); atolye.dataset.hazir = '1'; if (kayitta && !motor.bos) { sakla.dendi = true; soyle(m.geri_yuklendi); } window.__boyama = { motor: () => motor, bak: () => bak, gruplar: () => gruplar, sakla };
}
baslat().catch((h) => { console.error(h); atolye.hidden = true; document.body.classList.remove('atolyede'); document.body.classList.add('atolyesiz'); });
