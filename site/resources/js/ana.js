// Ana sayfa: açılan kitap sahnesi, kitap rafı, sayfaları çevrilen kitap
import { $, $$, motionOn, json, sirayla, uc3 } from './ortak.js';

// Sahneler ekrana bu kadar kala hazırlanmaya başlar: teker teker kuruldukları için erken davranılır
const YAKIN = '2200px', behavior = () => motionOn() ? 'smooth' : 'instant';

/* ---- sahne ---- */
const sc = $('.sahne');
if (sc) {
  const veri = json('sahne-veri'), sayfalar = veri.sayfalar, n = sayfalar.length, sabit = $('.sabit'); let stage = null, shown = 0;
  // Ölçüler her kaydırmada yeniden alınmaz (sayfaya baştan yerleşim yaptırır), yalnız boy değişince
  let bas = 0, boy = 0; const olc = () => { bas = sc.offsetTop; boy = sc.offsetHeight; }, bosluk = () => boy - innerHeight; olc();
  function show(i) {
    if (document.body.classList.contains('sahnesiz')) i = 0; if (i === shown) return; shown = i; const s = sayfalar[i]; sc.style.setProperty('--zemin', s.renk.orta); document.body.classList.toggle('koyu', s.koyu);
    $$('.yazi', sc).forEach((e, k) => e.classList.toggle('acik', k === i)); $$('.ayrac button').forEach((b, k) => k === i ? b.setAttribute('aria-current', 'true') : b.removeAttribute('aria-current'));
  }
  const onScroll = () => { const span = bosluk(), p = span > 0 ? Math.min(1, Math.max(0, (scrollY - bas) / span)) : 0, i = Math.min(n - 1, Math.floor(p * n * .999)); show(i); stage?.goTo(i); document.body.classList.toggle('ustsuz', scrollY < bas + Math.max(span, 0) + 24); };
  addEventListener('scroll', onScroll, { passive: true }); addEventListener('resize', () => { olc(); onScroll(); }); new ResizeObserver(() => { olc(); onScroll(); }).observe(document.body); onScroll();
  const hedef = (i) => bas + bosluk() * (i + .5) / n;
  document.addEventListener('click', (e) => { const g = e.target.closest('[data-git]'); if (g) scrollTo({ top: hedef(+g.dataset.git), behavior: behavior() }); });
  // Fare tekerleği ve dokunmatik yüzey: sahnedeyken her dürtü bir sonraki (ya da önceki) sahneye geçirir.
  // Geçişten sonra gelen kayma artığı yutulur; ilk ya da son sahnenin dışına doğru kaydırınca sayfa olağan biçimde akar.
  let adim = -1e4, son = 0;
  addEventListener('wheel', (e) => {
    if (n < 2 || e.ctrlKey || document.body.classList.contains('sahnesiz')) return;
    const span = bosluk(), y = scrollY - bas, simdi = performance.now(), sessiz = simdi - son > 200; son = simdi;
    if (span <= 0 || y < -2 || y > span + 2 || Math.abs(e.deltaY) < Math.abs(e.deltaX)) return;
    if (simdi - adim < 650 || (!sessiz && simdi - adim < 1400)) { e.preventDefault(); return; }
    const i = Math.min(n - 1, Math.floor(Math.max(0, y / span) * n * .999)), j = i + Math.sign(e.deltaY);
    if (!e.deltaY || j < 0 || j >= n) return;
    e.preventDefault(); adim = simdi; scrollTo({ top: hedef(j), behavior: behavior() });
  }, { passive: false });
  addEventListener('hareket', (e) => stage?.setMotion(e.detail));
  // yazıların ekranda kapladığı yer: sahne parçaları bunun altına sığdırılır
  const engel = (i) => {
    const y = $$('.yazi', sc)[i], k = $$(':scope > p, :scope > ul', y); if (!k.length) return null; const r = k.map((e) => e.getBoundingClientRect());
    return { sol: Math.min(...r.map((q) => q.left)), sag: Math.max(...r.map((q) => q.right)), alt: Math.max(...r.map((q) => q.bottom)) - y.getBoundingClientRect().top + y.parentElement.offsetTop };
  };
  const git = (o) => { if (o.dis) open(o.href, '_blank', 'noopener'); else location.href = o.href; };
  (async () => {
    try {
      if (!uc3()) throw new Error('3D desteklenmiyor'); const { createStage } = await import('./stage.js'); await document.fonts.load(`800 40px ${getComputedStyle(document.documentElement).getPropertyValue('--baslik')}`, 'A').catch(() => {});
      stage = await sirayla(sc, () => createStage($('canvas', sabit), { veri, motion: motionOn(), small: innerWidth < 760, onLink: git, engel })); sabit.classList.add('hazir'); stage.open(); onScroll(); window.__stage = stage;
    } catch (h) { if (uc3()) console.error(h); $$('.ilk source, .ilk img').forEach((e) => { const k = e.matches('img') ? 'src' : 'srcset'; e[k] = e[k].replace('-kapali.', '-acik.'); }); document.body.classList.add('sahnesiz'); show(0); } // 3D yoksa açık kitabın resmi durur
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
// Orman gelince eklenecek yıldızlarla ipucunun yeri baştan ayrılır; yoksa bölüm sonradan uzayıp altındaki sayfayı iter
const yerAc = (ac) => {
  const kok = $('.okuma', ic), veri = json('okuma-veri'), dizi = $('.yildizlik', kok); if (!kok || !veri.oyun) return;
  kok.classList.toggle('yerli', ac); $('.okumanot', kok).textContent = ac ? veri.metin.ipucu : ''; dizi.hidden = !ac; dizi.replaceChildren(...(ac ? [document.createElement('li')] : []));
};
if (ic && uc3()) yerAc(true);
if (ic) { const io = new IntersectionObserver((es) => { if (es.some((e) => e.isIntersecting)) { io.disconnect(); import('./kitap.js').catch(console.error); orman(); } }, { rootMargin: YAKIN }); io.observe(ic); }
// Kitabın çevresindeki orman ayrı yüklenir; kurulamazsa kitap yine çalışır
async function orman() {
  const kok = $('.okuma', ic); if (!kok || !uc3()) return;
  try { const { createOkuma } = await import('./okuma.js'), o = await sirayla(kok, () => createOkuma(kok, { motion: motionOn() })); kok.sahne = o; addEventListener('hareket', (e) => o.setMotion(e.detail)); } catch (h) { console.error(h); yerAc(false); }
}

/* ---- sığmayan liste oklarla da gezilir (parmakla ve klavyeyle zaten kayar) ---- */
function kayan(liste, ok) {
  const [geri, ileri] = $$('button', ok), oklar = () => { const max = liste.scrollWidth - liste.clientWidth; ok.hidden = max < 8; geri.disabled = liste.scrollLeft < 8; ileri.disabled = liste.scrollLeft > max - 8; };
  ok.addEventListener('click', (e) => { const d = e.target.closest('[data-ray]'); if (d) liste.scrollBy({ left: +d.dataset.ray * liste.clientWidth * .6, behavior: behavior() }); }); liste.addEventListener('scroll', oklar, { passive: true }); addEventListener('resize', oklar); oklar();
}

/* ---- yüzen kitaplar: 3D sahne yaklaşınca yüklenir; hareket kapalıysa ya da 3D yoksa sabit liste kalır ---- */
for (const kok of $$('[data-yuzen]')) {
  let sahne = null, yolda = false, yakin = false;
  kayan($('.yuzenler', kok), $('.yuzenok', kok));
  const kur = async () => {
    if (sahne) return sahne.ac(motionOn()); if (yolda || !yakin || !uc3() || !motionOn()) return; yolda = true;
    try { await document.fonts.load(`800 40px ${getComputedStyle(document.documentElement).getPropertyValue('--baslik')}`, 'A').catch(() => {}); const { createYuzen } = await import('./yuzen.js'); sahne = await sirayla(kok, () => createYuzen(kok)); kok.sahne = sahne; sahne.ac(motionOn()); } catch (h) { console.error(h); kok.classList.remove('uc'); }
  };
  new IntersectionObserver((es, io) => { if (es.some((e) => e.isIntersecting)) { io.disconnect(); yakin = true; kur(); } }, { rootMargin: YAKIN }).observe(kok); addEventListener('hareket', kur);
}

/* ---- hediye kutuları: 3D sahne yaklaşınca yüklenir; hareket kapalıysa kutular açık ve sabit durur ---- */
for (const kok of $$('[data-hediye]')) {
  kayan($('.hediyeler', kok), $('.oklar', kok)); if (!uc3()) continue;
  new IntersectionObserver(async ([e], io) => {
    if (!e.isIntersecting) return; io.disconnect();
    try { await document.fonts.load(`800 40px ${getComputedStyle(document.documentElement).getPropertyValue('--baslik')}`, 'A').catch(() => {}); const { createHediye } = await import('./hediye.js'), o = await sirayla(kok, () => createHediye(kok, { motion: motionOn() })); kok.sahne = o; addEventListener('hareket', (x) => o.setMotion(x.detail)); } catch (h) { console.error(h); kok.classList.remove('uc'); }
  }, { rootMargin: YAKIN }).observe(kok);
}

/* ---- masal evi: ışıklar ve balonlar 3D olmadan da çalışır; sahne "oda" olayını dinler ---- */
for (const kok of $$('[data-ev]')) {
  const odalar = $$('.odalar>li', kok), sayac = $('.evsayac', kok), hepsi = $('.hepsi', kok), davet = sayac.textContent, dugme = (li) => $('.oda', li); let acik = null;
  const yaz = () => { const n = odalar.filter((li) => li.classList.contains('yandi')).length, son = n === odalar.length; sayac.textContent = son ? sayac.dataset.bitti : n ? sayac.dataset.sayac.replace(':sayi', n).replace(':toplam', odalar.length) : davet; hepsi.classList.toggle('tamam', son); };
  const isik = (li, yan, bekle = 0) => { if (li.classList.contains('yandi') === yan) return; li.classList.toggle('yandi', yan); kok.dispatchEvent(new CustomEvent('oda', { detail: { no: odalar.indexOf(li), yan, bekle } })); };
  const balon = (li) => { if (acik) { acik.classList.remove('acik'); dugme(acik).setAttribute('aria-expanded', 'false'); } acik = li; if (!li) return; li.classList.add('acik'); dugme(li).setAttribute('aria-expanded', 'true'); const alt = $('.balon', li).getBoundingClientRect().bottom + 24 - innerHeight; if (alt > 0) scrollBy({ top: Math.min(alt, Math.max(0, li.getBoundingClientRect().top - 90)), behavior: behavior() }); };
  const hepsini = (yan) => { odalar.forEach((li, i) => isik(li, yan, motionOn() ? i * .16 : 0)); yaz(); };
  kok.addEventListener('click', (e) => { const li = e.target.closest('.oda')?.closest('li'); if (li) { isik(li, true); balon(li === acik ? null : li); yaz(); } else if (e.target.closest('.hepsi')) { balon(null); hepsini(!hepsi.classList.contains('tamam')); } });
  document.addEventListener('click', (e) => { if (acik && !e.target.closest('.balon,.oda')) balon(null); }); document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && acik) { const d = dugme(acik), icte = acik.contains(document.activeElement); balon(null); if (icte) d.focus(); } });
  kok.classList.add('canli'); if (!motionOn()) hepsini(true); let o = null; addEventListener('hareket', (x) => { o?.setMotion(x.detail); if (!x.detail) hepsini(true); }); if (!uc3()) continue;
  new IntersectionObserver(async ([e], io) => {
    if (!e.isIntersecting) return; io.disconnect();
    try { const { createEv } = await import('./ev.js'); o = await sirayla(kok, () => createEv(kok, { motion: motionOn() })); kok.sahne = o; o.setMotion(motionOn()); } catch (h) { console.error(h); kok.classList.remove('uc'); }
  }, { rootMargin: YAKIN }).observe(kok);
}

