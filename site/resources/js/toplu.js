// Toplu alım sayfası: kitap rafı, adetler, yük listesi ve bunların 3D kamyonla (depo.js) bağlantısı. Seçim ve form 3D olmadan da çalışır.
import { $, $$, duz, motionOn } from './ortak.js';

const dil = document.documentElement.lang, sayi = (n) => n.toLocaleString(dil), EN_COK = 99999, IKI_SUTUN = matchMedia('(min-width:1001px)');
const oku = (k) => Math.min(EN_COK, parseInt(k.value.replace(/\D/g, ''), 10) || 0);

/* ---- duraklar: sayfa kaydıkça küçük kamyon bir duraktan ötekine gider ---- */
for (const yol of $$('[data-durak]')) {
  const duraklar = $$('li', yol); let bekliyor = false;
  const git = () => { bekliyor = false; const r = yol.getBoundingClientRect(), p = motionOn() ? Math.min(1, Math.max(0, scrollY / Math.max(1, r.top + scrollY + r.height - 240))) : 1; yol.style.setProperty('--p', p.toFixed(3)); duraklar.forEach((d, i) => d.classList.toggle('gecti', p >= i / Math.max(1, duraklar.length - 1) - .04)); };
  addEventListener('scroll', () => { if (!bekliyor) { bekliyor = true; requestAnimationFrame(git); } }, { passive: true }); addEventListener('resize', git); addEventListener('hareket', git); git();
}

