// Set ve seri sayfalarının ortak kurucusu. 3D sonradan gelir; gelmezse ya da hareket kapalıysa sayfadaki düz kitaplar kalır.
import { $$, motionOn } from './ortak.js';

const gl = (() => { try { return !!document.createElement('canvas').getContext('webgl2'); } catch { return false; } })(), hazir = document.readyState === 'complete' ? Promise.resolve() : new Promise((r) => addEventListener('load', r, { once: true }));
/** Sahneyi sayfa yüklendikten sonra kurar; hareket düğmesiyle durur ve yeniden başlar */
export function kurulu(kok, yap) {
  let sahne = null, yukleniyor = false;
  const kur = async () => {
    const on = gl && motionOn(); kok.classList.toggle('canli', !!sahne && on); sahne?.ac(on); if (sahne || yukleniyor || !on) return; yukleniyor = true;
    try { await hazir; sahne = await yap(); kok.sahne = sahne; kok.classList.toggle('canli', motionOn()); sahne.ac(motionOn()); } catch (h) { console.error(h); sahne = null; kok.classList.remove('canli'); } finally { yukleniyor = false; }
  };
  addEventListener('hareket', kur); kur();
}
/** Kitapçı rafları: sayfanın altındaysa yaklaşınca kurulur */
export function vitrinler() {
  for (const v of $$('[data-vitrin]')) new IntersectionObserver((e, io) => { if (!e.some((q) => q.isIntersecting)) return; io.disconnect(); kurulu(v, async () => (await import('./vitrin.js')).createVitrin(v)); }, { rootMargin: '500px' }).observe(v);
}
/** Sahnenin çizim döngüsü: yalnız görünürken çalışır, bir şey değişmedikçe çizmez, ağır gelirse çözünürlüğü düşürür */
export function dongu(kok, { ciz, boyut, basla = () => {} }) {
  let raf = 0, son = 0, kirli = 3, kare = 0, fps = [], acik = false, gorunur = false, basladi = false; const d = { kalite: 1 };
  const adimla = (now) => {
    raf = requestAnimationFrame(adimla); const gecen = son ? now - son : 16; son = now; if (kirli <= 0) { fps.length = 0; return; } kirli--; kare++;
    fps.push(gecen); if (fps.length > 60) { const m = [...fps].sort((a, b) => a - b)[30]; fps.length = 0; if (m > 26 && d.kalite > .7) { d.kalite -= .15; boyut(); } } ciz();
  };
  const isle = () => { const calis = acik && gorunur && !document.hidden; if (calis && !raf) { son = 0; kirli = 3; raf = requestAnimationFrame(adimla); if (!basladi) { basladi = true; basla(); } } else if (!calis && raf) { cancelAnimationFrame(raf); raf = 0; } };
  return Object.assign(d, { boya: () => { kirli = 3; }, izle() { new IntersectionObserver((e) => { gorunur = e.at(-1).isIntersecting; isle(); }).observe(kok); document.addEventListener('visibilitychange', isle); new ResizeObserver(boyut).observe(kok); document.fonts.ready.then(boyut); }, ac(on) { acik = on; isle(); }, durum: () => ({ basladi, calisiyor: !!raf, kare, kalite: d.kalite }) });
}
