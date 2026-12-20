import { $, $$, motionOn, setMotion, json } from './ortak.js';

const kok = document.documentElement, metin = json('metin'); kok.classList.add('js'); kok.classList.toggle('hareketsiz', !motionOn());

/* ---- hareket düğmesi ---- */
const hb = $('.hareket'), yaz = () => { const on = motionOn(); hb.title = on ? metin.dur : metin.oyna; hb.setAttribute('aria-label', hb.title); };
yaz(); hb.addEventListener('click', () => { setMotion(!motionOn()); yaz(); ilerle(); });

/* ---- telefonda menü ---- */
const mb = $('.menuac'), menu = (o) => { document.body.classList.toggle('menu-acik', o); mb.setAttribute('aria-expanded', String(o)); };
mb.addEventListener('click', () => menu(!document.body.classList.contains('menu-acik'))); addEventListener('keydown', (e) => e.key === 'Escape' && menu(false));
document.addEventListener('click', (e) => { if (!e.target.closest('.ust')) menu(false); });

/* ---- arama: yazdıkça sonuç gelir, Enter bütün sonuçları açar ---- */
const d = $('.arama'), form = $('form', d), kutu = $('input', d), liste = $('ul', d), yok = $('p', d), tumu = $('.tumu', d); let bek, istek;
const satir = (k) => {
  const li = document.createElement('li'), a = li.appendChild(document.createElement('a')), s = document.createElement('span'), ad = s.appendChild(document.createElement('strong')); a.href = k.adres;
  if (k.kapak) a.append(Object.assign(new Image(54, 72), { src: k.kapak, alt: '' })); else a.appendChild(document.createElement('i')).style.backgroundColor = k.renk;
  ad.textContent = k.ad; s.append(k.alt); a.append(s); if (k.fiyat) a.appendChild(document.createElement('b')).textContent = k.fiyat; return li;
};
async function ara() {
  istek?.abort(); istek = new AbortController(); const q = kutu.value.trim();
  if (q.length < 2) { liste.replaceChildren(); yok.hidden = tumu.hidden = true; return; }
  try {
    const r = await fetch(`${form.dataset.ara}?q=${encodeURIComponent(q)}`, { signal: istek.signal, headers: { Accept: 'application/json' } }); if (!r.ok) throw new Error(r.status);
    const l = await r.json(); liste.replaceChildren(...l.map(satir)); yok.hidden = l.length > 0; tumu.hidden = l.length < 8; tumu.href = `${form.action}?q=${encodeURIComponent(q)}`;
  } catch (e) { if (e.name !== 'AbortError') { liste.replaceChildren(); yok.hidden = true; tumu.hidden = false; tumu.href = `${form.action}?q=${encodeURIComponent(q)}`; } }
}
kutu.addEventListener('input', () => { clearTimeout(bek); bek = setTimeout(ara, 160); });
$('.ara').addEventListener('click', (e) => { e.preventDefault(); menu(false); d.showModal(); kutu.select(); });
form.addEventListener('submit', (e) => { if (!kutu.value.trim()) e.preventDefault(); });
$('.kapa', d).addEventListener('click', () => d.close()); d.addEventListener('click', (e) => { if (e.target === d) d.close(); });
kutu.addEventListener('keydown', (e) => { if (e.key === 'Escape') { e.preventDefault(); d.close(); } }); // Esc kutuyu boşaltmak yerine pencereyi kapatsın

/* ---- kaydırdıkça açılan yelpaze: --p 0'dan 1'e ---- */
let cizim = false;
function ilerle() { cizim = false; for (const e of $$('[data-ilerle]')) { const r = e.getBoundingClientRect(); e.style.setProperty('--p', motionOn() ? Math.min(1, Math.max(0, (innerHeight * 1.02 - r.top) / (innerHeight * .3 + r.height * .5))).toFixed(3) : 1); } }
const iste = () => { if (!cizim) { cizim = true; requestAnimationFrame(ilerle); } }; addEventListener('scroll', iste, { passive: true }); addEventListener('resize', iste); ilerle();