const raflar = $$('[data-raf]'), kok = $('[data-depo]'), form = raflar[0]?.closest('form');
if (form && kok) {
  const v = kok.dataset, toplam = $('.yuktoplam', kok), liste = $('.yukliste ul', kok), cubuk = $('.yukbar'), kitaplar = raflar.flatMap((r) => $$('li', r).map((li) => ({ li, raf: r, kutu: $('input[type=checkbox]', li), adet: $('.adet input', li), id: li.dataset.kitap, ad: li.dataset.ad, ton: getComputedStyle(li).getPropertyValue('--ton').trim() })));
  const sayilar = $$('.tur-sayi input', form), toplamKutu = sayilar.find((s) => s.name === 'f_adet') || (sayilar.length === 1 ? sayilar[0] : null);
  let sahne = null, sonYazilan = '', sirada = 0;
  const secili = () => kitaplar.filter((k) => k.kutu.checked).sort((a, b) => a.sira - b.sira);

  /* ---- liste, toplam ve kamyon tek yerden yenilenir ---- */
  function yenile() {
    const l = secili(), t = l.reduce((n, k) => n + oku(k.adet), 0); kok.classList.toggle('gitti', false); toplam.textContent = l.length ? v.yuk.replace(':cesit', sayi(l.length)).replace(':toplam', sayi(t)) : v.bos;
    if (cubuk) $('b', cubuk).textContent = toplam.textContent; liste.hidden = !l.length;
    const eski = new Map($$('li', liste).map((s) => [s.dataset.id, s]));
    for (const k of l) {
      let s = eski.get(k.id); if (!s) { s = document.createElement('li'); s.dataset.id = k.id; const ad = document.createElement('span'), n = document.createElement('b'), x = document.createElement('button'); ad.textContent = k.ad; x.type = 'button'; x.setAttribute('aria-label', v.cikar.replace(':ad', k.ad)); x.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>'; x.addEventListener('click', () => { sec(k, false); (liste.hidden ? $('input', k.li) : $('button', liste) || liste).focus({ preventScroll: true }); }); s.append(ad, n, x); liste.append(s); }
      eski.delete(k.id); $('b', s).textContent = `×${sayi(oku(k.adet))}`;
    }
    eski.forEach((s) => s.remove());
    // Toplam kutusu kendiliğinden dolar; ziyaretçi daha büyük bir sayı yazdıysa ona dokunulmaz
    if (toplamKutu && (!toplamKutu.value || toplamKutu.value === sonYazilan || (t && oku(toplamKutu) < t))) { const y = t ? String(t) : ''; if (toplamKutu.value !== y) { toplamKutu.value = y; if (y) toplamKutu.dispatchEvent(new Event('input', { bubbles: true })); } sonYazilan = y; }
    for (const r of raflar) { const her = oku($('[data-her] input', r)); $('[data-uygula]', r).hidden = !kitaplar.some((k) => k.raf === r && k.kutu.checked && oku(k.adet) !== her); }
    cubukla();
  }
  const kamyona = (k, bekle = 0) => sahne?.yukle(k.id, { adet: k.kutu.checked ? Math.max(1, oku(k.adet)) : 0, ton: k.ton, resim: $('img', k.li)?.currentSrc || $('img', k.li)?.src, bekle });
  function sec(k, on, uc = false) {
    k.kutu.checked = on; if (on) { k.sira = ++sirada; if (!oku(k.adet)) k.adet.value = oku($('[data-her] input', k.raf)) || 1; } const ucuyor = on && uc && ucur(k); kamyona(k, ucuyor ? .5 : 0); yenile();
  }
  // Kapağın kopyası raftan kamyona (dar ekranda alttaki çubuğa) uçar
  function ucur(k) {
    if (!motionOn() || !k.li.animate) return false; const r = $('.rkapak', k.li).getBoundingClientRect(), genis = IKI_SUTUN.matches; let h = genis ? sahne?.hedef() : { x: 44, y: innerHeight - 34 }; if (!h) return false; h = { x: h.x, y: Math.min(innerHeight + 40, Math.max(-40, h.y)) };
    const c = $('.rkapak', k.li).cloneNode(true); c.className = 'rkapak ucankapak'; c.setAttribute('aria-hidden', 'true'); Object.assign(c.style, { left: `${r.left}px`, top: `${r.top}px`, width: `${r.width}px`, height: `${r.height}px`, background: k.ton }); document.body.append(c);
    const dx = h.x - r.left - r.width / 2, dy = h.y - r.top - r.height / 2; c.animate([{ transform: 'none', opacity: 1 }, { transform: `translate(${dx * .5}px,${dy * .5 - 90}px) scale(.8) rotate(-10deg)`, opacity: 1, offset: .5 }, { transform: `translate(${dx}px,${dy}px) scale(.3) rotate(-18deg)`, opacity: .2 }], { duration: 620, easing: 'cubic-bezier(.45,.05,.6,1)' }).finished.catch(() => {}).then(() => { c.remove(); if (!genis && cubuk) { cubuk.classList.remove('zip'); void cubuk.offsetWidth; cubuk.classList.add('zip'); } });
    return true;
  }

  /* ---- raf: arama, adet düğmeleri, kalan kitaplar ---- */
  for (const r of raflar) {
    const li = $$('li', r), ara = $('[data-ara]', r), yok = $('.kitapyok', r), daha = $('[data-daha-ac]', r), her = $('[data-her] input', r); let acilan = 0;
    const suz = () => {
      const q = duz(ara.value.trim()), sutun = getComputedStyle($('ul', r)).gridTemplateColumns.split(' ').length, ilk = sutun * (sutun < 4 ? 3 : 2), sinir = Math.max(ilk, acilan), hepsi = li.length <= sinir + (acilan ? 0 : sutun); let n = 0, gizli = 0;
      li.forEach((l, i) => { const uyar = !q || duz(l.dataset.ad).includes(q), kapali = !q && !hepsi && i >= sinir && !$('input', l).checked; l.hidden = !uyar || kapali; n += uyar; gizli += uyar && kapali; }); yok.hidden = n > 0; daha.hidden = !gizli; daha.textContent = r.dataset.daha.replace(':sayi', sayi(Math.min(gizli, 40)));
    };
    ara.addEventListener('input', suz); ara.addEventListener('keydown', (e) => e.key === 'Enter' && e.preventDefault());
    daha.addEventListener('click', () => { const ilk = li.find((l) => l.hidden); acilan = li.filter((l) => !l.hidden).length + 40; suz(); ilk && $('input', ilk).focus({ preventScroll: true }); });
    let en = innerWidth; addEventListener('resize', () => { if (innerWidth !== en) { en = innerWidth; suz(); } });
    $('[data-uygula]', r).addEventListener('click', () => { for (const k of kitaplar) if (k.raf === r && k.kutu.checked) { k.adet.value = oku(her) || 1; kamyona(k); } yenile(); her.focus({ preventScroll: true }); });
    her.addEventListener('input', yenile); r.suz = suz; r.sifirla = () => { ara.value = ''; acilan = 0; her.value = her.defaultValue; suz(); }; suz();
  }
  for (const kutu of raflar.flatMap((r) => $$('.adet', r))) {
    const giris = $('input', kutu), k = kitaplar.find((q) => q.adet === giris), yaz = (n) => { giris.value = Math.min(EN_COK, Math.max(1, n)); degisti(); }, degisti = () => { if (k) kamyona(k); yenile(); };
    kutu.addEventListener('click', (e) => { const d = +e.target.closest('[data-adim]')?.dataset.adim; if (!d) return; const n = oku(giris), a = 5 * d; if (k && d < 0 && n <= 1) { sec(k, false); k.kutu.focus({ preventScroll: true }); return; } yaz(d > 0 ? (Math.floor(n / 5) + 1) * 5 : n <= 5 ? n - 1 : (Math.ceil(n / 5) - 1) * 5); });
    giris.addEventListener('input', () => { const t = giris.value.replace(/\D/g, ''); if (t !== giris.value) giris.value = t; if (k && oku(giris)) degisti(); else yenile(); }); giris.addEventListener('blur', () => { if (!oku(giris) && (!k || k.kutu.checked)) yaz(1); });
    giris.addEventListener('keydown', (e) => { const y = { ArrowUp: 1, ArrowDown: -1 }[e.key]; if (y) { e.preventDefault(); yaz(oku(giris) + y); } else if (e.key === 'Enter') e.preventDefault(); });
  }
  for (const k of kitaplar) k.kutu.addEventListener('change', () => sec(k, k.kutu.checked, true));

  /* ---- dar ekrandaki yük çubuğu: raf görününce gelir, gönder düğmesi görününce çekilir ---- */
  let rafta = false, sonda = false; const dugme = $('button.dugme', form);
  function cubukla() { if (cubuk) cubuk.hidden = IKI_SUTUN.matches || form.hidden || !rafta || sonda || !kitaplar.some((k) => k.kutu.checked); }
  if (cubuk) {
    new IntersectionObserver((es) => { const e = es.at(-1); rafta = e.isIntersecting || e.boundingClientRect.top < 0; cubukla(); }).observe(raflar[0]); new IntersectionObserver((es) => { sonda = es.at(-1).isIntersecting; cubukla(); }).observe(dugme); IKI_SUTUN.addEventListener('change', cubukla);
    $('button', cubuk).addEventListener('click', () => { const e = $$('[required]', form).find((q) => (q.type === 'checkbox' ? !q.checked : !q.value.trim()) && !q.closest('[data-raf]')) || dugme; e.focus({ preventScroll: true }); (e.closest('.alan') || e).scrollIntoView({ block: 'center', behavior: motionOn() ? 'smooth' : 'instant' }); });
  }

  /* ---- istek gerçekten ulaşınca ("temizlendi") kamyon yola çıkar; yeni istek yazılırsa boş kamyon döner ---- */
  form.addEventListener('temizlendi', () => {
    const t = [...$$('li b', liste)].reduce((n, b) => n + +b.textContent.replace(/\D/g, ''), 0); sahne?.gonder(); for (const k of kitaplar) { k.kutu.checked = false; k.adet.value = ''; } raflar.forEach((r) => r.sifirla()); sonYazilan = ''; liste.replaceChildren(); yenile();
    kok.classList.add('gitti'); toplam.textContent = t ? v.yola.replace(':toplam', sayi(t)) : v.yolabos; if (cubuk) cubuk.hidden = true;
    if (!IKI_SUTUN.matches) setTimeout(() => kok.scrollIntoView({ block: 'start', behavior: motionOn() ? 'smooth' : 'instant' }), 60); // dar ekranda kamyon teşekkür yazısının üstünde yola çıkar
  });
  $('[data-yeni]', form.parentElement).addEventListener('click', () => { kok.classList.remove('gitti'); for (const k of kitaplar) sahne?.yukle(k.id, { adet: 0 }); sahne?.geri(); yenile(); });

  /* ---- ana sayfadaki kamyondan gelen seçim: kitaplar işaretli, adetleri yazılı ve rafın başında gelir ---- */
  const url = new URLSearchParams(location.search), gelen = (url.get('kitap') || '').split('.').filter((i) => /^\d{1,9}$/.test(i)).slice(0, 40);
  if (gelen.length && !url.has('form')) {
    const l = kitaplar.filter((k) => gelen.includes(k.id) && k.raf === raflar[0]), adet = /^[1-9]\d{0,6}$/.test(url.get('adet') || '') ? +url.get('adet') : 0, her = l.length && adet % l.length === 0 ? adet / l.length : 0;
    if (her) $('[data-her] input', raflar[0]).value = Math.min(EN_COK, her); for (const k of [...l].reverse()) k.li.parentElement.prepend(k.li); for (const k of l) sec(k, true);
  }
  for (const k of kitaplar) if (k.kutu.checked && !k.sira) sec(k, true); raflar.forEach((r) => r.suz()); yenile();

  /* ---- 3D sahne: sayfa yüklendikten sonra gelir; hareket kapalıysa ya da açılamazsa resimler kalır ---- */
  const gorusler = $$('canvas[data-gorus]').map((kanvas) => ({ kanvas, yer: $('.depoyer', kanvas.parentElement) })), gl = (() => { try { return !!document.createElement('canvas').getContext('webgl2'); } catch { return false; } })(), sayfa = document.body; let yukleniyor = false;
  const kur = async () => {
    const on = gl && motionOn(); sayfa.classList.toggle('depocanli', !!sahne && on); sahne?.ac(on); if (sahne || yukleniyor || !on) return; yukleniyor = true;
    try { await document.fonts.load(`800 40px ${getComputedStyle(document.documentElement).getPropertyValue('--baslik')}`, 'A').catch(() => {}); const { createDepo } = await import('./depo.js'); sahne = await createDepo(gorusler, { tabela: v.tabela }); kok.sahne = sahne; secili().forEach((k) => kamyona(k)); if (kok.classList.contains('gitti')) sahne.gonder(); sayfa.classList.toggle('depocanli', motionOn()); sahne.ac(motionOn()); } catch (h) { console.error(h); sahne = null; sayfa.classList.remove('depocanli'); }
  };
  addEventListener('hareket', kur); if (document.readyState === 'complete') kur(); else addEventListener('load', kur, { once: true });
}
