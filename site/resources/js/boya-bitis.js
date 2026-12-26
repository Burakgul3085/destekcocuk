// Bitirdim: resim 3D kitabın sayfasına girer, çerçeveli kaydedilir, yazdırılır. Yalnız düğmeye basılınca yüklenir.
import { motionOn } from './ortak.js';
import { createViewer } from './viewer.js';
import { kume, yaz, karistir, ustu } from './boya-renk.js';

const stil = getComputedStyle(document.documentElement), yazi = (px, ad = '--baslik', k = 800) => `${k} ${px}px ${stil.getPropertyValue(ad)}`;
const tuval = (w, h, renk, ciz) => { const c = document.createElement('canvas'); c.width = Math.round(w); c.height = Math.round(h); const x = c.getContext('2d'); x.fillStyle = renk; x.fillRect(0, 0, c.width, c.height); ciz?.(x, c.width, c.height); return c; };
const sigdir = (x, s, en, px, ad, k) => { x.font = yazi(px, ad, k); const w = x.measureText(s).width; if (w > en) x.font = yazi(px * en / w, ad, k); };
const satirla = (x, s, en, px) => { x.font = yazi(px); const l = []; let t = ''; for (const k of s.split(/\s+/)) { const y = t ? `${t} ${k}` : k; if (t && x.measureText(y).width > en) { l.push(t); t = k; } else t = y; } l.push(t); return l; };
const orta = (x, l, w, y, px, renk) => { x.textAlign = 'center'; x.textBaseline = 'middle'; x.fillStyle = renk; l.forEach((s, i) => { sigdir(x, s, w * .8, px); x.fillText(s, w / 2, y + (i - (l.length - 1) / 2) * px * 1.12); }); };
const gun = (dil) => new Date().toLocaleDateString(dil === 'en' ? 'en-GB' : 'tr-TR', { day: 'numeric', month: 'long', year: 'numeric' });
/** Resmin kendi rengi: kapak ve çerçeve ona uyar */
function anaRenk(r) { const c = tuval(24, 24, '#fff', (x) => x.drawImage(r, 0, 0, 24, 24)), d = c.getContext('2d').getImageData(0, 0, 24, 24).data, l = []; for (let i = 0; i < d.length; i += 4) { const k = [d[i] / 255, d[i + 1] / 255, d[i + 2] / 255], u = Math.max(...k), a = Math.min(...k); l.push([k, .02 + (u - a)]); } return karistir(kume(l, 6, .1)[0].renk, [.1, .16, .28], .28); }

/** Kaydedilen resim: beyaz kâğıt payı, altında ad, boyayan ve yayınevi */
export function cerceve(r, { ad, isim, site, metin, dil }) {
  const p = Math.round(Math.max(r.width, r.height) * .05), alt = Math.round(p * 2.1), w = r.width + p * 2, h = r.height + p + alt;
  return tuval(w, h, '#fff', (x) => {
    x.shadowColor = '#0c173340'; x.shadowBlur = p * .3; x.shadowOffsetY = p * .08; x.drawImage(r, p, p); x.shadowColor = 'transparent'; x.textBaseline = 'middle'; const y = r.height + p + alt * .5, en = (w - p * 3) / 2;
    x.fillStyle = '#1b2433'; x.textAlign = 'left'; sigdir(x, isim ? metin.boyayan.replace(':ad', isim) : ad, en, p * .78); x.fillText(isim ? metin.boyayan.replace(':ad', isim) : ad, p, y - (isim ? p * .22 : 0)); if (isim) { sigdir(x, ad, en, p * .44, '--metin', 600); x.fillStyle = '#4f5a6c'; x.fillText(ad, p, y + p * .5); }
    x.textAlign = 'right'; x.fillStyle = '#4f5a6c'; sigdir(x, site, en, p * .5, '--metin', 700); x.fillText(site, w - p, y - p * .2); sigdir(x, gun(dil), en, p * .4, '--metin', 400); x.fillText(gun(dil), w - p, y + p * .42);
  });
}

