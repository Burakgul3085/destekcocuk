// Sitenin altındaki deniz: ördek dalar, balıklar kaçar, ışık imleci izler. Hepsi süs; bağlantılar bu dosya olmadan da çalışır.
import { $, $$, motionOn } from './ortak.js';

const alt = $('.altbilgi'), dip = alt && $('.dip', alt);
if (dip) {
  // Görünmezken hiçbir şey oynamaz
  let gorunur = false; new IntersectionObserver((es) => { gorunur = es.at(-1).isIntersecting; alt.classList.toggle('gorunur', gorunur); if (gorunur) kay(); }, { rootMargin: '80px' }).observe(alt);
  // Katmanlar sayfa kayarken farklı hızda gider: derinlik
  let sira = 0; const kay = () => { sira = 0; if (!gorunur || !motionOn()) return; const r = alt.getBoundingClientRect(); dip.style.setProperty('--kay', Math.max(-1, Math.min(1, (r.top + r.height / 2 - innerHeight / 2) / innerHeight)).toFixed(3)); };
  addEventListener('scroll', () => { if (gorunur && !sira) sira = requestAnimationFrame(kay); }, { passive: true });
  const isik = $('.dipisik', dip); let yer = null, cizim = 0;
  if (matchMedia('(hover:hover)').matches) alt.addEventListener('pointermove', (e) => { yer = e; if (!cizim) cizim = requestAnimationFrame(() => { cizim = 0; const r = dip.getBoundingClientRect(); isik.style.transform = `translate(${yer.clientX - r.left}px,${yer.clientY - r.top}px)`; }); });

  const kabarcik = (kutu, x, y, n) => { for (let i = 0; i < n; i++) { const b = document.createElement('b'), s = 7 + Math.random() * 15; b.className = 'kabarcik'; b.setAttribute('aria-hidden', 'true'); Object.assign(b.style, { width: `${s}px`, height: `${s}px`, left: `${x + (Math.random() - .5) * 60}px`, top: `${y}px` }); kutu.append(b); b.animate([{ transform: 'translateY(0) scale(.3)', opacity: 0 }, { opacity: 1, offset: .2 }, { transform: `translate(${(Math.random() - .5) * 50}px,${-70 - Math.random() * 80}px)`, opacity: 0 }], { duration: 900 + Math.random() * 800, delay: i * 90, easing: 'ease-out', fill: 'both' }).finished.then(() => b.remove(), () => b.remove()); } };

  const ordek = $('.yuzen', alt); let daldi = false;
  ordek?.addEventListener('click', async () => {
    if (daldi || !motionOn()) return; daldi = true; const kutu = ordek.parentElement, r = ordek.getBoundingClientRect(), k = kutu.getBoundingClientRect(), x = r.left - k.left + r.width / 2; ordek.style.animationPlayState = 'paused';
    const a = $('img', ordek).animate([{ transform: 'none' }, { transform: 'translate(-3%,-16%) rotate(-12deg)', offset: .14, easing: 'ease-in' }, { transform: 'translate(26%,150%) rotate(62deg)', offset: .36 }, { transform: 'translate(0,150%) rotate(-24deg)', offset: .64, easing: 'ease-out' }, { transform: 'translate(0,-20%) rotate(-8deg)', offset: .84, easing: 'ease-in-out' }, { transform: 'none' }], { duration: 2700 });
    setTimeout(() => kabarcik(kutu, x, 92, 9), 950); try { await a.finished; } catch { /* hareket kapatıldı */ } ordek.style.animationPlayState = ''; daldi = false;
  });
  // Dokunulan balık ileri fırlar, biraz sonra geri gelir
  for (const y of $$('.yuzer', dip)) y.addEventListener('click', (e) => {
    const m = $('img', y); if (!motionOn() || m.getAnimations().length) return; const r = dip.getBoundingClientRect(); kabarcik(dip, e.clientX - r.left, e.clientY - r.top, 6); const kucuk = m.offsetWidth < 160;
    m.animate(kucuk ? [{ transform: 'none', opacity: 1 }, { transform: 'translateX(12%) scaleX(.9)', offset: .08, easing: 'ease-in' }, { transform: 'translateX(-420%)', opacity: 0, offset: .34 }, { transform: 'translateX(260%)', opacity: 0, offset: .6, easing: 'ease-out' }, { transform: 'none', opacity: 1 }] : [{ transform: 'none' }, { transform: 'translateY(-9%) rotate(-7deg)', offset: .3 }, { transform: 'translateY(4%) rotate(5deg)', offset: .65 }, { transform: 'none' }], { duration: kucuk ? 3600 : 1500, easing: 'ease-in-out' });
  });
  $('.yukari', alt)?.addEventListener('click', (e) => { e.preventDefault(); scrollTo({ top: 0, behavior: motionOn() ? 'smooth' : 'instant' }); $('.logo')?.focus({ preventScroll: true }); });
  addEventListener('hareket', (e) => { if (!e.detail) for (const m of $$('.yuzen img,.yuzer img,.kabarcik', alt)) m.getAnimations().forEach((a) => a.cancel()); });
}
