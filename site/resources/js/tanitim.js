// Tanıtım sayfası: fareyle dönen açılır kitap, kaldırılan kapakçıklar, yerine oturan parçalar
import { $, $$, motionOn } from './ortak.js';

/* ---- açılan kitap: fareyi yumuşakça izler ---- */
const bas = $('.tanitimbas'), dunya = $('.pdunya');
if (dunya && matchMedia('(hover:hover)').matches) {
  let hx = 0, hy = 0, x = 0, y = 0, raf = 0;
  const adim = () => {
    x += (hx - x) * .08; y += (hy - y) * .08;
    dunya.style.setProperty('--fx', x.toFixed(3)); dunya.style.setProperty('--fy', y.toFixed(3));
    raf = Math.abs(hx - x) + Math.abs(hy - y) > .002 ? requestAnimationFrame(adim) : 0;
  };
  const git = (a, b) => { hx = a; hy = b; if (!raf) raf = requestAnimationFrame(adim); };
  bas.addEventListener('pointermove', (e) => { if (!motionOn()) return; const r = bas.getBoundingClientRect(); git((e.clientX - r.left) / r.width * 2 - 1, (e.clientY - r.top) / r.height * 2 - 1); });
  bas.addEventListener('pointerleave', () => git(0, 0)); addEventListener('hareket', () => motionOn() || git(0, 0));
}

/* ---- kapakçıklar ---- */
for (const d of $$('.kckapak')) {
  const ic = document.getElementById(d.getAttribute('aria-controls')), koy = (acik) => { d.setAttribute('aria-expanded', String(acik)); d.parentElement.classList.toggle('acik', acik); ic.inert = !acik; };
  koy(false); d.addEventListener('click', () => koy(d.getAttribute('aria-expanded') !== 'true'));
}

/* ---- bölümler görününce parçalar yerine oturur ---- */
const io = new IntersectionObserver((e) => { for (const q of e) if (q.isIntersecting) { q.target.classList.add('geldi'); io.unobserve(q.target); } }, { rootMargin: '0px 0px -8% 0px' });
for (const b of $$('.tbolum>:is(ul,ol)')) io.observe(b);
