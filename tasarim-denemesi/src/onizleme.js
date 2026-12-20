// 3D kitabı bir bölüme yerleştirir: resimleri yükler, düğmeleri ve klavyeyi bağlar.
// Hem ana sayfada hem kitap sayfasında aynı parça kullanılır.
import { motionOn } from './ui.js';

const resim = (src) => new Promise((ok, no) => { const i = new Image(); i.onload = () => ok(i); i.onerror = () => no(new Error('Görsel yüklenemedi: ' + src)); i.src = src; });

/* sayfa sesi dosyasız üretilir, başta kapalıdır */
let ac = null, acik = false;
function ses(kind) {
  if (!acik || !ac) return; const n = ac.sampleRate * (kind === 'kapak' ? .3 : .38) | 0, buf = ac.createBuffer(1, n, ac.sampleRate), d = buf.getChannelData(0);
  for (let i = 0; i < n; i++) { const t = i / n; d[i] = (Math.random() * 2 - 1) * Math.sin(Math.PI * t) ** 2 * (.5 + .5 * Math.sin(t * 34 + Math.random())); }
  const s = ac.createBufferSource(), f = ac.createBiquadFilter(), g = ac.createGain(); s.buffer = buf; f.type = 'bandpass'; f.Q.value = .7; f.frequency.setValueAtTime(kind === 'kapak' ? 500 : 1800, ac.currentTime); f.frequency.linearRampToValueAtTime(kind === 'kapak' ? 250 : 3600, ac.currentTime + .3); g.gain.value = .22; s.connect(f).connect(g).connect(ac.destination); s.start();
}

export async function onizleme(kok, b) {
  const $ = (s) => kok.querySelector(s), kutu = $('.inceleme'), sayfali = !!b.en, toplam = 8; let sira = 0, v;
  const ui = (st) => {
    if (!sayfali) return; const o = st.open > .02; $('.ac').hidden = o; $('.cevir').hidden = !o; for (const [s, h] of [['.kapat', !o], ['.arka', o]]) if ($(s)) $(s).hidden = h;
    const l = st.page * 2; $('.sayfa').textContent = !st.page ? `1 / ${toplam}` : l >= toplam ? `${toplam} / ${toplam}` : `${l}-${l + 1} / ${toplam}`; $('.ileri').disabled = st.page >= st.n - 1;
  };
  const { createViewer } = await import('./viewer.js');
  v = createViewer($('.masa canvas'), { motion: motionOn(), small: innerWidth < 760, onChange: ui, onHint: () => $('.ipucu')?.classList.add('gitti'), sound: ses });
  async function kur(dil = 'tr') {
    const no = ++sira, ek = dil === 'en' ? '-en' : ''; kutu.classList.add('yukleniyor');
    const ad = [`/kapak/${b.slug}${ek}.webp`, `/kapak/arka-${b.slug}${ek}.webp`, `/sayfa/forza-${b.forza}.webp`, ...(sayfali ? [...Array(toplam)].map((_, i) => `/sayfa/${dil}-${i + 1}.webp`).concat(`/sayfa/${dil}-son.webp`) : [])];
    const [front, back, endp, ...pages] = await Promise.all(ad.map(resim)); if (no !== sira) return; if (pages.length) pages.push(endp); else pages.push(endp, endp);
    v.build({ front, back, spine: b.ton[4], endp, pages, pageCount: b.pages, openable: sayfali });
    const duz = kutu.classList.contains('hazir') ? null : $('.bekle'), eg = duz && v.giris(duz.getBoundingClientRect()); kutu.classList.remove('yukleniyor'); kutu.classList.add('hazir'); if (eg) setTimeout(eg, motionOn() ? 240 : 0);
  }
  const on = (s, f) => $(s)?.addEventListener('click', f);
  on('.ac', () => v.setOpen(true)); on('.kapat', () => { v.setOpen(false); $('.ac').focus({ preventScroll: true }); }); on('.geri', () => v.turn(-1)); on('.ileri', () => v.turn(1)); on('.arka', () => v.showBack());
  on('.ses', (e) => { acik = !acik; if (acik) { ac ??= new AudioContext(); ac.resume(); ses('sayfa'); } e.currentTarget.textContent = acik ? 'Ses açık' : 'Ses kapalı'; e.currentTarget.setAttribute('aria-pressed', String(acik)); });
  addEventListener('keydown', (e) => { if (!sayfali || !(document.activeElement?.closest('.inceleme') === kutu || document.body.classList.contains('buyuk'))) return; if (e.key === 'ArrowRight') v.turn(1); if (e.key === 'ArrowLeft') v.turn(-1); });
  await kur(); return Object.assign(v, { kur });
}
