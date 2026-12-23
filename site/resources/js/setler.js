// Setler sayfası ve set sayfası
import { $, $$, json, motionOn } from './ortak.js';
import { kurulu, vitrinler } from './kurulu.js';

vitrinler();

/* ---- set sayfası ---- */
const masa = $('[data-takim]');
if (masa) {
  const kutu = $('.inceleme', masa), serit = $('.setserit', masa), hepsi = $('.sethepsi', masa), veri = json('kitap-veri').baskilar; let secili = null, yuklu = false, sira = 0, acilacak = false;
  kurulu(masa, async () => (await import('./takim.js')).createTakim(masa)); const sahne = () => (masa.classList.contains('canli') ? masa.sahne : null), kapak = () => $('.duz', kutu).firstElementChild.getBoundingClientRect();
  const isaretle = () => { for (const b of $$('button[data-kitap]', serit)) { const s = +b.dataset.kitap === secili; b.setAttribute('aria-pressed', String(s)); if (s) b.parentElement.parentElement.scrollTo({ left: b.offsetLeft - b.parentElement.parentElement.clientWidth / 2 + b.offsetWidth / 2, behavior: 'instant' }); } };
  async function al(id, odak = true) {
    const no = ++sira, once = secili; if (id === once) return; secili = id; masa.classList.add('elde'); serit.hidden = false; isaretle(); $('.duz', kutu).style.setProperty('--or', veri[id].oran); $('canvas', kutu)?.setAttribute('aria-label', veri[id].ad); if (odak && once === null) hepsi.focus({ preventScroll: true });
    if (once === null) { kutu.classList.remove('hazir'); await sahne()?.uc(id, kapak()); if (no !== sira) return; } else sahne()?.degis(id, kapak());
    if (!yuklu) { yuklu = true; kutu.dataset.secili = id; await import('./kitap.js'); } else kutu.dispatchEvent(new CustomEvent('sec', { detail: id }));
  }
  function birak() { if (secili === null) return; const id = secili, yer = kapak(); sira++; secili = null; acilacak = false; masa.classList.remove('elde'); serit.hidden = true; kutu.classList.remove('hazir'); sahne()?.topla(yer); $(`.takim a[data-kitap="${id}"]`, masa).focus({ preventScroll: true }); }
  kutu.addEventListener('hazir', () => { setTimeout(() => sahne()?.gizle(), 230); if (acilacak) { acilacak = false; setTimeout(() => secili !== null && kutu.kitap?.setOpen(true), 900); } });
  masa.addEventListener('click', (e) => { const a = e.target.closest('[data-kitap]'); if (!a || e.ctrlKey || e.metaKey || e.shiftKey || e.button) return; e.preventDefault(); al(+a.dataset.kitap); });
  hepsi.addEventListener('click', birak); addEventListener('keydown', (e) => { if (e.key === 'Escape' && !document.body.classList.contains('buyuk')) birak(); });
  for (const b of $$('[data-ac]')) b.addEventListener('click', () => { const id = +b.dataset.ac; scrollTo({ top: 0, behavior: motionOn() ? 'smooth' : 'instant' }); if (secili === id) { kutu.kitap?.setOpen(true); return; } acilacak = true; al(id); });
  addEventListener('resize', () => secili !== null && sahne()?.gizle());
}
