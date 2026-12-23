// İletişim sayfası: "şu an açığız" ışığı, kopyalama düğmeleri ve 3D posta kutusunun formla bağlantısı
import { $, $$, motionOn } from './ortak.js';

/* ---- çalışma saatleri: sayfa hazır kopyadan geldiği için hesap burada, İstanbul saatine göre yapılır ---- */
const dil = document.documentElement.lang, iki = (n) => String(n).padStart(2, '0');
for (const k of $$('[data-saat]')) {
  const { gunler, kapali } = JSON.parse(k.dataset.saat), v = k.dataset, saat = (s) => (dil === 'en' ? s : s.replace(':', '.'));
  const hesapla = () => {
    const p = Object.fromEntries(new Intl.DateTimeFormat('en-GB', { timeZone: 'Europe/Istanbul', year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit', hourCycle: 'h23' }).formatToParts(new Date()).map((x) => [x.type, x.value]));
    const simdi = `${p.hour}:${p.minute}`, tatil = (g) => kapali.find(([a, b]) => g >= a && g <= b); let acik = false, alt = '', ad = '';
    for (let i = 0; i < 90; i++) {
      const d = new Date(Date.UTC(+p.year, +p.month - 1, +p.day + i)), g = `${d.getUTCFullYear()}-${iki(d.getUTCMonth() + 1)}-${iki(d.getUTCDate())}`, bos = tatil(g), s = gunler[d.getUTCDay() || 7];
      if (!i && bos) ad = bos[2]; if (bos || !s || (!i && simdi >= s[1])) continue;
      if (!i && simdi >= s[0]) { acik = true; alt = v.kapanis.replace(':saat', saat(s[1])); break; }
      const gun = i < 2 ? [v.bugun, v.yarin][i] : new Intl.DateTimeFormat(dil, { timeZone: 'UTC', weekday: 'long', ...(i > 6 && { day: 'numeric', month: 'long' }) }).format(d);
      alt = v.acilis.replace(':gun', gun).replace(':saat', saat(s[0])); break;
    }
    $('span', k).textContent = (acik ? v.acik : v.kapali) + (ad ? ` (${ad})` : ''); $('i', k).textContent = alt; k.classList.toggle('acik', acik); k.hidden = false;
  };
  hesapla(); setInterval(hesapla, 30000); document.addEventListener('visibilitychange', () => document.hidden || hesapla()); addEventListener('pageshow', hesapla);
}

/* ---- kopyala ---- */
const eskiYol = (yazi) => { const a = Object.assign(document.createElement('textarea'), { value: yazi }); a.className = 'gizliyazi'; document.body.append(a); a.select(); const ok = document.execCommand('copy'); a.remove(); return ok; };
for (const b of $$('[data-kopya]')) {
  const yazi = $('span', b), ad = yazi ? yazi.textContent : b.getAttribute('aria-label'), koy = (s) => { if (yazi) yazi.textContent = s; else b.setAttribute('aria-label', s); }; let sure;
  b.addEventListener('click', async () => {
    try { await navigator.clipboard.writeText(b.dataset.kopya); } catch { if (!eskiYol(b.dataset.kopya)) return; b.focus(); }
    clearTimeout(sure); koy(b.dataset.tamam); b.dataset.ok = b.dataset.tamam; sure = setTimeout(() => { koy(ad); delete b.dataset.ok; }, 2000);
  });
}

/* ---- posta kutusu: form 3D olmadan da çalışır; zarf yalnız mesaj gerçekten alınınca yola çıkar ("temizlendi" olayı) ---- */
for (const kok of $$('[data-posta]')) {
  const form = $('.mektup form'), selam = $('.postaselam', kok); let sahne = null, yukleniyor = false, yakin = false;
  const gl = (() => { try { return !!document.createElement('canvas').getContext('webgl2'); } catch { return false; } })();
  const dolu = () => {
    if (!form) return 0; const adlar = [...new Set($$('[required]', form).map((e) => e.name))]; if (!adlar.length) return 0;
    return adlar.filter((n) => { const e = form.elements[n]; return e instanceof RadioNodeList ? !!e.value || [...e].some((x) => x.checked) : e.type === 'checkbox' ? e.checked : e.value.trim(); }).length / adlar.length;
  };
  const der = $('.vakvakder', kok), soyle = (k) => { if (form && der.textContent !== der.dataset[k]) { der.textContent = der.dataset[k]; der.classList.remove('yeni'); void der.offsetWidth; der.classList.add('yeni'); } };
  const kur = async () => {
    const on = gl && motionOn(); kok.classList.toggle('canli', !!sahne && on); sahne?.ac(on); if (sahne || yukleniyor || !yakin || !on) return; yukleniyor = true;
    try { const { createPosta } = await import('./posta.js'); sahne = await createPosta(kok); kok.sahne = sahne; sahne.yaz(dolu(), true); kok.classList.toggle('canli', motionOn()); sahne.ac(motionOn()); } catch (h) { console.error(h); sahne = null; kok.classList.remove('canli'); }
  };
  form?.addEventListener('input', () => { const d = dolu(); kok.classList.remove('gitti'); sahne?.yaz(d); soyle(d >= 1 ? 'tam' : d > 0 ? 'yazan' : 'bos'); }); form?.addEventListener('focusin', () => sahne?.bak());
  form?.addEventListener('temizlendi', () => { kok.classList.add('gitti'); soyle('gitti'); if (kok.classList.contains('canli')) sahne.gonder(); else sahne?.yaz(0, true); });
  selam.addEventListener('click', () => sahne?.selam()); addEventListener('hareket', kur);
  const izle = () => new IntersectionObserver((es, io) => { if (es.some((e) => e.isIntersecting)) { io.disconnect(); yakin = true; kur(); } }, { rootMargin: '400px' }).observe(kok);
  if (document.readyState === 'complete') izle(); else addEventListener('load', izle, { once: true });
}
