// Seriler sayfası (büyük kitap) ve seri sayfası (okuma şeridi)
import { $, $$, motionOn } from './ortak.js';
import { kurulu, vitrinler } from './kurulu.js';

vitrinler();

/* ---- büyük kitap: ayraçlar, oklar, parmakla kaydırma, klavye ---- */
const defter = $('[data-defter]');
if (defter) {
  const kitap = $('.defterkitap', defter), yapraklar = $$('.defteryaprak', kitap), ayrac = $$('.defterayrac a', defter), geri = $('.geri', defter), ileri = $('.ileri', defter), sayac = $('output', defter), n = yapraklar.length;
  let secili = 0, istenen = 0, mesgul = false; const sahne = () => (kitap.classList.contains('canli') ? kitap.sahne : null);
  const isle = () => {
    yapraklar.forEach((y, i) => { y.classList.toggle('secili', i === secili); y.inert = i !== secili; });
    for (let t = 0; t < 5; t++) document.body.style.setProperty(`--t${t}`, yapraklar[secili].style.getPropertyValue(`--t${t}`)); if (n < 2) return;
    ayrac.forEach((a, i) => { if (i !== istenen) { a.removeAttribute('aria-current'); return; } a.setAttribute('aria-current', 'true'); const u = a.closest('ul'), l = a.parentElement; u.scrollTo({ left: l.offsetLeft - (u.clientWidth - l.offsetWidth) / 2, behavior: motionOn() ? 'smooth' : 'instant' }); }); sayac.textContent = `${istenen + 1} / ${n}`; geri.disabled = istenen === 0; ileri.disabled = istenen === n - 1;
  };
  async function git(i, adres = true) {
    i = Math.max(0, Math.min(n - 1, i)); if (i === istenen) return; istenen = i; if (adres) history.replaceState(null, '', `#${yapraklar[i].id}`); isle(); if (mesgul) return; mesgul = true;
    // Hızlı basılırsa ara sayfalar atlanır, son istenene gidilir
    while (secili !== istenen) { const yeni = istenen, s = sahne(); if (s) { kitap.classList.add('donuyor'); await s.cevir(yeni); } else kitap.sahne?.otur(yeni); secili = yeni; isle(); kitap.classList.remove('donuyor'); }
    mesgul = false;
  }
  const adresten = () => { const i = yapraklar.findIndex((y) => `#${y.id}` === decodeURIComponent(location.hash)); return i < 0 ? 0 : i; };
  secili = istenen = adresten(); isle(); if (secili) scrollTo({ top: 0, behavior: 'instant' }); addEventListener('hashchange', () => git(adresten(), false));
  ayrac.forEach((a, i) => a.addEventListener('click', (e) => { if (e.ctrlKey || e.metaKey || e.shiftKey) return; e.preventDefault(); git(i); }));
  geri?.addEventListener('click', () => git(istenen - 1)); ileri?.addEventListener('click', () => git(istenen + 1));
  defter.addEventListener('keydown', (e) => { if (e.altKey || e.ctrlKey || e.metaKey) return; if (e.key === 'ArrowRight') git(istenen + 1); if (e.key === 'ArrowLeft') git(istenen - 1); });
  let bas = null; kitap.addEventListener('touchstart', (e) => { bas = e.touches.length === 1 ? [e.touches[0].clientX, e.touches[0].clientY] : null; }, { passive: true });
  kitap.addEventListener('touchend', (e) => { if (!bas) return; const dx = e.changedTouches[0].clientX - bas[0], dy = e.changedTouches[0].clientY - bas[1]; bas = null; if (Math.abs(dx) > 48 && Math.abs(dx) > Math.abs(dy) * 1.6) git(istenen + (dx < 0 ? 1 : -1)); }, { passive: true });
  kurulu(kitap, async () => (await import('./defter.js')).createDefter(kitap));
}

