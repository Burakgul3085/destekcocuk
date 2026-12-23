/* Yasal sayfalar: içindekiler listesi okudukça ilerler, bilgisayarda hep açıktır; yazdırma düğmesi */
import { $, $$ } from './ortak.js';

const liste = $('.icindekiler details'), yazdir = $('.yazdir');
yazdir?.addEventListener('click', () => print());

if (liste) {
  const genis = matchMedia('(min-width:1000px)'), sira = $('ol', liste), belge = $('.belge');
  const baglar = $$('a', sira), basliklar = baglar.map((a) => document.getElementById(a.hash.slice(1)));
  const boy = () => { liste.open = genis.matches; };
  boy(); genis.addEventListener('change', boy);
  // Klavyeyle de kapanmasın: geniş ekranda liste her zaman açıktır
  $('summary', liste).addEventListener('click', (e) => { if (genis.matches) e.preventDefault(); });
  sira.addEventListener('click', (e) => { if (e.target.closest('a') && !genis.matches) liste.open = false; });

  let bekle = false, simdi = -1;
  const bak = () => {
    bekle = false;
    const { top, height } = belge.getBoundingClientRect(), cizgi = innerHeight * .35;
    sira.style.setProperty('--okundu', Math.min(1, Math.max(0, (innerHeight * .8 - top) / height)).toFixed(3));
    let n = basliklar.findLastIndex((h) => h && h.getBoundingClientRect().top <= cizgi);
    if (innerHeight + scrollY >= document.documentElement.scrollHeight - 4) n = baglar.length - 1;
    if (n === simdi) return;
    baglar[simdi]?.removeAttribute('aria-current'); simdi = n;
    const a = baglar[n]; if (!a) return;
    a.setAttribute('aria-current', 'true');
    if (genis.matches && liste.scrollHeight > liste.clientHeight) liste.scrollTo({ top: a.offsetTop - liste.clientHeight / 2 });
  };
  const sor = () => { if (!bekle) { bekle = true; requestAnimationFrame(bak); } };
  addEventListener('scroll', sor, { passive: true }); addEventListener('resize', sor); bak();
}
