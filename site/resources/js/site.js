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

/* ---- blog yazısı: okuma çubuğu, bağlantı kopyalama ---- */
const cubuk = $('.okumacubugu span'), yazisi = $('.yazisi');
if (cubuk && yazisi) {
  let bekliyor = false;
  const olc = () => { bekliyor = false; const r = yazisi.getBoundingClientRect(); cubuk.style.transform = `scaleX(${Math.min(1, Math.max(0, -r.top / Math.max(1, r.height - innerHeight)))})`; };
  addEventListener('scroll', () => { if (!bekliyor) { bekliyor = true; requestAnimationFrame(olc); } }, { passive: true }); addEventListener('resize', olc); olc();
}
for (const k of $$('.kopyala')) {
  const ad = k.textContent;
  k.addEventListener('click', async () => {
    try { await navigator.clipboard.writeText(k.dataset.adres); } catch { return; }
    k.textContent = k.dataset.tamam; k.setAttribute('data-ok', ''); setTimeout(() => { k.textContent = ad; k.removeAttribute('data-ok'); }, 2200);
  });
}

/* ---- iletişim haritası: Google haritası yalnız ziyaretçi isteyince yüklenir; bir kez isteyen sonra hep görür ---- */
const HARITA = 'harita-izni', haritalar = $$('[data-harita]');
if (haritalar.length) {
  const ac = (alan) => {
    if (alan.classList.contains('yuklu')) return;
    const f = Object.assign(document.createElement('iframe'), { src: alan.dataset.harita, title: alan.dataset.baslik, loading: 'lazy', referrerPolicy: 'no-referrer-when-downgrade' });
    f.setAttribute('allowfullscreen', ''); alan.append(f); alan.classList.add('yuklu');
  };
  let izin = false; try { izin = localStorage.getItem(HARITA) === '1'; } catch { /* özel pencere */ }
  for (const alan of haritalar) {
    $('.haritaac', alan)?.addEventListener('click', () => { try { localStorage.setItem(HARITA, '1'); } catch { /* özel pencere */ } haritalar.forEach(ac); });
    if (izin) ac(alan);
  }
}

/* ---- yazı kutusu sayacı: sınıra gelince kırmızı ---- */
for (const t of $$('textarea[data-sayac]')) {
  const s = $('.sayac span', t.parentElement); if (!s) continue;
  const yaz = () => { s.textContent = t.value.length; s.parentElement.classList.toggle('dolu', t.value.length >= t.maxLength); };
  t.addEventListener('input', yaz); t.form?.addEventListener('temizlendi', yaz); yaz();
}

/* ---- formlar (yorum, iletişim, toplu alım, bülten): sayfa yenilenmeden gönderilir ---- */
for (const f of $$('form[data-gidiyor]')) {
  f.noValidate = true; const cevap = $('.cevap', f), dugme = $('button.dugme', f), ad = dugme.textContent, tesekkur = $('.tesekkur', f.parentElement);
  const alan = (n) => f.querySelector(`[name="${n}"],[name="${n}[]"]`), kutu = (n) => { const e = alan(n); return e?.closest('fieldset') || e; }, not = (n) => $(`[data-hata-icin="${n}"]`, f);
  const temizle = (n) => { kutu(n)?.removeAttribute('aria-invalid'); const h = not(n); if (h) { h.hidden = true; h.textContent = ''; } };
  const soyle = (yazi, hata, hatalar = {}) => {
    cevap.hidden = false; cevap.textContent = yazi; cevap.toggleAttribute('data-hatali', hata); const l = Object.entries(hatalar);
    for (const [n, m] of l) { kutu(n)?.setAttribute('aria-invalid', 'true'); const h = not(n); if (h) { h.textContent = m; h.hidden = false; } }
    if (l.length && l.every(([n]) => not(n))) cevap.hidden = true; // uyarı zaten kutunun altında yazıyor
    const ilk = l.length && alan($$('[name]', f).map((e) => e.name.replace('[]', '')).find((n) => hatalar[n])); if (ilk) ilk.focus(); else cevap.scrollIntoView({ block: 'nearest' });
  };
  f.addEventListener('input', (e) => e.target.name && temizle(e.target.name.replace('[]', '')));
  f.addEventListener('submit', async (e) => {
    e.preventDefault(); if (dugme.disabled) return; $$('[name]', f).forEach((x) => temizle(x.name.replace('[]', ''))); cevap.hidden = true;
    const buyuk = $$('input[type=file]', f).filter((i) => i.files[0]?.size > f.dataset.mb * 1048576); if (buyuk.length) return soyle(f.dataset.buyuk, true, Object.fromEntries(buyuk.map((i) => [i.name, f.dataset.buyuk])));
    dugme.disabled = true; dugme.textContent = f.dataset.gidiyor;
    try {
      const r = await fetch(f.action, { method: 'POST', body: new FormData(f), headers: { Accept: 'application/json' } }); if (r.status === 413) return soyle(f.dataset.buyuk || f.dataset.hata, true);
      const c = await r.json(); if (!c.mesaj) throw new Error(r.status); if (!r.ok) return soyle(c.mesaj, true, c.hatalar || (c.alan ? { [c.alan]: c.mesaj } : {}));
      f.reset(); f.dispatchEvent(new Event('temizlendi')); if (!tesekkur) return soyle(c.mesaj, false);
      $('p', tesekkur).textContent = c.mesaj; f.hidden = true; tesekkur.hidden = false; tesekkur.focus({ preventScroll: true }); tesekkur.scrollIntoView({ block: 'center', behavior: motionOn() ? 'smooth' : 'instant' });
    } catch { soyle(f.dataset.hata, true); } finally { dugme.disabled = false; dugme.textContent = ad; }
  });
  tesekkur && $('[data-yeni]', tesekkur).addEventListener('click', (e) => { e.preventDefault(); tesekkur.hidden = true; f.hidden = false; cevap.hidden = true; $('input:not([type=hidden]),select,textarea', f)?.focus(); });
}