/* ---- seri sayfası ---- */
const acilis = $('[data-dizi]');
if (acilis) {
  const yol = $('.siraliyol'), svg = $('.kurdele', yol), duraklar = $$('.durak', yol), dizi = $('.dizi', acilis), kutu = $('.inceleme', yol), depo = $('.incelemeyeri', yol), EN = 30;
  const dar = () => innerWidth <= 760;
  /** Şeridin açılıştan çıkıp okuma yoluna girdiği yer (ekranda x) */
  const cikis = () => (dar() ? 26 : Math.min(innerWidth - 34, dizi.getBoundingClientRect().right + 8));
  // Okuma yolu: şerit kapakların arkasından geçer, aralarda görünür. Dar ekranda sol kenardan dümdüz iner
  let boy = 0;
  function ser() {
    const r = yol.getBoundingClientRect(), W = r.width, yer = duraklar.map((d) => { const q = $('.durakkitap', d).getBoundingClientRect(); return { x: q.left + q.width / 2 - r.left, ust: q.top - r.top, alt: q.bottom - r.top }; }); let x = cikis() - r.left, y = -4, d = `M${x} ${y}`;
    if (dar()) { y = yer.at(-1).alt + 40; d += `V${y}`; } else {
      const kay = (x2, y2) => { const o = (y2 - y) * .55; d += `C${x} ${y + o} ${x2} ${y2 - o} ${x2} ${y2}`; x = x2; y = y2; };
      for (const q of yer) { kay(q.x, q.ust + 20); d += `V${q.alt - 20}`; y = q.alt - 20; } y += 88; d += `V${y}`;
    }
    boy = y + 18; const cizgi = (en, renk, ek = '') => `<path d="${d}" fill="none" stroke="${renk}" stroke-width="${en}" ${ek}/>`, uc = `M${x - EN / 2} ${y - 1}h${EN}v19l${-EN / 2} -13l${-EN / 2} 13z`;
    svg.setAttribute('viewBox', `0 0 ${W} ${boy}`); svg.setAttribute('width', W); svg.setAttribute('height', boy);
    svg.innerHTML = `<g transform="translate(5 7)" opacity=".13">${cizgi(EN, '#000')}<path d="${uc}"/></g>${cizgi(EN, 'var(--t3)')}<path d="${uc}" fill="var(--t3)"/>${cizgi(EN - 7, 'var(--t1)', 'stroke-dasharray="9 6"')}${cizgi(EN - 11, 'var(--t3)')}`; ilerle();
  }
  // Kaydırdıkça uzar; hareket kapalıyken baştan serilidir
  let bekle = false; function ilerle() { bekle = false; const k = motionOn() ? Math.max(0, Math.min(boy, innerHeight * .78 - yol.getBoundingClientRect().top)) : boy; svg.style.clipPath = `inset(-10px -60px ${Math.max(-10, boy - k)}px)`; }
  const iste = () => { if (!bekle) { bekle = true; requestAnimationFrame(ilerle); } }; addEventListener('scroll', iste, { passive: true }); addEventListener('hareket', ilerle); new ResizeObserver(ser).observe(yol); addEventListener('resize', ser); ser();
  kurulu(acilis, async () => (await import('./dizi.js')).createDizi(acilis, cikis));

  $('a[href="#durak-1"]', acilis).addEventListener('click', (e) => { e.preventDefault(); const h = duraklar[0]; scrollTo({ top: scrollY + h.getBoundingClientRect().top - ($('header')?.offsetHeight ?? 76) - 30, behavior: motionOn() ? 'smooth' : 'instant' }); $('h3 a', h).focus({ preventScroll: true }); });

  /* ---- içine bak: 3D kitap kapağın yerine gelir ve açılır ---- */
  let yuklu = false;
  for (const b of $$('[data-yerinde]', yol)) b.addEventListener('click', async () => {
    const durak = b.closest('.durak'), id = +b.dataset.yerinde; if (durak.classList.contains('acik')) { kutu.kitap?.setOpen(true); return; } duraklar.forEach((d) => d.classList.toggle('acik', d === durak)); kutu.classList.remove('hazir'); $('.durakkitap', durak).append(kutu); depo.remove();
    $('.duz', kutu).style.setProperty('--or', $('.durakkitap>a', durak).style.getPropertyValue('--or')); if (dar()) kutu.scrollIntoView({ block: 'center', behavior: motionOn() ? 'smooth' : 'instant' });
    if (!yuklu) { yuklu = true; kutu.dataset.secili = id; await import('./kitap.js'); } else kutu.dispatchEvent(new CustomEvent('sec', { detail: id }));
  });
  kutu.addEventListener('hazir', () => setTimeout(() => kutu.kitap?.setOpen(true), 700));
}
