// Ana sayfa: açılan kitap sahnesi, kitap rafı, sayfaları çevrilen kitap
import { $, $$, motionOn, json } from './ortak.js';

const behavior = () => motionOn() ? 'smooth' : 'instant', gl = (() => { try { return !!document.createElement('canvas').getContext('webgl2'); } catch { return false; } })();

/* ---- sahne ---- */
const sc = $('.sahne');
if (sc) {
  const veri = json('sahne-veri'), sayfalar = veri.sayfalar, n = sayfalar.length, sabit = $('.sabit'); let stage = null, shown = 0;
  const bosluk = () => sc.offsetHeight - innerHeight;
  function show(i) {
    if (document.body.classList.contains('sahnesiz')) i = 0; if (i === shown) return; shown = i; const s = sayfalar[i]; sc.style.setProperty('--zemin', s.renk.orta); document.body.classList.toggle('koyu', s.koyu);
    $$('.yazi', sc).forEach((e, k) => e.classList.toggle('acik', k === i)); $$('.ayrac button').forEach((b, k) => k === i ? b.setAttribute('aria-current', 'true') : b.removeAttribute('aria-current'));
  }
  const onScroll = () => { const span = bosluk(), p = span > 0 ? Math.min(1, Math.max(0, (scrollY - sc.offsetTop) / span)) : 0, i = Math.min(n - 1, Math.floor(p * n * .999)); show(i); stage?.goTo(i); document.body.classList.toggle('ustsuz', scrollY < sc.offsetTop + Math.max(span, 0) + 24); };
  addEventListener('scroll', onScroll, { passive: true }); addEventListener('resize', onScroll); onScroll();
  document.addEventListener('click', (e) => { const g = e.target.closest('[data-git]'); if (g) scrollTo({ top: sc.offsetTop + bosluk() * (+g.dataset.git + .5) / n, behavior: behavior() }); });
  addEventListener('hareket', (e) => stage?.setMotion(e.detail));
  const git = (o) => { if (o.dis) open(o.href, '_blank', 'noopener'); else location.href = o.href; };
  (async () => {
    try {
      if (!gl) throw new Error('3D desteklenmiyor'); const { createStage } = await import('./stage.js'); await document.fonts.load(`800 40px ${getComputedStyle(document.documentElement).getPropertyValue('--baslik')}`, 'A').catch(() => {});
      stage = await createStage($('canvas', sabit), { veri, motion: motionOn(), small: innerWidth < 760, onLink: git }); sabit.classList.add('hazir'); stage.open(); onScroll(); window.__stage = stage;
    } catch (h) { if (gl) console.error(h); $$('.ilk source, .ilk img').forEach((e) => { const k = e.matches('img') ? 'src' : 'srcset'; e[k] = e[k].replace('-kapali.', '-acik.'); }); document.body.classList.add('sahnesiz'); show(0); } // 3D yoksa açık kitabın resmi durur
  })();
}

/* ---- raf: oklar ve yaş düğmeleri ---- */
for (const raf of $$('.raf')) {
  const ray = $('.ray', raf), geri = $('[data-ray="-1"]', raf), ileri = $('[data-ray="1"]', raf), bos = $('.rafbos', raf); if (!ray) continue;
  const oklar = () => { const max = ray.scrollWidth - ray.clientWidth; geri.parentElement.hidden = max < 8; geri.disabled = ray.scrollLeft < 8; ileri.disabled = ray.scrollLeft > max - 8; };
  const suz = (yas) => {
    const gor = $$('li', ray).filter((l) => { l.classList.remove('bas', 'son'); l.hidden = !!yas && !l.dataset.yas.split(' ').includes(yas); return !l.hidden; });
    gor[0]?.classList.add('bas'); gor.at(-1)?.classList.add('son'); ray.hidden = !gor.length; bos.hidden = gor.length > 0; ray.scrollLeft = 0; $$('[data-yas]:is(button)', raf).forEach((b) => b.setAttribute('aria-pressed', String(b.dataset.yas === yas))); oklar();
  };
  raf.addEventListener('click', (e) => { const y = e.target.closest('button[data-yas]'), r = e.target.closest('[data-ray]'); if (y) motionOn() && document.startViewTransition ? document.startViewTransition(() => suz(y.dataset.yas)) : suz(y.dataset.yas); if (r) ray.scrollBy({ left: +r.dataset.ray * ray.clientWidth * .7, behavior: behavior() }); });
  ray.addEventListener('scroll', oklar, { passive: true }); addEventListener('resize', oklar); oklar();
}

/* ---- sayfaları çevrilen kitap yaklaşınca yüklenir ---- */
const ic = $('.icine');
if (ic) { const io = new IntersectionObserver(([e]) => { if (e.isIntersecting) { io.disconnect(); import('./kitap.js').catch(console.error); } }, { rootMargin: '900px' }); io.observe(ic); }
