// Ana sayfadaki renkleri eksik resim: değilen yer, boyalı örneğin renkleriyle dolar. Boyama masasının motoruyla çalışır.
import { motionOn } from './ortak.js';
import { createMotor } from './boya-motor.js';

const al = async (u, o) => { const c = await fetch(u); if (!c.ok) throw new Error(`${c.status} ${u}`); const b = await c.blob(); try { return await createImageBitmap(b, o); } catch { return createImageBitmap(b); } };
const rgb = (s) => (s.match(/[\d.]+/g) ?? [255, 255, 255]).slice(0, 3).map((x) => x / 255);

export async function createBolum(kok) {
  const kutu = kok.querySelector('.eksikresim'), tuval = kutu.querySelector('canvas'), v = kok.dataset, kucuk = innerWidth < 760;
  const [cizgi, alan, renkli] = await Promise.all([al(v.cizgi), al(v.alan, { colorSpaceConversion: 'none', premultiplyAlpha: 'none' }), al(v.renkli)]);
  const m = await createMotor(tuval, { cizgi, alan, renkli, hafif: true, enBoy: kucuk ? 900 : 1300, golge: 0, kagit: rgb(getComputedStyle(kok.closest('.bolum')).backgroundColor), onKayip: () => kok.classList.remove('canli') });
  Object.assign(m.ayar, { arac: 'renklen', boy: kucuk ? .4 : .32, yogun: 1, kilit: false });
  const sigdir = () => { const g = tuval.clientWidth, y = tuval.clientHeight, o = Math.min(g / m.W, y / m.H); m.goster(o, (g - m.W * o) / 2, (y - m.H * o) / 2); }; sigdir(); new ResizeObserver(sigdir).observe(tuval);
  let ciziyor = false, dokundu = false, son = 0; const yer = (e) => { const r = tuval.getBoundingClientRect(); return m.noktaya(e.clientX - r.left, e.clientY - r.top); };
  const bitir = () => { if (ciziyor) { ciziyor = false; m.bitir(); } }, git = (x, y, b = .8) => { if (!ciziyor) { ciziyor = true; son = performance.now(); m.basla(x, y, b); } else { m.sur(x, y, b); if (performance.now() - son > 4000) { bitir(); } } };
  // Fare basmadan, parmak yana sürerken boyar; yukarı aşağı kaydırma sayfayı kaydırmaya devam eder
  kutu.addEventListener('pointermove', (e) => { dokundu = true; for (const q of e.getCoalescedEvents?.().length ? e.getCoalescedEvents() : [e]) git(...yer(q)); });
  kutu.addEventListener('pointerdown', (e) => { dokundu = true; git(...yer(e)); }); for (const t of ['pointerleave', 'pointercancel', 'pointerup']) kutu.addEventListener(t, bitir);
  kok.classList.add('canli');
  /** Bölüme gelince resmin ortasından bir iz geçer: burası boyanıyor */
  const davet = () => {
    if (dokundu || !motionOn()) return; const t0 = performance.now(), n = 1500; let bas = false;
    const kare = (t) => { if (dokundu) return; const k = Math.min(1, Math.max(0, (t - t0) / n)), e = k * k * (3 - 2 * k), x = m.W * (.2 + .6 * e), y = m.H * (.52 + .13 * Math.sin(e * 9.4)); if (!bas) { bas = true; ciziyor = true; m.basla(x, y, .8); } else m.sur(x, y, .8); if (k < 1) requestAnimationFrame(kare); else bitir(); }; requestAnimationFrame(kare);
  };
  new IntersectionObserver(([e], io) => { if (e.isIntersecting) { io.disconnect(); setTimeout(davet, 350); } }, { threshold: .55 }).observe(kutu);
  return { motor: m, davet };
}
