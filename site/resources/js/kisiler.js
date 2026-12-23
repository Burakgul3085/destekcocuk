// Yazarlar ve çizerler: liste sayfasındaki hikâye ağacı ile kişi sayfasındaki çalışma odası. 3D sonradan gelir; gelmezse resimler kalır.
import { $, $$, motionOn } from './ortak.js';

const gl = (() => { try { return !!document.createElement('canvas').getContext('webgl2'); } catch { return false; } })(), sayfa = document.body;
// Sahneyi sayfa yüklendikten sonra kurar; hareket düğmesiyle durur ve yeniden başlar
function kurulu(kok, sinif, yap) {
  let sahne = null, yukleniyor = false;
  const kur = async () => {
    const on = gl && motionOn(); sayfa.classList.toggle(sinif, !!sahne && on); sahne?.ac(on); if (sahne || yukleniyor || !on) return; yukleniyor = true;
    try { await document.fonts.ready; sahne = await yap(); kok.sahne = sahne; sayfa.classList.toggle(sinif, motionOn()); sahne.ac(motionOn()); } catch (h) { console.error(h); sahne = null; sayfa.classList.remove(sinif); } finally { yukleniyor = false; }
  };
  addEventListener('hareket', kur); if (document.readyState === 'complete') kur(); else addEventListener('load', kur, { once: true });
}

/* ---- ağaç ---- */
const agac = $('[data-agac]');
if (agac) {
  const evler = $$('.agacev', agac), dugmeler = $$('.agacsuz button', agac); let rol = '';
  if (evler.length) kurulu(agac, 'agaccanli', async () => { const { createAgac } = await import('./agac.js'), s = await createAgac(agac); s.sec(rol); return s; });
  for (const d of dugmeler) d.addEventListener('click', () => { rol = d.dataset.rol; for (const b of dugmeler) b.setAttribute('aria-pressed', b === d); for (const e of evler) e.classList.toggle('uyuyor', !!rol && !e.dataset.rol.split(' ').includes(rol)); agac.sahne?.sec(rol); });
}

/* ---- çalışma odası ---- */
const oda = $('[data-oda]');
if (oda) kurulu(oda, 'odacanli', async () => {
  const { createOda } = await import('./oda.js'), s = await createOda(oda, JSON.parse(oda.dataset.oda)); $('.odadugme', oda).hidden = $('.odaipucu', oda).hidden = false;
  for (const b of $$('.odadugme button', oda)) { b.addEventListener('click', () => { s.oyna(b.dataset.esya); $('.odaipucu', oda).classList.add('bitti'); }); for (const [o, v] of [['pointerenter', 1], ['focus', 1], ['pointerleave', 0], ['blur', 0]]) b.addEventListener(o, () => s.uzerinde(b.dataset.esya, !!v)); }
  return s;
});