/* ---- yazarların evi: pencere ekrana gelince perde açılır ---- */
const pencereler = $$('.apartman li');
// Sınıf ilk kareden önce eklenirse tarayıcı perdeyi oynatmadan açıyor; kısa bekleme bunun için
const ac = (e) => setTimeout(() => e.classList.add('gor'), 250);
if (pencereler.length) { const io = new IntersectionObserver((l) => l.forEach((e) => { if (e.isIntersecting) { ac(e.target); io.unobserve(e.target); } }), { threshold: .35 }); pencereler.forEach((p) => io.observe(p)); }

/* ---- yorum: sayfa yenilenmeden gönderilir ---- */
const yf = $('.yorumform');
if (yf) {
  yf.noValidate = true; const cevap = $('.cevap', yf), dugme = $('button', yf), ad = dugme.textContent;
  const soyle = (yazi, hata, alan) => { cevap.hidden = false; cevap.textContent = yazi; cevap.toggleAttribute('data-hatali', hata); const k = alan && yf.elements[alan]; if (k) { k.setAttribute('aria-invalid', 'true'); k.focus(); } cevap.scrollIntoView({ block: 'nearest' }); };
  yf.addEventListener('input', (e) => e.target.removeAttribute('aria-invalid'));
  yf.addEventListener('submit', async (e) => {
    e.preventDefault(); if (dugme.disabled) return; $$('[aria-invalid]', yf).forEach((x) => x.removeAttribute('aria-invalid')); dugme.disabled = true; dugme.textContent = yf.dataset.gidiyor;
    try { const r = await fetch(yf.action, { method: 'POST', body: new FormData(yf), headers: { Accept: 'application/json' } }), c = await r.json(); if (!c.mesaj) throw new Error(r.status); soyle(c.mesaj, !r.ok, c.alan); if (r.ok) yf.reset(); }
    catch { soyle(yf.dataset.hata, true); } finally { dugme.disabled = false; dugme.textContent = ad; }
  });
}

/* ---- kitap listesi: seçim yapınca sayfa yenilenmeden değişir; adres paylaşılabilir kalır ---- */
if (document.body.classList.contains('raflar')) {
  let sira = 0;
  const git = async (url, { ekle = true, yukari = false, odak = null } = {}) => {
    const no = ++sira, eski = $('.raf'); eski.classList.add('bekliyor');
    try {
      const r = await fetch(url); if (!r.ok) throw new Error(r.status); const yeni = new DOMParser().parseFromString(await r.text(), 'text/html'); if (no !== sira) return;
      const degis = () => { $('.raf').replaceWith(document.importNode($('.raf', yeni), true)); document.title = yeni.title; const dil = $('.dil', yeni); if (dil) $('.dil').href = dil.getAttribute('href'); };
      if (ekle) history.pushState(null, '', url);
      if (motionOn() && document.startViewTransition) await document.startViewTransition(degis).updateCallbackDone; else degis();
      if (yukari) scrollTo({ top: 0, behavior: motionOn() ? 'smooth' : 'instant' }); if (odak) $(odak)?.focus({ preventScroll: true });
    } catch { location.href = url; }
  };
  document.addEventListener('click', (e) => { const a = e.target.closest('.suzgec a, .sonuc a, .sayfalama a, .bosraf a'); if (!a || e.ctrlKey || e.metaKey || e.shiftKey || e.button) return; e.preventDefault(); git(a.href, { yukari: !!a.closest('.sayfalama'), odak: a.closest('.suzgec') ? '.suzgec [aria-current]' : null }); });
  document.addEventListener('change', (e) => { const f = e.target.closest('.secim'); if (!f) return; const p = new URLSearchParams([...new FormData(f)].filter(([, v]) => v)); git(f.action + (p.size ? `?${p}` : ''), { odak: `.secim [name="${e.target.name}"]` }); });
  addEventListener('popstate', () => git(location.href, { ekle: false }));
}
