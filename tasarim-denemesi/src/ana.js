import { shell, motionOn, toast, kart, kesikler, ilerleme, gorunce, $, $$ } from './ui.js';
import { books, seri, kisiler, yazilar } from './veri.js';
import { spreads } from './sahne-veri.js';
import { onizleme } from './onizleme.js';

const ages = ['0-3', '3-5', '6-8', '9-12']; let stage = null, viewer = null;
shell({ onMotion: (on) => { stage?.setMotion(on); viewer?.setMotion(on); } }); kesikler();
const behavior = () => motionOn() ? 'smooth' : 'instant';

/* ---- hareket kapalıysa sahne açık hâliyle başlar, beklerken de o kare durur ---- */
if (!motionOn()) $$('.ilk source, .ilk img').forEach((e) => { const k = e.matches('img') ? 'src' : 'srcset'; e[k] = e[k].replace('kapali', 'acik'); });

/* ---- sahnenin yazıları ve ayraçları ---- */
$('.yaslar').innerHTML = ages.map((a) => `<button type="button" class="dugme" data-yas="${a}">${a} yaş</button>`).join('');
$('.ayrac').innerHTML = spreads.map((s, i) => `<button type="button" data-git="${i}">${s.ad}</button>`).join('');
let shown = -1; const sc = $('.sahne'), steps = spreads.length;
function show(i) {
  if (i === shown) return; shown = i; const s = spreads[i]; sc.style.setProperty('--zemin', s.renk.orta); document.body.classList.toggle('koyu', s.dark); sc.classList.toggle('koyu', s.dark);
  $$('.yazi').forEach((e, k) => { e.classList.toggle('acik', k === i); e.inert = k !== i; }); $$('.ayrac button').forEach((b, k) => k === i ? b.setAttribute('aria-current', 'true') : b.removeAttribute('aria-current'));
}
const onScroll = () => { const span = sc.offsetHeight - innerHeight, p = Math.min(1, Math.max(0, (scrollY - sc.offsetTop) / span)), i = Math.min(steps - 1, Math.floor(p * steps * .999)); show(i); stage?.goTo(i); document.body.classList.toggle('sahnede', scrollY < span + 24); };
addEventListener('scroll', onScroll, { passive: true }); addEventListener('resize', onScroll); onScroll();
const goSpread = (i) => scrollTo({ top: sc.offsetTop + (sc.offsetHeight - innerHeight) * (i + .5) / steps, behavior: behavior() });
const goAge = (a) => { filter(a); $('#yeni').scrollIntoView({ behavior: behavior() }); };
document.addEventListener('click', (e) => { const g = e.target.closest('[data-git]'), y = e.target.closest('button[data-yas]'), r = e.target.closest('[data-ray]'); if (g) goSpread(+g.dataset.git); if (y) y.closest('.suzgec') ? filter(y.dataset.yas, true) : goAge(y.dataset.yas); if (r) ray.scrollBy({ left: +r.dataset.ray * ray.clientWidth * .7, behavior: behavior() }); });

/* ---- raf ---- */
const ray = $('.ray'); $('.suzgec').innerHTML = ['', ...ages].map((a) => `<button type="button" data-yas="${a}">${a ? a + ' yaş' : 'Hepsi'}</button>`).join(''); ray.innerHTML = books.map(kart).join('');
const oklar = () => { const max = ray.scrollWidth - ray.clientWidth; $('.rayok').hidden = max < 8; $('[data-ray="-1"]').disabled = ray.scrollLeft < 8; $('[data-ray="1"]').disabled = ray.scrollLeft > max - 8; };
function filter(a, anim) {
  const f = () => { let n = 0; $$('li', ray).forEach((l) => { const ok = !a || l.dataset.yas === a; l.hidden = !ok; n += ok; }); $('.bosraf').hidden = n > 0; $$('.suzgec button').forEach((b) => b.setAttribute('aria-pressed', String(b.dataset.yas === a))); ray.scrollLeft = 0; oklar(); };
  if (anim && motionOn() && document.startViewTransition) document.startViewTransition(f); else f();
}
filter(''); ray.addEventListener('scroll', oklar, { passive: true }); addEventListener('resize', oklar);

/* ---- seri yelpazesi ---- */
const ilk = books[0]; $('.yelpaze').innerHTML = [{ slug: ilk.slug, title: ilk.title, no: 1 }, ...seri].map((s, i) => `<a style="--i:${i}" ${i ? `href="#" data-sonra="${s.title}"` : 'href="/kitap.html"'}><img src="/kapak/${s.slug}.webp" alt="${s.no}. kitap: ${s.title}" width="900" height="1200" loading="lazy"></a>`).join('');

/* ---- yazar ve çizerler ---- */
$('.apartman ul').innerHTML = kisiler.map((k, i) => `<li style="--i:${i}"><a href="#" data-sonra="${k.ad} sayfası"><span class="pencere"><img src="/cizim/${k.img}.webp" alt="" loading="lazy" width="420" height="520"><span class="perde"></span><span class="perde sag"></span></span><span class="pervaz"><strong>${k.ad}</strong><span>${k.is}, ${k.n} kitap</span></span><q>${k.soz}</q></a></li>`).join('');

/* ---- blog ---- */
$('.yaziizgara').innerHTML = yazilar.map((y) => `<article><a href="#" data-sonra="Bu yazı"><span class="resim"><img src="/blog/${y.img}.webp" alt="" width="1400" height="933" loading="lazy"></span><span class="ust2">${y.tur} · ${y.sure}</span><h3>${y.baslik}</h3><p>${y.ozet}</p></a></article>`).join('');

/* ---- bülten: bu denemede kayıt almaz, bunu açıkça söyler ---- */
$('.bulten form').addEventListener('submit', (e) => { e.preventDefault(); const i = $('#eposta'); if (!i.checkValidity()) { i.setAttribute('aria-invalid', 'true'); i.focus(); toast('E-posta adresini kontrol edin. Örnek: ad@site.com'); return; } i.removeAttribute('aria-invalid'); toast('Bu bir deneme: adresiniz kaydedilmedi. Kayıt, yönetim paneliyle birlikte açılacak.'); });

ilerleme(); gorunce('.apartman li');

/* ---- 3D bölümler ---- */
const gl = (() => { try { return !!document.createElement('canvas').getContext('webgl2'); } catch { return false; } })();
(async () => {
  if (!gl) { document.body.classList.add('sahnesiz'); $('.icine .masa').innerHTML = `<img class="duz" src="/kapak/${ilk.slug}.webp" alt="${ilk.title} kapağı">`; $('.icine .ac').remove(); return; }
  const io = new IntersectionObserver(async ([e]) => { if (!e.isIntersecting) return; io.disconnect(); viewer = await onizleme($('.icine'), ilk, { big: false }); window.__viewer = viewer; }, { rootMargin: '900px' });
  try { const { createStage } = await import('./stage.js'); stage = await createStage($('.sabit canvas'), { motion: motionOn(), small: innerWidth < 760, onLink: goAge }); $('.sabit').classList.add('hazir'); stage.open(); onScroll(); window.__stage = stage; } catch (err) { console.error(err); document.body.classList.add('sahnesiz'); }
  io.observe($('.icine'));
})();