/* ---- okuma köşesi: kartlar bölüme gelince sırayla yerine oturur; betik yoksa ya da hareket kapalıysa hep yerindedir ---- */
for (const kok of $$('[data-kose]')) {
  if (!motionOn() || kok.getBoundingClientRect().top < innerHeight) continue; kok.classList.add('bekle');
  const getir = () => { io.disconnect(); kok.classList.add('geldi'); kok.classList.remove('bekle'); setTimeout(() => kok.classList.remove('geldi'), 1600); }, io = new IntersectionObserver((e) => { if (e.some((q) => q.isIntersecting)) getir(); }, { rootMargin: '0px 0px -18% 0px' });
  io.observe($('.kosekart', kok)); addEventListener('hareket', (x) => { if (!x.detail && kok.classList.contains('bekle')) getir(); });
}

/* ---- toplu alım kamyonu: seçim, sayı ve hazır form bağlantısı 3D olmadan da çalışır; sahne yaklaşınca yüklenir ---- */
for (const kok of $$('[data-kamyon]')) {
  const liste = $('.kliste', kok), kitaplar = $$('.kkitap', liste), cocuk = $('.kcocuk input', kok), toplam = $('.ktoplam', kok), git = $('.kgit', kok), iste = $('.kiste', kok), vardi = $('.kvardi', kok), yol = $('.yolda', kok), v = kok.dataset, dil = document.documentElement.lang; let sahne = null, yukleniyor = false, yakin = false;
  const secili = () => kitaplar.filter((k) => k.getAttribute('aria-pressed') === 'true'), sayi = () => Math.min(999, Math.max(1, parseInt(cocuk.value.replace(/\D/g, ''), 10) || 1)), canli = () => kok.classList.contains('canli'), durum = (d) => { v.durum = d; vardi.hidden = d === 'yukle'; $('div', vardi).hidden = d !== 'vardi'; if (d === 'yolda') $('p', vardi).textContent = v.yolda; };
  const doldur = (s) => s.replace(':kitap', secili().length).replace(':cocuk', sayi()).replace(':toplam', (secili().length * sayi()).toLocaleString(dil));
  const guncelle = () => {
    const n = secili(); toplam.textContent = n.length ? doldur(v.toplam) : v.ipucu; git.disabled = !n.length; git.hidden = !canli(); iste.hidden = canli() || !n.length;
    for (const a of $$('[data-teklif]', kok)) { a.dataset.asil ??= a.getAttribute('href'); const u = new URL(a.dataset.asil, location.href); if (n.length) { u.searchParams.set('kitap', n.map((k) => k.dataset.kitap).join('.')); u.searchParams.set('adet', n.length * sayi()); u.hash = v.form; } a.href = u.href; }
    sahne?.yuk(n.length * sayi());
  };
  const basa = () => { if (v.durum === 'yukle') return; durum('yukle'); sahne?.geri(); };
  kayan(liste, $('.krafbas .oklar', kok)); durum('yukle'); guncelle();
  liste.addEventListener('click', (e) => { const k = e.target.closest('.kkitap'); if (!k || v.durum !== 'yukle') return; const on = k.getAttribute('aria-pressed') !== 'true'; k.setAttribute('aria-pressed', on); sahne?.kitap(k, on); guncelle(); });
  cocuk.addEventListener('input', guncelle); cocuk.addEventListener('blur', () => { cocuk.value = sayi(); }); cocuk.addEventListener('keydown', (e) => { const y = { ArrowUp: 1, ArrowDown: -1 }[e.key]; if (y) { e.preventDefault(); cocuk.value = Math.min(999, Math.max(1, sayi() + y)); guncelle(); } });
  $('.kcocuk', kok).addEventListener('click', (e) => { const d = +e.target.closest('[data-adim]')?.dataset.adim; if (!d) return; cocuk.value = Math.min(999, Math.max(1, d > 0 ? (Math.floor(sayi() / d) + 1) * d : (Math.ceil(sayi() / -d) - 1) * -d)); guncelle(); });
  git.addEventListener('click', async () => {
    if (!sahne || v.durum !== 'yukle' || !secili().length) return; durum('yolda'); const alt = yol.getBoundingClientRect().bottom - innerHeight; if (alt > 0) scrollBy({ top: Math.min(alt, Math.max(0, kok.getBoundingClientRect().top + 40)), behavior: behavior() });
    if (!await sahne.gonder()) return; durum('vardi'); $('p', vardi).textContent = doldur(v.vardi); $('a', vardi).focus({ preventScroll: true });
  });
  $('.kyeni', kok).addEventListener('click', () => { basa(); kitaplar[0].focus({ preventScroll: true }); });
  // Hareket kapanınca resimli kamyona dönülür; seçilen kitaplar kalır
  const kur = async () => {
    const on = uc3() && motionOn(); kok.classList.toggle('canli', on); if (!on) basa(); sahne?.ac(on); guncelle(); if (sahne || yukleniyor || !yakin || !on) return; yukleniyor = true;
    try { await document.fonts.load(`800 40px ${getComputedStyle(document.documentElement).getPropertyValue('--baslik')}`, 'A').catch(() => {}); const { createKamyon } = await import('./kamyon.js'); sahne = await sirayla(kok, () => createKamyon(kok)); kok.sahne = sahne; secili().forEach((k) => sahne.kitap(k, true)); sahne.ac(motionOn()); guncelle(); } catch (h) { console.error(h); sahne = null; kok.classList.remove('canli'); guncelle(); }
  };
  kur(); addEventListener('hareket', kur); new IntersectionObserver((es, io) => { if (es.some((e) => e.isIntersecting)) { io.disconnect(); yakin = true; kur(); } }, { rootMargin: YAKIN }).observe(kok);
}