/** Kitabın yüzleri: kapak, iç kapak, adın yazıldığı sayfa ve boyanan resim */
function yuzler(r, { ad, isim, site, metin, dil }) {
  const oran = r.width / r.height, H = oran > 1 ? Math.round(1200 / oran) : 1200, W = Math.round(H * oran), renk = anaRenk(r), ana = yaz(renk), ust = ustu(renk), k = Math.min(W, H);
  const kapak = tuval(W, H, ana, (x) => {
    x.strokeStyle = ust; x.globalAlpha = .35; x.lineWidth = k * .006; x.beginPath(); x.roundRect(k * .04, k * .04, W - k * .08, H - k * .08, k * .03); x.stroke(); x.globalAlpha = 1;
    const l = satirla(x, metin.kitabim, W * .8, k * .1), by = H * (oran > 1 ? .2 : .15); orta(x, l, W, by, k * .1, ust);
    const ph = H * (oran > 1 ? .56 : .58), pw = ph * oran, px = (W - pw) / 2, py = H * (oran > 1 ? .34 : .3); x.save(); x.translate(W / 2, py + ph / 2); x.rotate(-.025); x.shadowColor = '#0006'; x.shadowBlur = k * .03; x.shadowOffsetY = k * .01; x.fillStyle = '#fff'; x.fillRect(-pw / 2 - k * .02, -ph / 2 - k * .02, pw + k * .04, ph + k * .04); x.shadowColor = 'transparent'; x.drawImage(r, -pw / 2, -ph / 2, pw, ph); x.restore();
    if (oran <= 1) orta(x, [site], W, H * .945, k * .045, ust);
  });
  const ic = tuval(256, Math.round(256 / oran), yaz(karistir(renk, [1, 1, 1], .72)), (x, w, h) => { x.fillStyle = yaz(karistir(renk, [1, 1, 1], .55)); for (let j = 0; j * 26 < h + 26; j++) for (let i = 0; i * 26 < w + 26; i++) { x.beginPath(); x.arc(i * 26 + (j % 2) * 13, j * 26, 4, 0, 7); x.fill(); } });
  const adSayfa = tuval(W, H, '#fffdf7', (x) => { const l = satirla(x, isim ? metin.boyayan.replace(':ad', isim) : ad, W * .74, k * .12); orta(x, l, W, H * .44, k * .12, ana); x.font = yazi(k * .045, '--metin', 600); x.fillStyle = '#4f5a6c'; if (isim) x.fillText(ad, W / 2, H * .44 + l.length * k * .075 + k * .06); x.fillText(gun(dil), W / 2, H * .44 + l.length * k * .075 + k * (isim ? .125 : .06)); });
  const resim = tuval(W, H, '#fffdf7', (x) => { const p = .045; x.drawImage(r, W * p, H * p, W * (1 - 2 * p), H * (1 - 2 * p)); });
  const bos = tuval(W, H, '#fffdf7', (x) => { orta(x, [site], W, H / 2, k * .05, '#4f5a6c'); });
  const arka = tuval(W / 2, H / 2, ana), sirt = (o) => tuval(Math.max(24, H * o), H, yaz(karistir(renk, [0, 0, 0], .12)));
  return { kapak, ic, adSayfa, resim, bos, arka, sirt, oran, ana };
}

/** 3D kitap; yeniden çağrılınca (ad yazılınca) kitap açık kalır, yalnız yüzleri değişir */
export function kitapcik(canvas) {
  let v = null, once = false;
  return {
    async kur(r, b) {
      await Promise.all([document.fonts.load(yazi(40)), document.fonts.load(yazi(40, '--metin', 600))]).catch(() => {});
      v ??= createViewer(canvas, { motion: motionOn(), small: innerWidth < 760, duvarGolge: .07 }); const y = yuzler(r, b); v.setMotion(once ? false : motionOn());
      v.build({ front: y.kapak, back: y.arka, spine: null, spineDraw: y.sirt, color: y.ana, endp: y.ic, pages: [y.bos, y.adSayfa, y.resim, y.ic], ratio: y.oran, heightMm: 220, thickMm: 16, pageCount: 12, binding: 'board' });
      if (once) { await v.sayfaya(1); v.setMotion(motionOn()); } else { await v.hazirla?.(); }
    },
    async ac() { if (once) return; once = true; await new Promise((ok) => setTimeout(ok, motionOn() ? 900 : 0)); await v.sayfaya(1); },
    kapat() { once = false; },
  };
}

/** Yalnız verilen resmi, kâğıdın yönüne göre yazdırır */
export async function yazdir(c, { ustyazi = '', altyazi = '' } = {}) {
  document.querySelector('.yazdirma')?.remove(); const k = document.createElement('div'), i = new Image(); k.className = 'yazdirma'; i.alt = ''; i.src = c.toDataURL('image/jpeg', .94); await i.decode().catch(() => {});
  if (ustyazi) k.append(Object.assign(document.createElement('p'), { textContent: ustyazi })); k.append(i); if (altyazi) k.append(Object.assign(document.createElement('p'), { className: 'alt', textContent: altyazi })); document.body.append(k);
  let s = null; try { s = new CSSStyleSheet(); s.replaceSync(`@page{size:${c.width > c.height ? 'landscape' : 'portrait'};margin:10mm}`); document.adoptedStyleSheets = [...document.adoptedStyleSheets, s]; } catch { /* eski tarayıcı kendi yönünü kullanır */ }
  const bit = () => { k.remove(); if (s) document.adoptedStyleSheets = document.adoptedStyleSheets.filter((x) => x !== s); }; addEventListener('afterprint', bit, { once: true }); print();
}
