// Blog: listedeki dergi köşkü ve askılar; yazı sayfasında okuma çubuğu, başlık listesi, bağlantı kopyalama
import { $, $$, motionOn } from './ortak.js';

/* ---- askılar görününce dergiler ipe takılır ---- */
const askilar = $$('.aski');
if (askilar.length && motionOn() && matchMedia('(min-width:701px)').matches) {
  const io = new IntersectionObserver((es) => es.forEach((e) => { if (e.isIntersecting) { io.unobserve(e.target); e.target.classList.add('geldi'); e.target.classList.remove('bekle'); setTimeout(() => e.target.classList.remove('geldi'), 1400); } }), { threshold: .12 });
  for (const a of askilar) if (a.getBoundingClientRect().top > innerHeight * .92) { a.classList.add('bekle'); io.observe(a); }
}

/* ---- yazı: okuma çubuğundaki ördek, bulunulan başlık ---- */
const cubuk = $('.okumacubugu'), yaprak = $('.yaprak'), basliklar = $$('.bolumler a').map((a) => ({ a, h: document.getElementById(decodeURIComponent(a.hash.slice(1))) })).filter((b) => b.h);
if (cubuk && yaprak) {
  let bekliyor = false;
  const olc = () => {
    bekliyor = false; const r = yaprak.getBoundingClientRect(), bas = r.top + scrollY - innerHeight * .75, son = r.bottom + scrollY - innerHeight * .92, ok = Math.min(1, Math.max(0, (scrollY - Math.max(0, bas)) / Math.max(1, son - Math.max(0, bas))));
    cubuk.style.setProperty('--ok', ok.toFixed(4)); cubuk.classList.toggle('basladi', ok > .01); cubuk.classList.toggle('bitti', ok >= .995);
    if (basliklar.length) { const su = basliklar.filter((b) => b.h.getBoundingClientRect().top < innerHeight * .4).at(-1); for (const b of basliklar) if (b === su) b.a.setAttribute('aria-current', 'true'); else b.a.removeAttribute('aria-current'); }
  };
  addEventListener('scroll', () => { if (!bekliyor) { bekliyor = true; requestAnimationFrame(olc); } }, { passive: true }); addEventListener('resize', olc); addEventListener('load', olc); olc();
}
// Dar ekranda başlık listesi kapalı, ince bir satır olarak durur
const bolumler = $('.bolumler');
if (bolumler) { const dar = matchMedia('(max-width:1059px)'), uy = () => { bolumler.open = !dar.matches; }; dar.addEventListener('change', uy); uy(); bolumler.addEventListener('click', (e) => { if (dar.matches && e.target.closest('a')) bolumler.open = false; }); }

for (const k of $$('.kopyala')) {
  const yazi = $('span', k), ad = yazi.textContent; let z = 0;
  k.addEventListener('click', async () => { try { await navigator.clipboard.writeText(k.dataset.adres); } catch { return; } clearTimeout(z); yazi.textContent = k.dataset.tamam; k.setAttribute('data-ok', ''); z = setTimeout(() => { yazi.textContent = ad; k.removeAttribute('data-ok'); }, 2200); });
}
$('.bosnot')?.addEventListener('click', (e) => { const g = $('#yorum-ad'); if (!g) return; e.preventDefault(); g.focus({ preventScroll: true }); g.closest('.yorumkart').scrollIntoView({ block: 'nearest', behavior: motionOn() ? 'smooth' : 'instant' }); });

/* ---- 3D köşk: sayfa yüklendikten sonra gelir; hareket kapalıysa ya da açılamazsa resmi kalır ---- */
const kosk = $('[data-kosk]');
if (kosk) {
  const gl = (() => { try { return !!document.createElement('canvas').getContext('webgl2'); } catch { return false; } })(), sayfa = document.body; let sahne = null, yukleniyor = false;
  const kur = async () => {
    const on = gl && motionOn(); sayfa.classList.toggle('koskcanli', !!sahne && on); sahne?.ac(on); if (sahne || yukleniyor || !on) return; yukleniyor = true;
    try {
      await document.fonts.load(`800 40px ${getComputedStyle(document.documentElement).getPropertyValue('--baslik')}`, 'A').catch(() => {});
      const { createKosk } = await import('./kosk.js'); sahne = await createKosk($('canvas', kosk), $('.koskyer', kosk), kosk.closest('.koskust'), JSON.parse(kosk.dataset.kosk)); kosk.sahne = sahne; sayfa.classList.toggle('koskcanli', motionOn()); sahne.ac(motionOn());
      const d = $('.tezgah a', kosk); if (d) { d.addEventListener('pointerenter', () => sahne.sevin(true)); d.addEventListener('pointerleave', () => sahne.sevin(false)); }
    } catch (h) { console.error(h); sahne = null; sayfa.classList.remove('koskcanli'); } finally { yukleniyor = false; }
  };
  addEventListener('hareket', kur); if (document.readyState === 'complete') kur(); else addEventListener('load', kur, { once: true });
}