/* ---- şişedeki mektup: mektup ve form 3D olmadan da çalışır; kaydı site.js gönderir, şişe yalnız kayıt gerçekten alınınca yola çıkar ---- */
for (const kok of $$('[data-sise]')) {
  const dokun = $('.sisedokun', kok), mektup = $('.sisemektup', kok), kart = $('.denizmektup', kok), form = $('form', kart), posta = $('[type=email]', form); let sahne = null, yukleniyor = false, yakin = false, acik = false, mesgul = false;
  const canli = () => sahne && kok.classList.contains('canli'), bekle = (ms) => new Promise((r) => setTimeout(r, ms));
  const goster = async (on) => { if (on) { mektup.hidden = false; void mektup.offsetHeight; mektup.classList.add('acik'); } else { mektup.classList.remove('acik'); if (motionOn()) await bekle(320); mektup.hidden = true; } };
  const cevir = async (on) => {
    if (mesgul || on === acik) return; mesgul = true; acik = on; kok.classList.add('denendi'); dokun.setAttribute('aria-expanded', on); dokun.setAttribute('aria-label', on ? dokun.dataset.kapat : dokun.dataset.ac);
    try { if (on) { mektup.hidden = false; const r = mektup.getBoundingClientRect(); if (canli()) await sahne.mektup(true, r); await goster(true); sahne?.birak(); } else { const r = mektup.getBoundingClientRect(); await goster(false); if (canli()) await sahne.mektup(false, r); } } finally { mesgul = false; }
  };
  dokun.addEventListener('click', () => cevir(!acik)); kok.addEventListener('keydown', (e) => { if (e.key === 'Escape' && acik) { cevir(false); dokun.focus({ preventScroll: true }); } });
  posta.addEventListener('input', () => sahne?.yaz(posta.value.length / 20));
  form.addEventListener('temizlendi', () => { const r = kart.getBoundingClientRect(); if (acik) { acik = false; goster(false); dokun.setAttribute('aria-expanded', 'false'); dokun.setAttribute('aria-label', dokun.dataset.ac); } if (canli()) sahne.gonder(r); });
  const kur = async () => {
    const on = uc3() && motionOn(); kok.classList.toggle('canli', on); sahne?.ac(on); if (sahne || yukleniyor || !yakin || !on) return; yukleniyor = true;
    try { const { createSise } = await import('./sise.js'); sahne = await sirayla(kok, () => createSise(kok)); kok.sahne = sahne; sahne.yaz(posta.value.length / 20); sahne.ac(motionOn()); } catch (h) { console.error(h); sahne = null; kok.classList.remove('canli'); }
  };
  kur(); addEventListener('hareket', kur); new IntersectionObserver((es, io) => { if (es.some((e) => e.isIntersecting)) { io.disconnect(); yakin = true; kur(); } }, { rootMargin: YAKIN }).observe(kok);
}

/* ---- renkleri eksik sayfa: motor yaklaşınca yüklenir; 3D olanağı yoksa resim, üstüne gelince renklenir ---- */
for (const kok of $$('[data-eksik]')) {
  if (!uc3()) continue;
  new IntersectionObserver(async ([e], io) => {
    if (!e.isIntersecting) return; io.disconnect();
    try { const { createBolum } = await import('./boya-bolum.js'); kok.sahne = await sirayla(kok, () => createBolum(kok)); } catch (h) { console.error(h); }
  }, { rootMargin: YAKIN }).observe(kok);
}