/* ---- formdaki kitap seçimi: yazdıkça süzülür, seçilenler sayılır ---- */
const duz = (s) => s.toLocaleLowerCase('tr').normalize('NFD').replace(/\p{M}/gu, '').replaceAll('ı', 'i');
for (const k of $$('.kitapsec')) {
  const ara = $('[data-kitap-ara]', k), li = $$('li', k), say = $('.kitapsay', k), yokk = $('.kitapyok', k);
  const sayac = () => { const n = li.filter((l) => $('input', l).checked).length; say.hidden = !n; say.textContent = k.dataset.secilen.replace(':sayi', n); };
  const suz = () => { const q = duz(ara.value.trim()); let n = 0; for (const l of li) { l.hidden = !!q && !duz(l.textContent).includes(q); n += !l.hidden; } yokk.hidden = n > 0; };
  ara.addEventListener('input', suz); ara.addEventListener('keydown', (e) => e.key === 'Enter' && e.preventDefault()); k.addEventListener('change', sayac); k.closest('form').addEventListener('temizlendi', () => { suz(); sayac(); }); sayac();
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

/* ---- Google Analytics: yalnız izin verilirse yüklenir; izin altı ay sonra yeniden sorulur ---- */
const analiz = json('analiz'), bant = $('.cerez'), IZIN = 'cerez-izni';
if (analiz.id && bant) {
  const oku = () => { try { const v = JSON.parse(localStorage.getItem(IZIN)); return v && Date.now() - v.t < 182 * 864e5 ? v : null; } catch { return null; } };
  const yukle = () => {
    if (window.gtag) return; window.dataLayer = window.dataLayer || [];
    window.gtag = function gtag() { window.dataLayer.push(arguments); }; // eslint-disable-line prefer-rest-params
    gtag('consent', 'default', { ad_storage: 'denied', ad_user_data: 'denied', ad_personalization: 'denied', analytics_storage: 'granted' });
    gtag('js', new Date()); gtag('config', analiz.id);
    document.head.append(Object.assign(document.createElement('script'), { async: true, src: `https://www.googletagmanager.com/gtag/js?id=${encodeURIComponent(analiz.id)}` }));
  };
  const sil = () => document.cookie.split(';').map((c) => c.split('=')[0].trim()).filter((n) => /^_ga/.test(n)).forEach((n) => {
    for (const d of ['', location.hostname, `.${location.hostname.replace(/^www\./, '')}`]) document.cookie = `${n}=; Max-Age=0; path=/${d ? `; domain=${d}` : ''}`;
  });
  const ayar = $('.cerezac');
  const sec = (evet) => {
    const onceki = oku(); try { localStorage.setItem(IZIN, JSON.stringify({ a: evet, t: Date.now() })); } catch { /* özel pencere */ }
    bant.hidden = true; ayar.hidden = false; ayar.focus({ preventScroll: true });
    if (evet) yukle(); else if (onceki?.a) { window[`ga-disable-${analiz.id}`] = true; window.gtag?.('consent', 'update', { analytics_storage: 'denied' }); sil(); location.reload(); }
  };
  for (const b of $$('[data-cerez]', bant)) b.addEventListener('click', () => sec(b.dataset.cerez === '1'));
  ayar?.addEventListener('click', () => { bant.hidden = false; $('[data-cerez]', bant).focus(); });
  const v = oku(); if (v) { ayar.hidden = false; if (v.a) yukle(); else sil(); } else bant.hidden = false;
}

/* ---- ziyaret sayacı: çerez bırakmaz; yalnız açılan sayfanın adresi ve gelinen sitenin adı gider ---- */
const say = () => {
  if (navigator.webdriver) return; let k = ''; try { k = new URL(document.referrer).host; } catch { /* doğrudan gelmiş */ }
  navigator.sendBeacon?.(metin.sayac, new URLSearchParams({ yol: location.pathname, kaynak: k, utm: new URLSearchParams(location.search).get('utm_source') || '' }));
};
if (document.prerendering) document.addEventListener('prerenderingchange', say, { once: true }); else say();
